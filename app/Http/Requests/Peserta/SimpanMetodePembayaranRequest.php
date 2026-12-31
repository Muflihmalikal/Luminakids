<?php

namespace App\Http\Requests\Peserta;

use App\Services\Pembayaran\MetodePembayaranManualService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SimpanMetodePembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $service = app(MetodePembayaranManualService::class);
        $metodeKeys = array_keys($service->daftarMetode());

        return [
            'metode_pembayaran' => ['required', 'string', Rule::in($metodeKeys)],
            'kanal_pembayaran' => ['required', 'string', 'max:50'],
            'catatan_transfer' => ['nullable', 'string', 'max:255'],
            'bukti_pembayaran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $metode = (string) $this->input('metode_pembayaran');
            $kanal = (string) $this->input('kanal_pembayaran');
            $daftar = app(MetodePembayaranManualService::class)->daftarMetode();

            if ($metode !== '' && ! isset($daftar[$metode]['kanal'][$kanal])) {
                $validator->errors()->add('kanal_pembayaran', 'Kanal tidak sesuai dengan metode yang dipilih.');
            }
        });
    }
}