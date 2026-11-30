<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SimpelRoleMiddleware
{
    /**
     * Batasi akses modul Aplikasi Simpel berdasarkan daftar peran internal (6 roles).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('simpel.admin.login');
        }

        if (!$user->isSimpelVerifier()) {
            abort(403, 'Akses ditolak. Akun Anda tidak memiliki hak akses pada Aplikasi Simpel.');
        }

        if (!empty($roles) && !$user->hasSimpelRole(...$roles)) {
            $message = 'Akses ditolak. Peran Anda (' . $user->role_label . ') tidak memiliki wewenang untuk mengakses modul atau tindakan ini.';
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}
