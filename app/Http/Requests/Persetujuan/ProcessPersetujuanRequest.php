<?php

namespace App\Http\Requests\Persetujuan;

use Illuminate\Foundation\Http\FormRequest;

class ProcessPersetujuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isReviewer() ?? false;
    }

    public function rules(): array
    {
        return [
            'aksi' => ['required', 'in:setuju,revisi,tolak'],
            'catatan' => ['required_if:aksi,revisi,tolak', 'nullable', 'string', 'max:3000'],
            'checklist' => ['nullable', 'array'],
            'checklist.*.is_lengkap' => ['required_with:checklist', 'in:0,1,true,false'],
            'checklist.*.catatan_item' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan.required_if' => 'Catatan wajib diisi ketika memilih Minta Revisi atau Tolak.',
        ];
    }
}
