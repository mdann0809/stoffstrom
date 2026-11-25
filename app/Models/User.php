<?php

namespace App\Models;

use App\Enums\Area;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'role', 'is_active', 'password', 'access_stoffstrom', 'access_fill_log'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Neue Benutzer: Stoffstrom an, Verfülltagebuch aus (wie in der Datenbank) */
    protected $attributes = ['access_stoffstrom' => true, 'access_fill_log' => false];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'is_active' => 'boolean',
            'access_stoffstrom' => 'boolean',
            'access_fill_log' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /** Darf der Benutzer diesen Bereich nutzen? (Mike, 25.11.2026) */
    public function hasArea(Area $area): bool
    {
        return (bool) $this->getAttribute($area->column());
    }

    /** Bezeichnungen der freigegebenen Bereiche, z. B. "Stoffstrom, Verfülltagebuch" */
    public function areaLabels(): string
    {
        return collect(Area::cases())->filter(fn (Area $a) => $this->hasArea($a))->map->label()->join(', ') ?: 'keiner';
    }

    public function isFull(): bool
    {
        return $this->role === Role::Full;
    }

    public function isDriver(): bool
    {
        return $this->role === Role::Driver;
    }

    /** Anfangsbuchstabe für das runde Namens-Symbol oben rechts */
    public function initial(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 1));
    }
}
