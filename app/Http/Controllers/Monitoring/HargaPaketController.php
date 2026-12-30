<?php

namespace App\Http\Controllers\Monitoring;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HargaPaketController extends Controller
{
    public function index(): View
    {
        $this->pastikanStakeholder();

        return view('monitoring.harga-paket', [
            'kategori' => DB::table('kategori')->orderBy('nama')->get(),
            'paket' => DB::table('paket')->orderBy('id')->get(),
            'isiPaket' => DB::table('paket_kategori')->get()
                ->groupBy('paket_id')
                ->map(fn ($baris) => $baris->pluck('kategori_id')->all()),
        ]);
    }

    public function updateHarga(Request $request, int $kategori): RedirectResponse
    {
        $this->pastikanStakeholder();

        $data = $request->validate(['biaya' => ['required', 'integer', 'min:0', 'max:9999999999']]);

        abort_unless(DB::table('kategori')->where('id', $kategori)->exists(), 404);
        DB::table('kategori')->where('id', $kategori)->update($data + ['updated_at' => now()]);

        return back()->with('sukses', 'Harga kategori disimpan.');
    }

    public function simpanPaket(Request $request, ?int $paket = null): RedirectResponse
    {
        $this->pastikanStakeholder();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'diskon' => ['required', 'integer', 'min:0'],
            'kategori' => ['required', 'array', 'min:1'],
            'kategori.*' => ['integer', 'distinct', 'exists:kategori,id'],
        ]);

        if ($data['diskon'] > DB::table('kategori')->whereIn('id', $data['kategori'])->sum('biaya')) {
            throw ValidationException::withMessages([
                'diskon' => 'Diskon tidak boleh melebihi total harga kategori.',
            ]);
        }

        DB::transaction(function () use ($request, $data, $paket) {
            $isi = [
                'nama' => $data['nama'],
                'diskon' => $data['diskon'],
                'is_aktif' => $request->boolean('is_aktif'),
                'updated_at' => now(),
            ];

            if ($paket) {
                abort_unless(DB::table('paket')->where('id', $paket)->exists(), 404);
                DB::table('paket')->where('id', $paket)->update($isi);
                $id = $paket;
            } else {
                $id = DB::table('paket')->insertGetId($isi + ['created_at' => now()]);
            }

            DB::table('paket_kategori')->where('paket_id', $id)->delete();
            DB::table('paket_kategori')->insert(array_map(
                fn ($k) => ['paket_id' => $id, 'kategori_id' => $k],
                $data['kategori']
            ));
        });

        return back()->with('sukses', 'Paket disimpan.');
    }

    private function pastikanStakeholder(): void
    {
        abort_unless(DB::table('pengguna_peran')
            ->where('user_id', auth()->id())
            ->where('peran', Peran::Stakeholder->value)
            ->exists(), 403);
    }
}