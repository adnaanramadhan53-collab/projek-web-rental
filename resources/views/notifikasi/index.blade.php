{{--
    Pusat Notifikasi — filter lewat query string (?filter=unread|hampir_habis|...).
    Dari NotificationController: $notifications, $filter, $unreadCount
--}}
@extends('layouts.app')

@section('title', 'Notifikasi')
@section('breadcrumb', 'Notifikasi')

@section('content')
@php
    $tabs = [
        'all' => 'Semua',
        'unread' => 'Belum dibaca',
        'hampir_habis' => 'Hampir Habis',
        'waktu_habis' => 'Waktu Habis',
        'info_sesi' => 'Info Sesi',
        'operasional' => 'Operasional',
    ];
@endphp

<div class="mx-auto max-w-4xl">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-semibold tracking-tight text-balance">Pusat Notifikasi</h2>
            <p class="mt-1 text-sm text-muted-foreground leading-relaxed">
                Peringatan sesi hampir habis, waktu habis, aktivitas sesi, dan perubahan jam operasional.
            </p>
        </div>

        <form method="POST" action="{{ route('notifikasi.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-outline" @disabled($unreadCount === 0)>
                <x-icon name="check-check" />
                Tandai semua dibaca
            </button>
        </form>
    </div>

    {{-- Filter --}}
    <div role="tablist" aria-label="Filter notifikasi" class="mb-4 flex gap-2 overflow-x-auto pb-1">
        @foreach ($tabs as $key => $label)
            <a href="{{ $key === 'all' ? route('notifikasi.index') : route('notifikasi.index', ['filter' => $key]) }}"
               role="tab"
               aria-selected="{{ $filter === $key ? 'true' : 'false' }}"
               @class([
                   'shrink-0 rounded-full border px-3 py-1.5 text-sm transition-colors',
                   'border-primary bg-primary/15 text-foreground' => $filter === $key,
                   'border-border text-muted-foreground hover:text-foreground' => $filter !== $key,
               ])>
                {{ $label }}
                @if ($key === 'unread')
                    <span class="ml-1.5 text-xs tabular-nums">({{ $unreadCount }})</span>
                @endif
            </a>
        @endforeach
    </div>

    @if ($notifications->isEmpty())
        <div class="rounded-xl border border-border bg-card px-6 py-12 text-center">
            <span class="mx-auto flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                <x-icon name="bell" class="size-5" />
            </span>
            <p class="mt-3 text-sm font-medium">Tidak ada notifikasi</p>
            <p class="mt-1 text-sm text-muted-foreground">Belum ada notifikasi untuk filter ini.</p>
        </div>
    @else
        <ul class="flex flex-col overflow-hidden rounded-xl border border-border bg-card">
            @foreach ($notifications as $n)
                <li @class([
                    'flex items-start gap-4 border-b border-border p-4 last:border-b-0',
                    'bg-primary/5' => ! $n->is_read,
                ])>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $n->meta['tone'] }}">
                        <x-icon :name="$n->meta['icon']" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <p @class(['text-sm', 'font-semibold' => ! $n->is_read, 'font-medium' => $n->is_read])>{{ $n->title }}</p>
                            <span class="rounded bg-muted px-1.5 py-0.5 text-[11px] text-muted-foreground">{{ $n->meta['label'] }}</span>
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground leading-relaxed">{{ $n->message }}</p>

                        <div class="mt-2 flex items-center gap-4 text-xs">
                            <span class="text-muted-foreground tabular-nums">{{ $n->time_label }}</span>

                            @if ($n->unit_id)
                                <a href="{{ route('unit.index') }}#unit-{{ $n->unit_id }}" class="font-medium text-primary hover:underline">Buka unit</a>
                            @endif

                            @unless ($n->is_read)
                                <form method="POST" action="{{ route('notifikasi.read', $n) }}">
                                    @csrf
                                    <button type="submit" class="font-medium text-muted-foreground hover:text-foreground">Tandai dibaca</button>
                                </form>
                            @endunless
                        </div>
                    </div>

                    @unless ($n->is_read)
                        <span aria-label="Belum dibaca" class="mt-2 size-2 shrink-0 rounded-full bg-primary"></span>
                    @endunless
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
