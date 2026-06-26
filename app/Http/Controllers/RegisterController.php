<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function showRegisterForm()
    {
        $roles = Role::all();
        return view('auth.register', compact('roles'));
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'exists:roles,id'],
            'jabatan' => ['required', 'string', 'max:255'],
            'divisi' => ['required', 'string', 'max:255'],
            'atasan_id' => ['nullable', 'exists:users,id'],
        ]);

        // Set default status_akun ke 'aktif'
        $validated['status_akun'] = 'aktif';
        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        // Login otomatis setelah registrasi
        auth()->login($user);

        return redirect('/admin')->with('success', 'Registrasi berhasil! Selamat datang.');
    }
}
