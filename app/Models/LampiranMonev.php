<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranMonev extends Model
{
    use HasFactory;

    protected $fillable = [
        'laporan_id',
        'kode_lampiran',
        'periode_mulai',
        'periode_selesai',
        'indikator',
        'analisis',
        'kendala',
        'rekomendasi',
    ];

    protected function casts(): array
    {
        return [
            'periode_mulai' => 'date',
            'periode_selesai' => 'date',
            'indikator' => 'array',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }
}
