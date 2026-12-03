<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LampiranType extends Model
{
    protected $fillable = [
        'slug',
        'label',
        'fields',
        'is_active',
        'external',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'is_active' => 'boolean',
            'external' => 'boolean',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LampiranEntry::class);
    }
}
