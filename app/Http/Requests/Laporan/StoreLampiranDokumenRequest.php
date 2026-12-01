<?php

namespace App\Http\Requests\Laporan;

use Illuminate\Foundation\Http\FormRequest;

class StoreLampiranDokumenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'jenis_dokumen' => ['required', 'in:spd,spt,undangan,daftar_hadir,dokumentasi,lainnya'],
            'judul_dokumen' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:' . config('bpmp.max_upload_kb', 10240)],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'Format dokumen lampiran harus PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran dokumen lampiran maksimal 10 MB.',
        ];
    }
}
