<?php

namespace App\Http\Controllers;

use App\Models\Arsip;
use App\Models\AuditLog;
use App\Models\LampiranBiodata;
use App\Models\Laporan;
use App\Models\Panduan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $totalArsip = Arsip::whereNotNull('laporan_id')->count();
        $laporanSayaAktif = Laporan::where('pembuat_id', $user->id)
            ->whereIn('status', ['draft', 'revisi', 'menunggu_spi', 'menunggu_kasubag', 'menunggu_kepala'])
            ->count();
        $disahkanBulanIni = Laporan::where('status', 'disetujui')
            ->whereYear('approved_at', now()->year)
            ->whereMonth('approved_at', now()->month)
            ->count();

        $antrianLaporan = collect();
        $antrianPanduan = collect();
        $menungguTindakanCount = 0;

        if ($user->role === 'spi') {
            $antrianLaporan = Laporan::with(['pembuat', 'kategori', 'panduan'])
                ->where('status', 'menunggu_spi')
                ->orderBy('submitted_at')
                ->limit(10)
                ->get();
            $menungguTindakanCount = Laporan::where('status', 'menunggu_spi')->count();
        } elseif ($user->role === 'kasubag') {
            $antrianPanduan = Panduan::with(['pembuat', 'kategori'])
                ->where('status', 'menunggu_kasubag')
                ->orderBy('created_at')
                ->limit(8)
                ->get();
            $antrianLaporan = Laporan::with(['pembuat', 'kategori', 'panduan'])
                ->where('status', 'menunggu_kasubag')
                ->orderBy('updated_at')
                ->limit(8)
                ->get();
            $menungguTindakanCount = Panduan::where('status', 'menunggu_kasubag')->count()
                + Laporan::where('status', 'menunggu_kasubag')->count();
        } elseif ($user->role === 'kepala_bpmp') {
            $antrianLaporan = Laporan::with(['pembuat', 'kategori', 'panduan'])
                ->where('status', 'menunggu_kepala')
                ->orderBy('updated_at')
                ->limit(10)
                ->get();
            $menungguTindakanCount = Laporan::where('status', 'menunggu_kepala')->count();
        } elseif ($user->role === 'pembuat') {
            $menungguTindakanCount = Laporan::where('pembuat_id', $user->id)->where('status', 'revisi')->count()
                + Panduan::where('pembuat_id', $user->id)->where('status', 'revisi')->count();
        } else {
            $menungguTindakanCount = Laporan::whereIn('status', ['menunggu_spi', 'menunggu_kasubag', 'menunggu_kepala'])->count()
                + Panduan::where('status', 'menunggu_kasubag')->count();
        }

        $biodataPendingLaporans = Laporan::where('pembuat_id', $user->id)
            ->whereIn('status', ['draft', 'revisi'])
            ->withCount(['lampiranBiodatas as pending_biodata_count' => fn ($q) => $q->where('status_verifikasi', 'menunggu_verifikasi')])
            ->having('pending_biodata_count', '>', 0)
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();

        $totalBiodataPending = LampiranBiodata::whereHas('laporan', fn ($q) => $q->where('pembuat_id', $user->id)->whereIn('status', ['draft', 'revisi']))
            ->where('status_verifikasi', 'menunggu_verifikasi')
            ->count();

        $panduanSiapLaporan = Panduan::with('kategori')
            ->where('pembuat_id', $user->id)
            ->where('status', 'disetujui')
            ->doesntHave('laporans')
            ->orderByDesc('verified_at')
            ->limit(5)
            ->get();

        $laporanPerluPerhatian = Laporan::with(['kategori', 'panduan'])
            ->where('pembuat_id', $user->id)
            ->whereIn('status', ['revisi', 'draft'])
            ->orderByRaw("FIELD(status, 'revisi', 'draft')")
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        $arsipTerbaru = Arsip::with(['kategori', 'user'])
            ->whereNotNull('laporan_id')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 50], true) ? $perPage : 10;
        $aktivitasTerkini = AuditLog::with('user')
            ->when($user->role !== 'admin', fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'activity_page')
            ->withQueryString();

        return view('dashboard.index', compact(
            'user',
            'totalArsip',
            'laporanSayaAktif',
            'menungguTindakanCount',
            'disahkanBulanIni',
            'antrianLaporan',
            'antrianPanduan',
            'biodataPendingLaporans',
            'totalBiodataPending',
            'panduanSiapLaporan',
            'laporanPerluPerhatian',
            'arsipTerbaru',
            'aktivitasTerkini'
        ));
    }
}
