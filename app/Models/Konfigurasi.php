<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Konfigurasi extends Model
{
    protected $table = 'konfigurations';

    protected $fillable = [
        'key',
        'value',
        'label',
        'grup',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = Cache::remember('bpmp_konfigurasi_all', 300, function () {
            return static::query()->pluck('value', 'key')->all();
        });

        return $all[$key] ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->where('key', $key)->update(['value' => $value]);
        Cache::forget('bpmp_konfigurasi_all');
    }

    public static function clearCache(): void
    {
        Cache::forget('bpmp_konfigurasi_all');
    }
}
