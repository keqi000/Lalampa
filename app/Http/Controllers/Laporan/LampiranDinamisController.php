<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LampiranEntry;
use App\Models\LampiranType;
use App\Models\Laporan;
use App\Services\LampiranFieldService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LampiranDinamisController extends Controller
{
    public function __construct(
        private LampiranFieldService $lampiranFieldService
    ) {}

    public function show(Laporan $laporan, string $slug): View|RedirectResponse
    {
        $this->authorize('update', $laporan);
        $type = $this->selectedType($laporan, $slug);
        if ($type->external) {
            return redirect()->route('laporan.lampiran.biodata', $laporan);
        }

        $entries = $laporan->lampiranEntries()
            ->where('lampiran_type_id', $type->id)
            ->get();

        return view('laporan.lampiran.dynamic', compact('laporan', 'type', 'entries'));
    }

    public function store(Request $request, Laporan $laporan, string $slug): RedirectResponse
    {
        $this->authorize('update', $laporan);
        $type = $this->selectedType($laporan, $slug);
        abort_if($type->external, 404);

        $validated = $request->validate($this->lampiranFieldService->validationRules($type->fields));
        $values = $this->lampiranFieldService->storeUploads($type->fields, $validated['values']);
        $entry = $laporan->lampiranEntries()->create([
            'lampiran_type_id' => $type->id,
            'submitted_by' => $request->user()->id,
            'values' => $values,
            'field_schema' => $type->fields,
        ]);

        AuditLog::record('laporan.lampiran.dynamic.store', $entry, "Menambahkan {$type->label} pada laporan {$laporan->kode_laporan}", $request->user()->id);

        return back()->with('status', "{$type->label} berhasil ditambahkan.");
    }

    public function destroy(Request $request, Laporan $laporan, LampiranEntry $entry): RedirectResponse
    {
        $this->authorize('update', $laporan);
        abort_unless($entry->laporan_id === $laporan->id, 404);
        $type = $entry->type;
        abort_unless(in_array($type->slug, $laporan->lampiran_types ?? [], true), 404);

        $this->lampiranFieldService->deleteUploads($entry->field_schema ?: $type->fields, $entry->values ?? []);
        $entry->delete();
        AuditLog::record('laporan.lampiran.dynamic.delete', $entry, "Menghapus {$type->label} dari laporan {$laporan->kode_laporan}", $request->user()->id);

        return back()->with('status', "{$type->label} berhasil dihapus.");
    }

    public function downloadFile(Laporan $laporan, LampiranEntry $entry, string $fieldPath): StreamedResponse
    {
        $this->authorize('view', $laporan);
        abort_unless($entry->laporan_id === $laporan->id, 404);

        $type = $entry->type;
        abort_unless(in_array($type->slug, $laporan->lampiran_types ?? [], true), 404);
        $fields = $entry->field_schema ?: $type->fields;
        $file = $this->lampiranFieldService->storedFileForPath($fields, $entry->values ?? [], $fieldPath);
        abort_unless($file !== null, 404);
        abort_unless(Storage::disk('lampiran_dokumen')->exists($file['path']), 404);

        return Storage::disk('lampiran_dokumen')->download($file['path'], $file['name']);
    }

    private function selectedType(Laporan $laporan, string $slug): LampiranType
    {
        abort_unless(in_array($slug, $laporan->lampiran_types ?? [], true), 404);

        return LampiranType::where('slug', $slug)->firstOrFail();
    }

}
