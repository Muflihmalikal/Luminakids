<?php

namespace App\Http\Controllers\Monitoring;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitoring\SimpanHargaKategoriRequest;
use App\Http\Requests\Monitoring\SimpanPaketDiskonRequest;
use App\Models\Kategori;
use App\Models\Paket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HargaPaketController extends Controller
{
    public function index(): View
    {
        $this->pastikanStakeholder();

        $paket = Paket::query()->with('kategori:id')->orderBy('id')->get();

        return view('monitoring.harga-paket', [
            'kategori' => Kategori::query()->orderBy('nama')->get(),
            'paket' => $paket,
            'isiPaket' => $paket->mapWithKeys(fn (Paket $item) => [
                $item->id => $item->kategori->pluck('id')->map(fn ($id) => (int) $id)->all(),
            ]),
        ]);
    }

    public function updateHarga(SimpanHargaKategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $this->pastikanStakeholder();

        $harga = (float) $request->validated('harga');

        $kategori->update([
            'harga' => $harga,
            'biaya' => $harga,
        ]);

        return back()->with('success', 'Harga kategori disimpan. Invoice lama tidak berubah.');
    }

    public function simpanPaket(SimpanPaketDiskonRequest $request, ?Paket $paket = null): RedirectResponse
    {
        $this->pastikanStakeholder();

        $data = $request->validated();
        $kategoriIds = array_map('intval', $data['kategori_ids']);
        $tipeDiskon = $data['tipe_diskon'];
        $nilaiDiskon = (float) $data['diskon'];

        $subtotalKategori = (float) Kategori::query()
            ->whereIn('id', $kategoriIds)
            ->get()
            ->sum(fn (Kategori $k) => (float) ($k->harga ?? $k->biaya ?? 0));

        if ($tipeDiskon === 'persen' && $nilaiDiskon > 100) {
            throw ValidationException::withMessages([
                'diskon' => 'Diskon persen tidak boleh melebihi 100%.',
            ]);
        }

        if ($tipeDiskon === 'nominal' && $nilaiDiskon > $subtotalKategori) {
            throw ValidationException::withMessages([
                'diskon' => 'Diskon nominal tidak boleh melebihi total harga kategori.',
            ]);
        }

        DB::transaction(function () use ($data, $kategoriIds, $tipeDiskon, $nilaiDiskon, $paket) {
            $payload = [
                'nama' => $data['nama'],
                'tipe_diskon' => $tipeDiskon,
                'diskon' => $nilaiDiskon,
                'is_aktif' => (bool) ($data['is_aktif'] ?? false),
            ];

            $targetPaket = $paket ?? new Paket();
            $targetPaket->fill($payload)->save();
            $targetPaket->kategori()->sync($kategoriIds);
        });

        return back()->with('success', 'Paket dan diskon disimpan. Invoice lama tidak berubah.');
    }

    private function pastikanStakeholder(): void
    {
        $userId = Auth::id();

        abort_unless(
            $userId !== null
                && DB::table('pengguna_peran')
                    ->where('user_id', $userId)
                    ->where('peran', Peran::Stakeholder->value)
                    ->exists(),
            403
        );
    }
}