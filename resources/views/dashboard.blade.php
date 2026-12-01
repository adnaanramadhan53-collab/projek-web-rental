{{--
    Dashboard — ringkasan unit, sesi yang perlu perhatian, jam hari ini, notifikasi terbaru.
    Dari DashboardController: $stats, $attention, $occupancy, $store, $recent
--}}
@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
@php
    $cards = [
        ['label' => 'Sedang bermain',   'value' => $stats['playing'].'/'.$stats['total'], 'hint' => 'unit aktif saat ini',        'icon' => 'gamepad-2',   'tone' => 'bg-primary/15 text-primary'],
        ['label' => 'Tersedia',         'value' => $stats['available'],                   'hint' => 'siap disewa',                'icon' => 'clock',       'tone' => 'bg-success/15 text-success'],
        ['label' => 'Perlu perhatian',  'value' => $stats['attention'],                   'hint' => 'sisa ≤ 5 menit / habis',     'icon' => 'alarm-clock', 'tone' => 'bg-warning/15 text-warning'],
        ['label' => 'Pendapatan Hari Ini', 'value' => $stats['revenue'], 'hint' => $stats['revenue_sessions'].' sesi hari ini · sudah lunas', 'icon' => 'wallet', 'tone' => 'bg-vip/15 text-vip'],
    ];
@endphp

<div class="mx-auto max-w-7xl">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-semibold tracking-tight text-balance">Halo, {{ auth()->user()->firstName() }}</h2>
            <p class="mt-1 text-sm text-muted-foreground leading-relaxed">
                Ringkasan unit, sesi yang perlu perhatian, dan notifikasi terbaru hari ini.
            </p>
        </div>
        <a href="{{ route('unit.index') }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90">
            Kelola Unit
            <x-icon name="arrow-right" />
        </a>
    </div>

    {{-- Kartu statistik --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as $card)
            <div class="rounded-xl border border-border bg-card p-4">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-muted-foreground">{{ $card['label'] }}</p>
                    <span class="flex size-8 items-center justify-center rounded-lg {{ $card['tone'] }}">
                        <x-icon :name="$card['icon']" />
                    </span>
                </div>
                <p class="mt-3 font-mono text-2xl font-semibold tabular-nums">{{ $card['value'] }}</p>
                <p class="mt-1 text-xs text-muted-foreground">{{ $card['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">

        {{-- Perlu Perhatian + okupansi --}}
        <section aria-labelledby="attention-title" class="rounded-xl border border-border bg-card p-5 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h3 id="attention-title" class="font-semibold">Perlu Perhatian</h3>
                <a href="{{ route('unit.index') }}" class="text-sm text-primary hover:underline">Buka Unit &amp; Sesi</a>
            </div>

            @if ($attention->isEmpty())
                <p class="mt-4 rounded-lg bg-muted px-4 py-6 text-center text-sm text-muted-foreground">
                    Tidak ada sesi yang hampir habis. Semua aman.
                </p>
            @else
                <ul class="mt-4 flex flex-col divide-y divide-border">
                    @foreach ($attention as $session)
                        @php $unit = $session->unit; @endphp
                        <li class="flex items-center gap-4 py-3">
                            <a href="{{ route('unit.index') }}#unit-{{ $unit->id }}"
                               @class([
                                   'flex size-10 items-center justify-center rounded-lg',
                                   'bg-vip/15 text-vip' => $unit->isVip(),
                                   'bg-secondary' => ! $unit->isVip(),
                               ])>
                                <x-icon :name="$unit->isVip() ? 'crown' : 'gamepad-2'" />
                            </a>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium">{{ $unit->name }}</p>
                                <p class="truncate text-xs text-muted-foreground">{{ $session->customer_name }}</p>
                            </div>
                            <x-session-timer :session="$session" />
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-6 grid gap-3 sm:grid-cols-3">
                @foreach ($occupancy as $group)
                    <div class="rounded-lg bg-muted p-3">
                        <div class="flex items-center justify-between text-xs">
                            <span @class(['font-medium', 'text-vip' => $group['type'] === 'vip'])>{{ $group['label'] }}</span>
                            <span class="text-muted-foreground tabular-nums">{{ $group['playing'] }}/{{ $group['total'] }}</span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-background">
                            <div @class(['h-full rounded-full', 'bg-vip' => $group['type'] === 'vip', 'bg-primary' => $group['type'] !== 'vip'])
                                 style="width: {{ $group['percent'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="flex flex-col gap-6">

            {{-- Jam Hari Ini --}}
            <section aria-labelledby="hours-title" class="rounded-xl border border-border bg-card p-5">
                <div class="flex items-center justify-between">
                    <h3 id="hours-title" class="font-semibold">Jam Hari Ini</h3>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('jam.index') }}" class="text-sm text-primary hover:underline">Atur</a>
                    @endif
                </div>
                <div class="mt-4">
                    <p @class(['text-sm font-semibold', 'text-success' => $store['open'], 'text-destructive' => ! $store['open']])>{{ $store['headline'] }}</p>
                    <p class="mt-1 font-mono text-3xl font-semibold tabular-nums">{{ $store['range'] }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">{{ $store['day'] }}</p>
                </div>
            </section>

            {{-- Notifikasi Terbaru --}}
            <section aria-labelledby="recent-title" class="rounded-xl border border-border bg-card p-5">
                <div class="flex items-center justify-between">
                    <h3 id="recent-title" class="font-semibold">Notifikasi Terbaru</h3>
                    <a href="{{ route('notifikasi.index') }}" class="text-sm text-primary hover:underline">Semua</a>
                </div>

                @if ($recent->isEmpty())
                    <p class="mt-4 text-sm text-muted-foreground">Belum ada notifikasi.</p>
                @else
                    <ul class="mt-4 flex flex-col gap-3">
                        @foreach ($recent as $n)
                            <li class="flex items-start gap-3">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg {{ $n->meta['tone'] }}">
                                    <x-icon :name="$n->meta['icon']" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">{{ $n->title }}</p>
                                    <p class="text-xs text-muted-foreground tabular-nums">{{ $n->time_label }}</p>
                                </div>
                                @unless ($n->is_read)
                                    <span aria-label="Belum dibaca" class="mt-1.5 size-2 rounded-full bg-primary"></span>
                                @endunless
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
