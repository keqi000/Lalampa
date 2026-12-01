<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Laporan\StoreLampiranMonevRequest;
use App\Http\Requests\Laporan\StoreLampiranRapatRequest;
use App\Models\LampiranMonev;
use App\Models\LampiranRapat;
use App\Models\Laporan;
use App\Services\LampiranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LampiranController extends Controller
{
    public function __construct(
        private LampiranService $lampiranService
    ) {}

    public function rapatRutin(Laporan $laporan): View
    {
        $this->authorize('update', $laporan);
        $laporan->load(['panduan.verifikator', 'lampiranRapatRutin']);

        return view('laporan.lampiran.rapat-rutin', [
            'laporan' => $laporan,
            'rapats' => $laporan->lampiranRapatRutin,
        ]);
    }

    public function storeRapatRutin(StoreLampiranRapatRequest $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);
        $this->lampiranService->storeRapat($laporan, 'rutin', $request->validated(), $request->user());

        return back()->with('status', 'Berita acara Rapat Rutin berhasil ditambahkan.');
    }

    public function rapatTidakRutin(Laporan $laporan): View
    {
        $this->authorize('update', $laporan);
        $laporan->load(['panduan.verifikator', 'lampiranRapatTidakRutin']);

        return view('laporan.lampiran.rapat-tidak-rutin', [
            'laporan' => $laporan,
            'rapats' => $laporan->lampiranRapatTidakRutin,
        ]);
    }

    public function storeRapatTidakRutin(StoreLampiranRapatRequest $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);
        $this->lampiranService->storeRapat($laporan, 'tidak_rutin', $request->validated(), $request->user());

        return back()->with('status', 'Berita acara Rapat Tidak Rutin berhasil ditambahkan.');
    }

    public function destroyRapat(Request $request, Laporan $laporan, LampiranRapat $rapat): RedirectResponse
    {
        $this->authorize('update', $laporan);
        abort_unless($rapat->laporan_id === $laporan->id, 404);

        $this->lampiranService->deleteRapat($rapat, $request->user());

        return back()->with('status', 'Lampiran berita acara rapat dihapus.');
    }

    public function monev(Laporan $laporan): View
    {
        $this->authorize('update', $laporan);
        $laporan->load(['panduan.verifikator', 'lampiranMonevs']);

        return view('laporan.lampiran.monev', [
            'laporan' => $laporan,
            'monevs' => $laporan->lampiranMonevs,
        ]);
    }

    public function storeMonev(StoreLampiranMonevRequest $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);
        $this->lampiranService->storeMonev($laporan, $request->validated(), $request->user());

        return back()->with('status', 'Lampiran Monitoring & Evaluasi berhasil disimpan.');
    }

    public function destroyMonev(Request $request, Laporan $laporan, LampiranMonev $monev): RedirectResponse
    {
        $this->authorize('update', $laporan);
        abort_unless($monev->laporan_id === $laporan->id, 404);

        $this->lampiranService->deleteMonev($monev, $request->user());

        return back()->with('status', 'Lampiran Monitoring & Evaluasi dihapus.');
    }
}
