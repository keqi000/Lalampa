<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Arsip\UpdateArsipRequest;
use App\Models\Arsip;
use App\Models\AuditLog;
use App\Models\Kategori;
use App\Services\ArsipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArsipAdminController extends Controller
{
    public function __construct(
        private ArsipService $arsipService
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $trashed = $request->query('trashed') === '1';
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 50], true) ? $perPage : 10;

        $arsips = Arsip::with(['kategori', 'user'])
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->search($q)
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        $kategoris = Kategori::with('parent')->ordered()->get();
        $trashedCount = Arsip::onlyTrashed()->count();

        return view('admin.arsip.index', compact('arsips', 'kategoris', 'q', 'trashed', 'trashedCount'));
    }

    public function update(UpdateArsipRequest $request, Arsip $arsip): RedirectResponse
    {
        $this->arsipService->updateMetadata($arsip, $request->validated(), $request->user());

        return back()->with('status', "Metadata arsip {$arsip->kode_berkas} berhasil diperbarui.");
    }

    public function destroy(Request $request, Arsip $arsip): RedirectResponse
    {
        $kode = $arsip->kode_berkas;
        $arsip->delete();
        AuditLog::record('admin.arsip.delete', $arsip, "Admin soft-delete arsip {$kode}", $request->user()->id);

        return back()->with('status', "Arsip {$kode} dipindahkan ke arsip terhapus.");
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $arsip = Arsip::onlyTrashed()->findOrFail($id);
        $arsip->restore();
        AuditLog::record('admin.arsip.restore', $arsip, "Admin memulihkan arsip {$arsip->kode_berkas}", $request->user()->id);

        return back()->with('status', "Arsip {$arsip->kode_berkas} berhasil dipulihkan.");
    }
}
