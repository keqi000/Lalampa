<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Persetujuan extends Model
{
    use HasFactory;

    protected $fillable = [
        'laporan_id',
        'tahap',
        'reviewer_id',
        'aksi',
        'catatan',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'tahap' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function instrumenResults(): HasMany
    {
        return $this->hasMany(PersetujuanInstrumen::class)->with('instrumenReview');
    }

    public function tahapLabel(): string
    {
        return match ($this->tahap) {
            1 => 'SPI (Tahap 1)',
            2 => 'Kasubag (Tahap 2)',
            3 => 'Kepala BPMP (Tahap 3)',
            default => "Tahap {$this->tahap}",
        };
    }

    public function aksiLabel(): string
    {
        return match ($this->aksi) {
            'setuju' => 'Disetujui',
            'revisi' => 'Diminta Revisi',
            'tolak' => 'Ditolak',
            default => ucfirst($this->aksi),
        };
    }
}
