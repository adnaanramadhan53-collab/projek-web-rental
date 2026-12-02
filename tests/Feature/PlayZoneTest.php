<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\OperatingHour;
use App\Models\RentalSession;
use App\Models\Unit;
use App\Models\User;
use App\Services\SessionMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlayZoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::where('username', 'admin')->firstOrFail();
    }

    /** Payload form jadwal yang identik dengan isi database (tidak ada perubahan). */
    private function schedulePayload(): array
    {
        return OperatingHour::orderBy('day_of_week')->get()
            ->mapWithKeys(fn (OperatingHour $h) => [
                $h->day_of_week => ['open_time' => $h->open_hm, 'close_time' => $h->close_hm],
            ])->all();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/jam-operasional')->assertRedirect('/login');
    }

    public function test_login_page_lists_weekly_hours(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke PlayZone')
            ->assertSee('13:00–24:00')
            ->assertSee('09:00–22:00');
    }

    public function test_admin_can_login_and_sees_seeded_dashboard(): void
    {
        $this->post('/login', ['username' => 'admin', 'password' => 'admin123', 'role' => 'admin'])
            ->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Halo, Budi')
            ->assertSee('7/13')
            ->assertSee('Rp 203.000');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/login', ['username' => 'admin', 'password' => 'salah', 'role' => 'admin'])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_selected_role_must_match_account(): void
    {
        $this->post('/login', ['username' => 'admin', 'password' => 'admin123', 'role' => 'kasir'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_every_page_renders_for_a_logged_in_user(): void
    {
        $this->actingAs($this->admin());

        foreach (['/dashboard', '/unit', '/notifikasi', '/jam-operasional', '/alur'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_seeded_notifications_have_seven_unread(): void
    {
        $this->assertSame(9, AppNotification::count());
        $this->assertSame(7, AppNotification::unread()->count());
    }

    public function test_notification_filter_and_mark_read(): void
    {
        $this->actingAs($this->admin());

        $this->get('/notifikasi?filter=waktu_habis')
            ->assertOk()
            ->assertSee('waktu habis');

        $notification = AppNotification::unread()->firstOrFail();
        $this->post("/notifikasi/{$notification->id}/baca")->assertRedirect();
        $this->assertTrue($notification->fresh()->is_read);

        $this->post('/notifikasi/baca-semua')->assertRedirect();
        $this->assertSame(0, AppNotification::unread()->count());
    }

    public function test_saving_schedule_updates_status_and_creates_notification(): void
    {
        $this->actingAs($this->admin());

        $today = now()->dayOfWeekIso;
        $payload = $this->schedulePayload();
        $payload[$today]['is_closed'] = '1';

        $this->put('/jam-operasional', ['days' => $payload])
            ->assertRedirect('/jam-operasional');

        $this->assertTrue(OperatingHour::forToday()->is_closed);
        $this->assertDatabaseHas('app_notifications', ['title' => 'Jam operasional diperbarui']);

        $this->get('/dashboard')->assertSee('Libur hari ini');
    }

    public function test_schedule_without_changes_creates_no_notification(): void
    {
        $this->actingAs($this->admin());

        $this->put('/jam-operasional', ['days' => $this->schedulePayload()])
            ->assertRedirect('/jam-operasional');

        $this->assertDatabaseMissing('app_notifications', ['title' => 'Jam operasional diperbarui']);
    }

    public function test_schedule_rejects_close_time_before_open_time(): void
    {
        $this->actingAs($this->admin());

        $payload = $this->schedulePayload();
        $payload[1] = ['open_time' => '12:00', 'close_time' => '10:00'];

        $this->put('/jam-operasional', ['days' => $payload])
            ->assertSessionHasErrors('days.1.close_time');
    }

    public function test_session_start_extend_and_finish(): void
    {
        $this->actingAs($this->admin());

        $unit = Unit::where('name', 'PS4-03')->firstOrFail();

        $this->post("/unit/{$unit->id}/sesi", ['customer_name' => 'Rani', 'duration_minutes' => 60])
            ->assertRedirect();

        $session = RentalSession::where('customer_name', 'Rani')->firstOrFail();
        $this->assertSame(6000, $session->price);

        // Unit yang sedang dipakai tidak bisa disewa dua kali.
        $this->post("/unit/{$unit->id}/sesi", ['customer_name' => 'Joko', 'duration_minutes' => 30])
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('rental_sessions', ['customer_name' => 'Joko']);

        $this->post("/sesi/{$session->id}/perpanjang", ['minutes' => 30])->assertRedirect();
        $this->assertSame(90, $session->fresh()->duration_minutes);
        $this->assertSame(9000, $session->fresh()->price);

        $this->post("/sesi/{$session->id}/selesai")->assertRedirect();
        $this->assertNotNull($session->fresh()->finished_at);
    }

    public function test_monitor_creates_expiry_notification_only_once(): void
    {
        $unit = Unit::where('name', 'PS4-06')->firstOrFail();

        RentalSession::create([
            'unit_id' => $unit->id,
            'customer_name' => 'Uji',
            'started_at' => now()->subHours(2),
            'duration_minutes' => 60,
            'price' => 6000,
        ]);

        app(SessionMonitor::class)->run();
        app(SessionMonitor::class)->run();

        $this->assertSame(1, AppNotification::where('unit_id', $unit->id)
            ->where('type', AppNotification::TYPE_WAKTU_HABIS)->count());
    }

    public function test_unit_under_maintenance_cannot_be_rented(): void
    {
        $this->actingAs($this->admin());

        $unit = Unit::where('name', 'PS4-05')->firstOrFail(); // maintenance dari seeder

        $this->post("/unit/{$unit->id}/sesi", ['customer_name' => 'Budi', 'duration_minutes' => 60])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('rental_sessions', ['customer_name' => 'Budi']);
    }

    public function test_session_changes_sync_daily_summary_to_google_sheets(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        config(['playzone.gsheet_webhook_url' => 'https://script.google.com/macros/s/test/exec']);

        $this->actingAs($this->admin());
        $unit = Unit::where('name', 'PS4-03')->firstOrFail();

        $this->post("/unit/{$unit->id}/sesi", ['customer_name' => 'Sari', 'duration_minutes' => 60])
            ->assertRedirect();

        $session = RentalSession::where('customer_name', 'Sari')->firstOrFail();

        $this->post("/sesi/{$session->id}/perpanjang", ['minutes' => 30])->assertRedirect();
        $this->post("/sesi/{$session->id}/selesai")->assertRedirect();

        Http::assertSentCount(3);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://script.google.com/macros/s/test/exec'
                && ($request['type'] ?? null) === 'daily_summary'
                && ($request['row']['tanggal'] ?? null) === now()->format('Y-m-d');
        });
    }

    public function test_riwayat_sync_sheets_sends_monthly_batch(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        config(['playzone.gsheet_webhook_url' => 'https://script.google.com/macros/s/test/exec']);

        $this->actingAs($this->admin());

        $this->get('/riwayat')->assertOk()->assertSee('Sinkronkan ke Sheets');

        $this->post('/riwayat/sync-sheets', ['bulan' => now()->format('Y-m')])
            ->assertRedirect()
            ->assertSessionHas('status');

        Http::assertSent(function ($request) {
            return ($request['type'] ?? null) === 'daily_summary_batch'
                && ($request['bulan'] ?? null) === now()->format('Y-m')
                && is_array($request['rows'] ?? null);
        });
    }
}
