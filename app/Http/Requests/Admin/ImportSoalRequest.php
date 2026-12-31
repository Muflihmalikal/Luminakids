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
            'file' => [
                'required',
                'file',
                'mimes:csv,txt',
                'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.mimes' => 'Format file harus CSV (.csv atau .txt).',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ];
    }
}