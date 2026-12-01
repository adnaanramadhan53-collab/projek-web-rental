{{--
    Unit & Sesi — kelola unit: mulai sesi (bayar di awal), perpanjang, selesai, maintenance.
    KONSEP: Pelanggan BAYAR DULU sebelum sesi dimulai. Tombol "Selesai" hanya menutup sesi.
--}}
@extends('layouts.app')

@section('title', 'Unit & Sesi')
@section('breadcrumb', 'Unit & Sesi')

@section('content')
<div class="mx-auto max-w-7xl">
    <div class="mb-8 max-w-2xl">
        <h2 class="text-2xl font-semibold tracking-tight text-balance">Unit &amp; Sesi</h2>
        <p class="mt-1 text-sm text-muted-foreground leading-relaxed">
            Pelanggan <strong>bayar dulu</strong> sebelum sesi dimulai. Perpanjang waktu juga bayar di tempat.
        </p>
    </div>

    <div class="flex flex-col gap-10">
        @foreach (\App\Models\Unit::TYPES as $type => $label)
            @php $units = $groups->get($type, collect()); @endphp

            <section aria-labelledby="group-{{ $type }}">
                <div class="mb-4 flex items-center justify-between">
                    <h3 id="group-{{ $type }}" @class(['font-semibold', 'text-vip' => $type === 'vip'])>{{ $label }}</h3>
                    <p class="text-sm text-muted-foreground tabular-nums">
                        {{ $units->filter(fn ($u) => $u->display_state === 'playing')->count() }}/{{ $units->count() }} dipakai
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($units as $unit)
                        @php
                            $state = $unit->display_state;
                            $session = $state === 'playing' ? $unit->activeSession : null;
                            $startBag = $errors->getBag('unit'.$unit->id);
                            $maintBag = $errors->getBag('maint'.$unit->id);
                        @endphp

                        <article id="unit-{{ $unit->id }}" class="unit-card scroll-mt-24 rounded-xl border border-border bg-card p-4">
                            <div class="flex items-center gap-3">
                                <span @class([
                                    'flex size-10 shrink-0 items-center justify-center rounded-lg',
                                    'bg-vip/15 text-vip' => $unit->isVip(),
                                    'bg-secondary' => ! $unit->isVip(),
                                ])>
                                    <x-icon :name="$unit->isVip() ? 'crown' : 'gamepad-2'" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium">{{ $unit->name }}</p>
                                    <p class="text-xs text-muted-foreground tabular-nums">{{ \App\Support\Format::rupiah($unit->rate_per_hour) }}/jam</p>
                                </div>

                                @if ($session)
                                    <x-session-timer :session="$session" />
                                @elseif ($state === 'maintenance')
                                    <span class="rounded-full bg-warning/15 px-2.5 py-1 text-xs font-medium text-warning">Maintenance</span>
                                @else
                                    <span class="rounded-full bg-success/15 px-2.5 py-1 text-xs font-medium text-success">Tersedia</span>
                                @endif
                            </div>

                            {{-- ===== Sedang bermain ===== --}}
                            @if ($session)
                                <div class="mt-4 rounded-lg bg-muted p-3 text-sm">
                                    <p class="font-medium">{{ $session->customer_name }}</p>
                                    <p class="mt-0.5 text-xs text-muted-foreground tabular-nums">
                                        Mulai {{ $session->started_at->format('H:i') }}
                                        · {{ \App\Support\Format::duration($session->duration_minutes) }}
                                        · {{ \App\Support\Format::rupiah($session->price) }}
                                    </p>
                                    <p class="mt-1 text-xs font-medium text-success">✅ Lunas</p>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    @foreach ([30, 60] as $minutes)
                                        <form method="POST" action="{{ route('sesi.extend', $session) }}">
                                            @csrf
                                            <input type="hidden" name="minutes" value="{{ $minutes }}">
                                            <button type="submit" class="btn btn-outline">
                                                <x-icon name="plus" />
                                                {{ $minutes }} menit
                                            </button>
                                        </form>
                                    @endforeach

                                    <form method="POST" action="{{ route('sesi.finish', $session) }}" class="ml-auto">
                                        @csrf
                                        <button type="submit" class="btn btn-outline">
                                            <x-icon name="circle-check" />
                                            Selesai
                                        </button>
                                    </form>
                                </div>

                            {{-- ===== Maintenance ===== --}}
                            @elseif ($state === 'maintenance')
                                <p class="mt-4 text-sm text-muted-foreground leading-relaxed">
                                    {{ $unit->maintenance_note ?: 'Unit sedang dalam perbaikan.' }}
                                </p>
                                <form method="POST" action="{{ route('unit.maintenance', $unit) }}" class="mt-3">
                                    @csrf
                                    <button type="submit" class="btn btn-outline">
                                        <x-icon name="wrench" />
                                        Selesai maintenance
                                    </button>
                                </form>

                            {{-- ===== Tersedia ===== --}}
                            @else
                                <details class="mt-4" @if ($startBag->any()) open @endif>
                                    <summary class="btn btn-primary w-full cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                                        <x-icon name="play" />
                                        Mulai sesi
                                    </summary>

                                    <form method="POST" action="{{ route('sesi.store', $unit) }}" class="mt-3 flex flex-col gap-3">
                                        @csrf
                                        <div class="flex flex-col gap-1.5">
                                            <label for="customer-{{ $unit->id }}" class="text-xs font-medium">Nama penyewa</label>
                                            <input id="customer-{{ $unit->id }}" name="customer_name" type="text" maxlength="60"
                                                   value="{{ $startBag->any() ? old('customer_name') : '' }}"
                                                   aria-invalid="{{ $startBag->has('customer_name') ? 'true' : 'false' }}"
                                                   class="input h-10" placeholder="mis. Dimas">
                                            @if ($startBag->has('customer_name'))
                                                <p class="text-xs text-destructive">{{ $startBag->first('customer_name') }}</p>
                                            @endif
                                        </div>

                                        <div class="flex flex-col gap-1.5">
                                            <label for="duration-{{ $unit->id }}" class="text-xs font-medium">Durasi</label>
                                            <select id="duration-{{ $unit->id }}" name="duration_minutes" class="input h-10 [color-scheme:dark]">
                                                @foreach ($durations as $minutes)
                                                    <option value="{{ $minutes }}" @selected((int) ($startBag->any() ? old('duration_minutes') : 60) === $minutes)>
                                                        {{ \App\Support\Format::duration($minutes) }} — {{ \App\Support\Format::rupiah(round($unit->rate_per_hour * $minutes / 60)) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @if ($startBag->has('duration_minutes'))
                                                <p class="text-xs text-destructive">{{ $startBag->first('duration_minutes') }}</p>
                                            @endif
                                        </div>

                                    {{-- Harga tampil sebelum submit agar kasir bisa konfirmasi bayar --}}
                                    <div class="rounded-lg bg-muted p-3 text-sm">
                                        <p class="text-xs text-muted-foreground mb-1">Tagihan yang harus dibayar:</p>
                                        <div class="flex flex-col gap-0.5" id="price-preview-{{ $unit->id }}">
                                            @foreach ($durations as $minutes)
                                                <p class="tabular-nums font-medium {{ $minutes === 60 ? '' : 'hidden' }}" data-minutes="{{ $minutes }}">
                                                    {{ \App\Support\Format::rupiah(round($unit->rate_per_hour * $minutes / 60)) }}
                                                    <span class="text-xs font-normal text-muted-foreground">({{ \App\Support\Format::duration($minutes) }})</span>
                                                </p>
                                            @endforeach
                                        </div>
                                    </div>

                                        <button type="submit" class="btn btn-primary">
                                            <x-icon name="banknote" />
                                            Bayar &amp; Mulai Sesi
                                        </button>
                                    </form>
                                </details>

                                <details class="mt-2" @if ($maintBag->any()) open @endif>
                                    <summary class="btn btn-ghost w-full cursor-pointer list-none text-muted-foreground [&::-webkit-details-marker]:hidden">
                                        <x-icon name="wrench" />
                                        Tandai maintenance
                                    </summary>

                                    <form method="POST" action="{{ route('unit.maintenance', $unit) }}" class="mt-3 flex flex-col gap-3">
                                        @csrf
                                        <div class="flex flex-col gap-1.5">
                                            <label for="note-{{ $unit->id }}" class="text-xs font-medium">Catatan (opsional)</label>
                                            <input id="note-{{ $unit->id }}" name="maintenance_note" type="text" maxlength="120"
                                                   value="{{ $maintBag->any() ? old('maintenance_note') : '' }}"
                                                   aria-invalid="{{ $maintBag->has('maintenance_note') ? 'true' : 'false' }}"
                                                   class="input h-10" placeholder="mis. Stik kanan bermasalah">
                                            @if ($maintBag->has('maintenance_note'))
                                                <p class="text-xs text-destructive">{{ $maintBag->first('maintenance_note') }}</p>
                                            @endif
                                        </div>
                                        <button type="submit" class="btn btn-danger">Tandai maintenance</button>
                                    </form>
                                </details>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
// Update preview harga saat pilih durasi berbeda
document.querySelectorAll('select[name="duration_minutes"]').forEach(function(select) {
    var unitId = select.id.replace('duration-', '');
    select.addEventListener('change', function() {
        var chosen = this.value;
        var preview = document.getElementById('price-preview-' + unitId);
        if (!preview) return;
        preview.querySelectorAll('[data-minutes]').forEach(function(p) {
            if (p.dataset.minutes === chosen) {
                p.classList.remove('hidden');
            } else {
                p.classList.add('hidden');
            }
        });
    });
});
</script>
@endpush
