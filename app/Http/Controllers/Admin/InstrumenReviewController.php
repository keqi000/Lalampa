<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInstrumenRequest;
use App\Models\AuditLog;
use App\Models\InstrumenReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InstrumenReviewController extends Controller
{
    public function index(): View
    {
        $instrumens = InstrumenReview::orderBy('urutan')->orderBy('kode')->get();

        return view('admin.instrumen.index', compact('instrumens'));
    }

    public function store(StoreInstrumenRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $instrumen = InstrumenReview::create([
            'kode' => strtoupper($validated['kode']),
            'pertanyaan_instrumen' => $validated['pertanyaan_instrumen'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'wajib' => $request->boolean('wajib', true),
            'urutan' => (int) ($validated['urutan'] ?? (InstrumenReview::max('urutan') + 1)),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('admin.instrumen.create', $instrumen, "Menambah instrumen SPI {$instrumen->kode}", $request->user()->id);

        return back()->with('status', "Instrumen {$instrumen->kode} berhasil ditambahkan.");
    }

    public function update(StoreInstrumenRequest $request, InstrumenReview $instrumen): RedirectResponse
    {
        $validated = $request->validated();

        $instrumen->update([
            'kode' => strtoupper($validated['kode']),
            'pertanyaan_instrumen' => $validated['pertanyaan_instrumen'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'wajib' => $request->boolean('wajib'),
            'urutan' => (int) ($validated['urutan'] ?? $instrumen->urutan),
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('admin.instrumen.update', $instrumen, "Memperbarui instrumen SPI {$instrumen->kode}", $request->user()->id);

        return back()->with('status', "Instrumen {$instrumen->kode} berhasil diperbarui.");
    }

    public function destroy(Request $request, InstrumenReview $instrumen): RedirectResponse
    {
        if ($instrumen->hasilChecklist()->exists()) {
            $instrumen->update(['is_active' => false]);
            AuditLog::record('admin.instrumen.deactivate', $instrumen, "Menonaktifkan instrumen SPI {$instrumen->kode} karena sudah dipakai riwayat review", $request->user()->id);

            return back()->with('status', "Instrumen {$instrumen->kode} dinonaktifkan agar riwayat checklist tetap terjaga.");
        }

        $kode = $instrumen->kode;
        $instrumen->delete();
        AuditLog::record('admin.instrumen.delete', null, "Menghapus instrumen SPI {$kode}", $request->user()->id);

        return back()->with('status', "Instrumen {$kode} berhasil dihapus.");
    }
}
