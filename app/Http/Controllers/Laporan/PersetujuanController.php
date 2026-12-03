<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Persetujuan\ProcessPersetujuanRequest;
use App\Models\InstrumenReview;
use App\Models\Laporan;
use App\Services\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersetujuanController extends Controller
{
    public function __construct(
        private ApprovalService $approvalService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->query('tab', 'antrian');
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 50], true) ? $perPage : 10;

        $targetStatus = match ($user->role) {
            'spi' => 'menunggu_spi',
            'kasubag' => 'menunggu_kasubag',
            'kepala_bpmp' => 'menunggu_kepala',
            default => null,
        };

        $antrianCount = $targetStatus
            ? Laporan::where('status', $targetStatus)->count()
            : Laporan::whereIn('status', ['menunggu_spi', 'menunggu_kasubag', 'menunggu_kepala'])->count();

        $laporans = Laporan::with(['pembuat', 'kategori', 'panduan'])
            ->withCount([
                'lampiranBiodatas as pending_biodata_count' => fn ($q) => $q->where('status_verifikasi', 'menunggu_verifikasi'),
                'lampiranDokumens',
            ])
            ->when($tab === 'antrian', function ($q) use ($targetStatus) {
                if ($targetStatus) {
                    $q->where('status', $targetStatus);
                } else {
                    $q->whereIn('status', ['menunggu_spi', 'menunggu_kasubag', 'menunggu_kepala']);
                }
                $q->orderBy('submitted_at');
            })
            ->when($tab !== 'antrian', function ($q) use ($user) {
                $q->whereHas('persetujuans', fn ($sub) => $sub->where('reviewer_id', $user->id))
                    ->orderByDesc('updated_at');
            })
            ->paginate($perPage)
            ->withQueryString();

        return view('persetujuan.index', compact('laporans', 'tab', 'antrianCount'));
    }

    public function show(Request $request, Laporan $laporan): View
    {
        $this->authorize('view', $laporan);

        $laporan->load([
            'pembuat',
            'kategori.parent',
            'panduan.verifikator',
            'lampiranRapats',
            'lampiranMonevs',
            'lampiranBiodatas.verifikator',
            'lampiranDokumens',
            'persetujuans.reviewer',
            'persetujuans.instrumenResults.instrumenReview',
        ]);

        $canReview = $request->user()->can('review', $laporan);
        $instrumens = $request->user()->role === 'spi'
            ? InstrumenReview::activeOrdered()->get()
            : collect();

        $latestSpi = $laporan->persetujuans
            ->where('tahap', 1)
            ->sortByDesc('reviewed_at')
            ->first();

        return view('persetujuan.show', compact('laporan', 'canReview', 'instrumens', 'latestSpi'));
    }

    public function process(ProcessPersetujuanRequest $request, Laporan $laporan): RedirectResponse
    {
        $this->authorize('review', $laporan);

        $validated = $request->validated();
        $this->approvalService->process(
            $laporan,
            $request->user(),
            $validated['aksi'],
            $validated['catatan'] ?? null,
            $validated['checklist'] ?? []
        );

        $laporan->refresh();

        return redirect()
            ->route('persetujuan.index')
            ->with('status', "Keputusan review untuk {$laporan->kode_laporan} tersimpan. Status terkini: {$laporan->statusLabel()}.");
    }
}
