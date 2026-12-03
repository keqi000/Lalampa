<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Models\LampiranBiodata;
use App\Models\LampiranType;
use App\Models\Laporan;
use App\Services\BiodataLinkService;
use App\Services\LampiranFieldService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LampiranBiodataController extends Controller
{
    public function __construct(
        private BiodataLinkService $biodataLinkService,
        private LampiranFieldService $lampiranFieldService
    ) {}

    public function index(Laporan $laporan): View
    {
        $this->authorize('verifyBiodata', $laporan);

        $laporan->load(['panduan.verifikator', 'lampiranBiodatas.verifikator']);
        $biodataType = LampiranType::where('slug', 'biodata')->firstOrFail();
        $externalUrl = $laporan->biodata_token
            ? route('eksternal.biodata.form', ['token' => $laporan->biodata_token])
            : null;
        $qrSvg = $externalUrl ? $this->biodataLinkService->makeQrSvg($externalUrl, 168) : null;

        return view('laporan.lampiran.biodata', compact('laporan', 'externalUrl', 'qrSvg', 'biodataType'));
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

        if (! $request->has('values')) {
            $legacyKeys = ['nama_lengkap', 'nip_nik', 'jabatan', 'pangkat_golongan', 'unit_kerja_instansi', 'no_hp', 'email', 'alamat_instansi', 'peran_kegiatan'];
            $request->merge(['values' => $request->only($legacyKeys)]);
        }
        $rules = array_merge(
            $this->lampiranFieldService->validationRules(
                $biodata->field_schema ?: LampiranType::where('slug', 'biodata')->firstOrFail()->fields,
                'values',
                true
            ),
            [
                'status_verifikasi' => ['required', 'in:menunggu_verifikasi,disetujui,ditolak'],
                'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
            ]
        );
        $validated = $request->validate($rules);

        $this->biodataLinkService->updateAndVerify($biodata, $validated, $request->user());

        return back()->with('status', "Data biodata {$biodata->nama_lengkap} berhasil diperbarui.");
    }

    public function downloadFile(Laporan $laporan, LampiranBiodata $biodata, string $fieldPath): StreamedResponse
    {
        $this->authorize('view', $laporan);
        abort_unless($biodata->laporan_id === $laporan->id, 404);

        $type = LampiranType::where('slug', 'biodata')->firstOrFail();
        $fields = $biodata->field_schema ?: $type->fields;
        $file = $this->lampiranFieldService->storedFileForPath($fields, $biodata->values ?? [], $fieldPath);
        abort_unless($file !== null, 404);
        abort_unless(Storage::disk('lampiran_dokumen')->exists($file['path']), 404);

        return Storage::disk('lampiran_dokumen')->download($file['path'], $file['name']);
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

        $fields = $biodata->field_schema ?: LampiranType::where('slug', 'biodata')->firstOrFail()->fields;
        $this->lampiranFieldService->deleteUploads($fields, $biodata->values ?? []);
        $biodata->delete();

        return back()->with('status', 'Entri biodata peserta dihapus.');
    }
}
