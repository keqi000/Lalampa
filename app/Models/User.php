<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'nip',
        'email',
        'password',
        'role',
        'unit_kerja',
        'jabatan',
        'is_active',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function arsips(): HasMany
    {
        return $this->hasMany(Arsip::class);
    }

    public function panduans(): HasMany
    {
        return $this->hasMany(Panduan::class, 'pembuat_id');
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(Laporan::class, 'pembuat_id');
    }

    public function persetujuans(): HasMany
    {
        return $this->hasMany(Persetujuan::class, 'reviewer_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }

    public function isReviewer(): bool
    {
        return in_array($this->role, ['spi', 'kasubag', 'kepala_bpmp'], true);
    }

    public function roleLabel(): string
    {
        return config("bpmp.roles.{$this->role}", ucfirst($this->role));
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = array_slice($parts, 0, 2);

        return strtoupper(implode('', array_map(fn (string $p) => mb_substr($p, 0, 1), $letters)));
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRole($query, string $role)
    {
        return $query->where('role', $role);
    }
}
