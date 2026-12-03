<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'kode',
        'slug',
        'deskripsi',
        'parent_id',
        'urutan',
        'untuk_laporan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'untuk_laporan' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('urutan')->orderBy('nama');
    }

    public function arsips(): HasMany
    {
        return $this->hasMany(Arsip::class);
    }

    public function panduans(): HasMany
    {
        return $this->hasMany(Panduan::class);
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(Laporan::class);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('urutan')->orderBy('nama');
    }

    public function fullLabel(): string
    {
        return $this->parent
            ? "{$this->parent->nama} / {$this->nama}"
            : $this->nama;
    }
}
