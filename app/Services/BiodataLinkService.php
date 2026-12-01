<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LampiranBiodata;
use App\Models\Laporan;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;

class BiodataLinkService
{
    public function updateLinkSettings(Laporan $laporan, bool $active, ?string $expiresAt, User $actor): Laporan
    {
        $token = $laporan->biodata_token ?: $this->generateUniqueToken();

        $laporan->update([
            'biodata_token' => $token,
            'biodata_link_active' => $active,
            'biodata_link_expires_at' => $expiresAt ?: null,
        ]);

        $state = $active ? 'mengaktifkan' : 'menutup';
        AuditLog::record('biodata.link.toggle', $laporan, "Pembuat {$state} link biodata peserta pada {$laporan->kode_laporan}", $actor->id);

        return $laporan->fresh();
    }

    public function regenerateToken(Laporan $laporan, User $actor): Laporan
    {
        $laporan->update([
            'biodata_token' => $this->generateUniqueToken(),
        ]);

        AuditLog::record('biodata.link.regenerate', $laporan, "Memperbarui token link biodata pada {$laporan->kode_laporan}", $actor->id);

        return $laporan->fresh();
    }

    public function storeExternalSubmission(Laporan $laporan, array $data, ?string $ipAddress): LampiranBiodata
    {
        return $laporan->lampiranBiodatas()->create([
            'nama_lengkap' => $data['nama_lengkap'],
            'nip_nik' => $data['nip_nik'] ?? null,
            'jabatan' => $data['jabatan'],
            'pangkat_golongan' => $data['pangkat_golongan'] ?? null,
            'unit_kerja_instansi' => $data['unit_kerja_instansi'],
            'no_hp' => $data['no_hp'] ?? null,
            'email' => $data['email'] ?? null,
            'alamat_instansi' => $data['alamat_instansi'] ?? null,
            'peran_kegiatan' => $data['peran_kegiatan'] ?? 'Peserta',
            'status_verifikasi' => 'menunggu_verifikasi',
            'submitted_ip' => $ipAddress,
        ]);
    }

    public function updateAndVerify(LampiranBiodata $biodata, array $data, User $actor): LampiranBiodata
    {
        $status = $data['status_verifikasi'] ?? $biodata->status_verifikasi;
        $isVerifying = in_array($status, ['disetujui', 'ditolak'], true);

        $biodata->update([
            'nama_lengkap' => $data['nama_lengkap'] ?? $biodata->nama_lengkap,
            'nip_nik' => array_key_exists('nip_nik', $data) ? $data['nip_nik'] : $biodata->nip_nik,
            'jabatan' => $data['jabatan'] ?? $biodata->jabatan,
            'pangkat_golongan' => array_key_exists('pangkat_golongan', $data) ? $data['pangkat_golongan'] : $biodata->pangkat_golongan,
            'unit_kerja_instansi' => $data['unit_kerja_instansi'] ?? $biodata->unit_kerja_instansi,
            'no_hp' => array_key_exists('no_hp', $data) ? $data['no_hp'] : $biodata->no_hp,
            'email' => array_key_exists('email', $data) ? $data['email'] : $biodata->email,
            'alamat_instansi' => array_key_exists('alamat_instansi', $data) ? $data['alamat_instansi'] : $biodata->alamat_instansi,
            'peran_kegiatan' => array_key_exists('peran_kegiatan', $data) ? $data['peran_kegiatan'] : $biodata->peran_kegiatan,
            'status_verifikasi' => $status,
            'catatan_verifikasi' => $data['catatan_verifikasi'] ?? $biodata->catatan_verifikasi,
            'verified_by' => $isVerifying ? $actor->id : $biodata->verified_by,
            'verified_at' => $isVerifying ? now() : $biodata->verified_at,
        ]);

        AuditLog::record('biodata.verify', $biodata, "Memverifikasi biodata {$biodata->nama_lengkap} menjadi {$status}", $actor->id);

        return $biodata->fresh();
    }

    public function approveAllPending(Laporan $laporan, User $actor): int
    {
        $count = $laporan->lampiranBiodatas()
            ->where('status_verifikasi', 'menunggu_verifikasi')
            ->update([
                'status_verifikasi' => 'disetujui',
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

        if ($count > 0) {
            AuditLog::record('biodata.verify.bulk', $laporan, "Menyetujui {$count} biodata peserta sekaligus pada {$laporan->kode_laporan}", $actor->id);
        }

        return $count;
    }

    public function makeQrSvg(string $content, int $size = 160): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($content);
    }

    private function generateUniqueToken(): string
    {
        do {
            $token = Str::random(64);
        } while (Laporan::withTrashed()->where('biodata_token', $token)->exists());

        return $token;
    }
}
