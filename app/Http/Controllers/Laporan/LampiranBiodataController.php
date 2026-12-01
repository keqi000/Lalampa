<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Models\LampiranBiodata;
use App\Models\Laporan;
use App\Services\BiodataLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LampiranBiodataController extends Controller
{
    public function __construct(
        private BiodataLinkService $biodataLinkService
    ) {}

    public function index(Laporan $laporan): View
    {
        $this->authorize('verifyBiodata', $laporan);

        $laporan->load(['panduan.verifikator', 'lampiranBiodatas.verifikator']);
        $externalUrl = $laporan->biodata_token
            ? route('eksternal.biodata.form', ['token' => $laporan->biodata_token])
            : null;
        $qrSvg = $externalUrl ? $this->biodataLinkService->makeQrSvg($externalUrl, 168) : null;

        return view('laporan.lampiran.biodata', compact('laporan', 'externalUrl', 'qrSvg'));
    }

    public function updateLink(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('verifyBiodata', $laporan);

        $validated = $request->validate([
            'biodata_link_active' => ['nullable', 'boolean'],
            'biodata_link_expires_at' => ['nullable', 'date'],
        ]);

        $this->biodataLinkService->updateLinkSettings(
            $laporan,
            $request->boolean('biodata_link_active'),
            $validated['biodata_link_expires_at'] ?? null,
            $request->user()
        );

        return back()->with('status', 'Pengaturan tautan biodata peserta berhasil diperbarui.');
    }

    public function regenerateToken(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('verifyBiodata', $laporan);

        $this->biodataLinkService->regenerateToken($laporan, $request->user());

        return back()->with('status', 'Token tautan biodata diperbarui. Tautan lama tidak lagi berlaku.');
    }

    public function verify(Request $request, Laporan $laporan, LampiranBiodata $biodata): RedirectResponse
    {
        $this->authorize('verifyBiodata', $laporan);
        abort_unless($biodata->laporan_id === $laporan->id, 404);

        $validated = $request->validate([
            'nama_lengkap' => ['sometimes', 'required', 'string', 'max:150'],
            'nip_nik' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['sometimes', 'required', 'string', 'max:150'],
            'pangkat_golongan' => ['nullable', 'string', 'max:100'],
            'unit_kerja_instansi' => ['sometimes', 'required', 'string', 'max:200'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'alamat_instansi' => ['nullable', 'string', 'max:500'],
            'peran_kegiatan' => ['nullable', 'string', 'max:100'],
            'status_verifikasi' => ['required', 'in:menunggu_verifikasi,disetujui,ditolak'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
        ]);

        $this->biodataLinkService->updateAndVerify($biodata, $validated, $request->user());

        return back()->with('status', "Data biodata {$biodata->nama_lengkap} berhasil diperbarui.");
    }

    public function approveAll(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('verifyBiodata', $laporan);

        $count = $this->biodataLinkService->approveAllPending($laporan, $request->user());

        return back()->with('status', $count > 0
            ? "{$count} data biodata peserta telah disetujui dan siap masuk lampiran PDF."
            : 'Tidak ada biodata peserta yang menunggu verifikasi.');
    }

    public function destroy(Laporan $laporan, LampiranBiodata $biodata): RedirectResponse
    {
        $this->authorize('verifyBiodata', $laporan);
        abort_unless($biodata->laporan_id === $laporan->id, 404);

        $biodata->delete();

        return back()->with('status', 'Entri biodata peserta dihapus.');
    }
}
