<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\RolePermissions;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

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
        'sucursal_id',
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
        ];
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'Administrador';
    }

    public function isConsulta(): bool
    {
        return $this->role === RolePermissions::ROLE_CONSULTAS;
    }

    public function canViewAllBranches(): bool
    {
        return RolePermissions::canViewAllBranches($this->role);
    }

    public function canAccessResource(string $resourceClass): bool
    {
        return RolePermissions::canAccessResource($resourceClass, $this->role);
    }

    public function canAccessPage(string $pageClass): bool
    {
        return RolePermissions::canAccessPage($pageClass, $this->role);
    }
}
