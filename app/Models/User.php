<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// Campos que se pueden guardar
#[Fillable([
    'name',
    'email',
    'ldap_username',
    'is_active',
    'rol',
    'last_login_at',
])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    // Roles permitidos en el sistema.
    public const ROLES = ['admin', 'tecnico', 'consulta'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    // Solo un administrador activo puede gestionar usuarios.
    public function isAdmin(): bool
    {
        return $this->is_active && $this->rol === 'admin';
    }
}
