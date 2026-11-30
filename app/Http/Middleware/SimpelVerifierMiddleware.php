<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SimpelVerifierMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('simpel.admin.login');
        }

        if (!$user->isSimpelVerifier()) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk petugas verifikasi Aplikasi Simpel (bukan admin website).');
        }

        return $next($request);
    }
}

