<?php

namespace App\Http\Requests\Panduan;

use Illuminate\Foundation\Http\FormRequest;

class StorePanduanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'pembuat';
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'judul_kegiatan' => ['required', 'string', 'max:255'],
            'kategori_id' => ['required', 'exists:kategoris,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'file' => [
                $isUpdate ? 'nullable' : 'required',
                'file',
                'mimes:pdf,doc,docx',
                'max:' . config('bpmp.max_upload_kb', 10240),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai kegiatan.',
            'file.mimes' => 'File panduan kegiatan harus berformat PDF atau DOC/DOCX.',
        ];
    }
}
