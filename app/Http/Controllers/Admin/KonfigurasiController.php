<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Konfigurasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KonfigurasiController extends Controller
{
    public function index(): View
    {
        $groups = Konfigurasi::orderBy('grup')->orderBy('id')->get()->groupBy('grup');

        return view('admin.konfigurasi.index', compact('groups'));
    }

    public function update(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'konfig' => ['required', 'array'],
            'konfig.*' => ['nullable', 'string', 'max:1000'],
        ])['konfig'];

        foreach ($values as $key => $val) {
            Konfigurasi::where('key', $key)->update(['value' => $val]);
        }

        Konfigurasi::clearCache();
        AuditLog::record('admin.konfigurasi.update', null, 'Memperbarui konfigurasi instansi, PDF, dan penamaan berkas', $request->user()->id);

        return back()->with('status', 'Konfigurasi sistem berhasil disimpan.');
    }
}
