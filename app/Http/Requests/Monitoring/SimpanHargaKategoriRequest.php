<?php

namespace App\Http\Requests\Monitoring;

use Illuminate\Foundation\Http\FormRequest;

class SimpanHargaKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'harga' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'harga.required' => 'Harga kategori wajib diisi.',
            'harga.numeric' => 'Harga kategori harus berupa angka.',
            'harga.min' => 'Harga kategori tidak boleh kurang dari 0.',
        ];
    }
}