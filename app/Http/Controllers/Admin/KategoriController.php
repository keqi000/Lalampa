<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreKategoriRequest;
use App\Models\AuditLog;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(): View
    {
        $kategoris = Kategori::with('parent')
            ->withCount('laporans')
            ->where('untuk_laporan', true)
            ->ordered()
            ->get();

        $parents = Kategori::whereNull('parent_id')
            ->where('untuk_laporan', true)
            ->ordered()
            ->get();

        return view('admin.kategori.index', compact('kategoris', 'parents'));
    }

    public function store(StoreKategoriRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $slug = Str::slug($validated['nama']);
        if (Kategori::where('slug', $slug)->exists()) {
            $slug .= '-' . strtolower($validated['kode']);
        }

        $kategori = Kategori::create([
            'nama' => $validated['nama'],
            'kode' => strtoupper($validated['kode']),
            'slug' => $slug,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'parent_id' => $validated['parent_id'] ?: null,
            'urutan' => (int) ($validated['urutan'] ?? 0),
            'untuk_laporan' => true,
        ]);

        AuditLog::record('admin.kategori.create', $kategori, "Menambah kategori {$kategori->kode} ({$kategori->nama})", $request->user()->id);

        return back()->with('status', "Kategori {$kategori->nama} berhasil ditambahkan.");
    }

    public function update(StoreKategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        abort_unless($kategori->untuk_laporan, 404);

        $validated = $request->validated();

        $kategori->update([
            'nama' => $validated['nama'],
            'kode' => strtoupper($validated['kode']),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'parent_id' => $validated['parent_id'] ?: null,
            'urutan' => (int) ($validated['urutan'] ?? 0),
        ]);

        AuditLog::record('admin.kategori.update', $kategori, "Memperbarui kategori {$kategori->kode}", $request->user()->id);

        return back()->with('status', "Kategori {$kategori->nama} berhasil diperbarui.");
    }

    public function destroy(Request $request, Kategori $kategori): RedirectResponse
    {
        abort_unless($kategori->untuk_laporan, 404);

        if ($kategori->arsips()->exists() || $kategori->panduans()->exists() || $kategori->laporans()->exists() || $kategori->children()->exists()) {
            return back()->withErrors(['kategori' => 'Kategori masih dipakai oleh berkas, laporan, panduan, atau sub-kategori sehingga tidak dapat dihapus.']);
        }

        $nama = $kategori->nama;
        $kategori->delete();
        AuditLog::record('admin.kategori.delete', null, "Menghapus kategori {$nama}", $request->user()->id);

        return back()->with('status', "Kategori {$nama} dihapus.");
    }
}
