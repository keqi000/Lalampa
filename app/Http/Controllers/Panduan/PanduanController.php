<?php

namespace App\Http\Controllers\Panduan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panduan\StorePanduanRequest;
use App\Models\AuditLog;
use App\Models\Kategori;
use App\Models\Panduan;
use App\Services\PanduanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PanduanController extends Controller
{
    public function __construct(
        private PanduanService $panduanService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Panduan::class);

        $user = $request->user();
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));
        $scope = $request->query('scope', $user->role === 'pembuat' ? 'saya' : 'semua');
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 50], true) ? $perPage : 10;

        $panduans = Panduan::with(['kategori', 'pembuat', 'verifikator'])
            ->withCount('laporans')
            ->when($scope === 'saya', fn ($query) => $query->where('pembuat_id', $user->id))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $sub->where('judul_kegiatan', 'like', $like)
                    ->orWhere('kode_panduan', 'like', $like)
                    ->orWhere('file_name_sistem', 'like', $like);
            }))
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('panduan.index', compact('panduans', 'status', 'q', 'scope'));
    }

    public function create(): View
    {
        $this->authorize('create', Panduan::class);

        $kategoris = Kategori::with('parent')->ordered()->get();

        return view('panduan.create', compact('kategoris'));
    }

    public function store(StorePanduanRequest $request): RedirectResponse
    {
        $this->authorize('create', Panduan::class);

        $panduan = $this->panduanService->create(
            $request->validated(),
            $request->file('file'),
            $request->user()
        );

        return redirect()
            ->route('panduan.show', $panduan)
            ->with('status', "Panduan {$panduan->kode_panduan} berhasil diunggah dan diteruskan ke Kasubag untuk verifikasi.");
    }

    public function show(Panduan $panduan): View
    {
        $this->authorize('view', $panduan);

        $panduan->load(['kategori.parent', 'pembuat', 'verifikator', 'laporans']);
        $fileReady = Storage::disk('panduan')->exists($panduan->file_path);

        return view('panduan.show', compact('panduan', 'fileReady'));
    }

    public function edit(Panduan $panduan): View
    {
        $this->authorize('update', $panduan);

        $kategoris = Kategori::with('parent')->ordered()->get();

        return view('panduan.edit', compact('panduan', 'kategoris'));
    }

    public function update(StorePanduanRequest $request, Panduan $panduan): RedirectResponse
    {
        $this->authorize('update', $panduan);

        $this->panduanService->update(
            $panduan,
            $request->validated(),
            $request->file('file'),
            $request->user()
        );

        return redirect()
            ->route('panduan.show', $panduan)
            ->with('status', 'Panduan berhasil diperbarui dan diajukan kembali ke Kasubag.');
    }

    public function preview(Panduan $panduan): StreamedResponse
    {
        $this->authorize('view', $panduan);

        if (! Storage::disk('panduan')->exists($panduan->file_path)) {
            abort(404, 'Berkas panduan tidak ditemukan.');
        }

        return Storage::disk('panduan')->response($panduan->file_path, $panduan->file_name_sistem, [
            'Content-Type' => $panduan->mime_type,
            'Content-Disposition' => 'inline; filename="' . $panduan->file_name_sistem . '"',
        ]);
    }

    public function download(Request $request, Panduan $panduan): StreamedResponse
    {
        $this->authorize('view', $panduan);

        if (! Storage::disk('panduan')->exists($panduan->file_path)) {
            abort(404, 'Berkas panduan tidak ditemukan.');
        }

        AuditLog::record('panduan.download', $panduan, "Mengunduh panduan {$panduan->kode_panduan}", $request->user()->id);

        return Storage::disk('panduan')->download($panduan->file_path, $panduan->file_name_sistem);
    }

    public function destroy(Request $request, Panduan $panduan): RedirectResponse
    {
        $this->authorize('delete', $panduan);

        $kode = $panduan->kode_panduan;
        $panduan->delete();
        AuditLog::record('panduan.delete', $panduan, "Menghapus panduan {$kode}", $request->user()->id);

        return redirect()
            ->route('panduan.index')
            ->with('status', "Panduan {$kode} telah dihapus.");
    }
}
