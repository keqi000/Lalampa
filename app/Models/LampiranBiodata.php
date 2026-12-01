<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranBiodata extends Model
{
    use HasFactory;

    protected $fillable = [
        'laporan_id',
        'nama_lengkap',
        'nip_nik',
        'jabatan',
        'pangkat_golongan',
        'unit_kerja_instansi',
        'no_hp',
        'email',
        'alamat_instansi',
        'peran_kegiatan',
        'status_verifikasi',
        'catatan_verifikasi',
        'verified_by',
        'verified_at',
        'submitted_ip',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status_verifikasi) {
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => ucfirst($this->status_verifikasi),
        };
    }
}
