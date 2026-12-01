<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Laporan\StoreLaporanRequest;
use App\Http\Requests\Laporan\UpdateLaporanRequest;
use App\Models\AuditLog;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Panduan;
use App\Services\LaporanService;
use App\Services\NamaBerkasService;
use App\Services\PdfGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(
        private LaporanService $laporanService,
        private PdfGeneratorService $pdfGeneratorService,
        private NamaBerkasService $namaBerkasService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Laporan::class);

        $user = $request->user();
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));
        $scope = $request->query('scope', 'saya');

        $laporans = Laporan::with(['kategori', 'panduan', 'pembuat'])
            ->withCount([
                'lampiranBiodatas as pending_biodata_count' => fn ($sub) => $sub->where('status_verifikasi', 'menunggu_verifikasi'),
                'lampiranDokumens',
            ])
            ->when($scope === 'saya' || $user->role === 'pembuat', fn ($query) => $query->where('pembuat_id', $user->id))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $sub->where('judul', 'like', $like)
                    ->orWhere('kode_laporan', 'like', $like);
            }))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('laporan.index', compact('laporans', 'status', 'q', 'scope'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Laporan::class);

        $kategoris = Kategori::with('parent')->ordered()->get();
        $panduans = Panduan::with('kategori')
            ->approved()
            ->orderByDesc('verified_at')
            ->get();

        $selectedPanduan = null;
        if ($request->filled('panduan_id')) {
            $selectedPanduan = $panduans->firstWhere('id', (int) $request->query('panduan_id'));
        }

        return view('laporan.create', compact('kategoris', 'panduans', 'selectedPanduan'));
    }

    public function store(StoreLaporanRequest $request): RedirectResponse
    {
        $this->authorize('create', Laporan::class);

        $laporan = $this->laporanService->create($request->validated(), $request->user());

        if ($request->input('after_save') === 'lampiran') {
            return redirect()
                ->route('laporan.lampiran.rapat-rutin', $laporan)
                ->with('status', "Draft laporan {$laporan->kode_laporan} tersimpan. Lanjutkan melengkapi lampiran.");
        }

        return redirect()
            ->route('laporan.edit', $laporan)
            ->with('status', "Draft laporan {$laporan->kode_laporan} berhasil disimpan.");
    }

    public function show(Laporan $laporan): View
    {
        $this->authorize('view', $laporan);

        $laporan->load([
            'pembuat',
            'kategori.parent',
            'panduan.verifikator',
            'lampiranRapats',
            'lampiranMonevs',
            'lampiranBiodatas.verifikator',
            'lampiranDokumens.uploader',
            'persetujuans.reviewer',
            'persetujuans.instrumenResults.instrumenReview',
            'arsip',
        ]);

        $latestSpi = $laporan->persetujuans
            ->where('tahap', 1)
            ->sortByDesc('reviewed_at')
            ->first();

        return view('laporan.show', compact('laporan', 'latestSpi'));
    }

    public function edit(Laporan $laporan): View
    {
        $this->authorize('update', $laporan);

        $laporan->load(['panduan', 'persetujuans.reviewer', 'persetujuans.instrumenResults.instrumenReview']);
        $kategoris = Kategori::with('parent')->ordered()->get();
        $panduans = Panduan::with('kategori')->approved()->orderByDesc('verified_at')->get();
        $latestRevision = $laporan->persetujuans->where('aksi', 'revisi')->sortByDesc('reviewed_at')->first();

        return view('laporan.edit', compact('laporan', 'kategoris', 'panduans', 'latestRevision'));
    }

    public function update(UpdateLaporanRequest $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);

        $this->laporanService->update($laporan, $request->validated(), $request->user(), false);

        if ($request->input('after_save') === 'lampiran') {
            return redirect()
                ->route('laporan.lampiran.rapat-rutin', $laporan)
                ->with('status', 'Perubahan laporan tersimpan. Lanjutkan ke tahap lampiran.');
        }

        return redirect()
            ->route('laporan.edit', $laporan)
            ->with('status', 'Draft laporan berhasil diperbarui.');
    }

    public function autosave(Request $request, Laporan $laporan): JsonResponse
    {
        $this->authorize('update', $laporan);

        $data = $request->only([
            'panduan_id',
            'judul',
            'jenis_laporan',
            'kategori_id',
            'tanggal_laporan',
            'dasar_hukum',
            'pendahuluan',
            'tujuan',
            'pelaksanaan',
            'hasil',
            'kesimpulan',
            'saran',
        ]);

        // Only update fields that are non-empty so partial typing never breaks non-null columns.
        $filtered = array_filter($data, fn ($val, $key) => $val !== null && ($val !== '' || in_array($key, ['panduan_id', 'dasar_hukum', 'saran'], true)), ARRAY_FILTER_USE_BOTH);

        $this->laporanService->update($laporan, $filtered, $request->user(), true);

        return response()->json([
            'saved' => true,
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    public function submit(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);

        $this->laporanService->submitForReview($laporan, $request->user());

        return redirect()
            ->route('laporan.show', $laporan)
            ->with('status', "Laporan {$laporan->kode_laporan} telah dikirim ke SPI untuk pemeriksaan tahap 1.");
    }

    public function previewPdf(Laporan $laporan): Response|StreamedResponse
    {
        $this->authorize('view', $laporan);

        if ($laporan->status === 'disetujui' && $laporan->generated_pdf_path && Storage::disk('laporan_resmi')->exists($laporan->generated_pdf_path)) {
            $name = $this->namaBerkasService->generateLaporanPdfFileName($laporan);

            return Storage::disk('laporan_resmi')->response($laporan->generated_pdf_path, $name, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $name . '"',
            ]);
        }

        $pdf = $this->pdfGeneratorService->build($laporan);
        $name = $this->namaBerkasService->generateLaporanPdfFileName($laporan);

        return $pdf->stream($name);
    }

    public function downloadPdf(Request $request, Laporan $laporan): Response|StreamedResponse
    {
        $this->authorize('view', $laporan);

        $name = $this->namaBerkasService->generateLaporanPdfFileName($laporan);
        AuditLog::record('laporan.pdf.download', $laporan, "Mengunduh PDF laporan {$laporan->kode_laporan}", $request->user()->id);

        if ($laporan->status === 'disetujui' && $laporan->generated_pdf_path && Storage::disk('laporan_resmi')->exists($laporan->generated_pdf_path)) {
            return Storage::disk('laporan_resmi')->download($laporan->generated_pdf_path, $name);
        }

        return $this->pdfGeneratorService->build($laporan)->download($name);
    }

    public function destroy(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('delete', $laporan);

        $kode = $laporan->kode_laporan;
        $laporan->delete();
        AuditLog::record('laporan.delete', $laporan, "Menghapus draft laporan {$kode}", $request->user()->id);

        return redirect()
            ->route('laporan.index')
            ->with('status', "Laporan {$kode} berhasil dihapus.");
    }
}
