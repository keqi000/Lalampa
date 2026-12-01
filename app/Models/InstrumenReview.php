<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstrumenReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode',
        'pertanyaan_instrumen',
        'deskripsi',
        'wajib',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'wajib' => 'boolean',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function hasilChecklist(): HasMany
    {
        return $this->hasMany(PersetujuanInstrumen::class);
    }

    public function scopeActiveOrdered($query)
    {
        return $query->where('is_active', true)->orderBy('urutan')->orderBy('kode');
    }
}
