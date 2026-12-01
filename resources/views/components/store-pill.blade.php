{{--
    Pill status toko: BUKA · Buka hingga 23:00  /  TUTUP · Libur hari ini
    Props: $store (hasil StoreStatus::today()), $responsive (sembunyikan di bawah lg)
--}}
@props(['store', 'responsive' => false])
<span {{ $attributes->class([
    'items-center gap-2 rounded-full border px-3 py-1 text-xs font-medium',
    'hidden lg:inline-flex' => $responsive,
    'inline-flex' => ! $responsive,
    'border-success/30 bg-success/10 text-success' => $store['open'],
    'border-destructive/30 bg-destructive/10 text-destructive' => ! $store['open'],
]) }}>
    <span aria-hidden="true" @class(['size-1.5 rounded-full', 'bg-success' => $store['open'], 'bg-destructive' => ! $store['open']])></span>
    {{ $store['label'] }}
    <span class="font-normal opacity-80">· {{ $store['detail'] }}</span>
</span>
