<?php

namespace App\Http\Controllers\Panduan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panduan\VerifyPanduanRequest;
use App\Models\Panduan;
use App\Services\PanduanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifikasiPanduanController extends Controller
{
    public function __construct(
        private PanduanService $panduanService
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'menunggu');
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 50], true) ? $perPage : 10;

        $menungguCount = Panduan::where('status', 'menunggu_kasubag')->count();
        $riwayatCount = Panduan::whereIn('status', ['disetujui', 'revisi', 'ditolak'])->count();

        $panduans = Panduan::with(['kategori', 'pembuat', 'verifikator'])
            ->when($tab === 'menunggu', fn ($q) => $q->where('status', 'menunggu_kasubag')->orderBy('created_at'))
            ->when($tab !== 'menunggu', fn ($q) => $q->whereIn('status', ['disetujui', 'revisi', 'ditolak'])->orderByDesc('verified_at'))
            ->paginate($perPage)
            ->withQueryString();

        return view('panduan.verifikasi', compact('panduans', 'tab', 'menungguCount', 'riwayatCount'));
    }

    public function process(VerifyPanduanRequest $request, Panduan $panduan): RedirectResponse
    {
        $this->authorize('verify', $panduan);

        $validated = $request->validated();
        $updated = $this->panduanService->verify(
            $panduan,
            $validated['aksi'],
            $validated['catatan_kasubag'] ?? null,
            $request->user()
        );

        return redirect()
            ->route('panduan.verifikasi.index')
            ->with('status', "Panduan {$updated->kode_panduan} telah diperbarui ke status: {$updated->statusLabel()}.");
    }
}
