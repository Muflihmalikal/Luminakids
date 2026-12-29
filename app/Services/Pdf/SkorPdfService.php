<?php

namespace App\Services\Pdf;

use App\Models\Jawaban;
use App\Models\Pendaftaran;
use App\Models\SesiUjian;

class SkorPdfService
{
    public function sesiSiap(Pendaftaran $pendaftaran): ?SesiUjian
    {
        if (! $pendaftaran->kategori?->hasil_dipublikasikan) {
            return null;
        }

        return SesiUjian::where('pendaftaran_id', $pendaftaran->id)
            ->where('status', SesiUjian::STATUS_SELESAI)
            ->first();
    }

    public function data(Pendaftaran $pendaftaran, SesiUjian $sesi): array
    {
        $jawaban = Jawaban::where('sesi_id', $sesi->id)->get()->keyBy('soal_id');

        $rincian = $pendaftaran->kategori->soal()->with('opsi')->orderBy('id')->get()
            ->map(function ($soal) use ($jawaban) {
                $tipe = $soal->tipe instanceof \BackedEnum ? $soal->tipe->value : $soal->tipe;
                $j = $jawaban->get($soal->id);

                if ($tipe === 'esai') {
                    $skor = (float) ($j?->skor ?? 0);
                } else {
                    $dipilih = collect(json_decode($j?->isi ?? '[]', true))->sort()->values()->all();
                    $kunci = $soal->opsi->where('benar', true)->pluck('id')->sort()->values()->all();
                    $skor = $kunci && $dipilih === $kunci ? (float) $soal->poin : 0.0;
                }
                $skor = $j?->skor !== null ? (float) $j->skor : $skor;
                return [
                    'tipe' => ['pg' => 'Pilihan Ganda', 'pg_kompleks' => 'PG Kompleks', 'esai' => 'Esai'][$tipe],
                    'skor' => $skor,
                    'poin' => (float) $soal->poin,
                ];
            });

        return [
            'peserta' => $pendaftaran->peserta,
            'nama' => $pendaftaran->peserta->user->name,
            'kategori' => $pendaftaran->kategori,
            'tanggal' => \Illuminate\Support\Carbon::parse($sesi->mulai)->locale('id')->translatedFormat('d F Y'),
            'rincian' => $rincian,
            'total' => $rincian->sum('skor'),
            'maksimal' => $rincian->sum('poin'),
        ];
    }
}