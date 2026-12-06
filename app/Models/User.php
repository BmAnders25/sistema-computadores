<?php

namespace App\Models;

use App\Notifications\RestablecerContrasena;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'theme',
        'codigo_institucional', 'programa', 'estado', 'two_factor_enabled',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_code',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'two_factor_enabled' => 'boolean',
        'two_factor_expires_at' => 'datetime',
    ];

    public function esActivo(): bool
    {
        return $this->estado === 'activo';
    }

    public function esInstitucional(): bool
    {
        return in_array(
            strtolower(\Illuminate\Support\Str::after($this->email, '@')),
            config('institucional.dominios', []),
            true
        );
    }

    public function requiereDosPasos(): bool
    {
        return $this->esInstitucional() || $this->two_factor_enabled;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new RestablecerContrasena($token));
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    public function sanciones(): HasMany
    {
        return $this->hasMany(SancionUsuario::class);
    }

    public function sancionActiva(): ?SancionUsuario
    {
        return $this->sanciones()->vigente()->latest('aplicada_at')->first();
    }
}
