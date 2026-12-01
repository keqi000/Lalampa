<?php

namespace App\Http\Requests\Laporan;

use Illuminate\Foundation\Http\FormRequest;

class StoreBiodataEksternalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nip_nik' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['required', 'string', 'max:150'],
            'pangkat_golongan' => ['nullable', 'string', 'max:100'],
            'unit_kerja_instansi' => ['required', 'string', 'max:200'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'alamat_instansi' => ['nullable', 'string', 'max:500'],
            'peran_kegiatan' => ['nullable', 'string', 'max:100'],
        ];
    }
}
