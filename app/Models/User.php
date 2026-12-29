<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_angkatan',
        'name',
        'username',
        'email',
        'password',
        'role',
        'team_name',
        'is_active',
        'tempat_lahir',
        'tanggal_lahir',
        'nis',
        'nisn',
        'alamat',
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
            'is_active' => 'boolean',
            'tanggal_lahir' => 'date',
        ];
    }

    public const ROLES = [
        'superadmin',
        'panitia',
        'admin',
        'anggota',
    ];

    public function simulatorState()
    {
        return $this->hasOne(UserSimulatorState::class);
    }

    public function mikrotikRule()
    {
        return $this->hasOne(MikrotikRule::class);
    }

    public function canManageMikrotik(): bool
    {
        return $this->isSuperadmin();
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isPanitia(): bool
    {
        return $this->role === 'panitia';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAnggota(): bool
    {
        return $this->role === 'anggota';
    }

    public function canManageTracks(): bool
    {
        return in_array($this->role, ['superadmin', 'panitia'], true);
    }

    public function canManageUsers(): bool
    {
        return in_array($this->role, ['superadmin', 'admin'], true);
    }

    public function canManageBattles(): bool
    {
        return in_array($this->role, ['superadmin', 'panitia'], true);
    }

    public function canAccessPanel(): bool
    {
        return in_array($this->role, ['superadmin', 'panitia', 'admin'], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'superadmin' => 'Superadmin',
            'panitia' => 'Panitia',
            'admin' => 'Admin',
            'anggota' => 'Anggota',
            default => ucfirst((string) $this->role),
        };
    }

    public function roleBadgeClass(): string
    {
        return match ($this->role) {
            'superadmin' => 'text-bg-danger',
            'panitia' => 'text-bg-warning text-dark',
            'admin' => 'text-bg-primary',
            default => 'text-bg-info text-dark',
        };
    }

    public function defaultHomeRoute(): string
    {
        return match ($this->role) {
            'superadmin', 'panitia' => 'admin.tracks.index',
            'admin' => 'admin.users.index',
            default => 'simulator.maps',
        };
    }
}
