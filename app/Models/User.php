<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['username', 'email', 'password', 'full_name', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Cek apakah pengguna memiliki salah satu peran yang diberikan.
     */
    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * @return HasMany<ProduksiLog, $this>
     */
    public function produksiLogs(): HasMany
    {
        return $this->hasMany(ProduksiLog::class, 'user_id');
    }

    /**
     * @return HasMany<ProduksiLog, $this>
     */
    public function verifiedProduksi(): HasMany
    {
        return $this->hasMany(ProduksiLog::class, 'verified_by');
    }

    /**
     * @return HasMany<DowntimeLog, $this>
     */
    public function downtimeLogs(): HasMany
    {
        return $this->hasMany(DowntimeLog::class, 'user_id');
    }

    /**
     * @return HasMany<DowntimeLog, $this>
     */
    public function resolvedDowntimes(): HasMany
    {
        return $this->hasMany(DowntimeLog::class, 'resolved_by');
    }

    /**
     * @return HasMany<TargetProduksi, $this>
     */
    public function createdTargets(): HasMany
    {
        return $this->hasMany(TargetProduksi::class, 'created_by');
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Notifikasi pribadi (tidak termasuk broadcast).
     *
     * @return HasMany<Notification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
