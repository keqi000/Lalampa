<?php

namespace App\Http\Requests\Laporan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaporanRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'lampiran_types' => $this->input('lampiran_types', []),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()?->role === 'pembuat';
    }

    public function rules(): array
    {
        return [
            'panduan_id' => [
                'nullable',
                Rule::exists('panduans', 'id')->where('status', 'disetujui')->whereNull('deleted_at'),
            ],
            'lampiran_types' => ['array'],
            'lampiran_types.*' => ['string', Rule::exists('lampiran_types', 'slug')->where('is_active', true)],
            'judul' => ['required', 'string', 'max:255'],
            'jenis_laporan' => ['required', 'string', 'max:100'],
            'kategori_id' => ['required', Rule::exists('kategoris', 'id')->where('untuk_laporan', true)],
            'tanggal_laporan' => ['required', 'date'],
            'dasar_hukum' => ['nullable', 'string'],
            'pendahuluan' => ['required', 'string'],
            'tujuan' => ['required', 'string'],
            'pelaksanaan' => ['required', 'string'],
            'hasil' => ['required', 'string'],
            'kesimpulan' => ['required', 'string'],
            'saran' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'panduan_id.exists' => 'Panduan yang dipilih belum berstatus disetujui oleh Kasubag.',
        ];
    }
}
