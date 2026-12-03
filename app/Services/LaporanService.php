<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Panduan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LaporanService
{
    public function __construct(
        private NamaBerkasService $namaBerkasService,
        private NotifikasiService $notifikasiService
    ) {}

    public function create(array $data, User $pembuat): Laporan
    {
        $panduanId = $this->resolveVerifiedPanduanId($data['panduan_id'] ?? null);
        $kategori = Kategori::findOrFail($data['kategori_id']);
        $tanggal = Carbon::parse($data['tanggal_laporan']);

        $kode = $this->namaBerkasService->generateKodeLaporan($kategori, $tanggal->year, $tanggal->month);

        $laporan = Laporan::create([
            'kode_laporan' => $kode,
            'panduan_id' => $panduanId,
            'lampiran_types' => $data['lampiran_types'] ?? [],
            'judul' => $data['judul'],
            'jenis_laporan' => $data['jenis_laporan'],
            'kategori_id' => $kategori->id,
            'pembuat_id' => $pembuat->id,
            'dasar_hukum' => $data['dasar_hukum'] ?? null,
            'pendahuluan' => $data['pendahuluan'],
            'tujuan' => $data['tujuan'],
            'pelaksanaan' => $data['pelaksanaan'],
            'hasil' => $data['hasil'],
            'kesimpulan' => $data['kesimpulan'],
            'saran' => $data['saran'] ?? null,
            'biodata_token' => $this->generateUniqueToken(),
            'biodata_link_active' => false,
            'tanggal_laporan' => $tanggal->toDateString(),
            'tahun' => $tanggal->year,
            'bulan' => $tanggal->month,
            'status' => 'draft',
            'tahap_saat_ini' => 1,
        ]);

        AuditLog::record('laporan.create', $laporan, "Membuat draft laporan {$laporan->kode_laporan}", $pembuat->id);

        return $laporan;
    }

    public function update(Laporan $laporan, array $data, User $pembuat, bool $isAutosave = false): Laporan
    {
        $panduanId = array_key_exists('panduan_id', $data)
            ? $this->resolveVerifiedPanduanId($data['panduan_id'])
            : $laporan->panduan_id;

        $tanggal = isset($data['tanggal_laporan'])
            ? Carbon::parse($data['tanggal_laporan'])
            : $laporan->tanggal_laporan;

        $laporan->update([
            'panduan_id' => $panduanId,
            'lampiran_types' => $data['lampiran_types'] ?? $laporan->lampiran_types ?? [],
            'judul' => $data['judul'] ?? $laporan->judul,
            'jenis_laporan' => $data['jenis_laporan'] ?? $laporan->jenis_laporan,
            'kategori_id' => $data['kategori_id'] ?? $laporan->kategori_id,
            'dasar_hukum' => array_key_exists('dasar_hukum', $data) ? $data['dasar_hukum'] : $laporan->dasar_hukum,
            'pendahuluan' => $data['pendahuluan'] ?? $laporan->pendahuluan,
            'tujuan' => $data['tujuan'] ?? $laporan->tujuan,
            'pelaksanaan' => $data['pelaksanaan'] ?? $laporan->pelaksanaan,
            'hasil' => $data['hasil'] ?? $laporan->hasil,
            'kesimpulan' => $data['kesimpulan'] ?? $laporan->kesimpulan,
            'saran' => array_key_exists('saran', $data) ? $data['saran'] : $laporan->saran,
            'tanggal_laporan' => $tanggal->toDateString(),
            'tahun' => $tanggal->year,
            'bulan' => $tanggal->month,
        ]);

        if (! $isAutosave) {
            AuditLog::record('laporan.update', $laporan, "Memperbarui isi laporan {$laporan->kode_laporan}", $pembuat->id);
        }

        return $laporan->fresh();
    }

    public function submitForReview(Laporan $laporan, User $pembuat): Laporan
    {
        if (! $laporan->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Hanya laporan berstatus Draft atau Revisi yang dapat diajukan ke review SPI.',
            ]);
        }

        $pendingBiodata = $laporan->lampiranBiodatas()
            ->where('status_verifikasi', 'menunggu_verifikasi')
            ->count();

        if ($pendingBiodata > 0) {
            throw ValidationException::withMessages([
                'biodata' => "Masih terdapat {$pendingBiodata} biodata peserta eksternal yang belum diverifikasi. Selesaikan verifikasi biodata terlebih dahulu sebelum mengirim laporan.",
            ]);
        }

        $laporan->update([
            'status' => 'menunggu_spi',
            'tahap_saat_ini' => 1,
            'biodata_link_active' => false,
            'submitted_at' => now(),
        ]);

        $laporan->load('pembuat');
        AuditLog::record('laporan.submit', $laporan, "Mengirim laporan {$laporan->kode_laporan} untuk pemeriksaan SPI", $pembuat->id);
        $this->notifikasiService->kirimLaporanMenungguReview($laporan, 'spi', 'SPI (Tahap 1)');

        return $laporan;
    }

    private function resolveVerifiedPanduanId(mixed $panduanId): ?int
    {
        if ($panduanId === null || $panduanId === '') {
            return null;
        }

        $panduan = Panduan::where('id', (int) $panduanId)->where('status', 'disetujui')->first();
        if (! $panduan) {
            throw ValidationException::withMessages([
                'panduan_id' => 'Panduan yang ditautkan harus berstatus disetujui oleh Kasubag.',
            ]);
        }

        return $panduan->id;
    }

    private function generateUniqueToken(): string
    {
        do {
            $token = Str::random(64);
        } while (Laporan::withTrashed()->where('biodata_token', $token)->exists());

        return $token;
    }
}
