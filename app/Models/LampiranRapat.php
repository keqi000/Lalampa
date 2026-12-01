<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranRapat extends Model
{
    use HasFactory;

    protected $fillable = [
        'laporan_id',
        'jenis',
        'kode_lampiran',
        'tanggal',
        'waktu',
        'tempat',
        'pimpinan_rapat',
        'agenda',
        'peserta',
        'notulen',
        'kesimpulan',
        'tindak_lanjut',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'peserta' => 'array',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }

    public function jenisLabel(): string
    {
        return $this->jenis === 'rutin' ? 'Rapat Rutin' : 'Rapat Tidak Rutin';
    }
}
