<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Pemilik membuat akun kasir, petugas gudang, dan sopir (F-09).
 */
class StafController extends Controller
{
    public function index()
    {
        return view('owner.staf.index', [
            'staf' => User::whereIn('role', User::ROLE_STAF)->orderBy('role')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(User::ROLE_STAF)],
            'password' => ['required', Password::min(8)],
        ]);

        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->role = $data['role'];
        $user->save();

        return back()->with('success', 'Akun '.$user->roleLabel().' dibuat.');
    }

    public function password(Request $request, User $user)
    {
        abort_unless(in_array($user->role, User::ROLE_STAF, true), 404);
        $data = $request->validate(['password' => ['required', Password::min(8)]]);

        $user->password = $data['password'];
        $user->save();

        return back()->with('success', 'Password '.$user->name.' diganti.');
    }

    public function destroy(User $user)
    {
        abort_unless(in_array($user->role, User::ROLE_STAF, true), 404);
        $user->delete();

        return back()->with('success', 'Akun dihapus.');
    }
}
