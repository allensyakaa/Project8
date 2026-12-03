<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(string $role): View
    {
        return view('auth.login', ['role' => $role]);
    }

    public function login(Request $request, string $role): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Login hanya berhasil kalau role akun cocok dengan halaman login yang dipakai (F-09)
        $attempt = Auth::attempt(
            [...$credentials, 'role' => $role],
            $request->boolean('remember')
        );

        if (! $attempt) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password salah, atau akun ini bukan akun '.User::ROLE_LABELS[$role].'.']);
        }

        $request->session()->regenerate();

        return redirect()->route(Auth::user()->dashboardRoute());
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    // Hanya pelanggan yang boleh daftar sendiri. Kasir, gudang, dan sopir dibuat oleh pemilik; pemilik lewat seeder.
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'telepon' => ['required', 'string', 'max:30'],
            'wilayah' => ['required', Rule::in(array_keys(Order::WILAYAH))],
            'alamat' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->role = User::ROLE_PELANGGAN;
            $user->save();

            $user->customer()->create([
                'nama' => $data['name'],
                'telepon' => $data['telepon'],
                'wilayah' => $data['wilayah'],
                'alamat' => $data['alamat'] ?? null,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRoute());
    }

    public function logout(Request $request): RedirectResponse
    {
        $role = $request->user()?->role ?? User::ROLE_PELANGGAN;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login', $role);
    }
}
