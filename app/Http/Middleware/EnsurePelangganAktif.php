<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePelangganAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('pelanggan');

        if (! $guard->check()) {
            return redirect()->route('login');
        }

        $pelanggan = $guard->user();

        if (! $pelanggan || ! $pelanggan->isAktif()) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['identitas' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin toko.']);
        }

        return $next($request);
    }
}
