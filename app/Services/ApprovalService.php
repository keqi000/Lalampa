<?php

namespace App\Services;

use App\Models\Arsip;
use App\Models\AuditLog;
use App\Models\InstrumenReview;
use App\Models\Laporan;
use App\Models\Persetujuan;
use App\Models\PersetujuanInstrumen;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ApprovalService
{
    public function __construct(
        private PdfGeneratorService $pdfGeneratorService,
        private NamaBerkasService $namaBerkasService,
        private NotifikasiService $notifikasiService
    ) {}

    public function process(Laporan $laporan, User $reviewer, string $aksi, ?string $catatan, array $checklistInput = []): Persetujuan
    {
        $tahap = $this->resolveStage($laporan, $reviewer);
        $tahapLabel = match ($tahap) {
            1 => 'SPI (Tahap 1)',
            2 => 'Kasubag (Tahap 2)',
            3 => 'Kepala BPMP (Tahap 3)',
        };

        $instrumenKurang = [];
        $activeInstruments = collect();

        if ($tahap === 1) {
            $activeInstruments = InstrumenReview::activeOrdered()->get();
            foreach ($activeInstruments as $instrumen) {
                $entry = $checklistInput[$instrumen->id] ?? null;
                if (! is_array($entry) || ! array_key_exists('is_lengkap', $entry)) {
                    throw ValidationException::withMessages([
                        "checklist.{$instrumen->id}" => "Instrumen {$instrumen->kode} wajib dinilai sebelum keputusan diambil.",
                    ]);
                }

                $isLengkap = filter_var($entry['is_lengkap'], FILTER_VALIDATE_BOOLEAN);
                if (! $isLengkap) {
                    $note = trim((string) ($entry['catatan_item'] ?? ''));
                    $label = "{$instrumen->kode}: {$instrumen->pertanyaan_instrumen}";
                    if ($note !== '') {
                        $label .= " ({$note})";
                    }
                    $instrumenKurang[] = $label;

                    if ($aksi === 'setuju' && $instrumen->wajib) {
                        throw ValidationException::withMessages([
                            'aksi' => "Laporan belum dapat disetujui ke Kasubag karena instrumen wajib {$instrumen->kode} belum lengkap. Pilih Minta Revisi.",
                        ]);
                    }
                }
            }
        }

        if (in_array($aksi, ['revisi', 'tolak'], true) && trim((string) $catatan) === '') {
            throw ValidationException::withMessages([
                'catatan' => 'Catatan wajib diisi ketika meminta revisi atau menolak laporan.',
            ]);
        }

        $persetujuan = DB::transaction(function () use ($laporan, $reviewer, $tahap, $aksi, $catatan, $activeInstruments, $checklistInput) {
            $persetujuan = Persetujuan::create([
                'laporan_id' => $laporan->id,
                'tahap' => $tahap,
                'reviewer_id' => $reviewer->id,
                'aksi' => $aksi,
                'catatan' => $catatan,
                'reviewed_at' => now(),
            ]);

            if ($tahap === 1) {
                foreach ($activeInstruments as $instrumen) {
                    $entry = $checklistInput[$instrumen->id];
                    PersetujuanInstrumen::create([
                        'persetujuan_id' => $persetujuan->id,
                        'instrumen_review_id' => $instrumen->id,
                        'is_lengkap' => filter_var($entry['is_lengkap'], FILTER_VALIDATE_BOOLEAN),
                        'catatan_item' => trim((string) ($entry['catatan_item'] ?? '')) ?: null,
                    ]);
                }
            }

            if ($aksi === 'setuju') {
                if ($tahap === 1) {
                    $laporan->update(['status' => 'menunggu_kasubag', 'tahap_saat_ini' => 2]);
                } elseif ($tahap === 2) {
                    $laporan->update(['status' => 'menunggu_kepala', 'tahap_saat_ini' => 3]);
                } else {
                    $laporan->update([
                        'status' => 'disetujui',
                        'tahap_saat_ini' => 3,
                        'approved_at' => now(),
                    ]);
                    $this->finalizeAndArchive($laporan->fresh());
                }
            } elseif ($aksi === 'revisi') {
                $laporan->update(['status' => 'revisi', 'tahap_saat_ini' => 1]);
            } else {
                $laporan->update(['status' => 'ditolak']);
            }

            AuditLog::record(
                "persetujuan.tahap{$tahap}.{$aksi}",
                $laporan,
                "Reviewer {$reviewer->name} ({$reviewer->role}) memilih {$aksi} pada {$laporan->kode_laporan}",
                $reviewer->id
            );

            return $persetujuan;
        });

        $laporan->refresh()->load('pembuat');

        if ($aksi === 'setuju') {
            if ($tahap === 1) {
                $this->notifikasiService->kirimLaporanDisetujui($laporan, $tahapLabel, false);
                $this->notifikasiService->kirimLaporanMenungguReview($laporan, 'kasubag', 'Kasubag (Tahap 2)');
            } elseif ($tahap === 2) {
                $this->notifikasiService->kirimLaporanDisetujui($laporan, $tahapLabel, false);
                $this->notifikasiService->kirimLaporanMenungguReview($laporan, 'kepala_bpmp', 'Kepala BPMP (Tahap 3)');
            } else {
                $this->notifikasiService->kirimLaporanDisetujui($laporan, $tahapLabel, true);
            }
        } elseif ($aksi === 'revisi') {
            $this->notifikasiService->kirimLaporanDirevisi($laporan, $tahapLabel, (string) $catatan, $instrumenKurang);
        } else {
            $this->notifikasiService->kirimLaporanDitolak($laporan, $tahapLabel, (string) $catatan);
        }

        return $persetujuan;
    }

    private function resolveStage(Laporan $laporan, User $reviewer): int
    {
        return match (true) {
            $reviewer->role === 'spi' && $laporan->status === 'menunggu_spi' => 1,
            $reviewer->role === 'kasubag' && $laporan->status === 'menunggu_kasubag' => 2,
            $reviewer->role === 'kepala_bpmp' && $laporan->status === 'menunggu_kepala' => 3,
            default => throw ValidationException::withMessages([
                'status' => 'Laporan ini tidak berada pada tahap persetujuan yang sesuai dengan peran Anda.',
            ]),
        };
    }

    private function finalizeAndArchive(Laporan $laporan): void
    {
        $stored = $this->pdfGeneratorService->storeFinalPdf($laporan);
        $laporan->update(['generated_pdf_path' => $stored['path']]);

        $arsipFolder = sprintf('%04d/%02d/%s', $laporan->tahun, $laporan->bulan, $stored['file_name']);
        Storage::disk('arsip')->put($arsipFolder, $stored['bytes']);

        $existing = Arsip::withTrashed()->where('laporan_id', $laporan->id)->first();
        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update([
                'judul' => $laporan->judul,
                'file_path' => $arsipFolder,
                'file_name_original' => $stored['file_name'],
                'file_name_sistem' => $stored['file_name'],
                'mime_type' => 'application/pdf',
                'file_size' => $stored['size'],
            ]);

            return;
        }

        $kategori = $laporan->kategori;
        $naming = $this->namaBerkasService->generateArsipNaming($kategori, $laporan->judul, $laporan->tahun, $laporan->bulan, 'pdf');

        Arsip::create([
            'kode_berkas' => $naming['kode_berkas'],
            'judul' => $laporan->judul,
            'deskripsi' => "Arsip otomatis dari laporan resmi {$laporan->kode_laporan} yang disahkan oleh Kepala BPMP.",
            'kategori_id' => $laporan->kategori_id,
            'user_id' => $laporan->pembuat_id,
            'laporan_id' => $laporan->id,
            'file_path' => $arsipFolder,
            'file_name_original' => $stored['file_name'],
            'file_name_sistem' => $stored['file_name'],
            'mime_type' => 'application/pdf',
            'file_size' => $stored['size'],
            'tahun' => $laporan->tahun,
            'bulan' => $laporan->bulan,
        ]);
    }
}
