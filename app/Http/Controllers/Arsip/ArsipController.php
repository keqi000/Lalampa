<?php

namespace App\Http\Controllers\Arsip;

use App\Http\Controllers\Controller;
use App\Http\Requests\Arsip\StoreArsipRequest;
use App\Models\Arsip;
use App\Models\AuditLog;
use App\Models\Kategori;
use App\Services\ArsipService;
use App\Services\NamaBerkasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArsipController extends Controller
{
    public function __construct(
        private ArsipService $arsipService,
        private NamaBerkasService $namaBerkasService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Arsip::class);

        $filters = $request->only(['q', 'kategori_id', 'tahun', 'bulan', 'ext', 'sort']);
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 50], true) ? $perPage : 10;
        $arsips = $this->arsipService->search($filters, $perPage);
        $kategoris = Kategori::with('parent')
            ->whereHas('arsips', fn ($query) => $query->whereNotNull('laporan_id'))
            ->ordered()
            ->get();
        $tahunOptions = Arsip::whereNotNull('laporan_id')
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun');
        if ($tahunOptions->isEmpty()) {
            $tahunOptions = collect([now()->year]);
        }

        return view('arsip.index', compact('arsips', 'kategoris', 'tahunOptions', 'filters'));
    }

    public function create(): View
    {
        $this->authorize('create', Arsip::class);

        $kategoris = Kategori::with('parent')->ordered()->get();
        $instansiKode = $this->namaBerkasService->instansiKode();

        return view('arsip.create', compact('kategoris', 'instansiKode'));
    }

    public function store(StoreArsipRequest $request): RedirectResponse
    {
        $this->authorize('create', Arsip::class);

        $arsip = $this->arsipService->store(
            $request->validated(),
            $request->file('file'),
            $request->user()
        );

        return redirect()
            ->route('arsip.show', $arsip)
            ->with('status', "Berkas berhasil diarsipkan dengan kode {$arsip->kode_berkas}.");
    }

    public function show(Arsip $arsip): View
    {
        $this->authorize('view', $arsip);

        $arsip->load(['kategori.parent', 'user', 'laporan']);
        $fileReady = $this->arsipService->fileExists($arsip);

        return view('arsip.show', compact('arsip', 'fileReady'));
    }

    public function destroy(Request $request, Arsip $arsip): RedirectResponse
    {
        $this->authorize('delete', $arsip);

        $kode = $arsip->kode_berkas;
        $arsip->delete();
        AuditLog::record('arsip.delete', $arsip, "Menghapus arsip {$kode}", $request->user()->id);

        return redirect()
            ->route('arsip.index')
            ->with('status', "Arsip {$kode} telah dipindahkan ke tempat sampah.");
    }
}
