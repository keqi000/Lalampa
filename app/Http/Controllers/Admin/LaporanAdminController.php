<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanAdminController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 50], true) ? $perPage : 10;

        $laporans = Laporan::with(['pembuat', 'kategori', 'panduan', 'persetujuans.instrumenResults'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $sub->where('judul', 'like', $like)
                    ->orWhere('kode_laporan', 'like', $like);
            }))
            ->orderByDesc('updated_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.laporan.index', compact('laporans', 'status', 'q'));
    }
}
