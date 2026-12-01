<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $targetId = $this->route('user')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($targetId)],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($targetId)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'role' => ['required', 'in:pembuat,spi,kasubag,kepala_bpmp,admin'],
            'unit_kerja' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
