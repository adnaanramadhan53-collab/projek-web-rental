{{--
    Layout panel internal: sidebar (desktop) + header (jam, status toko, notifikasi).
    Data $unreadCount & $store disuplai oleh View Composer di AppServiceProvider.

    Section yang dipakai halaman anak: title, breadcrumb, content
--}}
@php
    $user = auth()->user();

    $nav = [
        ['route' => 'dashboard',         'match' => 'dashboard',         'label' => 'Dashboard',            'icon' => 'layout-dashboard'],
        ['route' => 'unit.index',        'match' => 'unit.*',            'label' => 'Unit & Sesi',          'icon' => 'gamepad-2'],
        ['route' => 'notifikasi.index',  'match' => 'notifikasi.*',      'label' => 'Notifikasi',           'icon' => 'bell', 'badge' => true],
    ];

    if ($user && $user->isAdmin()) {
        $nav[] = ['route' => 'riwayat.index',     'match' => 'riwayat.*',         'label' => 'Riwayat Pendapatan',   'image' => 'save-money.png', 'icon' => 'chart-bar'];
        $nav[] = ['route' => 'jam.index',         'match' => 'jam.*',             'label' => 'Jam Operasional',      'icon' => 'clock'];
        $nav[] = ['route' => 'alur',              'match' => 'alur',              'label' => 'Alur Prototipe',       'icon' => 'workflow'];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body>
<div class="flex min-h-svh">

    {{-- ============ Sidebar (desktop) ============ --}}
    <aside class="sticky top-0 hidden h-svh w-64 shrink-0 flex-col border-r border-sidebar-border bg-sidebar p-4 md:flex">
        <div class="px-2 py-2">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('favicon.png') }}" alt="PiyusGame" class="size-9 rounded-lg object-contain">
                <div class="leading-tight">
                    <p class="text-sm font-semibold tracking-tight">PiyusGame</p>
                    <p class="text-xs text-muted-foreground">Rental PS Admin</p>
                </div>
            </div>
        </div>

        <nav aria-label="Navigasi utama" class="mt-8 flex flex-col gap-1">
            @foreach ($nav as $item)
                @php $active = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}"
                   @if ($active) aria-current="page" @endif
                   @class([
                       'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors',
                       'bg-sidebar-accent font-medium text-sidebar-accent-foreground' => $active,
                       'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-foreground' => ! $active,
                   ])>
                    @if (! empty($item['image']))
                        <img src="{{ asset($item['image']) }}" alt="" class="size-5 shrink-0 object-contain">
                    @else
                        <x-icon :name="$item['icon']" class="size-4" />
                    @endif
                    <span class="flex-1">{{ $item['label'] }}</span>
                    @if (! empty($item['badge']) && $unreadCount > 0)
                        <span class="rounded-full bg-destructive px-1.5 py-0.5 text-[10px] leading-none font-semibold text-white tabular-nums">{{ $unreadCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="mt-auto rounded-xl border border-sidebar-border bg-card p-3">
            <div class="flex items-center gap-3">
                <span class="flex size-9 items-center justify-center rounded-full bg-primary/15 text-sm font-semibold text-primary">{{ $user->initials() }}</span>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-medium">{{ $user->name }}</p>
                    <p class="text-xs text-muted-foreground capitalize">{{ $user->role }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" aria-label="Keluar" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground">
                        <x-icon name="log-out" class="size-4" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">

        {{-- ============ Header ============ --}}
        <header class="sticky top-0 z-30 border-b border-border bg-background/85 backdrop-blur">
            <div class="flex h-16 items-center gap-4 px-4 md:px-8">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm text-muted-foreground">
                        PiyusGame <span aria-hidden="true">/</span>
                        <span class="font-medium text-foreground">@yield('breadcrumb')</span>
                    </p>
                </div>

                <x-store-pill :store="$store" :responsive="true" />

                <div class="hidden text-right leading-tight sm:block">
                    <p class="font-mono text-sm font-medium tabular-nums" data-clock data-tz="{{ config('app.timezone') }}">{{ now()->format('H.i.s') }}</p>
                    <p class="text-xs text-muted-foreground">{{ now()->translatedFormat('l, j M') }}</p>
                </div>

                <a href="{{ route('notifikasi.index') }}"
                   aria-label="Notifikasi, {{ $unreadCount }} belum dibaca"
                   class="relative rounded-lg border border-border bg-card p-2 text-muted-foreground hover:text-foreground">
                    <x-icon name="bell" class="size-5" />
                    @if ($unreadCount > 0)
                        <span class="absolute -top-1.5 -right-1.5 flex min-w-5 items-center justify-center rounded-full bg-destructive px-1 text-[10px] leading-5 font-semibold text-white tabular-nums">{{ $unreadCount }}</span>
                    @endif
                </a>

                <form method="POST" action="{{ route('logout') }}" class="md:hidden">
                    @csrf
                    <button type="submit" aria-label="Keluar" class="rounded-lg border border-border bg-card p-2 text-muted-foreground hover:text-foreground">
                        <x-icon name="log-out" class="size-5" />
                    </button>
                </form>
            </div>

            {{-- Navigasi seluler --}}
            <nav aria-label="Navigasi seluler" class="flex gap-1 overflow-x-auto px-4 pb-3 md:hidden">
                @foreach ($nav as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <a href="{{ route($item['route']) }}"
                       @if ($active) aria-current="page" @endif
                       @class([
                           'flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs',
                           'border-primary bg-primary/15 text-foreground' => $active,
                           'border-border text-muted-foreground' => ! $active,
                       ])>
                        <x-icon :name="$item['icon']" class="size-3.5" />
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </header>

        <main class="flex-1 px-4 py-6 md:px-8 md:py-8">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
</body>
@stack('scripts')
</html>
