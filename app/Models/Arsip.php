<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Arsip extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'kode_berkas',
        'judul',
        'deskripsi',
        'kategori_id',
        'user_id',
        'laporan_id',
        'file_path',
        'file_name_original',
        'file_name_sistem',
        'mime_type',
        'file_size',
        'tahun',
        'bulan',
        'download_count',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'tahun' => 'integer',
            'bulan' => 'integer',
            'download_count' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->file_name_sistem, PATHINFO_EXTENSION));
    }

    public function formattedSize(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf' || $this->extension() === 'pdf';
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . addcslashes($term, '%_\\') . '%';

        return $query->where(function (Builder $q) use ($term, $like) {
            $q->where('kode_berkas', 'like', $like)
                ->orWhere('judul', 'like', $like)
                ->orWhere('deskripsi', 'like', $like)
                ->orWhere('file_name_sistem', 'like', $like);

            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) && mb_strlen($term) >= 3) {
                $q->orWhereRaw('MATCH(judul, deskripsi, file_name_sistem) AGAINST(? IN BOOLEAN MODE)', [$term . '*']);
            }
        });
    }
}
