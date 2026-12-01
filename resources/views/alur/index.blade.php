{{--
    Alur Prototipe — ringkasan alur aplikasi (login -> dashboard -> unit -> notifikasi -> jadwal).

    CATATAN: halaman ini juga tidak ada di ZIP asli (hanya tertaut di sidebar),
    jadi isinya dibuat baru berdasarkan alur yang terlihat di keempat halaman lain.
--}}
@extends('layouts.app')

@section('title', 'Alur Prototipe')
@section('breadcrumb', 'Alur Prototipe')

@section('content')
@php
    $steps = [
        ['icon' => 'lock',             'title' => 'Login',           'text' => 'Admin atau kasir masuk lewat halaman login. Pelanggan tidak punya akses.', 'href' => null],
        ['icon' => 'layout-dashboard', 'title' => 'Dashboard',       'text' => 'Ringkasan unit aktif, sesi yang perlu perhatian, jam hari ini, dan notifikasi terbaru.', 'href' => route('dashboard')],
        ['icon' => 'gamepad-2',        'title' => 'Unit & Sesi',     'text' => 'Mulai sesi, perpanjang waktu, selesaikan & bayar, atau tandai unit maintenance.', 'href' => route('unit.index')],
        ['icon' => 'bell',             'title' => 'Notifikasi',      'text' => 'Peringatan 5 menit sebelum waktu habis dan saat waktu habis muncul otomatis.', 'href' => route('notifikasi.index')],
        ['icon' => 'clock',            'title' => 'Jam Operasional', 'text' => 'Atur jadwal buka/tutup dan libur. Status toko mengikuti jadwal ini.', 'href' => route('jam.index')],
    ];

    $rules = [
        ['Sisa ≤ 5 menit',          'Hampir Habis — tawarkan perpanjangan waktu'],
        ['Waktu habis',             'Waktu Habis — segera proses pembayaran'],
        ['Saat jam buka',           'Operasional — nyalakan dan cek seluruh unit'],
        ['30 menit sebelum tutup',  'Operasional — jangan terima sesi baru'],
        ['Saat jam tutup',          'Operasional — selesaikan & bayar sesi aktif'],
        ['Aksi admin/kasir',        'Info Sesi — sesi dimulai, diperpanjang, selesai, maintenance'],
    ];
@endphp

<div class="mx-auto max-w-4xl">
    <div class="mb-8 max-w-2xl">
        <h2 class="text-2xl font-semibold tracking-tight text-balance">Alur Prototipe</h2>
        <p class="mt-1 text-sm text-muted-foreground leading-relaxed">
            Dari login sampai notifikasi otomatis — begini PiyusGame Admin saling terhubung.
        </p>
    </div>

    <ol class="flex flex-col gap-3">
        @foreach ($steps as $i => $step)
            <li class="flex items-start gap-4 rounded-xl border border-border bg-card p-4">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/15 text-primary">
                    <x-icon :name="$step['icon']" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold"><span class="mr-1.5 font-mono text-muted-foreground tabular-nums">{{ $i + 1 }}.</span>{{ $step['title'] }}</p>
                    <p class="mt-1 text-sm text-muted-foreground leading-relaxed">{{ $step['text'] }}</p>
                </div>
                @if ($step['href'])
                    <a href="{{ $step['href'] }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline">
                        Buka <x-icon name="arrow-right" />
                    </a>
                @endif
            </li>
        @endforeach
    </ol>

    <section class="mt-8 rounded-xl border border-border bg-card p-5">
        <h3 class="font-semibold">Notifikasi otomatis</h3>
        <p class="mt-1 text-sm text-muted-foreground">Dibuat oleh <span class="font-mono">php artisan playzone:check</span> (dijadwalkan tiap menit).</p>

        <dl class="mt-4 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
            @foreach ($rules as [$when, $what])
                <div>
                    <dt class="font-medium">{{ $when }}</dt>
                    <dd class="text-muted-foreground">{{ $what }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
</div>
@endsection
