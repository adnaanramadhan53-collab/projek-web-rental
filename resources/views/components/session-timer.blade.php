{{--
    Badge hitung mundur sesi. Teks awal dihitung server, lalu diperbarui tiap
    detik oleh resources/js/app.js (atribut data-countdown = timestamp berakhir).
    Warna mengikuti data-state (running | warning | expired) lewat .timer di app.css.
--}}
@props(['session'])
@php
    $remaining = $session->remaining_seconds;
    $text = $remaining <= 0
        ? 'HABIS'
        : ($remaining >= 3600 ? gmdate('G:i:s', $remaining) : gmdate('i:s', $remaining));
@endphp
<span {{ $attributes->merge(['class' => 'timer rounded-full px-2.5 py-1 font-mono text-sm font-semibold tabular-nums']) }}
      data-state="{{ $session->state }}"
      data-countdown="{{ $session->ends_at->getTimestamp() }}">{{ $text }}</span>
