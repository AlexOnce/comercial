<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    private const ALLOWED_ROLES = [
        User::ROLE_ADMIN,
        User::ROLE_COMERCIAL,
        User::ROLE_COMBUSTIBLE,
        User::ROLE_CONSULTA,
        User::ROLE_CHARTER,
        User::ROLE_CARGA,
        User::ROLE_SAT,
        User::ROLE_REVISOR,
    ];

    public function showLogin(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/app');
        }

        return Inertia::render('Auth/Login', [
            'loginBackground' => asset('images/login_background.png'),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'password.required' => 'Ingresa tu contraseña.',
        ]);

        $emailNormalized = Str::lower(trim($credentials['email']));
        $throttleKey = Str::transliterate($emailNormalized . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => "Demasiados intentos de inicio de sesión. Intenta nuevamente en {$seconds} segundos.",
                ]);
        }

        $remember = (bool) ($credentials['remember'] ?? false);

        if (!Auth::attempt(['email' => $emailNormalized, 'password' => $credentials['password']], $remember)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Las credenciales ingresadas no coinciden con nuestros registros.',
                ]);
        }

        $user = Auth::user();
        if (!$user || !in_array($user->role, self::ALLOWED_ROLES, true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Tu cuenta no tiene un rol habilitado para acceder al sistema.',
                ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended('/app');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('info', 'Sesión cerrada correctamente.');
    }
}
