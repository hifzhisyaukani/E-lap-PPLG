<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $validateData = $request->validate([
            'email' => ['required'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi',
            'password.required' => 'Password wajib diisi',
        ]);

        if (Auth::attempt($validateData)) {
            $request->session()->regenerate();

            return match (Auth::user()->role) {
                'guru' => redirect()->route('dashboard')->with('success', 'Berhasil Login'),
                'sapras' => redirect()->route('laptop.index')->with('success', 'Berhasil Login'),
                default => tap(
                    redirect()->route('login')->with('error', 'Role akun tidak diizinkan.')
                        ->withInput(),
                    fn () => Auth::logout(),
                ),
            };
        }

        return redirect()->route('login')
            ->with('error', 'Email dan password salah. Coba lagi!')
            ->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();

        // Menghapus session login
        $request->session()->invalidate();

        // Membuat CSRF token baru
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Berhasil Logout!');
    }
}
