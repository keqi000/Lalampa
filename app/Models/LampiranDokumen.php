<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LampiranDokumen extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'laporan_id',
        'uploaded_by',
        'jenis_dokumen',
        'judul_dokumen',
        'keterangan',
        'file_path',
        'file_name_original',
        'file_name_sistem',
        'mime_type',
        'file_size',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function jenisLabel(): string
    {
        return config("bpmp.jenis_dokumen_lampiran.{$this->jenis_dokumen}", strtoupper($this->jenis_dokumen));
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function formattedSize(): string
    {
        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 2) . ' MB';
        }

        return number_format($this->file_size / 1024, 1) . ' KB';
    }
}
