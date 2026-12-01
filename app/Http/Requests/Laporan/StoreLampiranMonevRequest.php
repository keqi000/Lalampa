<?php

namespace App\Http\Requests\Laporan;

use Illuminate\Foundation\Http\FormRequest;

class StoreLampiranMonevRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
            'indikator' => ['required', 'array', 'min:1'],
            'indikator.*.indikator' => ['required', 'string', 'max:255'],
            'indikator.*.target' => ['required', 'string', 'max:100'],
            'indikator.*.realisasi' => ['required', 'string', 'max:100'],
            'indikator.*.persentase' => ['nullable', 'string', 'max:30'],
            'indikator.*.status' => ['required', 'string', 'max:50'],
            'analisis' => ['required', 'string'],
            'kendala' => ['nullable', 'string'],
            'rekomendasi' => ['required', 'string'],
        ];
    }
}
