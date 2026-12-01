<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\StoreStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(StoreStatus $store): View
    {
        return view('auth.login', [
            'store' => $store->today(),
            'week' => $store->week(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'role' => ['required', 'in:'.User::ROLE_ADMIN.','.User::ROLE_KASIR],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'role.required' => 'Pilih peran terlebih dahulu.',
            'role.in' => 'Peran tidak valid.',
        ]);

        $user = User::where('username', $data['username'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Username atau password salah.',
            ]);
        }

        // Tab "Admin" / "Kasir" harus cocok dengan peran akun.
        if ($user->role !== $data['role']) {
            throw ValidationException::withMessages([
                'username' => 'Akun ini tidak terdaftar sebagai '.$data['role'].'.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
