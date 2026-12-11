<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordDiganti
{
    public function handle(Request $request, Closure $next): Response
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        if ($pelanggan && $pelanggan->wajib_ganti_password) {
            if (! $request->routeIs('pelanggan.ganti-password', 'pelanggan.ganti-password.update', 'pelanggan.logout')) {
                return redirect()->route('pelanggan.ganti-password');
            }
        }

        return $next($request);
    }
}
