<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $kategoriId = $this->route('kategori')?->id;

        return [
            'nama' => ['required', 'string', 'max:100'],
            'kode' => ['required', 'string', 'max:10', 'alpha_dash', Rule::unique('kategoris', 'kode')->ignore($kategoriId)],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'parent_id' => [
                'nullable',
                Rule::exists('kategoris', 'id')->where('untuk_laporan', true),
                $kategoriId ? Rule::notIn([$kategoriId]) : 'nullable',
            ],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
