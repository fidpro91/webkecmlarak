<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SimpelAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->user() && $request->user()->isSimpelVerifier()) {
            return redirect()->route($request->user()->simpelHomeRoute());
        }

        return view('simpel-admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $loginInput = trim($validated['email']);
        $throttleKey = Str::transliterate(Str::lower($loginInput) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => "Terlalu banyak percobaan masuk gagal. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        $field = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (!Auth::attempt([$field => $loginInput, 'password' => $validated['password']], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email/username atau kata sandi salah.']);
        }

        /** @var User|null $user */
        $user = $request->user();

        if ($user && $user->aktif === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Pengelola Sistem Simpel.',
                ]);
        }

        if (!$user || !$user->isSimpelVerifier()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun admin website tidak dapat mengakses panel Aplikasi Simpel. Gunakan salah satu dari 6 akun peran internal Simpel.',
                ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        SimpelAuditService::log('login', 'users', $user->id, null, [
            'email' => $user->email,
            'role' => $user->simpelRoleCode(),
        ], $user->id);

        return redirect()->intended(route($user->simpelHomeRoute()));
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        if ($userId) {
            SimpelAuditService::log('logout', 'users', $userId, null, null, $userId);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('simpel.admin.login');
    }
}
