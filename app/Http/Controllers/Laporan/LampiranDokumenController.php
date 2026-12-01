<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Laporan\StoreLampiranDokumenRequest;
use App\Models\AuditLog;
use App\Models\LampiranDokumen;
use App\Models\Laporan;
use App\Services\LampiranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LampiranDokumenController extends Controller
{
    public function __construct(
        private LampiranService $lampiranService
    ) {}

    public function index(Laporan $laporan): View
    {
        $this->authorize('update', $laporan);

        $laporan->load(['panduan.verifikator', 'lampiranDokumens.uploader']);

        return view('laporan.lampiran.dokumen', [
            'laporan' => $laporan,
            'dokumens' => $laporan->lampiranDokumens,
        ]);
    }

    public function store(StoreLampiranDokumenRequest $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);

        $dokumen = $this->lampiranService->storeDokumen(
            $laporan,
            $request->validated(),
            $request->file('file'),
            $request->user()
        );

        return back()->with('status', "Dokumen {$dokumen->file_name_sistem} berhasil diunggah ke lampiran.");
    }

    public function reorder(Request $request, Laporan $laporan, LampiranDokumen $dokumen): RedirectResponse
    {
        $this->authorize('update', $laporan);
        abort_unless($dokumen->laporan_id === $laporan->id, 404);

        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];
        $this->lampiranService->reorderDokumen($dokumen, $direction);

        return back()->with('status', 'Urutan dokumen lampiran diperbarui.');
    }

    public function preview(LampiranDokumen $dokumen): StreamedResponse
    {
        $this->authorize('view', $dokumen->laporan);

        if (! $this->lampiranService->dokumenExists($dokumen)) {
            abort(404, 'Berkas dokumen lampiran tidak ditemukan.');
        }

        return Storage::disk('lampiran_dokumen')->response($dokumen->file_path, $dokumen->file_name_sistem, [
            'Content-Type' => $dokumen->mime_type,
            'Content-Disposition' => 'inline; filename="' . $dokumen->file_name_sistem . '"',
        ]);
    }

    public function download(Request $request, LampiranDokumen $dokumen): StreamedResponse
    {
        $this->authorize('view', $dokumen->laporan);

        if (! $this->lampiranService->dokumenExists($dokumen)) {
            abort(404, 'Berkas dokumen lampiran tidak ditemukan.');
        }

        AuditLog::record('lampiran.dokumen.download', $dokumen, "Mengunduh dokumen lampiran {$dokumen->file_name_sistem}", $request->user()->id);

        return Storage::disk('lampiran_dokumen')->download($dokumen->file_path, $dokumen->file_name_sistem);
    }

    public function destroy(Request $request, Laporan $laporan, LampiranDokumen $dokumen): RedirectResponse
    {
        $this->authorize('update', $laporan);
        abort_unless($dokumen->laporan_id === $laporan->id, 404);

        $this->lampiranService->deleteDokumen($dokumen, $request->user());

        return back()->with('status', 'Dokumen lampiran berhasil dihapus.');
    }
}
