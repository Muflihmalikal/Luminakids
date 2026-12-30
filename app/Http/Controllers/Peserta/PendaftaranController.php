<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Http\Requests\Peserta\SimpanPendaftaranRequest;
use App\Models\Invoice;
use App\Models\Kategori;
use App\Services\Pembayaran\InvoiceService;
use App\Services\Pendaftaran\DeteksiBentrokJadwalService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PendaftaranController extends Controller
{
    public function __construct(
        private readonly DeteksiBentrokJadwalService $deteksiBentrokJadwal,
        private readonly InvoiceService $invoiceService,
    ) {}

    public function mulai(Request $request): RedirectResponse
    {
        $request->session()->put('boleh_buka_paket', true);

        return redirect()->route('pendaftaran.paket', $request->only('kategori'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        // Izinkan hanya jika datang dari tombol (session) ATAU redirect balik bawa error validasi
        if (! $request->session()->has('boleh_buka_paket') && ! $request->session()->has('errors')) {
            return redirect()
                ->route('kategori.index')
                ->with('error', 'Silakan akses halaman pendaftaran melalui tombol daftar terlebih dahulu.');
        }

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

        $peserta = $request->user()?->peserta;
        $kategoriTerdaftar = $peserta
            ? DB::table('pendaftaran')
                ->where('peserta_id', $peserta->id)
                ->pluck('kategori_id')
                ->all()
            : [];

        $kategoriTerpilih = old('kategori_ids', []);
        $bentrokJadwal = $request->session()->get('bentrok_jadwal');

        if (! is_array($bentrokJadwal)) {
            $selectedIds = collect((array) $kategoriTerpilih)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();

            $bentrokJadwal = $selectedIds !== []
                ? $this->deteksiBentrokJadwal->deteksi($kategori->whereIn('id', $selectedIds))
                : [];
        }

        return view('peserta.pilih-lomba.paket', [
            'user' => $request->user(),
            'kategori' => $kategori,
            'paketList' => $paketList,
            'paketTerpilih' => old('paket', $request->query('paket')),
            'kategoriTerpilih' => $kategoriTerpilih,
            'kategoriTerdaftar' => $kategoriTerdaftar,
            'bentrokJadwal' => $bentrokJadwal,
        ]);
    }

    public function store(SimpanPendaftaranRequest $request): RedirectResponse
    {
        $peserta = $request->user()?->peserta;

        if (! $peserta) {
            $request->session()->put('boleh_buka_paket', true);

            return back()
                ->withInput()
                ->withErrors(['kategori_ids' => 'Profil peserta belum ditemukan.']);
        }

        /** @var array<int, int> $kategoriIds */
        $kategoriIds = collect($request->validated('kategori_ids'))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $paketKode = (string) $request->validated('paket');
        $paketId = $this->resolvePaketId($paketKode);

        try {
            DB::transaction(function () use ($request, $peserta, $kategoriIds, $paketId, $paketKode): void {
                $kategoriDipilih = Kategori::query()
                    ->whereIn('id', $kategoriIds)
                    ->lockForUpdate()
                    ->orderBy('nama')
                    ->get();

                $bentrokJadwal = $this->deteksiBentrokJadwal->deteksi($kategoriDipilih);

                if ($bentrokJadwal !== [] && ! $request->boolean('konfirmasi_bentrok')) {
                    $request->session()->flash('bentrok_jadwal', $bentrokJadwal);

                    throw ValidationException::withMessages([
                        'jadwal' => 'Terdapat jadwal kategori lomba yang bentrok. Centang konfirmasi jika tetap ingin melanjutkan.',
                    ]);
                }

                $sudahTerdaftar = DB::table('pendaftaran')
                    ->where('peserta_id', $peserta->id)
                    ->whereIn('kategori_id', $kategoriIds)
                    ->pluck('kategori_id')
                    ->all();

                if ($sudahTerdaftar !== []) {
                    throw ValidationException::withMessages([
                        'kategori_ids' => 'Kamu sudah terdaftar pada kategori lomba yang dipilih.',
                    ]);
                }

                $now = now();
                $invoiceId = DB::table('invoice')->insertGetId([
                    'order_id' => 'INV-'.strtoupper(Str::random(12)),
                    'peserta_id' => $peserta->id,
                    'paket_id' => $paketId,
                    'subtotal' => 0,
                    'diskon' => 0,
                    'total' => 0,
                    'status' => 'menunggu',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $rows = array_map(fn (int $kategoriId) => [
                    'invoice_id' => $invoiceId,
                    'peserta_id' => $peserta->id,
                    'kategori_id' => $kategoriId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $kategoriIds);

                DB::table('pendaftaran')->insert($rows);

                $invoice = Invoice::query()->findOrFail($invoiceId);
                $this->invoiceService->sinkronkanRingkasan($invoice, $kategoriDipilih, $paketKode);
            });
        } catch (ValidationException $exception) {
            $request->session()->put('boleh_buka_paket', true);

            throw $exception;
        } catch (QueryException $exception) {
            if ($this->isDuplicateKeyException($exception)) {
                $request->session()->put('boleh_buka_paket', true);

                return back()
                    ->withInput()
                    ->withErrors([
                        'kategori_ids' => 'Pendaftaran ganda terdeteksi: kamu sudah terdaftar pada kategori lomba tersebut.',
                    ]);
            }

            throw $exception;
        }

        $request->session()->put('pendaftaran_paket', [
            'paket' => $paketKode,
            'kategori_ids' => $kategoriIds,
        ]);

        // Hapus izin setelah pendaftaran selesai supaya URL tidak bisa dibuka lagi
        $request->session()->forget('boleh_buka_paket');

        return redirect()
            ->route('beranda')
            ->with('success', 'Kategori lomba dan paket berhasil dipilih.');
    }

    private function resolvePaketId(string $paketKode): ?int
    {
        $query = DB::table('paket');

        if (Schema::hasColumn('paket', 'kode')) {
            $id = $query->where('kode', $paketKode)->value('id');

            return $id !== null ? (int) $id : null;
        }

        $namaFallback = match ($paketKode) {
            'mandiri' => 'Paket Mandiri',
            'juara' => 'Paket Juara (2 Kategori)',
            'lengkap' => 'Paket Lengkap (3 Kategori)',
            default => $paketKode,
        };

        $id = DB::table('paket')
            ->where('nama', $namaFallback)
            ->orWhere('nama', $paketKode)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function isDuplicateKeyException(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        return $sqlState === '23000'
            || $sqlState === '23505'
            || in_array($driverCode, [1062, 19], true);
    }
}
