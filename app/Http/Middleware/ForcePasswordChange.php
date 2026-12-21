<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Jika user tidak login, biarkan lewat (akan ditangani middleware auth)
        if (!auth()->check()) {
            return $next($request);
        }

        $user = auth()->user();

        // Jika akun dinonaktifkan, paksa logout (backup tambahan selain di AuthController)
        if (!$user->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->with('error', 'Akun Anda telah dinonaktifkan. Silakan hubungi Owner.');
        }

        // Jika harus ganti password dan rute saat ini bukan proses ganti password/logout
        if ($user->must_change_password) {
            if (!$request->routeIs('password.force-change') && !$request->routeIs('password.force-change.store') && !$request->routeIs('logout')) {
                return redirect()->route('password.force-change')->with('warning', 'Anda diwajibkan untuk mengganti password sebelum dapat melanjutkan.');
            }
        }

        return $next($request);
    }
}
