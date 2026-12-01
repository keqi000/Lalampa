<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Models\AuditLog;
use App\Models\InstrumenReview;
use App\Models\Laporan;
use App\Models\Panduan;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalArsip = Arsip::count();
        $totalUserAktif = User::active()->count();
        $totalPanduanMenunggu = Panduan::where('status', 'menunggu_kasubag')->count();
        $totalLaporanProses = Laporan::whereIn('status', ['menunggu_spi', 'menunggu_kasubag', 'menunggu_kepala'])->count();
        $totalLaporanDisahkan = Laporan::where('status', 'disetujui')->count();
        $totalInstrumenAktif = InstrumenReview::where('is_active', true)->count();

        $statusCounts = [
            'draft' => Laporan::where('status', 'draft')->count(),
            'menunggu_spi' => Laporan::where('status', 'menunggu_spi')->count(),
            'menunggu_kasubag' => Laporan::where('status', 'menunggu_kasubag')->count(),
            'menunggu_kepala' => Laporan::where('status', 'menunggu_kepala')->count(),
            'disetujui' => $totalLaporanDisahkan,
            'revisi' => Laporan::where('status', 'revisi')->count(),
            'ditolak' => Laporan::where('status', 'ditolak')->count(),
        ];

        $year = now()->year;
        $monthlyRaw = Laporan::selectRaw('bulan, COUNT(*) as total')
            ->where('tahun', $year)
            ->groupBy('bulan')
            ->pluck('total', 'bulan')
            ->all();

        $bulanLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthlyTotals = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyTotals[] = (int) ($monthlyRaw[$m] ?? 0);
        }

        $recentLogs = AuditLog::with('user')
            ->orderByDesc('created_at')
            ->limit(12)
            ->get();

        return view('admin.dashboard.index', compact(
            'totalArsip',
            'totalUserAktif',
            'totalPanduanMenunggu',
            'totalLaporanProses',
            'totalLaporanDisahkan',
            'totalInstrumenAktif',
            'statusCounts',
            'bulanLabels',
            'monthlyTotals',
            'year',
            'recentLogs'
        ));
    }
}
