<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // Constantes de roles
    public const ROLE_ADMIN = 'admin';
    public const ROLE_COMERCIAL = 'operador_comercial';
    public const ROLE_COMBUSTIBLE = 'operador_combustible';
    public const ROLE_CONSULTA = 'consulta';
    public const ROLE_CHARTER = 'operador_charter';
    public const ROLE_CARGA = 'operador_carga';
    public const ROLE_SAT = 'operador_sat';
    public const ROLE_REVISOR = 'revisor';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    // Métodos helper para verificar roles
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isComercial(): bool
    {
        return $this->role === self::ROLE_COMERCIAL;
    }

    public function isCombustible(): bool
    {
        return $this->role === self::ROLE_COMBUSTIBLE;
    }

    public function isConsulta(): bool
    {
        return $this->role === self::ROLE_CONSULTA;
    }

    public function isCharter(): bool
    {
        return $this->role === self::ROLE_CHARTER;
    }

    public function isCarga(): bool
    {
        return $this->role === self::ROLE_CARGA;
    }

    public function isSat(): bool
    {
        return $this->role === self::ROLE_SAT;
    }

    public function isRevisor(): bool
    {
        return $this->role === self::ROLE_REVISOR;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, [
            self::ROLE_ADMIN,
            self::ROLE_COMERCIAL,
            self::ROLE_COMBUSTIBLE,
            self::ROLE_CONSULTA,
            self::ROLE_CHARTER,
            self::ROLE_CARGA,
            self::ROLE_SAT,
            self::ROLE_REVISOR,
        ]);
    }
}

