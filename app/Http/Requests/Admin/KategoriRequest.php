<?php

namespace App\Http\Requests\Admin;

use App\Models\Kategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $linkGrup = trim((string) $this->input('link_grup', ''));
        $jumlahSoal = $this->input('jumlah_soal');

        $this->merge([
            'nama' => is_string($this->input('nama')) ? trim($this->input('nama')) : $this->input('nama'),
            'kelas' => is_string($this->input('kelas')) ? trim($this->input('kelas')) : $this->input('kelas'),
            'link_grup' => $linkGrup !== '' ? $linkGrup : null,
            'jumlah_soal' => ($jumlahSoal !== null && trim((string) $jumlahSoal) !== '') ? $jumlahSoal : null,
            'is_aktif' => $this->boolean('is_aktif'),
            'hasil_dipublikasikan' => $this->boolean('hasil_dipublikasikan'),
        ]);
    }

    public function rules(): array
    {
        $routeKategori = $this->route('kategori');
        $kategoriId = $routeKategori instanceof Kategori ? $routeKategori->id : $routeKategori;

        $uniqueNama = Rule::unique('kategori', 'nama')
            ->where(fn ($query) => $query->where('kelas', $this->input('kelas')));

        if ($kategoriId !== null) {
            $uniqueNama->ignore($kategoriId);
        }

        return [
            'nama' => ['required', 'string', 'max:120', $uniqueNama],
            'kelas' => ['required', 'string', 'max:30'],
            'biaya' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after:mulai'],
            'durasi' => ['required', 'integer', 'min:5', 'max:360'],
            'jumlah_soal' => ['nullable', 'integer', 'min:0', 'max:500'],
            'link_grup' => ['nullable', 'url:http,https', 'max:255'],
            'is_aktif' => ['boolean'],
            'hasil_dipublikasikan' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.unique' => 'Kategori dengan nama dan jenjang kelas tersebut sudah ada.',
            'selesai.after' => 'Waktu selesai harus lebih akhir dari waktu mulai.',
            'link_grup.url' => 'Tautan grup WA harus diawali http:// atau https://.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama kategori',
            'kelas' => 'jenjang kelas',
            'biaya' => 'biaya pendaftaran',
            'mulai' => 'waktu mulai',
            'selesai' => 'waktu selesai',
            'durasi' => 'durasi ujian',
            'jumlah_soal' => 'jumlah soal',
            'link_grup' => 'tautan grup WhatsApp',
            'is_aktif' => 'status aktif',
            'hasil_dipublikasikan' => 'publikasi hasil',
        ];
    }
}