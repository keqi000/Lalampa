<?php

namespace App\Http\Requests\Panduan;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPanduanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'kasubag';
    }

    public function rules(): array
    {
        return [
            'aksi' => ['required', 'in:setuju,revisi,tolak'],
            'catatan_kasubag' => ['required_if:aksi,revisi,tolak', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_kasubag.required_if' => 'Catatan wajib diisi ketika meminta revisi atau menolak panduan.',
        ];
    }
}
