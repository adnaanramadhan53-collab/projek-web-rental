{{--
    Halaman Login — PlayZone Admin (khusus admin & kasir).
    Dikirim dari AuthController@showLogin: $store (status toko), $week (jadwal 7 hari).
--}}
@php
    $role = old('role', 'admin');
    $roles = [
        'admin' => ['label' => 'Admin', 'icon' => 'shield-check'],
        'kasir' => ['label' => 'Kasir', 'icon' => 'wallet'],
    ];
    $features = [
        ['icon' => 'gamepad-2', 'title' => 'PS4 & PS5',           'text' => 'Pantau 10 unit reguler secara real-time.'],
        ['icon' => 'crown',     'title' => 'Ruang VIP PS5',       'text' => '3 ruang privat dengan tarif khusus.'],
        ['icon' => 'bell',      'title' => 'Notifikasi Otomatis', 'text' => 'Peringatan 5 menit sebelum waktu habis.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body>
<main class="grid min-h-svh lg:grid-cols-2">

    {{-- ============ Panel kiri: branding & jam operasional ============ --}}
    <aside class="relative hidden flex-col justify-between overflow-hidden border-r border-border bg-sidebar p-10 lg:flex">
        <div aria-hidden="true" class="pointer-events-none absolute -top-32 -right-32 size-96 rounded-full bg-primary/20 blur-3xl"></div>

        <div class="relative flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('favicon.png') }}" alt="PiyusGame" class="size-9 rounded-lg object-contain">
                <div class="leading-tight">
                    <p class="text-sm font-semibold tracking-tight">PiyusGame</p>
                    <p class="text-xs text-muted-foreground">Rental PS Admin</p>
                </div>
            </div>

            <x-store-pill :store="$store" />
        </div>

        <div class="relative">
            <h2 class="max-w-md text-4xl font-semibold tracking-tight text-balance">
                Kelola rental, sesi, dan notifikasi dalam satu layar.
            </h2>

            <ul class="mt-8 flex flex-col gap-4">
                @foreach ($features as $feature)
                    <li class="flex items-start gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/15 text-primary">
                            <x-icon :name="$feature['icon']" class="size-4" />
                        </span>
                        <div>
                            <p class="text-sm font-medium">{{ $feature['title'] }}</p>
                            <p class="text-sm text-muted-foreground">{{ $feature['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="relative rounded-xl border border-border bg-card/60 p-4">
            <div class="mb-3 flex items-center gap-2 text-sm font-medium">
                <x-icon name="clock" class="size-4 text-primary" />
                Jam Operasional
            </div>
            <dl class="grid grid-cols-2 gap-x-6 gap-y-1.5 text-sm">
                @foreach ($week as $hour)
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted-foreground">{{ $hour->day_name }}</dt>
                        <dd class="font-mono tabular-nums">{{ $hour->range_label }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </aside>

    {{-- ============ Panel kanan: form login ============ --}}
    <div class="flex items-center justify-center px-6 py-12">
        <div class="w-full max-w-sm">
            <div class="mb-8">
                <p class="text-sm font-medium text-primary">Panel Internal</p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight text-balance">Masuk ke PiyusGame</h1>
                <p class="mt-2 text-sm text-muted-foreground leading-relaxed">
                    Halaman ini khusus untuk admin dan kasir. Pelanggan tidak memiliki akses.
                </p>
            </div>

            {{-- Pilihan peran --}}
            <div role="radiogroup" aria-label="Pilih peran" class="mb-6 grid grid-cols-2 gap-2 rounded-xl bg-muted p-1">
                @foreach ($roles as $key => $meta)
                    <button type="button" role="radio"
                            aria-checked="{{ $role === $key ? 'true' : 'false' }}"
                            data-role-tab="{{ $key }}"
                            data-role-label="Masuk sebagai {{ $meta['label'] }}"
                            @class([
                                'flex items-center justify-center gap-2 rounded-lg py-2 text-sm font-medium transition-colors',
                                'bg-card text-foreground shadow-sm' => $role === $key,
                                'text-muted-foreground hover:text-foreground' => $role !== $key,
                            ])>
                        <x-icon :name="$meta['icon']" class="size-4" />
                        {{ $meta['label'] }}
                    </button>
                @endforeach
            </div>

            <form method="POST" action="{{ route('login.attempt') }}" class="flex flex-col gap-4" novalidate>
                @csrf
                <input type="hidden" name="role" value="{{ $role }}" data-role-input>

                <div class="flex flex-col gap-1.5">
                    <label for="username" class="text-sm font-medium">Username</label>
                    <div class="relative">
                        <x-icon name="user" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <input id="username" name="username" type="text" autocomplete="username"
                               value="{{ old('username', config('playzone.show_demo_account') ? 'admin' : '') }}"
                               aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
                               class="input pl-9">
                    </div>
                    @error('username')
                        <p class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password" class="text-sm font-medium">Password</label>
                    <div class="relative">
                        <x-icon name="lock" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <input id="password" name="password" type="password" autocomplete="current-password"
                               aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                               class="input pr-10 pl-9">
                        <button type="button" data-toggle-password aria-label="Tampilkan password"
                                class="absolute top-1/2 right-2 -translate-y-1/2 rounded-md p-1.5 text-muted-foreground hover:text-foreground">
                            <x-icon name="eye" data-eye />
                            <x-icon name="eye-off" class="hidden size-4" data-eye-off />
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary btn-lg mt-2">
                    <span data-submit-label>Masuk sebagai {{ $roles[$role]['label'] ?? 'Admin' }}</span>
                </button>
            </form>

            @if (config('playzone.show_demo_account'))
                <div class="mt-6 rounded-lg border border-dashed border-border p-3 text-xs text-muted-foreground">
                    <span class="font-medium text-foreground">Akun demo prototipe:</span>
                    <span class="font-mono">admin / admin123</span>
                </div>
            @endif
        </div>
    </div>
</main>
</body>
</html>
