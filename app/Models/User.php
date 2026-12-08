<?php

namespace App\Models;

use App\Notifications\BrandedPasswordReset;
use App\Notifications\BrandedVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use Notifiable;

    protected $fillable = [
        'organisation_id', 'name', 'email', 'mobile', 'role', 'status',
        'password', 'email_verified_at', 'last_login_at',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function wallet(): HasMany
    {
        return $this->hasMany(Wallet::class, 'organisation_id', 'organisation_id');
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['super_admin', 'operations_manager', 'finance_manager']);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new BrandedVerifyEmail());
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new BrandedPasswordReset($token));
    }
}
