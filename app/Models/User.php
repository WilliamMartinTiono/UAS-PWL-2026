<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Role and status are left out on purpose: they are only set explicitly by trusted code.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'employee_id',
        'photo',
        'locale',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'pin',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'pin' => 'hashed',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function trustedIps(): HasMany
    {
        return $this->hasMany(TrustedIp::class);
    }

    /**
     * This computer itself can connect as 127.0.0.1 or as ::1, so both count as the same address.
     */
    public function trustsIp(?string $ip): bool
    {
        $loopback = ['127.0.0.1', '::1'];

        return $this->trustedIps()->whereIn('ip', in_array($ip, $loopback, true) ? $loopback : [$ip])->exists();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function canAccess(string $module, string $action = 'view'): bool
    {
        return $this->isAdmin()
            || in_array($action, $this->employee?->permissions[$module] ?? [], true);
    }
}
