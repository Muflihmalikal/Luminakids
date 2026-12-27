<?php

namespace App\Http\Requests\Ujian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanJawabanRequest extends FormRequest
{
    // Pemilik, pembayaran, waktu, dan browser sudah diperiksa middleware CekSesiUjian
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $soal = $this->route('soal');
        $aturan = ['ragu_ragu' => ['required', 'boolean']];

        $tipe = $soal->tipe instanceof \BackedEnum ? $soal->tipe->value : $soal->tipe;

        if ($tipe === 'esai') {
            return $aturan + ['jawaban' => ['nullable', 'string', 'max:10000']];
        }

        return $aturan + [
            'jawaban' => ['nullable', 'array', $tipe === 'pg' ? 'max:1' : 'max:20'],
            'jawaban.*' => ['integer', 'distinct', Rule::exists('opsi', 'id')->where('soal_id', $soal->id)],
        ];
    }
}