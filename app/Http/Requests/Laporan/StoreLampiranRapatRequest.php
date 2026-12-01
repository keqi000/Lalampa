<?php

namespace App\Http\Requests\Laporan;

use Illuminate\Foundation\Http\FormRequest;

class StoreLampiranRapatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'waktu' => ['nullable', 'string', 'max:50'],
            'tempat' => ['required', 'string', 'max:150'],
            'pimpinan_rapat' => ['required', 'string', 'max:150'],
            'agenda' => ['required', 'string'],
            'peserta' => ['required', 'array', 'min:1'],
            'peserta.*.nama' => ['required', 'string', 'max:150'],
            'peserta.*.jabatan' => ['nullable', 'string', 'max:150'],
            'peserta.*.unit' => ['nullable', 'string', 'max:150'],
            'notulen' => ['required', 'string'],
            'kesimpulan' => ['required', 'string'],
            'tindak_lanjut' => ['nullable', 'string'],
        ];
    }
}
