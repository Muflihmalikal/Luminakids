<?php

namespace App\Http\Requests\Admin;

use App\Support\HtmlSoal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dijaga middleware CekPeran
    }

    protected function prepareForValidation(): void
    {
        $isi = HtmlSoal::bersih($this->input('isi'));

        // Editor kosong mengirim "<p></p>"
        $this->merge(['isi' => trim(strip_tags($isi)) === '' ? '' : $isi]);
    }

    public function rules(): array
    {
        return [
            'kategori_id' => ['required', 'exists:kategori,id'],
            'tipe' => ['required', 'in:pg,pg_kompleks,esai'],
            'isi' => ['required', 'string', 'max:10000'],
            'poin' => ['required', 'numeric', 'gt:0', 'max:999'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'rubrik' => ['nullable', 'required_if:tipe,esai', 'string', 'max:5000'],
            'opsi' => ['nullable', 'array', 'max:6'],
            'opsi.*' => ['nullable', 'string', 'max:1000'],
            'kunci' => ['nullable', 'array'],
            'kunci.*' => ['integer', 'distinct'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->input('tipe') === 'esai') {
                return;
            }

            $terisi = array_filter((array) $this->input('opsi'), fn ($t) => filled($t));
            $kunci = (array) $this->input('kunci');

            if (count($terisi) < 2) {
                $v->errors()->add('opsi', 'Isi minimal 2 pilihan jawaban.');
            }
            if (! $kunci || array_diff($kunci, array_keys($terisi))) {
                $v->errors()->add('kunci', 'Tandai kunci jawaban pada pilihan yang terisi.');
            } elseif ($this->input('tipe') === 'pg' && count($kunci) !== 1) {
                $v->errors()->add('kunci', 'Pilihan ganda hanya boleh punya 1 kunci.');
            }
        }];
    }
}