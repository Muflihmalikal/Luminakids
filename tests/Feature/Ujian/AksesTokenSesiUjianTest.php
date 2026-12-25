<?php

namespace Tests\Feature\Ujian;

use App\Enums\Peran;
use App\Enums\StatusPembayaran;
use App\Models\Invoice;
use App\Models\Kategori;
use App\Models\Pendaftaran;
use App\Models\SesiUjian;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;

class AksesTokenSesiUjianTest extends TestCase
{
    use RefreshDatabase;

    public function test_kategori_sama_untuk_peserta_sama_ditolak_unique_database(): void
    {
        $a = $this->buatDataPesertaUjian('once@contoh.test', '081111111111', 'TOKEN-ONCE-1', 'Matematika');

        $invoice2 = Invoice::create([
            'order_id' => 'ORD-' . strtoupper(Str::random(8)),
            'peserta_id' => $a['peserta']->id,
            'subtotal' => $a['kategori']->biaya,
            'total' => $a['kategori']->biaya,
            'status' => StatusPembayaran::Lunas->value,
            'waktu_bayar' => now(),
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Pendaftaran::create([
            'peserta_id' => $a['peserta']->id,
            'kategori_id' => $a['kategori']->id,
            'invoice_id' => $invoice2->id,
            'token' => 'TOKEN-ONCE-2',
        ]);
    }

    public function test_token_sama_ditolak_unique_database(): void
    {
        $this->buatDataPesertaUjian('tok1@contoh.test', '081111111111', 'TOKEN-SAMA', 'Matematika');

        $this->expectException(UniqueConstraintViolationException::class);

        $this->buatDataPesertaUjian('tok2@contoh.test', '082222222222', 'TOKEN-SAMA', 'IPA');
    }

    public function test_waktu_ujian_dihitung_di_server_meski_klien_mengirim_waktu_palsu(): void
    {
        $awal = Carbon::parse('2026-12-25 01:00:00', config('app.timezone'));
        Carbon::setTestNow($awal);

        try {
            $a = $this->buatDataPesertaUjian(
                'waktu1@contoh.test',
                '081111111111',
                'TOKEN-WKT',
                'Matematika',
                mulai: $awal->copy()->subMinutes(10),
                selesai: $awal->copy()->addHours(2)
            );

            $this->actingAs($a['user'])
                ->post(route('ujian.mulai', $a['pendaftaran']), [
                    'konfirmasi_siap' => '1',
                    'token' => 'TOKEN-WKT',
                    'mulai' => $awal->copy()->addHours(5)->toDateTimeString(),
                    'batas_selesai' => $awal->copy()->addHours(10)->toDateTimeString(),
                    'durasi' => 999,
                    'sisa_detik' => 99999,
                ])
                ->assertRedirect();

            $sesi = SesiUjian::firstOrFail();

            $this->assertSame('2026-12-25 01:00:00', $sesi->mulai->toDateTimeString());
            $this->assertSame('2026-12-25 02:00:00', $sesi->batas_selesai->toDateTimeString());

            $this->actingAs($a['user'])
                ->getJson(route('ujian.waktu', [
                    'pendaftaran' => $a['pendaftaran'],
                    'sesi' => $sesi,
                ]))
                ->assertOk()
                ->assertJsonPath('status', 'aktif')
                ->assertJsonPath('sisa_detik', 3600);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_jadwal_kategori_diperpendek_memperbarui_batas_efektif_dan_menutup_tepat_waktu(): void
    {
        $awal = Carbon::parse('2026-12-25 01:00:00', config('app.timezone'));
        Carbon::setTestNow($awal);

        try {
            $a = $this->buatDataPesertaUjian(
                'waktu2@contoh.test',
                '081111111111',
                'TOKEN-WKT2',
                'Matematika',
                mulai: $awal->copy()->subMinutes(10),
                selesai: $awal->copy()->addMinutes(90)
            );

            $this->actingAs($a['user'])->post(route('ujian.mulai', $a['pendaftaran']), [
                'konfirmasi_siap' => '1',
                'token' => 'TOKEN-WKT2',
            ])->assertRedirect();

            $sesi = SesiUjian::firstOrFail();

            // Panitia memperpendek jadwal akhir menjadi 25 menit setelah peserta mulai
            $a['kategori']->update(['selesai' => $awal->copy()->addMinutes(25)]);

            Carbon::setTestNow($awal->copy()->addMinutes(10));

            $this->actingAs($a['user'])
                ->getJson(route('ujian.waktu', [
                    'pendaftaran' => $a['pendaftaran'],
                    'sesi' => $sesi,
                ]))
                ->assertOk()
                ->assertJsonPath('sisa_detik', 900);

            Carbon::setTestNow($awal->copy()->addMinutes(25));

            $this->actingAs($a['user'])
                ->getJson(route('ujian.waktu', [
                    'pendaftaran' => $a['pendaftaran'],
                    'sesi' => $sesi,
                ]))
                ->assertStatus(410)
                ->assertJsonPath('status', 'berakhir')
                ->assertJsonPath('redirect', route('ujian.persiapan', $a['pendaftaran']));

            $sesi->refresh();
            $this->assertSame(SesiUjian::STATUS_SELESAI, $sesi->status);
            $this->assertSame('2026-12-25 01:25:00', $sesi->selesai->toDateTimeString());
            $this->assertNull($sesi->sesi_aktif_peserta_id);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_peserta_dapat_melanjutkan_sesi_setelah_koneksi_terputus_tanpa_reset_timer(): void
    {
        $awal = Carbon::parse('2026-12-25 01:00:00', config('app.timezone'));
        Carbon::setTestNow($awal);

        try {
            $a = $this->buatDataPesertaUjian(
                'lanjut@contoh.test',
                '081111111111',
                'TOKEN-LJT',
                'Matematika',
                mulai: $awal->copy()->subMinutes(10),
                selesai: $awal->copy()->addHours(2)
            );

            $this->actingAs($a['user'])->post(route('ujian.mulai', $a['pendaftaran']), [
                'konfirmasi_siap' => '1',
                'token' => 'TOKEN-LJT',
            ])->assertRedirect();

            $sesi = SesiUjian::firstOrFail();

            // Simulasikan koneksi terputus selama 20 menit lalu kembali di browser yang sama
            Carbon::setTestNow($awal->copy()->addMinutes(20));

            $this->actingAs($a['user'])
                ->get(route('ujian.persiapan', $a['pendaftaran']))
                ->assertOk()
                ->assertSee('Lanjutkan Ujian');

            $this->actingAs($a['user'])
                ->get(route('ujian.kerjakan', [
                    'pendaftaran' => $a['pendaftaran'],
                    'sesi' => $sesi,
                ]))
                ->assertOk()
                ->assertSee('data-sisa-detik="2400"', false);

            $this->actingAs($a['user'])
                ->getJson(route('ujian.waktu', [
                    'pendaftaran' => $a['pendaftaran'],
                    'sesi' => $sesi,
                ]))
                ->assertOk()
                ->assertJsonPath('sisa_detik', 2400);

            $sesi->refresh();
            $this->assertDatabaseCount('sesi_ujian', 1);
            $this->assertSame('2026-12-25 01:00:00', $sesi->mulai->toDateTimeString());
            $this->assertSame('2026-12-25 02:00:00', $sesi->batas_selesai->toDateTimeString());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_koneksi_terputus_melewati_batas_waktu_otomatis_ditutup(): void
    {
        $awal = Carbon::parse('2026-12-25 01:00:00', config('app.timezone'));
        Carbon::setTestNow($awal);

        try {
            $a = $this->buatDataPesertaUjian(
                'putus@contoh.test',
                '081111111111',
                'TOKEN-PTS',
                'Matematika',
                mulai: $awal->copy()->subMinutes(10),
                selesai: $awal->copy()->addHours(2)
            );

            $this->actingAs($a['user'])->post(route('ujian.mulai', $a['pendaftaran']), [
                'konfirmasi_siap' => '1',
                'token' => 'TOKEN-PTS',
            ])->assertRedirect();

            $sesi = SesiUjian::firstOrFail();

            Carbon::setTestNow($awal->copy()->addMinutes(61));

            $this->actingAs($a['user'])
                ->get(route('ujian.kerjakan', [
                    'pendaftaran' => $a['pendaftaran'],
                    'sesi' => $sesi,
                ]))
                ->assertRedirect(route('ujian.persiapan', $a['pendaftaran']))
                ->assertSessionHas('error');

            $sesi->refresh();
            $this->assertSame(SesiUjian::STATUS_SELESAI, $sesi->status);
            $this->assertSame('2026-12-25 02:00:00', $sesi->selesai->toDateTimeString());
            $this->assertNull($sesi->sesi_aktif_peserta_id);
            $this->assertNull($sesi->token_sesi_hash);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_endpoint_waktu_perangkat_lain_mengembalikan_409_json(): void
    {
        $a = $this->buatDataPesertaUjian('beda@contoh.test', '081111111111', 'TOKEN-BD', 'Matematika');

        $this->actingAs($a['user'])->post(route('ujian.mulai', $a['pendaftaran']), [
            'konfirmasi_siap' => '1',
            'token' => 'TOKEN-BD',
        ])->assertRedirect();

        $sesi = SesiUjian::firstOrFail();
        $this->flushSession();

        $this->actingAs($a['user'])
            ->getJson(route('ujian.waktu', [
                'pendaftaran' => $a['pendaftaran'],
                'sesi' => $sesi,
            ]))
            ->assertStatus(409)
            ->assertJsonPath('status', 'tidak_cocok')
            ->assertJsonPath('redirect', route('ujian.persiapan', $a['pendaftaran']));
    }

    public function test_token_valid_sesuai_jadwal_membuat_sesi_dan_masuk_ke_ujian(): void
    {
        $a = $this->buatDataPesertaUjian('peserta1@contoh.test', '081111111111', 'TOKEN-MTK', 'Matematika');

        $response = $this->actingAs($a['user'])
            ->post(route('ujian.mulai', $a['pendaftaran']), [
                'konfirmasi_siap' => '1',
                'token' => '  token-mtk  ',
            ]);

        $sesi = SesiUjian::firstOrFail();

        $response->assertRedirect(route('ujian.kerjakan', [
            'pendaftaran' => $a['pendaftaran'],
            'sesi' => $sesi,
        ]));

        $this->assertSame(SesiUjian::STATUS_SEDANG_MENGERJAKAN, $sesi->status);
        $this->assertSame($a['peserta']->id, (int) $sesi->sesi_aktif_peserta_id);

        $this->actingAs($a['user'])
            ->get(route('ujian.kerjakan', [
                'pendaftaran' => $a['pendaftaran'],
                'sesi' => $sesi,
            ]))
            ->assertOk()
            ->assertSee('Sesi Ujian Aktif');
    }

    public function test_peserta_lain_dan_belum_lunas_ditolak_403_saat_post_mulai(): void
    {
        $a = $this->buatDataPesertaUjian('peserta1@contoh.test', '081111111111', 'TOKEN-A', 'Matematika');
        $b = $this->buatDataPesertaUjian('peserta2@contoh.test', '082222222222', 'TOKEN-B', 'IPA');

        $this->actingAs($b['user'])
            ->post(route('ujian.mulai', $a['pendaftaran']), [])
            ->assertForbidden();

        $a['invoice']->update(['status' => StatusPembayaran::Menunggu->value]);

        $this->actingAs($a['user'])
            ->post(route('ujian.mulai', $a['pendaftaran']), [])
            ->assertForbidden();
    }

    public function test_token_milik_akun_lain_ditolak(): void
    {
        $a = $this->buatDataPesertaUjian('peserta1@contoh.test', '081111111111', 'TOKEN-A', 'Matematika');
        $b = $this->buatDataPesertaUjian('peserta2@contoh.test', '082222222222', 'TOKEN-B', 'Matematika');

        $this->actingAs($b['user'])
            ->from(route('ujian.persiapan', $b['pendaftaran']))
            ->post(route('ujian.mulai', $b['pendaftaran']), [
                'konfirmasi_siap' => '1',
                'token' => $a['pendaftaran']->token,
            ])
            ->assertRedirect(route('ujian.persiapan', $b['pendaftaran']))
            ->assertSessionHasErrors('token');

        $this->assertDatabaseCount('sesi_ujian', 0);
    }

    public function test_token_kategori_lain_milik_peserta_yang_sama_ditolak(): void
    {
        $a = $this->buatDataPesertaUjian('peserta1@contoh.test', '081111111111', 'TOKEN-MTK', 'Matematika');
        $b = $this->tambahKategoriUntukPeserta($a['peserta'], 'TOKEN-IPA', 'IPA');

        $this->actingAs($a['user'])
            ->from(route('ujian.persiapan', $b['pendaftaran']))
            ->post(route('ujian.mulai', $b['pendaftaran']), [
                'konfirmasi_siap' => '1',
                'token' => 'TOKEN-MTK',
            ])
            ->assertRedirect(route('ujian.persiapan', $b['pendaftaran']))
            ->assertSessionHasErrors('token');

        $this->assertDatabaseCount('sesi_ujian', 0);
    }

    public function test_tidak_bisa_membuka_ujian_kategori_lain_lewat_url(): void
    {
        $a = $this->buatDataPesertaUjian('peserta1@contoh.test', '081111111111', 'TOKEN-MTK', 'Matematika');
        $b = $this->tambahKategoriUntukPeserta($a['peserta'], 'TOKEN-IPA', 'IPA');

        $this->actingAs($a['user'])->post(route('ujian.mulai', $a['pendaftaran']), [
            'konfirmasi_siap' => '1',
            'token' => 'TOKEN-MTK',
        ]);

        $sesiA = SesiUjian::firstOrFail();

        $this->actingAs($a['user'])
            ->get(route('ujian.kerjakan', [
                'pendaftaran' => $b['pendaftaran'],
                'sesi' => $sesiA,
            ]))
            ->assertForbidden();
    }

    public function test_ujian_diluar_jadwal_atau_nonaktif_ditolak(): void
    {
        $belumMulai = $this->buatDataPesertaUjian(
            'p1@contoh.test', '081111111111', 'TOKEN-1', 'Kat 1',
            mulai: now()->addHour(), selesai: now()->addHours(2)
        );
        $sudahSelesai = $this->buatDataPesertaUjian(
            'p2@contoh.test', '082222222222', 'TOKEN-2', 'Kat 2',
            mulai: now()->subHours(2), selesai: now()->subMinute()
        );
        $nonaktif = $this->buatDataPesertaUjian(
            'p3@contoh.test', '083333333333', 'TOKEN-3', 'Kat 3',
            isAktif: false
        );

        foreach ([$belumMulai, $sudahSelesai, $nonaktif] as $item) {
            $this->actingAs($item['user'])
                ->from(route('ujian.persiapan', $item['pendaftaran']))
                ->post(route('ujian.mulai', $item['pendaftaran']), [
                    'konfirmasi_siap' => '1',
                    'token' => $item['pendaftaran']->token,
                ])
                ->assertRedirect(route('ujian.persiapan', $item['pendaftaran']))
                ->assertSessionHas('error');
        }

        $this->assertDatabaseCount('sesi_ujian', 0);
    }

    public function test_hanya_satu_sesi_aktif_lintas_kategori_per_peserta(): void
    {
        $a = $this->buatDataPesertaUjian('peserta1@contoh.test', '081111111111', 'TOKEN-MTK', 'Matematika');
        $b = $this->tambahKategoriUntukPeserta($a['peserta'], 'TOKEN-IPA', 'IPA');

        $this->actingAs($a['user'])->post(route('ujian.mulai', $a['pendaftaran']), [
            'konfirmasi_siap' => '1',
            'token' => 'TOKEN-MTK',
        ])->assertRedirect();

        $this->actingAs($a['user'])
            ->from(route('ujian.persiapan', $b['pendaftaran']))
            ->post(route('ujian.mulai', $b['pendaftaran']), [
                'konfirmasi_siap' => '1',
                'token' => 'TOKEN-IPA',
            ])
            ->assertRedirect(route('ujian.persiapan', $b['pendaftaran']))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('sesi_ujian', 1);
    }

    public function test_hanya_satu_sesi_aktif_per_perangkat_browser(): void
    {
        $a = $this->buatDataPesertaUjian('peserta1@contoh.test', '081111111111', 'TOKEN-MTK', 'Matematika');

        $this->actingAs($a['user'])->post(route('ujian.mulai', $a['pendaftaran']), [
            'konfirmasi_siap' => '1',
            'token' => 'TOKEN-MTK',
        ])->assertRedirect();

        $sesi = SesiUjian::firstOrFail();

        // Kosongkan sesi browser untuk menyimulasikan login dari perangkat/browser lain
        $this->flushSession();

        $this->actingAs($a['user'])
            ->from(route('ujian.persiapan', $a['pendaftaran']))
            ->post(route('ujian.mulai', $a['pendaftaran']), [
                'konfirmasi_siap' => '1',
                'token' => 'TOKEN-MTK',
            ])
            ->assertRedirect(route('ujian.persiapan', $a['pendaftaran']))
            ->assertSessionHas('error');

        $this->actingAs($a['user'])
            ->get(route('ujian.kerjakan', [
                'pendaftaran' => $a['pendaftaran'],
                'sesi' => $sesi,
            ]))
            ->assertRedirect(route('ujian.persiapan', $a['pendaftaran']))
            ->assertSessionHas('error');
    }

    public function test_browser_yang_sama_dapat_melanjutkan_sesi_aktif(): void
    {
        $a = $this->buatDataPesertaUjian('peserta1@contoh.test', '081111111111', 'TOKEN-MTK', 'Matematika');

        $this->actingAs($a['user'])->post(route('ujian.mulai', $a['pendaftaran']), [
            'konfirmasi_siap' => '1',
            'token' => 'TOKEN-MTK',
        ]);

        $sesi = SesiUjian::firstOrFail();

        $this->actingAs($a['user'])
            ->post(route('ujian.mulai', $a['pendaftaran']), [
                'konfirmasi_siap' => '1',
                'token' => 'TOKEN-MTK',
            ])
            ->assertRedirect(route('ujian.kerjakan', [
                'pendaftaran' => $a['pendaftaran'],
                'sesi' => $sesi,
            ]));

        $this->assertDatabaseCount('sesi_ujian', 1);
    }

    public function test_sesi_kedaluwarsa_otomatis_ditutup_dan_mengizinkan_kategori_lain(): void
    {
        $a = $this->buatDataPesertaUjian('peserta1@contoh.test', '081111111111', 'TOKEN-MTK', 'Matematika');
        $b = $this->tambahKategoriUntukPeserta($a['peserta'], 'TOKEN-IPA', 'IPA');

        SesiUjian::create([
            'pendaftaran_id' => $a['pendaftaran']->id,
            'mulai' => now()->subHours(2),
            'batas_selesai' => now()->subMinute(),
            'status' => SesiUjian::STATUS_SEDANG_MENGERJAKAN,
            'sesi_aktif_peserta_id' => $a['peserta']->id,
            'token_sesi_hash' => hash('sha256', 'lama'),
        ]);

        $this->actingAs($a['user'])
            ->post(route('ujian.mulai', $b['pendaftaran']), [
                'konfirmasi_siap' => '1',
                'token' => 'TOKEN-IPA',
            ])
            ->assertRedirect();

        $sesiA = SesiUjian::where('pendaftaran_id', $a['pendaftaran']->id)->firstOrFail();
        $sesiB = SesiUjian::where('pendaftaran_id', $b['pendaftaran']->id)->firstOrFail();

        $this->assertSame(SesiUjian::STATUS_SELESAI, $sesiA->status);
        $this->assertNotNull($sesiA->selesai);
        $this->assertNull($sesiA->sesi_aktif_peserta_id);
        $this->assertSame(SesiUjian::STATUS_SEDANG_MENGERJAKAN, $sesiB->status);
        $this->assertSame($a['peserta']->id, (int) $sesiB->sesi_aktif_peserta_id);
    }

    public function test_ujian_selesai_atau_menunggu_penilaian_tidak_bisa_dimulai_ulang(): void
    {
        $a = $this->buatDataPesertaUjian('p1@contoh.test', '081111111111', 'TOKEN-1', 'Matematika');
        $b = $this->buatDataPesertaUjian('p2@contoh.test', '082222222222', 'TOKEN-2', 'IPA');

        SesiUjian::create([
            'pendaftaran_id' => $a['pendaftaran']->id,
            'mulai' => now()->subMinutes(40),
            'batas_selesai' => now()->addMinutes(20),
            'selesai' => now()->subMinutes(5),
            'status' => SesiUjian::STATUS_SELESAI,
            'sesi_aktif_peserta_id' => null,
            'token_sesi_hash' => null,
        ]);

        SesiUjian::create([
            'pendaftaran_id' => $b['pendaftaran']->id,
            'mulai' => now()->subMinutes(40),
            'batas_selesai' => now()->addMinutes(20),
            'selesai' => now()->subMinutes(5),
            'status' => SesiUjian::STATUS_MENUNGGU_PENILAIAN,
            'sesi_aktif_peserta_id' => null,
            'token_sesi_hash' => null,
        ]);

        foreach ([$a, $b] as $item) {
            $this->actingAs($item['user'])
                ->from(route('ujian.persiapan', $item['pendaftaran']))
                ->post(route('ujian.mulai', $item['pendaftaran']), [
                    'konfirmasi_siap' => '1',
                    'token' => $item['pendaftaran']->token,
                ])
                ->assertRedirect(route('ujian.persiapan', $item['pendaftaran']))
                ->assertSessionHas('error');
        }
    }

    public function test_unik_database_mencegah_dua_sesi_aktif_untuk_satu_peserta(): void
    {
        $a = $this->buatDataPesertaUjian('peserta1@contoh.test', '081111111111', 'TOKEN-MTK', 'Matematika');
        $b = $this->tambahKategoriUntukPeserta($a['peserta'], 'TOKEN-IPA', 'IPA');

        SesiUjian::create([
            'pendaftaran_id' => $a['pendaftaran']->id,
            'mulai' => now(),
            'batas_selesai' => now()->addHour(),
            'status' => SesiUjian::STATUS_SEDANG_MENGERJAKAN,
            'sesi_aktif_peserta_id' => $a['peserta']->id,
            'token_sesi_hash' => hash('sha256', 'satu'),
        ]);

        $this->expectException(QueryException::class);

        SesiUjian::create([
            'pendaftaran_id' => $b['pendaftaran']->id,
            'mulai' => now(),
            'batas_selesai' => now()->addHour(),
            'status' => SesiUjian::STATUS_SEDANG_MENGERJAKAN,
            'sesi_aktif_peserta_id' => $a['peserta']->id,
            'token_sesi_hash' => hash('sha256', 'dua'),
        ]);
    }

    private function buatDataPesertaUjian(
        string $email,
        string $noWa,
        string $token,
        string $namaKategori,
        mixed $mulai = null,
        mixed $selesai = null,
        bool $isAktif = true,
    ): array {
        $user = User::create([
            'name' => 'Peserta Uji',
            'email' => $email,
            'password' => 'password',
        ]);
        $user->peran()->firstOrCreate(['peran' => Peran::Peserta->value]);

        $peserta = $user->peserta()->create([
            'tanggal_lahir' => '2016-05-10',
            'sekolah' => 'SD Contoh',
            'kelas' => 4,
            'no_wa' => $noWa,
            'nama_wali' => 'Wali Contoh',
            'persetujuan_wali' => true,
        ]);

        $dataKat = $this->tambahKategoriUntukPeserta($peserta, $token, $namaKategori, $mulai, $selesai, $isAktif);

        return [
            'user' => $user,
            'peserta' => $peserta,
            ...$dataKat,
        ];
    }

    private function tambahKategoriUntukPeserta(
        mixed $peserta,
        string $token,
        string $namaKategori,
        mixed $mulai = null,
        mixed $selesai = null,
        bool $isAktif = true,
    ): array {
        $kategori = Kategori::firstOrCreate(
            ['nama' => $namaKategori, 'kelas' => '4-6'],
            [
                'biaya' => 50000,
                'mulai' => $mulai ?? now()->subMinutes(10),
                'selesai' => $selesai ?? now()->addHour(),
                'durasi' => 60,
                'jumlah_soal' => 30,
                'link_grup' => 'https://chat.whatsapp.com/contoh',
                'is_aktif' => $isAktif,
                'hasil_dipublikasikan' => false,
            ],
        );

        $invoice = Invoice::create([
            'order_id' => 'ORD-' . strtoupper(Str::random(8)),
            'peserta_id' => $peserta->id,
            'subtotal' => $kategori->biaya,
            'total' => $kategori->biaya,
            'status' => StatusPembayaran::Lunas->value,
            'waktu_bayar' => now(),
        ]);

        $pendaftaran = Pendaftaran::create([
            'peserta_id' => $peserta->id,
            'kategori_id' => $kategori->id,
            'invoice_id' => $invoice->id,
            'token' => $token,
        ]);

        return [
            'kategori' => $kategori,
            'invoice' => $invoice,
            'pendaftaran' => $pendaftaran,
        ];
    }
}