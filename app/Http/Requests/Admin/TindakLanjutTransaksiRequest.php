<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TindakLanjutTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'aksi' => ['required', Rule::in(['verifikasi_lunas', 'tolak_gagal', 'tandai_kedaluwarsa', 'catatan_saja'])],
            'catatan_admin' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
