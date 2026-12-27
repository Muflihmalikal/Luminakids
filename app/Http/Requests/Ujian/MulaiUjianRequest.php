<?php

namespace App\Http\Requests\Ujian;

use App\Models\Pendaftaran;
use App\Services\Ujian\SesiUjianService;
use Illuminate\Foundation\Http\FormRequest;

class MulaiUjianRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pendaftaran = $this->route('pendaftaran');
        $peserta = $this->user()?->peserta;

        if (! $pendaftaran instanceof Pendaftaran || ! $peserta) {
            return false;
        }

        if ((int) $pendaftaran->peserta_id !== (int) $peserta->id) {
            return false;
        }

        return app(SesiUjianService::class)->invoiceLunas($pendaftaran);
    }

    public function rules(): array
    {
        return [
            'konfirmasi_siap' => ['accepted'],
            'token' => ['required', 'string', 'max:32'],
        ];
    }

    public function messages(): array
    {
        return [
            'konfirmasi_siap.accepted' => 'Centang konfirmasi kesiapan terlebih dahulu.',
            'token.required' => 'Masukkan token ujian terlebih dahulu.',
            'token.max' => 'Panjang token maksimal 32 karakter.',
        ];
    }
}