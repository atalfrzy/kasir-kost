<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    // Halaman pengaturan akun admin (ganti email & password).
    public function index(Request $request)
    {
        return view('admin.settings.index', ['user' => $request->user()]);
    }

    public function updateEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->user()->id)],
            'current_password' => ['required', 'current_password'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai oleh akun lain.',
            'current_password.required' => 'Password sekarang wajib diisi.',
            'current_password.current_password' => 'Password sekarang tidak sesuai.',
        ], ['email' => 'email baru']);

        $request->user()->update(['email' => $request->input('email')]);

        return redirect()->route('admin.settings.index')->with('success', 'Email berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password sekarang wajib diisi.',
            'current_password.current_password' => 'Password sekarang tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
        ]);

        $request->user()->update(['password' => $request->input('password')]);

        return redirect()->route('admin.settings.index')->with('success', 'Password berhasil diperbarui.');
    }
}
