<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LampiranType;
use App\Services\LampiranFieldService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;

class LampiranTypeController extends Controller
{
    public function __construct(
        private LampiranFieldService $lampiranFieldService
    ) {}

    public function index(): View
    {
        $types = LampiranType::withCount('entries')->orderBy('sort_order')->orderBy('label')->get();

        return view('admin.lampiran-types.index', compact('types'));
    }

    public function store(Request $request): RedirectResponse
    {
        $label = $request->input('label');
        $request->merge([
            'slug' => is_string($label) ? Str::slug($label, '_') : '',
        ]);

        $data = $request->validate([
            'slug' => ['required', 'string', 'alpha_dash:ascii', 'max:80', 'unique:lampiran_types,slug'],
            'label' => ['required', 'string', 'max:150'],
            'fields_json' => ['required', 'string', 'max:60000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'slug.unique' => 'Nama lampiran ini sudah digunakan. Gunakan nama yang berbeda.',
        ]);
        $fields = $this->decodeFields($data['fields_json']);
        $this->lampiranFieldService->validateSchema($fields);

        $type = LampiranType::create([
            'slug' => $data['slug'],
            'label' => $data['label'],
            'fields' => $fields,
            'sort_order' => $data['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);
        AuditLog::record('admin.lampiran-type.create', $type, "Menambahkan jenis lampiran {$type->label}", $request->user()->id);

        return back()->with('status', "Jenis lampiran {$type->label} berhasil ditambahkan.");
    }

    public function update(Request $request, LampiranType $type): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:150'],
            'fields_json' => ['required', 'string', 'max:60000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $fields = $this->decodeFields($data['fields_json']);
        $this->lampiranFieldService->validateSchema($fields, $type->external);

        $type->update([
            'label' => $data['label'],
            'fields' => $fields,
            'sort_order' => $data['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);
        AuditLog::record('admin.lampiran-type.update', $type, "Memperbarui pengaturan jenis lampiran {$type->label}", $request->user()->id);

        return back()->with('status', "Pengaturan jenis lampiran {$type->label} berhasil diperbarui.");
    }

    private function decodeFields(string $json): array
    {
        try {
            $fields = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'fields_json' => 'Susunan isian lampiran tidak dapat dibaca. Periksa kembali isian yang Anda tambahkan.',
            ]);
        }

        if (! is_array($fields) || array_is_list($fields) === false) {
            throw ValidationException::withMessages([
                'fields_json' => 'Susunan isian lampiran belum valid. Periksa kembali formulir yang dibuat.',
            ]);
        }

        return $fields;
    }
}
