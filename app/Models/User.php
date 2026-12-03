<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'phone', 'is_active', 'account_status', 'pending_application_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $attributes = [
        'is_active' => true,
        'account_status' => 'active',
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
            'is_active' => 'boolean',
        ];
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withTimestamps();
    }

    public function servantApplications(): HasMany
    {
        return $this->hasMany(ServantApplication::class);
    }

    public function pendingApplication(): BelongsTo
    {
        return $this->belongsTo(ServantApplication::class, 'pending_application_id');
    }

    public function isActiveAccount(): bool
    {
        return $this->is_active
            && (in_array($this->account_status, [null, 'active'], true));
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('Admin');
    }

    public function hasServiceAccess(int $serviceId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->isActiveAccount()
            && $this->hasRole('Servant')
            && $this->services()->whereKey($serviceId)->exists();
    }

    /**
     * @return Collection<int, int>
     */
    public function accessibleServiceIds(): Collection
    {
        $serviceIds = $this->isAdmin()
            ? Service::query()->pluck('id')
            : $this->services()->pluck('services.id');

        return $serviceIds->map(static fn (int|string $serviceId): int => (int) $serviceId);
    }
}
