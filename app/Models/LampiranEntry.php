<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranEntry extends Model
{
    protected $fillable = [
        'laporan_id',
        'lampiran_type_id',
        'submitted_by',
        'values',
        'field_schema',
    ];

    protected function casts(): array
    {
        return [
            'values' => 'array',
            'field_schema' => 'array',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(LampiranType::class, 'lampiran_type_id');
    }
}
