<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Panduan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PanduanService
{
    public function __construct(
        private NamaBerkasService $namaBerkasService,
        private NotifikasiService $notifikasiService
    ) {}

    public function create(array $data, UploadedFile $file, User $pembuat): Panduan
    {
        $now = now();
        $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'pdf';
        $naming = $this->namaBerkasService->generatePanduanNaming(
            $data['judul_kegiatan'],
            $now->year,
            $now->month,
            $ext
        );

        $folder = sprintf('%04d/%02d', $now->year, $now->month);
        $storedPath = $file->storeAs($folder, $naming['file_name_sistem'], 'panduan');

        $panduan = Panduan::create([
            'kode_panduan' => $naming['kode_panduan'],
            'judul_kegiatan' => $data['judul_kegiatan'],
            'kategori_id' => $data['kategori_id'],
            'pembuat_id' => $pembuat->id,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'file_path' => $storedPath,
            'file_name_original' => $file->getClientOriginalName(),
            'file_name_sistem' => $naming['file_name_sistem'],
            'mime_type' => $file->getMimeType() ?: 'application/pdf',
            'file_size' => $file->getSize() ?: 0,
            'status' => 'menunggu_kasubag',
        ]);

        $panduan->load('pembuat');
        AuditLog::record('panduan.create', $panduan, "Mengajukan panduan pra-kegiatan {$panduan->kode_panduan}", $pembuat->id);
        $this->notifikasiService->kirimPanduanMenungguKasubag($panduan);

        return $panduan;
    }

    public function update(Panduan $panduan, array $data, ?UploadedFile $file, User $pembuat): Panduan
    {
        $payload = [
            'judul_kegiatan' => $data['judul_kegiatan'],
            'kategori_id' => $data['kategori_id'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'status' => 'menunggu_kasubag',
        ];

        if ($file) {
            if (Storage::disk('panduan')->exists($panduan->file_path)) {
                Storage::disk('panduan')->delete($panduan->file_path);
            }

            $now = now();
            $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'pdf';
            $baseName = pathinfo($panduan->file_name_sistem, PATHINFO_FILENAME) . '_rev' . $now->format('His') . '.' . $ext;
            $folder = sprintf('%04d/%02d', $now->year, $now->month);
            $storedPath = $file->storeAs($folder, $baseName, 'panduan');

            $payload['file_path'] = $storedPath;
            $payload['file_name_original'] = $file->getClientOriginalName();
            $payload['file_name_sistem'] = $baseName;
            $payload['mime_type'] = $file->getMimeType() ?: 'application/pdf';
            $payload['file_size'] = $file->getSize() ?: 0;
        }

        $panduan->update($payload);
        $panduan->load('pembuat');

        AuditLog::record('panduan.update', $panduan, "Memperbarui dan mengajukan ulang panduan {$panduan->kode_panduan}", $pembuat->id);
        $this->notifikasiService->kirimPanduanMenungguKasubag($panduan);

        return $panduan;
    }

    public function verify(Panduan $panduan, string $aksi, ?string $catatan, User $kasubag): Panduan
    {
        $status = match ($aksi) {
            'setuju' => 'disetujui',
            'revisi' => 'revisi',
            'tolak' => 'ditolak',
            default => throw new \InvalidArgumentException('Aksi verifikasi panduan tidak valid.'),
        };

        $panduan->update([
            'status' => $status,
            'catatan_kasubag' => $catatan,
            'verified_by' => $kasubag->id,
            'verified_at' => now(),
        ]);

        $panduan->load(['pembuat', 'verifikator']);

        AuditLog::record(
            'panduan.verify.' . $aksi,
            $panduan,
            "Kasubag memverifikasi panduan {$panduan->kode_panduan} dengan hasil {$status}",
            $kasubag->id
        );

        $this->notifikasiService->kirimPanduanDiverifikasi($panduan);

        return $panduan;
    }
}
