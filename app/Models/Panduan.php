<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Panduan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'kode_panduan',
        'judul_kegiatan',
        'kategori_id',
        'pembuat_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'deskripsi',
        'file_path',
        'file_name_original',
        'file_name_sistem',
        'mime_type',
        'file_size',
        'status',
        'catatan_kasubag',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'file_size' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembuat_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(Laporan::class);
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf'
            || strtolower(pathinfo($this->file_name_sistem, PATHINFO_EXTENSION)) === 'pdf';
    }

    public function formattedSize(): string
    {
        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 2) . ' MB';
        }

        return number_format($this->file_size / 1024, 1) . ' KB';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'menunggu_kasubag' => 'Menunggu Kasubag',
            'disetujui' => 'Disetujui',
            'revisi' => 'Perlu Revisi',
            'ditolak' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'disetujui');
    }
}
