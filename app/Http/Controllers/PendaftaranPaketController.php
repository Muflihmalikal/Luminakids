<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendaftaranPaketController extends Controller
{
    public function create(Request $request): View
    {
        $kategori = Kategori::where('is_aktif', true)
            ->orderBy('nama')
            ->get();

        // Data paket sementara (bisa dipindah ke config/tabel paket nanti)
        $paketList = [
            'mandiri' => [
                'kode' => 'mandiri',
                'nama' => 'Paket Mandiri',
                'subjudul' => 'Untuk 1 kategori lomba pilihan.',
                'jumlah_kategori' => 1,
                'harga_label' => 'Rp 50.000',
                'fitur' => [
                    'Akses ujian online 1 kategori',
                    'Laporan skor PDF resmi',
                    'E-Sertifikat peserta',
                ],
                'unggulan' => false,
            ],
            'juara' => [
                'kode' => 'juara',
                'nama' => 'Paket Juara (2 Kategori)',
                'subjudul' => 'Kombinasi 2 kategori lomba bebas.',
                'jumlah_kategori' => 2,
                'harga_label' => 'Rp 85.000',
                'diskon_label' => 'Hemat Rp 15.000',
                'fitur' => [
                    'Akses ujian 2 kategori lomba',
                    'Simulasi latihan soal',
                    'Laporan skor PDF & E-Sertifikat',
                ],
                'unggulan' => true,
            ],
            'lengkap' => [
                'kode' => 'lengkap',
                'nama' => 'Paket Lengkap (3 Kategori)',
                'subjudul' => 'Ikuti semua kategori dengan bimbingan tryout.',
                'jumlah_kategori' => 3,
                'harga_label' => 'Rp 120.000',
                'fitur' => [
                    'Semua 3 kategori lomba',
                    'Pembahasan soal & tryout',
                    'Laporan skor PDF & E-Sertifikat',
                ],
                'unggulan' => false,
            ],
        ];

        return view('peserta.pilih-lomba.paket', [
            'user' => $request->user(),
            'kategori' => $kategori,
            'paketList' => $paketList,
            'paketTerpilih' => old('paket', $request->query('paket', 'juara')),
            'kategoriTerpilih' => old('kategori_ids', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'paket' => ['required', 'in:mandiri,juara,lengkap'],
            'kategori_ids' => ['required', 'array', 'min:1'],
            'kategori_ids.*' => ['integer', 'exists:kategori,id'],
        ]);

        // Sementara simpan di session sampai tabel pendaftaran/pembayaran siap
        $request->session()->put('pendaftaran_paket', $validated);

        return redirect()->route('beranda')
            ->with('success', 'Kategori lomba dan paket berhasil dipilih.');
    }
}
