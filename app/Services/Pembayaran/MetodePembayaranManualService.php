<?php

namespace App\Services\Pembayaran;

use InvalidArgumentException;

class MetodePembayaranManualService
{
    /**
     * @return array<string, array{
     *     label: string,
     *     ringkasan: string,
     *     kanal: array<string, array{label: string, tujuan: string, instruksi: list<string>}>
     * }>
     */
    public function daftarMetode(): array
    {
        return [
            'qris' => [
                'label' => 'QRIS',
                'ringkasan' => 'Scan menggunakan aplikasi bank atau dompet digital yang mendukung QRIS.',
                'kanal' => [
                    'qris_statis' => [
                        'label' => 'QRIS Lumina Kids',
                        'tujuan' => 'Scan kode QR di samping',
                        'instruksi' => [
                            'Buka aplikasi mobile banking atau e-wallet yang mendukung QRIS.',
                            'Scan kode QRIS dan pastikan nominal sesuai tagihan :nominal.',
                            'Simpan bukti bayar lalu unggah atau catat pada form konfirmasi manual.',
                        ],
                    ],
                ],
            ],
            'virtual_account' => [
                'label' => 'Virtual Account',
                'ringkasan' => 'Transfer manual ke nomor Virtual Account sesuai bank pilihan.',
                'kanal' => [
                    'bca_va' => [
                        'label' => 'BCA Virtual Account',
                        'tujuan' => '8077-XXXX-XXXX-XXXX',
                        'instruksi' => [
                            'Buka menu Transfer > Virtual Account di aplikasi atau ATM BCA.',
                            'Masukkan nomor tujuan dan nominal :nominal.',
                            'Simpan bukti pembayaran untuk diverifikasi admin.',
                        ],
                    ],
                    'bri_va' => [
                        'label' => 'BRI Virtual Account',
                        'tujuan' => '2621-XXXX-XXXX-XXXX',
                        'instruksi' => [
                            'Pilih menu BRIVA pada aplikasi atau ATM BRI.',
                            'Periksa nama penerima dan nominal :nominal, lalu selesaikan pembayaran.',
                            'Simpan bukti transaksi untuk konfirmasi manual.',
                        ],
                    ],
                    'bni_va' => [
                        'label' => 'BNI Virtual Account',
                        'tujuan' => '8801-XXXX-XXXX-XXXX',
                        'instruksi' => [
                            'Masuk ke menu Transfer > Virtual Account Billing di BNI.',
                            'Masukkan nomor tujuan dan bayar sesuai nominal :nominal.',
                            'Simpan bukti pembayaran untuk diverifikasi admin.',
                        ],
                    ],
                    'mandiri_va' => [
                        'label' => 'Mandiri Virtual Account',
                        'tujuan' => '8890-XXXX-XXXX-XXXX',
                        'instruksi' => [
                            'Pilih Bayar > Multipayment / Virtual Account di Livin.',
                            'Konfirmasi nominal :nominal lalu selesaikan transaksi.',
                            'Simpan bukti pembayaran untuk konfirmasi manual.',
                        ],
                    ],
                ],
            ],
            'ewallet' => [
                'label' => 'E-Wallet',
                'ringkasan' => 'Kirim saldo manual ke akun e-wallet panitia.',
                'kanal' => [
                    'gopay' => [
                        'label' => 'GoPay',
                        'tujuan' => '08XX-XXXX-XXXX (a.n. Lumina Kids)',
                        'instruksi' => [
                            'Buka GoPay dan pilih kirim ke nomor tujuan.',
                            'Masukkan nominal :nominal dan cantumkan kode invoice pada catatan.',
                            'Simpan tangkapan layar bukti bayar untuk diverifikasi admin.',
                        ],
                    ],
                    'shopeepay' => [
                        'label' => 'ShopeePay',
                        'tujuan' => '08XX-XXXX-XXXX (a.n. Lumina Kids)',
                        'instruksi' => [
                            'Buka ShopeePay, pilih Transfer, lalu masukkan nomor tujuan.',
                            'Selesaikan transaksi sebesar :nominal dan simpan bukti bayar.',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array{metode: string, kanal: string, label: string, tujuan: string, instruksi: list<string>}
     */
    public function ambilDetailKanal(string $metode, string $kanal, ?string $nominalFormat = null): array
    {
        $daftar = $this->daftarMetode();

        if (! isset($daftar[$metode]['kanal'][$kanal])) {
            throw new InvalidArgumentException('Metode atau kanal pembayaran tidak valid.');
        }

        $detail = $daftar[$metode]['kanal'][$kanal];
        $instruksi = $detail['instruksi'];

        if ($nominalFormat !== null) {
            $instruksi = array_map(
                static fn (string $baris): string => str_replace(':nominal', $nominalFormat, $baris),
                $instruksi,
            );
        }

        return [
            'metode' => $metode,
            'kanal' => $kanal,
            'label' => $detail['label'],
            'tujuan' => $detail['tujuan'],
            'instruksi' => $instruksi,
        ];
    }
}