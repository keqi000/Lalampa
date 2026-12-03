<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Laporan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'kode_laporan',
        'panduan_id',
        'lampiran_types',
        'judul',
        'jenis_laporan',
        'kategori_id',
        'pembuat_id',
        'dasar_hukum',
        'pendahuluan',
        'tujuan',
        'pelaksanaan',
        'hasil',
        'kesimpulan',
        'saran',
        'biodata_token',
        'biodata_link_active',
        'biodata_link_expires_at',
        'tanggal_laporan',
        'tahun',
        'bulan',
        'status',
        'tahap_saat_ini',
        'generated_pdf_path',
        'submitted_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'biodata_link_active' => 'boolean',
            'biodata_link_expires_at' => 'datetime',
            'lampiran_types' => 'array',
            'tanggal_laporan' => 'date',
            'tahun' => 'integer',
            'bulan' => 'integer',
            'tahap_saat_ini' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function panduan(): BelongsTo
    {
        return $this->belongsTo(Panduan::class);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembuat_id');
    }

    public function lampiranRapats(): HasMany
    {
        return $this->hasMany(LampiranRapat::class)->orderBy('tanggal');
    }

    public function lampiranRapatRutin(): HasMany
    {
        return $this->hasMany(LampiranRapat::class)->where('jenis', 'rutin')->orderBy('tanggal');
    }

    public function lampiranRapatTidakRutin(): HasMany
    {
        return $this->hasMany(LampiranRapat::class)->where('jenis', 'tidak_rutin')->orderBy('tanggal');
    }

    public function lampiranMonevs(): HasMany
    {
        return $this->hasMany(LampiranMonev::class)->orderBy('periode_mulai');
    }

    public function lampiranBiodatas(): HasMany
    {
        return $this->hasMany(LampiranBiodata::class)->orderBy('created_at');
    }

    public function lampiranBiodataDisetujui(): HasMany
    {
        return $this->hasMany(LampiranBiodata::class)->where('status_verifikasi', 'disetujui')->orderBy('nama_lengkap');
    }

    public function lampiranDokumens(): HasMany
    {
        return $this->hasMany(LampiranDokumen::class)->orderBy('urutan')->orderBy('id');
    }

    public function lampiranEntries(): HasMany
    {
        return $this->hasMany(LampiranEntry::class)->with('type')->orderBy('created_at');
    }

    public function persetujuans(): HasMany
    {
        return $this->hasMany(Persetujuan::class)->orderBy('reviewed_at');
    }

    public function arsip(): HasOne
    {
        return $this->hasOne(Arsip::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'revisi'], true);
    }

    public function isBiodataLinkOpen(): bool
    {
        if (! $this->biodata_link_active || ! $this->biodata_token || ! $this->isEditable()) {
            return false;
        }

        if ($this->biodata_link_expires_at && $this->biodata_link_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'menunggu_spi' => 'Menunggu SPI',
            'menunggu_kasubag' => 'Menunggu Kasubag',
            'menunggu_kepala' => 'Menunggu Kepala BPMP',
            'disetujui' => 'Disetujui',
            'revisi' => 'Perlu Revisi',
            'ditolak' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }

    public function latestApprovalByStage(int $tahap): ?Persetujuan
    {
        return $this->persetujuans
            ->where('tahap', $tahap)
            ->sortByDesc('reviewed_at')
            ->first();
    }

    public function verificationCode(): string
    {
        return strtoupper(substr(hash('sha256', $this->kode_laporan . '|' . ($this->approved_at?->timestamp ?? $this->id)), 0, 12));
    }
}
