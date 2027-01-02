<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportSoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'kategori_id' => [
                'nullable',
                'integer',
                'exists:kategori,id',
            ],
            'file' => [
                'required',
                'file',
                'mimes:xlsx,csv,txt',
                'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'kategori_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'file.required' => 'Pilih file Excel (.xlsx) atau CSV terlebih dahulu.',
            'file.mimes' => 'Format file harus Excel (.xlsx) atau CSV (.csv/.txt).',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ];
    }
}