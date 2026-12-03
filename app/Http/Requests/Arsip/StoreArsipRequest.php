<?php

namespace App\Http\Requests\Arsip;

use Illuminate\Foundation\Http\FormRequest;

class StoreArsipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'pembuat';
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'kategori_id' => ['required', 'exists:kategoris,id'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx', 'max:' . config('bpmp.max_upload_kb', 10240)],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'Format berkas arsip harus PDF, DOC/DOCX, XLS/XLSX, atau PPT/PPTX.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
        ];
    }
}
