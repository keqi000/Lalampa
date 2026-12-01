<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersetujuanInstrumen extends Model
{
    use HasFactory;

    protected $fillable = [
        'persetujuan_id',
        'instrumen_review_id',
        'is_lengkap',
        'catatan_item',
    ];

    protected function casts(): array
    {
        return [
            'is_lengkap' => 'boolean',
        ];
    }

    public function persetujuan(): BelongsTo
    {
        return $this->belongsTo(Persetujuan::class);
    }

    public function instrumenReview(): BelongsTo
    {
        return $this->belongsTo(InstrumenReview::class);
    }
}
