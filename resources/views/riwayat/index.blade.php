{{--
    Riwayat Pendapatan — total pendapatan per hari, dikelompokkan per bulan.
    Dari RiwayatController: $rows, $totalBulan, $totalSesi, $bulan, $bulanTersedia
--}}
@extends('layouts.app')

@section('title', 'Riwayat Pendapatan')
@section('breadcrumb', 'Riwayat Pendapatan')

@section('content')
<div class="mx-auto max-w-4xl">

    {{-- Header --}}
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <img src="{{ asset('favicon.png') }}" alt="Logo PiyusGame" class="size-12 rounded-xl object-contain border border-border bg-card p-1 shadow-sm">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight">Riwayat Pendapatan</h2>
                <p class="mt-1 text-sm text-muted-foreground">Total pendapatan harian — semua sesi yang sudah dibayar.</p>
            </div>
        </div>

        {{-- Filter bulan --}}
        <form method="GET" action="{{ route('riwayat.index') }}">
            <select name="bulan" onchange="this.form.submit()"
                    class="input h-10 pr-8 [color-scheme:dark]">
                @foreach ($bulanTersedia as $b)
                    @php
                        $label = \Carbon\Carbon::createFromFormat('Y-m', $b)->translatedFormat('F Y');
                    @endphp
                    <option value="{{ $b }}" @selected($b === $bulan)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Kartu ringkasan bulan --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-border bg-card p-5">
            <p class="text-sm text-muted-foreground">Total Pendapatan Bulan Ini</p>
            <p class="mt-2 font-mono text-3xl font-semibold tabular-nums text-vip">
                {{ \App\Support\Format::rupiah($totalBulan) }}
            </p>
        </div>
        <div class="rounded-xl border border-border bg-card p-5">
            <p class="text-sm text-muted-foreground">Total Sesi Bulan Ini</p>
            <p class="mt-2 font-mono text-3xl font-semibold tabular-nums">
                {{ $totalSesi }} <span class="text-base font-normal text-muted-foreground">sesi</span>
            </p>
        </div>
    </div>

    {{-- Tabel riwayat per hari --}}
    <div class="rounded-xl border border-border bg-card">
        @if ($rows->isEmpty())
            <p class="px-6 py-12 text-center text-sm text-muted-foreground">
                Belum ada data sesi pada bulan ini.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-border text-left text-xs text-muted-foreground">
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium text-center">Jumlah Sesi</th>
                            <th class="px-5 py-3 font-medium text-center">Selesai</th>
                            <th class="px-5 py-3 font-medium text-center">Masih Aktif</th>
                            <th class="px-5 py-3 font-medium text-right">Total Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($rows as $row)
                            @php
                                $tgl = \Carbon\Carbon::parse($row->tanggal);
                                $isToday = $tgl->isToday();
                            @endphp
                            <tr @class(['hover:bg-muted/50 transition-colors', 'bg-primary/5' => $isToday])>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium">
                                        {{ $tgl->translatedFormat('l, d F Y') }}
                                        @if ($isToday)
                                            <span class="ml-2 rounded-full bg-primary/15 px-2 py-0.5 text-xs font-medium text-primary">Hari ini</span>
                                        @endif
                                    </p>
                                </td>
                                <td class="px-5 py-3.5 text-center tabular-nums font-medium">
                                    {{ $row->jumlah_sesi }}
                                </td>
                                <td class="px-5 py-3.5 text-center tabular-nums text-success">
                                    {{ $row->selesai }}
                                </td>
                                <td class="px-5 py-3.5 text-center tabular-nums">
                                    @if ($row->aktif > 0)
                                        <span class="text-warning">{{ $row->aktif }}</span>
                                    @else
                                        <span class="text-muted-foreground">0</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono font-semibold tabular-nums">
                                    {{ \App\Support\Format::rupiah($row->total_pendapatan) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-border bg-muted/30">
                            <td class="px-5 py-3.5 font-semibold" colspan="4">Total Bulan Ini</td>
                            <td class="px-5 py-3.5 text-right font-mono font-bold tabular-nums text-vip">
                                {{ \App\Support\Format::rupiah($totalBulan) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection
