<?php

namespace App\Services\Ujian;

use App\Enums\StatusPembayaran;
use App\Models\Kategori;
use App\Models\Pendaftaran;
use App\Models\Peserta;
use App\Models\SesiUjian;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SesiUjianService
{
    public function __construct(private readonly TokenService $tokenService, private readonly PenilaianService $penilaianService)
    {
    }

    public function invoiceLunas(Pendaftaran $pendaftaran): bool
    {
        $pendaftaran->loadMissing('invoice');
        $status = $pendaftaran->invoice?->status;

        return $status instanceof StatusPembayaran
            ? $status->isLunas()
            : $status === StatusPembayaran::Lunas->value;
    }

    /**
     * @return array{tersedia: bool, status: string, pesan: string|null}
     */
    public function cekJadwal(Kategori $kategori, ?CarbonInterface $waktu = null): array
    {
        $sekarang = $waktu ?? now();

        if (! $kategori->is_aktif) {
            return [
                'tersedia' => false,
                'status' => 'nonaktif',
                'pesan' => 'Kategori ujian ini sedang tidak aktif.',
            ];
        }

        if ((int) $kategori->durasi <= 0) {
            return [
                'tersedia' => false,
                'status' => 'durasi_tidak_valid',
                'pesan' => 'Durasi ujian untuk kategori ini belum diatur dengan benar.',
            ];
        }

        $mulai = $this->parseWaktu($kategori->mulai);
        $selesai = $this->parseWaktu($kategori->selesai);

        if ($mulai && $sekarang->lt($mulai)) {
            return [
                'tersedia' => false,
                'status' => 'belum_mulai',
                'pesan' => 'Ujian belum dimulai. Jadwal mulai: ' . $mulai->format('d M Y H:i') . '.',
            ];
        }

        if ($selesai && $sekarang->greaterThanOrEqualTo($selesai)) {
            return [
                'tersedia' => false,
                'status' => 'berakhir',
                'pesan' => 'Jadwal ujian sudah berakhir pada ' . $selesai->format('d M Y H:i') . '.',
            ];
        }

        return [
            'tersedia' => true,
            'status' => 'aktif',
            'pesan' => null,
        ];
    }

    public function hitungBatasEfektif(SesiUjian $sesi): ?CarbonInterface
    {
        $sesi->loadMissing('pendaftaran.kategori');
        $kategori = $sesi->pendaftaran?->kategori;

        $batasSesi = $this->parseWaktu($sesi->batas_selesai);

        // Fallback jika ada baris lama dengan batas_selesai NULL
        if ($batasSesi === null) {
            $mulaiSesi = $this->parseWaktu($sesi->mulai);
            if ($mulaiSesi !== null && $kategori !== null && (int) $kategori->durasi > 0) {
                $batasSesi = $mulaiSesi->copy()->addMinutes((int) $kategori->durasi);
            }
        }

        $selesaiKategori = $this->parseWaktu($kategori?->selesai);
        $kandidat = array_values(array_filter([$batasSesi, $selesaiKategori]));

        if ($kandidat === []) {
            return null;
        }

        usort($kandidat, fn (CarbonInterface $a, CarbonInterface $b) => $a->getTimestamp() <=> $b->getTimestamp());

        return $kandidat[0];
    }

    /**
     * @return array{
     *     server_now: string,
     *     server_now_ms: int,
     *     mulai: string|null,
     *     batas_selesai: string|null,
     *     batas_selesai_label: string|null,
     *     sisa_detik: int,
     *     berakhir_karena: string
     * }
     */
    public function infoWaktu(SesiUjian $sesi, ?CarbonInterface $waktu = null): array
    {
        $sekarang = $waktu ?? now();
        $sesi->loadMissing('pendaftaran.kategori');
        $kategori = $sesi->pendaftaran?->kategori;

        $mulai = $this->parseWaktu($sesi->mulai);
        $batasEfektif = $this->hitungBatasEfektif($sesi);
        $selesaiKategori = $this->parseWaktu($kategori?->selesai);
        $batasDariDurasi = ($mulai !== null && $kategori !== null && (int) $kategori->durasi > 0)
            ? $mulai->copy()->addMinutes((int) $kategori->durasi)
            : null;

        $berakhirKarena = match (true) {
            $batasEfektif === null || $batasDariDurasi === null => 'durasi',
            $batasEfektif->getTimestamp() < $batasDariDurasi->getTimestamp() => 'jadwal',
            $selesaiKategori !== null && $selesaiKategori->getTimestamp() === $batasEfektif->getTimestamp() => 'durasi_dan_jadwal',
            default => 'durasi',
        };

        $sisaDetik = $batasEfektif
            ? max(0, $batasEfektif->getTimestamp() - $sekarang->getTimestamp())
            : 0;

        return [
            'server_now' => $sekarang->toIso8601String(),
            'server_now_ms' => $sekarang->getTimestamp() * 1000,
            'mulai' => $mulai?->toIso8601String(),
            'batas_selesai' => $batasEfektif?->toIso8601String(),
            'batas_selesai_label' => $batasEfektif?->format('d M Y H:i'),
            'sisa_detik' => $sisaDetik,
            'berakhir_karena' => $berakhirKarena,
        ];
    }

    public function cocokDenganBrowser(SesiUjian $sesi, Request $request): bool
    {
        $tokenBrowser = (string) $request->session()->get(SesiUjian::sessionKey($sesi->id), '');

        return $tokenBrowser !== ''
            && ! empty($sesi->token_sesi_hash)
            && hash_equals($sesi->token_sesi_hash, hash('sha256', $tokenBrowser));
    }

    public function bersihkanKedaluwarsaUntukPeserta(int $pesertaId, ?CarbonInterface $waktu = null): void
    {
        $sekarang = $waktu ?? now();

        $daftarSesi = SesiUjian::with('pendaftaran.kategori')
            ->where('status', SesiUjian::STATUS_SEDANG_MENGERJAKAN)
            ->whereHas('pendaftaran', fn ($q) => $q->where('peserta_id', $pesertaId))
            ->get();

        foreach ($daftarSesi as $sesi) {
            if ($this->apakahKedaluwarsa($sesi, $sekarang)) {
                $this->tutupOtomatis($sesi, $sekarang);
            }
        }
    }

    public function tutupSemuaKedaluwarsa(?CarbonInterface $waktu = null): int
    {
        $sekarang = $waktu ?? now();
        $ditutup = 0;

        SesiUjian::with('pendaftaran.kategori')
            ->where('status', SesiUjian::STATUS_SEDANG_MENGERJAKAN)
            ->orderBy('id')
            ->chunkById(100, function ($daftarSesi) use ($sekarang, &$ditutup): void {
                foreach ($daftarSesi as $sesi) {
                    if ($this->apakahKedaluwarsa($sesi, $sekarang) && $this->tutupOtomatis($sesi, $sekarang)) {
                        $ditutup++;
                    }
                }
            });

        return $ditutup;
    }

    public function apakahKedaluwarsa(SesiUjian $sesi, ?CarbonInterface $waktu = null): bool
    {
        $sekarang = $waktu ?? now();
        $batasEfektif = $this->hitungBatasEfektif($sesi);

        return $batasEfektif !== null && $sekarang->greaterThanOrEqualTo($batasEfektif);
    }

    public function tutupOtomatis(SesiUjian $sesi, ?CarbonInterface $waktu = null): bool
    {
        $sekarang = $waktu ?? now();
        $mulai = $this->parseWaktu($sesi->mulai);
        $batasEfektif = $this->hitungBatasEfektif($sesi);

        $waktuSelesai = ($batasEfektif && $sekarang->gt($batasEfektif))
            ? $batasEfektif
            : $sekarang;

        if ($mulai && $waktuSelesai->lt($mulai)) {
            $waktuSelesai = $sekarang;
        }

        $adaEsai = $sesi->pendaftaran?->kategori?->soal()->where('tipe', 'esai')->exists();

        $berubah = SesiUjian::query()
            ->whereKey($sesi->id)
            ->where('status', SesiUjian::STATUS_SEDANG_MENGERJAKAN)
            ->update([
                'status' => $adaEsai ? SesiUjian::STATUS_MENUNGGU_PENILAIAN : SesiUjian::STATUS_SELESAI,
                'selesai' => $waktuSelesai,
                'sesi_aktif_peserta_id' => null,
                'token_sesi_hash' => null,
            ]);

        if ($berubah > 0) {
            $sesi->refresh();
            $this->penilaianService->nilaiSesi($sesi);
        }

        return $berubah > 0;
    }

    /**
     * @return array{bisaMulai: bool, bisaLanjutkan: bool, sesiIni: SesiUjian|null, peringatan: string|null}
     */
    public function statusPersiapan(Request $request, Peserta $peserta, Pendaftaran $pendaftaran, Kategori $kategori): array
    {
        $this->bersihkanKedaluwarsaUntukPeserta((int) $peserta->id);

        $jadwal = $this->cekJadwal($kategori);
        $sesiIni = SesiUjian::where('pendaftaran_id', $pendaftaran->id)->first();
        $sesiKategoriLainPendaftaran = $this->cariSesiKategoriLainPendaftaran(
            (int) $peserta->id,
            (int) $kategori->id,
            (int) $pendaftaran->id
        );
        $sesiAktifLain = SesiUjian::with('pendaftaran.kategori')
            ->where('status', SesiUjian::STATUS_SEDANG_MENGERJAKAN)
            ->where('pendaftaran_id', '!=', $pendaftaran->id)
            ->whereHas('pendaftaran', fn ($q) => $q->where('peserta_id', $peserta->id))
            ->first();

        $bisaMulai = $jadwal['tersedia'];
        $bisaLanjutkan = false;
        $peringatan = $jadwal['pesan'];

        if ($sesiIni?->sedangBerjalan()) {
            $bisaMulai = false;

            if ($this->cocokDenganBrowser($sesiIni, $request) && $jadwal['tersedia']) {
                $bisaLanjutkan = true;
                $peringatan = 'Kamu memiliki sesi ujian aktif untuk kategori ini. Klik tombol di bawah untuk melanjutkan sisa waktu.';
            } elseif (! $this->cocokDenganBrowser($sesiIni, $request)) {
                $peringatan = 'Akun ini sedang memiliki sesi ujian aktif di perangkat atau browser lain. Hanya satu sesi aktif yang diperbolehkan.';
            }
        } elseif ($sesiIni !== null) {
            $bisaMulai = false;
            $peringatan = $sesiIni->status === SesiUjian::STATUS_MENUNGGU_PENILAIAN
                ? 'Jawaban ujian untuk kategori ini sudah dikumpulkan dan sedang menunggu penilaian.'
                : 'Ujian untuk kategori ini sudah selesai. Setiap kategori hanya dapat dikerjakan satu kali.';
        } elseif ($sesiKategoriLainPendaftaran !== null) {
            $bisaMulai = false;
            $peringatan = $sesiKategoriLainPendaftaran->sedangBerjalan()
                ? 'Kamu sudah memiliki sesi ujian aktif untuk kategori ini pada pendaftaran lain. Setiap kategori hanya dapat dikerjakan satu kali.'
                : 'Kategori ujian ini sudah pernah dikerjakan pada akun ini. Setiap kategori hanya dapat dikerjakan satu kali.';
        } elseif ($sesiAktifLain !== null) {
            $bisaMulai = false;
            $namaKategoriLain = $sesiAktifLain->pendaftaran?->kategori?->nama ?? 'kategori lain';
            $peringatan = "Kamu masih memiliki sesi ujian aktif pada {$namaKategoriLain}. Selesaikan ujian tersebut terlebih dahulu sebelum membuka ujian ini.";
        }

        return [
            'bisaMulai' => $bisaMulai,
            'bisaLanjutkan' => $bisaLanjutkan,
            'sesiIni' => $sesiIni,
            'peringatan' => $peringatan,
        ];
    }

    /**
     * @return array{status: string, sesi?: SesiUjian, token_sesi?: string, pesan?: string}
     */
    public function mulaiAtauLanjutkan(
        Request $request,
        Peserta $peserta,
        Pendaftaran $pendaftaran,
        string $inputToken
    ): array {
        try {
            return DB::transaction(function () use ($request, $peserta, $pendaftaran, $inputToken): array {
                Peserta::query()->whereKey($peserta->id)->lockForUpdate()->firstOrFail();

                $sekarang = now();
                $pendaftaran->refresh();
                $pendaftaran->loadMissing('invoice');

                if ((int) $pendaftaran->peserta_id !== (int) $peserta->id || ! $this->invoiceLunas($pendaftaran)) {
                    abort(403);
                }

                $kategoriAktif = $pendaftaran->kategori()->firstOrFail();
                $jadwal = $this->cekJadwal($kategoriAktif, $sekarang);

                if (! $jadwal['tersedia']) {
                    return ['status' => 'gagal', 'pesan' => $jadwal['pesan']];
                }

                $cekToken = $this->tokenService->validasiUntukPendaftaran(
                    $pendaftaran,
                    (int) $peserta->id,
                    $inputToken
                );

                if (! $cekToken['valid']) {
                    return ['status' => 'token_salah', 'pesan' => $cekToken['pesan']];
                }

                $this->bersihkanKedaluwarsaUntukPeserta((int) $peserta->id, $sekarang);

                $sesiAktif = SesiUjian::with('pendaftaran.kategori')
                    ->where('status', SesiUjian::STATUS_SEDANG_MENGERJAKAN)
                    ->whereHas('pendaftaran', fn ($q) => $q->where('peserta_id', $peserta->id))
                    ->first();

                if ($sesiAktif !== null) {
                    if ((int) $sesiAktif->pendaftaran_id !== (int) $pendaftaran->id) {
                        if ((int) $sesiAktif->pendaftaran?->kategori_id === (int) $kategoriAktif->id) {
                            return [
                                'status' => 'gagal',
                                'pesan' => 'Kamu sudah memiliki sesi ujian aktif untuk kategori ini pada pendaftaran lain. Setiap kategori hanya dapat dikerjakan satu kali.',
                            ];
                        }

                        $namaKategoriLain = $sesiAktif->pendaftaran?->kategori?->nama ?? 'kategori lain';

                        return [
                            'status' => 'gagal',
                            'pesan' => "Kamu masih memiliki sesi ujian aktif pada {$namaKategoriLain}. Selesaikan terlebih dahulu sebelum membuka ujian kategori lain.",
                        ];
                    }

                    if (! $this->cocokDenganBrowser($sesiAktif, $request)) {
                        return [
                            'status' => 'gagal',
                            'pesan' => 'Akun ini sedang memiliki sesi ujian aktif di perangkat atau browser lain. Hanya satu sesi aktif yang diperbolehkan.',
                        ];
                    }

                    return ['status' => 'lanjut', 'sesi' => $sesiAktif];
                }

                if (SesiUjian::where('pendaftaran_id', $pendaftaran->id)->exists()) {
                    return [
                        'status' => 'gagal',
                        'pesan' => 'Ujian untuk kategori ini sudah selesai. Setiap kategori hanya dapat dikerjakan satu kali.',
                    ];
                }

                if ($this->cariSesiKategoriLainPendaftaran((int) $peserta->id, (int) $kategoriAktif->id, (int) $pendaftaran->id) !== null) {
                    return [
                        'status' => 'gagal',
                        'pesan' => 'Kategori ujian ini sudah pernah dikerjakan pada akun ini. Setiap kategori hanya dapat dikerjakan satu kali.',
                    ];
                }

                $batasDariDurasi = $sekarang->copy()->addMinutes((int) $kategoriAktif->durasi);
                $selesaiJadwal = $this->parseWaktu($kategoriAktif->selesai);
                $batasSelesai = ($selesaiJadwal && $selesaiJadwal->lt($batasDariDurasi))
                    ? $selesaiJadwal
                    : $batasDariDurasi;

                if ($batasSelesai->lessThanOrEqualTo($sekarang)) {
                    return [
                        'status' => 'gagal',
                        'pesan' => 'Jadwal ujian sudah berakhir.',
                    ];
                }

                $tokenSesi = Str::random(64);

                $sesi = SesiUjian::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'mulai' => $sekarang,
                    'batas_selesai' => $batasSelesai,
                    'status' => SesiUjian::STATUS_SEDANG_MENGERJAKAN,
                    'sesi_aktif_peserta_id' => $peserta->id,
                    'token_sesi_hash' => hash('sha256', $tokenSesi),
                ]);

                return [
                    'status' => 'baru',
                    'sesi' => $sesi,
                    'token_sesi' => $tokenSesi,
                ];
            });
        } catch (UniqueConstraintViolationException $e) {
            $pesan = $e->getMessage();

            if (! str_contains($pesan, 'sesi_aktif_peserta_id') && ! str_contains($pesan, 'pendaftaran_id')) {
                throw $e;
            }

            return [
                'status' => 'gagal',
                'pesan' => 'Sesi ujian aktif sudah dibuka pada tab atau perangkat lain. Hanya satu sesi aktif yang diperbolehkan.',
            ];
        }
    }

    private function cariSesiKategoriLainPendaftaran(int $pesertaId, int $kategoriId, int $pendaftaranId): ?SesiUjian
    {
        return SesiUjian::query()
            ->where('pendaftaran_id', '!=', $pendaftaranId)
            ->whereHas('pendaftaran', fn ($q) => $q
                ->where('peserta_id', $pesertaId)
                ->where('kategori_id', $kategoriId))
            ->first();
    }

    private function parseWaktu(mixed $nilai): ?CarbonInterface
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        return $nilai instanceof CarbonInterface ? $nilai : Carbon::parse($nilai);
    }
}