<?php

namespace App\Http\Requests\Laporan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'panduan_id' => [
                'nullable',
                Rule::exists('panduans', 'id')->where('status', 'disetujui')->whereNull('deleted_at'),
            ],
            'judul' => ['required', 'string', 'max:255'],
            'jenis_laporan' => ['required', 'string', 'max:100'],
            'kategori_id' => ['required', 'exists:kategoris,id'],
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
}
