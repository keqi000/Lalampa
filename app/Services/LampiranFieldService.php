<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class LampiranFieldService
{
    public function validateSchema(array $fields, bool $external = false): void
    {
        $this->validateFieldList($fields);

        if ($external) {
            $requiredKeys = ['nama_lengkap', 'jabatan', 'unit_kerja_instansi'];
            foreach ($requiredKeys as $key) {
                $field = collect($fields)->firstWhere('key', $key);
                if (! $field || ! $field['required'] || ! in_array($field['type'], ['text', 'textarea'], true)) {
                    throw ValidationException::withMessages([
                        'fields_json' => 'Form biodata harus tetap memiliki isian wajib Nama Lengkap, Jabatan, dan Unit Kerja/Instansi dengan jenis jawaban teks.',
                    ]);
                }
            }
        }
    }

    public function validationRules(array $fields, string $prefix = 'values', bool $partial = false): array
    {
        $rules = [];

        foreach ($fields as $field) {
            $path = $prefix . '.' . $field['key'];
            if ($field['type'] === 'repeater') {
                $rules[$path] = $partial
                    ? ['sometimes', 'array']
                    : ($field['required'] ? ['required', 'array', 'min:1'] : ['nullable', 'array']);
                foreach ($field['fields'] as $child) {
                    $rules[$path . '.*.' . $child['key']] = $this->rulesForField($child, $partial);
                }

                continue;
            }

            $rules[$path] = $this->rulesForField($field, $partial);
        }

        return $rules;
    }

    public function storeUploads(array $fields, array $values, array $existingValues = []): array
    {
        $storedValues = [];
        foreach ($fields as $field) {
            $key = $field['key'];
            if (! array_key_exists($key, $values)) {
                if (array_key_exists($key, $existingValues)) {
                    $storedValues[$key] = $existingValues[$key];
                }

                continue;
            }

            if ($field['type'] === 'file') {
                if ($values[$key] instanceof UploadedFile) {
                    $file = $values[$key];
                    $path = $file->store('lampiran-dinamis', 'lampiran_dokumen');
                    $storedValues[$key] = [
                        'path' => $path,
                        'name' => $file->getClientOriginalName(),
                    ];
                } elseif (is_array($values[$key]) && isset($values[$key]['path'], $values[$key]['name'])) {
                    $storedValues[$key] = $values[$key];
                } elseif (array_key_exists($key, $existingValues)) {
                    $storedValues[$key] = $existingValues[$key];
                }

                continue;
            }

            if ($field['type'] === 'repeater' && is_array($values[$key])) {
                $storedValues[$key] = array_map(
                    fn ($row, $index) => $this->storeUploads(
                        $field['fields'],
                        $row,
                        is_array($existingValues[$key][$index] ?? null) ? $existingValues[$key][$index] : []
                    ),
                    $values[$key],
                    array_keys($values[$key])
                );
                continue;
            }

            $storedValues[$key] = $values[$key];
        }

        return $storedValues;
    }

    public function deleteUploads(array $fields, array $values): void
    {
        foreach ($fields as $field) {
            $value = $values[$field['key']] ?? null;
            if ($field['type'] === 'file' && is_array($value) && isset($value['path'])) {
                Storage::disk('lampiran_dokumen')->delete($value['path']);
            } elseif ($field['type'] === 'repeater' && is_array($value)) {
                foreach ($value as $row) {
                    $this->deleteUploads($field['fields'], $row);
                }
            }
        }
    }

    public function deleteReplacedUploads(array $fields, array $oldValues, array $newValues): void
    {
        foreach ($fields as $field) {
            $key = $field['key'];
            $oldValue = $oldValues[$key] ?? null;
            $newValue = $newValues[$key] ?? null;

            if ($field['type'] === 'file' && is_array($oldValue) && ($oldValue['path'] ?? null) !== ($newValue['path'] ?? null)) {
                Storage::disk('lampiran_dokumen')->delete($oldValue['path']);
            } elseif ($field['type'] === 'repeater' && is_array($oldValue)) {
                foreach ($oldValue as $index => $row) {
                    $this->deleteReplacedUploads(
                        $field['fields'],
                        $row,
                        is_array($newValue[$index] ?? null) ? $newValue[$index] : []
                    );
                }
            }
        }
    }

    public function storedFileForPath(array $fields, array $values, string $fieldPath): ?array
    {
        if (! $this->isFileField($fields, explode('.', $fieldPath))) {
            return null;
        }

        $file = data_get($values, $fieldPath);
        if (! is_array($file)
            || ! is_string($file['path'] ?? null)
            || ! is_string($file['name'] ?? null)
            || ! str_starts_with($file['path'], 'lampiran-dinamis/')
            || str_contains($file['path'], '..')
            || str_contains($file['path'], '\\')) {
            return null;
        }

        return [
            'path' => $file['path'],
            'name' => basename(str_replace('\\', '/', $file['name'])),
        ];
    }

    public function isFileField(array $fields, array $path): bool
    {
        if ($path === []) {
            return false;
        }

        $key = array_shift($path);
        $field = collect($fields)->firstWhere('key', $key);
        if (! $field) {
            return false;
        }

        if ($field['type'] === 'file') {
            return $path === [];
        }

        if ($field['type'] !== 'repeater' || count($path) < 2) {
            return false;
        }

        $index = array_shift($path);
        if (! ctype_digit((string) $index)) {
            return false;
        }

        return $this->isFileField($field['fields'], $path);
    }

    public function valueForDisplay(mixed $value): string
    {
        if (is_array($value) && isset($value['name'])) {
            return (string) $value['name'];
        }

        if (is_array($value)) {
            return implode(', ', array_filter(array_map(fn ($item) => $this->valueForDisplay($item), $value)));
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        return is_scalar($value) ? (string) $value : '';
    }

    private function rulesForField(array $field, bool $partial = false): array
    {
        $rules = $partial
            ? ['sometimes', 'nullable']
            : [$field['required'] ? 'required' : 'nullable'];

        return match ($field['type']) {
            'number' => [...$rules, 'numeric'],
            'date' => [...$rules, 'date'],
            'email' => [...$rules, 'email', 'max:255'],
            'select' => [...$rules, Rule::in(array_keys($field['options'] ?? []))],
            'file' => [...$rules, 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            default => [...$rules, 'string', 'max:10000'],
        };
    }

    private function validateFieldList(array $fields, bool $nested = false): void
    {
        if ($fields === []) {
            throw ValidationException::withMessages([
                'fields_json' => 'Tambahkan minimal satu isian pada formulir lampiran.',
            ]);
        }

        $keys = [];
        $types = ['text', 'textarea', 'number', 'date', 'email', 'select', 'file', 'repeater'];
        foreach ($fields as $field) {
            if (! is_array($field)
                || ! isset($field['key'], $field['label'], $field['type'])
                || ! preg_match('/^[a-z][a-z0-9_]{0,59}$/', (string) $field['key'])
                || ! is_string($field['label'])
                || trim($field['label']) === ''
                || ! in_array($field['type'], $types, true)
                || ! is_bool($field['required'] ?? null)
                || in_array($field['key'], $keys, true)) {
                throw ValidationException::withMessages([
                    'fields_json' => 'Periksa nama isian dan jenis jawabannya. Setiap nama isian harus berbeda.',
                ]);
            }

            $keys[] = $field['key'];
            if ($field['type'] === 'select' && (! is_array($field['options'] ?? null) || $field['options'] === [])) {
                throw ValidationException::withMessages([
                    'fields_json' => "Tambahkan minimal satu pilihan jawaban untuk isian {$field['label']}.",
                ]);
            }

            if ($field['type'] === 'repeater') {
                if ($nested || ! is_array($field['fields'] ?? null)) {
                    throw ValidationException::withMessages([
                        'fields_json' => 'Daftar isian berulang harus memiliki kolom isian sederhana.',
                    ]);
                }
                $this->validateFieldList($field['fields'], true);
                if (collect($field['fields'])->contains(fn ($child) => $child['type'] === 'repeater')) {
                    throw ValidationException::withMessages([
                        'fields_json' => 'Daftar isian berulang tidak dapat memuat daftar berulang lainnya.',
                    ]);
                }
            }
        }
    }
}
