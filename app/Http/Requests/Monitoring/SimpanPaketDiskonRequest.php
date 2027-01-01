<?php

namespace App\Http\Requests\Monitoring;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SimpanPaketDiskonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'kode' => ['nullable', 'string', 'max:50'],
            'tipe_diskon' => ['required', 'in:nominal,persen'],
            'diskon' => ['required', 'numeric', 'min:0'],
            'kategori_ids' => ['required', 'array', 'min:1'],
            'kategori_ids.*' => ['integer', 'distinct', 'exists:kategori,id'],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama paket wajib diisi.',
            'tipe_diskon.in' => 'Tipe diskon harus nominal atau persen.',
            'diskon.required' => 'Besar diskon wajib diisi.',
            'diskon.min' => 'Besar diskon tidak boleh kurang dari 0.',
            'kategori_ids.required' => 'Pilih minimal satu kategori untuk paket.',
            'kategori_ids.*.distinct' => 'Kategori dalam paket tidak boleh ganda.',
            'kategori_ids.*.exists' => 'Salah satu kategori yang dipilih tidak ditemukan.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('tipe_diskon') === 'persen' && (float) $this->input('diskon') > 100) {
                $validator->errors()->add('diskon', 'Diskon persen tidak boleh melebihi 100%.');
            }
        });
    }
}