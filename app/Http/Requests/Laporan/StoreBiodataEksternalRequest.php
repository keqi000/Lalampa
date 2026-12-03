<?php

namespace App\Http\Requests\Laporan;

use App\Models\LampiranType;
use App\Services\LampiranFieldService;
use Illuminate\Foundation\Http\FormRequest;

class StoreBiodataEksternalRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('values')) {
            return;
        }

        $legacyKeys = [
            'nama_lengkap',
            'nip_nik',
            'jabatan',
            'pangkat_golongan',
            'unit_kerja_instansi',
            'no_hp',
            'email',
            'alamat_instansi',
            'peran_kegiatan',
        ];
        $values = array_filter(
            $this->only($legacyKeys),
            fn ($value) => $value !== null
        );
        $this->merge(['values' => $values]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $type = LampiranType::where('slug', 'biodata')->firstOrFail();

        return app(LampiranFieldService::class)->validationRules($type->fields);
    }
}
