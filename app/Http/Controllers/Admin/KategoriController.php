<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KategoriRequest;
use App\Models\Invoice;
use App\Models\Kategori;
use App\Models\SesiUjian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString() ?: 'semua';
        if (! in_array($statusFilter, ['semua', 'aktif', 'nonaktif'], true)) {
            $statusFilter = 'semua';
        }

        $kelasFilter = trim($request->string('kelas')->toString());
        $kataKunci = trim($request->string('q')->toString());

        $query = Kategori::query()
            ->with('paket:id,nama')
            ->withCount(['soal', 'pendaftaran', 'paket']);

        if ($statusFilter === 'aktif') {
            $query->where('is_aktif', true);
        } elseif ($statusFilter === 'nonaktif') {
            $query->where('is_aktif', false);
        }

        if ($kelasFilter !== '') {
            $query->where('kelas', $kelasFilter);
        }

        if ($kataKunci !== '') {
            $query->where(function ($sub) use ($kataKunci) {
                $sub->where('nama', 'like', "%{$kataKunci}%")
                    ->orWhere('kelas', 'like', "%{$kataKunci}%");
            });
        }

        $daftarKategori = $query
            ->orderByDesc('is_aktif')
            ->orderBy('kelas')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $totalSemua = Kategori::query()->count();
        $totalAktif = Kategori::query()->where('is_aktif', true)->count();
        $totalNonaktif = Kategori::query()->where('is_aktif', false)->count();
        $totalGrupWa = Kategori::query()
            ->whereNotNull('link_grup')
            ->where('link_grup', '!=', '')
            ->count();

        $daftarKelas = Kategori::query()
            ->select('kelas')
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');

        $jumlahMenungguInvoice = Invoice::query()
            ->where('status', StatusPembayaran::Menunggu->value)
            ->count();

        return view('admin.kategori.index', compact(
            'daftarKategori',
            'statusFilter',
            'kelasFilter',
            'kataKunci',
            'totalSemua',
            'totalAktif',
            'totalNonaktif',
            'totalGrupWa',
            'daftarKelas',
            'jumlahMenungguInvoice',
        ));
    }

    public function store(KategoriRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (array_key_exists('jumlah_soal', $data) && $data['jumlah_soal'] === null) {
            unset($data['jumlah_soal']); // Biarkan nilai default database yang berlaku
        }

        $kategori = Kategori::create($data);

        return redirect()
            ->route('admin.kategori.index')
            ->with('sukses', "Kategori \"{$kategori->nama}\" (Kelas {$kategori->kelas}) berhasil ditambahkan.");
    }

    public function update(KategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $data = $request->validated();
        $data['jumlah_soal'] = $data['jumlah_soal'] ?? 0;
        $data['hasil_dipublikasikan'] = $request->boolean('hasil_dipublikasikan');

        if ($data['hasil_dipublikasikan'] && ! $kategori->hasil_dipublikasikan && $this->adaEsaiBelumDinilai($kategori)) {
            return back()->withInput()->with('error', 'Hasil belum bisa dipublikasikan: masih ada esai yang belum dinilai.');
        }

        $kategori->update($data);

        return back()
            ->with('sukses', "Perubahan pada kategori \"{$kategori->nama}\" (Kelas {$kategori->kelas}) berhasil disimpan.");
    }

    public function toggleAktif(Kategori $kategori): RedirectResponse
    {
        $statusBaru = ! $kategori->is_aktif;
        $kategori->update(['is_aktif' => $statusBaru]);

        if ($statusBaru) {
            return back()->with(
                'sukses',
                "Kategori \"{$kategori->nama}\" (Kelas {$kategori->kelas}) berhasil diaktifkan kembali."
            );
        }

        return back()->with(
            'sukses',
            "Kategori \"{$kategori->nama}\" (Kelas {$kategori->kelas}) berhasil dinonaktifkan. Data soal dan pendaftaran lama tetap aman."
        );
    }

    private function adaEsaiBelumDinilai(Kategori $kategori): bool
    {
        return SesiUjian::query()
            ->where('status', SesiUjian::STATUS_MENUNGGU_PENILAIAN)
            ->whereHas('pendaftaran', fn ($q) => $q->where('kategori_id', $kategori->id))
            ->exists();
    }
}