<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use App\Models\User;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Schemas\Components\Section::make('Información Personal')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre Completo')
                            ->required(),
                        TextInput::make('email')
                            ->label('Correo Electrónico')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->dehydrated(fn($state) => filled($state))
                            ->required(fn(string $operation): bool => $operation === 'create'),
                        Select::make('role')
                            ->label('Rol del Sistema')
                            ->options([
                                User::ROLE_ADMIN => 'Administrador',
                                User::ROLE_COMERCIAL => 'Operador Comercial',
                                User::ROLE_COMBUSTIBLE => 'Operador Combustible',
                                User::ROLE_CONSULTA => 'Consulta',
                                User::ROLE_CHARTER => 'Operador Charter',
                                User::ROLE_CARGA => 'Operador Carga',
                                User::ROLE_SAT => 'Operador SAT',
                                User::ROLE_REVISOR => 'Revisor (Solo KPIs)',
                            ])
                            ->required()
                            ->default(User::ROLE_COMERCIAL),
                    ])->columns(2),
                \Filament\Schemas\Components\Section::make('Actividad del Sistema')
                    ->description('Datos de rastreo automáticos')
                    ->schema([
                        \Filament\Forms\Components\DateTimePicker::make('last_login_at')
                            ->label('Último Acceso')
                            ->disabled(),
                    ])->columns(1)->collapsed(),
            ]);
    }
}
