<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Utilizador da plataforma (admin ou cliente). Entra com email e palavra-passe (Laravel Breeze).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    // HasApiTokens: tokens da API (Sanctum), gerados na página "Token da API"
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'password',
        'address',
        'phone',
        'nif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // "hashed": a palavra-passe é cifrada automaticamente ao gravar
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // É administrador?
    public function isAdmin(): bool
    {
        return $this->role?->name === Role::ADMIN;
    }

    // O perfil está completo quando tem morada, telefone e NIF
    public function hasCompletedProfile(): bool
    {
        return filled($this->address) && filled($this->phone) && filled($this->nif);
    }

    // Alugueres feitos por este utilizador (Elemento C)
    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }
}
