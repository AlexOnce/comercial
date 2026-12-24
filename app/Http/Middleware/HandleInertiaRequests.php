<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => 'TAMep Comercial',
            'assets' => [
                'logoLight' => asset('logotam-light.png'),
                'logoDark' => asset('logotam.png'),
                'adminUrl' => url('/admin'),
                'publicUrl' => url('/'),
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'permissions' => [
                        'admin' => $user->isAdmin(),
                        'comercial' => $user->isAdmin() || $user->isComercial() || $user->isConsulta() || $user->isRevisor(),
                        'configuracion' => $user->isAdmin() || $user->isComercial() || $user->isConsulta(),
                        'operaciones' => $user->isAdmin() || $user->isComercial() || $user->isCharter() || $user->isConsulta(),
                        'combustible' => $user->isAdmin() || $user->isCombustible() || $user->isConsulta(),
                        'carga' => $user->isAdmin() || $user->isCarga() || $user->isConsulta(),
                        'sat' => $user->isAdmin() || $user->isSat() || $user->isConsulta(),
                        'seguridad' => $user->isAdmin(),
                    ],
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
            ],
        ];
    }
}
