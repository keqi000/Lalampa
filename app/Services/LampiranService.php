<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LampiranDokumen;
use App\Models\LampiranMonev;
use App\Models\LampiranRapat;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class LampiranService
{
    public function __construct(
        private NamaBerkasService $namaBerkasService
    ) {}

    public function storeRapat(Laporan $laporan, string $jenis, array $data, User $actor): LampiranRapat
    {
        $peserta = array_values(array_filter(
            $data['peserta'] ?? [],
            fn ($row) => is_array($row) && trim((string) ($row['nama'] ?? '')) !== ''
        ));

        $rapat = $laporan->lampiranRapats()->create([
            'jenis' => $jenis,
            'kode_lampiran' => $this->namaBerkasService->generateLampiranRapatKode($laporan, $jenis),
            'tanggal' => $data['tanggal'],
            'waktu' => $data['waktu'] ?? null,
            'tempat' => $data['tempat'],
            'pimpinan_rapat' => $data['pimpinan_rapat'],
            'agenda' => $data['agenda'],
            'peserta' => $peserta,
            'notulen' => $data['notulen'],
            'kesimpulan' => $data['kesimpulan'],
            'tindak_lanjut' => $data['tindak_lanjut'] ?? null,
        ]);

        AuditLog::record('lampiran.rapat.create', $rapat, "Menambahkan lampiran rapat ({$jenis}) pada {$laporan->kode_laporan}", $actor->id);

        return $rapat;
    }

    public function deleteRapat(LampiranRapat $rapat, User $actor): void
    {
        $kode = $rapat->kode_lampiran;
        $rapat->delete();
        AuditLog::record('lampiran.rapat.delete', null, "Menghapus lampiran rapat {$kode}", $actor->id);
    }

    public function storeMonev(Laporan $laporan, array $data, User $actor): LampiranMonev
    {
        $indikator = [];
        foreach ($data['indikator'] ?? [] as $row) {
            if (! is_array($row) || trim((string) ($row['indikator'] ?? '')) === '') {
                continue;
            }
            $target = $row['target'] ?? '';
            $realisasi = $row['realisasi'] ?? '';
            $persentase = $row['persentase'] ?? null;

            if (($persentase === null || $persentase === '') && is_numeric($target) && (float) $target > 0 && is_numeric($realisasi)) {
                $persentase = round(((float) $realisasi / (float) $target) * 100, 1);
            }

            $indikator[] = [
                'indikator' => trim((string) $row['indikator']),
                'target' => trim((string) $target),
                'realisasi' => trim((string) $realisasi),
                'persentase' => $persentase !== null && $persentase !== '' ? (string) $persentase : '-',
                'status' => trim((string) ($row['status'] ?? 'Tercapai')),
            ];
        }

        $monev = $laporan->lampiranMonevs()->create([
            'kode_lampiran' => $this->namaBerkasService->generateLampiranMonevKode($laporan),
            'periode_mulai' => $data['periode_mulai'],
            'periode_selesai' => $data['periode_selesai'],
            'indikator' => $indikator,
            'analisis' => $data['analisis'],
            'kendala' => $data['kendala'] ?? null,
            'rekomendasi' => $data['rekomendasi'],
        ]);

        AuditLog::record('lampiran.monev.create', $monev, "Menambahkan lampiran monev pada {$laporan->kode_laporan}", $actor->id);

        return $monev;
    }

    public function deleteMonev(LampiranMonev $monev, User $actor): void
    {
        $kode = $monev->kode_lampiran;
        $monev->delete();
        AuditLog::record('lampiran.monev.delete', null, "Menghapus lampiran monev {$kode}", $actor->id);
    }

    public function storeDokumen(Laporan $laporan, array $data, UploadedFile $file, User $actor): LampiranDokumen
    {
        $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'pdf';
        $fileName = $this->namaBerkasService->generateLampiranDokumenFileName(
            $laporan,
            $data['jenis_dokumen'],
            $data['judul_dokumen'],
            $ext
        );

        $folder = sprintf('laporan-%d', $laporan->id);
        $storedPath = $file->storeAs($folder, $fileName, 'lampiran_dokumen');
        $urutan = ((int) $laporan->lampiranDokumens()->max('urutan')) + 1;

        $dokumen = $laporan->lampiranDokumens()->create([
            'uploaded_by' => $actor->id,
            'jenis_dokumen' => $data['jenis_dokumen'],
            'judul_dokumen' => $data['judul_dokumen'],
            'keterangan' => $data['keterangan'] ?? null,
            'file_path' => $storedPath,
            'file_name_original' => $file->getClientOriginalName(),
            'file_name_sistem' => $fileName,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'urutan' => $urutan,
        ]);

        AuditLog::record('lampiran.dokumen.upload', $dokumen, "Mengunggah lampiran {$dokumen->jenis_dokumen}: {$dokumen->file_name_sistem}", $actor->id);

        return $dokumen;
    }

    public function reorderDokumen(LampiranDokumen $dokumen, string $direction): void
    {
        $siblings = LampiranDokumen::where('laporan_id', $dokumen->laporan_id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->values();

        $index = $siblings->search(fn (LampiranDokumen $item) => $item->id === $dokumen->id);
        if ($index === false) {
            return;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if (! isset($siblings[$swapIndex])) {
            return;
        }

        $orderedIds = $siblings->pluck('id')->all();
        [$orderedIds[$index], $orderedIds[$swapIndex]] = [$orderedIds[$swapIndex], $orderedIds[$index]];

        foreach ($orderedIds as $pos => $id) {
            LampiranDokumen::where('id', $id)->update(['urutan' => $pos + 1]);
        }
    }

    public function deleteDokumen(LampiranDokumen $dokumen, User $actor): void
    {
        $name = $dokumen->file_name_sistem;
        $dokumen->delete();
        AuditLog::record('lampiran.dokumen.delete', $dokumen, "Menghapus lampiran dokumen {$name}", $actor->id);
    }

    public function dokumenExists(LampiranDokumen $dokumen): bool
    {
        return Storage::disk('lampiran_dokumen')->exists($dokumen->file_path);
    }
}
