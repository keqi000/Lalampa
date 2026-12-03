<?php

namespace App\Services;

use App\Models\Arsip;
use App\Models\AuditLog;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ArsipService
{
    public function __construct(
        private NamaBerkasService $namaBerkasService
    ) {}

    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Arsip::with(['kategori.parent', 'user', 'laporan'])
            ->whereNotNull('laporan_id')
            ->search($filters['q'] ?? null);

        if (! empty($filters['kategori_id'])) {
            $kategoriId = (int) $filters['kategori_id'];
            $childIds = Kategori::where('parent_id', $kategoriId)->pluck('id')->all();
            $query->whereIn('kategori_id', array_merge([$kategoriId], $childIds));
        }

        if (! empty($filters['tahun'])) {
            $query->where('tahun', (int) $filters['tahun']);
        }

        if (! empty($filters['bulan'])) {
            $query->where('bulan', (int) $filters['bulan']);
        }

        if (! empty($filters['ext'])) {
            $ext = strtolower((string) $filters['ext']);
            $query->where('file_name_sistem', 'like', '%.' . $ext);
        }

        match ($filters['sort'] ?? 'terbaru') {
            'nama_asc' => $query->orderBy('judul', 'asc'),
            'populer' => $query->orderByDesc('download_count')->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    public function store(array $data, UploadedFile $file, User $user): Arsip
    {
        $kategori = Kategori::findOrFail($data['kategori_id']);
        $tahun = (int) $data['tahun'];
        $bulan = (int) $data['bulan'];
        $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'pdf';

        $naming = $this->namaBerkasService->generateArsipNaming($kategori, $data['judul'], $tahun, $bulan, $ext);
        $folder = sprintf('%04d/%02d', $tahun, $bulan);
        $storedPath = $file->storeAs($folder, $naming['file_name_sistem'], 'arsip');

        $arsip = Arsip::create([
            'kode_berkas' => $naming['kode_berkas'],
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'kategori_id' => $kategori->id,
            'user_id' => $user->id,
            'file_path' => $storedPath,
            'file_name_original' => $file->getClientOriginalName(),
            'file_name_sistem' => $naming['file_name_sistem'],
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'tahun' => $tahun,
            'bulan' => $bulan,
        ]);

        AuditLog::record('arsip.upload', $arsip, "Mengunggah berkas arsip {$arsip->kode_berkas}", $user->id);

        return $arsip;
    }

    public function updateMetadata(Arsip $arsip, array $data, User $actor): Arsip
    {
        $arsip->update([
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'kategori_id' => $data['kategori_id'],
            'tahun' => (int) $data['tahun'],
            'bulan' => (int) $data['bulan'],
        ]);

        AuditLog::record('arsip.update', $arsip, "Memperbarui metadata arsip {$arsip->kode_berkas}", $actor->id);

        return $arsip->fresh();
    }

    public function recordDownload(Arsip $arsip, User $user): void
    {
        $arsip->increment('download_count');
        AuditLog::record('arsip.download', $arsip, "Mengunduh berkas {$arsip->kode_berkas}", $user->id);
    }

    public function fileExists(Arsip $arsip): bool
    {
        return Storage::disk('arsip')->exists($arsip->file_path);
    }
}
