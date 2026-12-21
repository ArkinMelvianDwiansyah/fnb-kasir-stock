<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        // Jika sudah login, lempar ke dashboard
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            
            // Cek apakah akun aktif
            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->with('error', 'Akun Anda telah dinonaktifkan. Silakan hubungi Owner.');
            }

            $request->session()->regenerate();

            \App\Services\ActivityLogger::log('auth.login', "Login ke sistem ({$user->email})", $user, null, null, $user->id);

            // Cek role user, jika Kasir, lempar ke POS, selain itu ke Dashboard
            if ($user->hasRole('Kasir')) {
                return redirect()->intended('/pos')->with('success', 'Berhasil masuk. Selamat bertugas!');
            }
            
            return redirect()->intended('/dashboard')->with('success', 'Login berhasil. Selamat datang!');
        }

        return back()->withErrors([
            'email' => 'Kombinasi email dan password salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            \App\Services\ActivityLogger::log('auth.logout', "Logout dari sistem ({$user->email})", $user, null, null, $user->id);
        }
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function showForceChangePasswordForm()
    {
        // Hanya yang wajib ganti password yang bisa ke sini
        if (!auth()->user()->must_change_password) {
            return redirect()->route('dashboard');
        }
        return view('auth.change-password');
    }

    public function forceChangePassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = auth()->user();
        $user->password = \Illuminate\Support\Facades\Hash::make($request->password);
        $user->must_change_password = false;
        $user->save();

        return redirect()->route($user->hasRole('Kasir') ? 'pos.index' : 'dashboard')->with('success', 'Password berhasil diubah.');
    }
}
