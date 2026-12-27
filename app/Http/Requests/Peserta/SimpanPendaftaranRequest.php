<?php

namespace App\Http\Requests\Peserta;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanPendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $pesertaId = $this->user()?->peserta?->id;

        return [
            'paket' => ['required', 'in:mandiri,juara,lengkap'],
            'kategori_ids' => ['required', 'array', 'min:1'],
            'kategori_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('kategori', 'id')->where('is_aktif', true),
                Rule::unique('pendaftaran', 'kategori_id')
                    ->where(fn ($query) => $query->where('peserta_id', $pesertaId)),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'paket.required' => 'Pilih paket pendaftaran terlebih dahulu.',
            'paket.in' => 'Paket pendaftaran yang dipilih tidak valid.',
            'kategori_ids.required' => 'Pilih minimal satu kategori lomba terlebih dahulu.',
            'kategori_ids.array' => 'Format kategori lomba tidak valid.',
            'kategori_ids.min' => 'Pilih minimal satu kategori lomba terlebih dahulu.',
            'kategori_ids.*.integer' => 'ID kategori lomba tidak valid.',
            'kategori_ids.*.distinct' => 'Kategori yang sama tidak boleh dipilih berulang dalam satu pengiriman.',
            'kategori_ids.*.exists' => 'Kategori lomba tidak ditemukan atau sudah tidak aktif.',
            'kategori_ids.*.unique' => 'Kamu sudah terdaftar pada salah satu kategori lomba yang dipilih.',
        ];
    }
}
