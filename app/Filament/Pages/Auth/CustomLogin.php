<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;

class CustomLogin extends BaseLogin
{
    protected string $view = 'filament.pages.auth.login';

    protected static string $layout = 'filament.layouts.custom-login';

    public function getHeading(): \Illuminate\Contracts\Support\Htmlable | string
    {
        return 'Iniciar sesión';
    }
}
