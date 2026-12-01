{{--
    Jam Operasional (Jadwal) — atur jam buka/tutup per hari + libur.
    Dari OperatingHourController: $hours (7 baris), $store
--}}
@extends('layouts.app')

@section('title', 'Jam Operasional')
@section('breadcrumb', 'Jam Operasional')

@section('content')
@php
    $submitted = old() !== [];   // true setelah validasi gagal
    $steps = [
        ['title' => '30 menit sebelum tutup', 'text' => 'Kasir menerima notifikasi agar tidak menerima sesi baru yang melewati jam tutup.'],
        ['title' => 'Saat jam tutup',         'text' => 'Semua sesi aktif ditandai untuk diselesaikan dan dibayar.'],
        ['title' => 'Saat jam buka',          'text' => 'Pengingat untuk menyalakan dan mengecek seluruh unit.'],
    ];
@endphp

<div class="mx-auto max-w-5xl">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-semibold tracking-tight text-balance">Jam Operasional</h2>
            <p class="mt-1 text-sm text-muted-foreground leading-relaxed">
                Atur jam buka dan tutup setiap hari. Status toko dan notifikasi operasional mengikuti jadwal ini.
            </p>
        </div>
        <x-store-pill :store="$store" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">

        <form method="POST" action="{{ route('jam.update') }}"
              class="rounded-xl border border-border bg-card lg:col-span-2"
              data-schedule-form data-has-errors="{{ $errors->any() ? '1' : '0' }}">
            @csrf
            @method('PUT')

            <div class="hidden grid-cols-[1fr_1fr_1fr_auto] gap-4 border-b border-border px-5 py-3 text-xs font-medium text-muted-foreground sm:grid">
                <span>Hari</span>
                <span>Buka</span>
                <span>Tutup</span>
                <span class="w-16 text-right">Libur</span>
            </div>

            <ul>
                @foreach ($hours as $hour)
                    @php
                        $d = $hour->day_of_week;
                        $closed = $submitted ? (bool) old("days.{$d}.is_closed") : $hour->is_closed;
                        $rowErrors = collect([$errors->first("days.{$d}.open_time"), $errors->first("days.{$d}.close_time")])->filter();
                    @endphp
                    <li class="border-b border-border px-5 py-3 last:border-b-0" data-day-row>
                        <div class="grid grid-cols-2 items-center gap-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:gap-4">
                            <span class="text-sm font-medium">{{ $hour->day_name }}</span>

                            <label class="flex items-center justify-end gap-2 text-xs text-muted-foreground sm:order-last sm:w-16">
                                <span class="sm:sr-only">Libur</span>
                                <input type="checkbox" name="days[{{ $d }}][is_closed]" value="1"
                                       aria-label="{{ $hour->day_name }} libur"
                                       class="size-4 accent-[var(--destructive)]"
                                       data-closed @checked($closed)>
                            </label>

                            <input type="time" name="days[{{ $d }}][open_time]"
                                   value="{{ old("days.{$d}.open_time", $hour->open_hm) }}"
                                   aria-label="Jam buka {{ $hour->day_name }}"
                                   aria-invalid="{{ $errors->has("days.{$d}.open_time") ? 'true' : 'false' }}"
                                   class="h-10 rounded-lg border border-input bg-background px-3 font-mono text-sm tabular-nums [color-scheme:dark] disabled:opacity-60 aria-invalid:border-destructive"
                                   data-open @disabled($closed)>

                            <input type="time" name="days[{{ $d }}][close_time]"
                                   value="{{ old("days.{$d}.close_time", $hour->close_hm) }}"
                                   aria-label="Jam tutup {{ $hour->day_name }}"
                                   aria-invalid="{{ $errors->has("days.{$d}.close_time") ? 'true' : 'false' }}"
                                   class="h-10 rounded-lg border border-input bg-background px-3 font-mono text-sm tabular-nums [color-scheme:dark] disabled:opacity-60 aria-invalid:border-destructive"
                                   data-close @disabled($closed)>
                        </div>

                        @foreach ($rowErrors as $message)
                            <p class="mt-2 text-xs text-destructive">{{ $message }}</p>
                        @endforeach
                    </li>
                @endforeach
            </ul>

            <div class="flex items-center justify-end gap-2 border-t border-border px-5 py-4">
                <button type="button" class="btn btn-ghost" data-cancel disabled>Batalkan</button>
                <button type="submit" class="btn btn-primary" data-save disabled>
                    <x-icon name="save" />
                    Simpan Jadwal
                </button>
            </div>
        </form>

        <aside class="rounded-xl border border-border bg-card p-5">
            <h3 class="font-semibold">Notifikasi Operasional</h3>
            <p class="mt-1 text-sm text-muted-foreground">Pengingat otomatis yang dikirim ke admin &amp; kasir.</p>

            <ol class="mt-5 flex flex-col gap-4">
                @foreach ($steps as $i => $step)
                    <li class="flex gap-3">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-success/15 text-xs font-semibold text-success">{{ $i + 1 }}</span>
                        <div>
                            <p class="text-sm font-medium">{{ $step['title'] }}</p>
                            <p class="text-sm text-muted-foreground leading-relaxed">{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>
</div>
@endsection
