<?php

namespace App\Http\Controllers\Monitoring;

use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DashboardController extends Controller
{
    public function index(): View
    {
        $pendaftaran = DB::table('pendaftaran as d')
            ->join('invoice as i', 'i.id', '=', 'd.invoice_id')
            ->join('peserta as p', 'p.id', '=', 'd.peserta_id')
            ->join('kategori as k', 'k.id', '=', 'd.kategori_id')
            ->leftJoin('sesi_ujian as s', 's.pendaftaran_id', '=', 'd.id')
            ->whereIn('i.status', [StatusPembayaran::Menunggu->value, StatusPembayaran::Lunas->value])
            ->get([
                'd.invoice_id', 'd.kategori_id', 'p.sekolah', 'k.biaya', 'i.total',
                'i.status as status_bayar', 's.status as status_ujian',
            ]);

        $lunas = $pendaftaran->where('status_bayar', StatusPembayaran::Lunas->value);
        $biayaPerInvoice = $lunas->groupBy('invoice_id')->map->sum('biaya');

        $kategori = DB::table('kategori')->orderBy('nama')->get()
            ->map(function ($k) use ($pendaftaran, $lunas, $biayaPerInvoice) {
                $lunasKategori = $lunas->where('kategori_id', $k->id);

                return [
                    'nama' => $k->nama,
                    'info' => 'Kelas '.$k->kelas,
                    'daftar' => $pendaftaran->where('kategori_id', $k->id)->count(),
                    'lunas' => $lunasKategori->count(),
                    'total' => $lunasKategori->sum(fn ($d) => $biayaPerInvoice[$d->invoice_id] > 0
                        ? $d->total * $d->biaya / $biayaPerInvoice[$d->invoice_id]
                        : 0),
                ];
            })->all();

        $ujian = [
            'belum' => $lunas->whereNull('status_ujian')->count(),
            'aktif' => $lunas->where('status_ujian', 'sedang_mengerjakan')->count(),
            'selesai' => $lunas->whereIn('status_ujian', ['menunggu_penilaian', 'selesai'])->count(),
        ];

        $peserta = $this->sesi()
            ->select('u.name', 'p.kelas', 'k.nama as kategori', 'k.jumlah_soal', 's.status')
            ->selectSub($this->jumlahDijawab(), 'dijawab')
            ->selectSub(DB::table('audit_log')->selectRaw('count(*)')
                ->whereColumn('sesi_id', 's.id'), 'peringatan')
            ->orderByRaw("s.status = 'sedang_mengerjakan' desc")
            ->orderByDesc('s.mulai')
            ->limit(5)
            ->get()
            ->map(fn ($s) => [
                'nama' => $s->name,
                'info' => $s->kategori.' • Kls '.$s->kelas,
                'dijawab' => (int) $s->dijawab,
                'soal' => (int) $s->jumlah_soal,
                'peringatan' => (int) $s->peringatan,
                'selesai' => $s->status !== 'sedang_mengerjakan',
            ])->all();

        $nilai = $this->sesi()->where('s.status', 'selesai')->whereNotNull('s.skor_akhir');

        $peringkat = (clone $nilai)
            ->orderByDesc('s.skor_akhir')
            ->orderByRaw('TIMESTAMPDIFF(SECOND, s.mulai, s.selesai)')
            ->limit(3)
            ->get(['u.name', 'p.sekolah', 'k.nama as kategori', 's.mulai', 's.selesai', 's.skor_akhir'])
            ->map(function ($s) {
                $detik = $s->selesai ? strtotime($s->selesai) - strtotime($s->mulai) : null;

                return [
                    'nama' => $s->name,
                    'info' => $s->sekolah.' • '.$s->kategori,
                    'waktu' => $detik === null ? '-' : sprintf('%dm %02dd', intdiv($detik, 60), $detik % 60),
                    'nilai' => (float) $s->skor_akhir,
                ];
            })->all();

        return view('monitoring.dashboard', [
            'kategori' => $kategori,
            'jumlahSekolah' => $pendaftaran->pluck('sekolah')->unique()->count(),
            'ujian' => $ujian,
            'peserta' => $peserta,
            'peringkat' => $peringkat,
            'skorTertinggi' => (float) (clone $nilai)->max('s.skor_akhir'),
            'rataRata' => (float) (clone $nilai)->avg('s.skor_akhir'),
        ]);
    }

    public function pantauan(Request $request): View
    {
        $filter = $request->validate(['status' => ['nullable', 'in:semua,belum,aktif,selesai']]);
        $status = $filter['status'] ?? 'semua';

        $dasar = fn () => DB::table('pendaftaran as d')
            ->join('invoice as i', 'i.id', '=', 'd.invoice_id')
            ->join('peserta as p', 'p.id', '=', 'd.peserta_id')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->join('kategori as k', 'k.id', '=', 'd.kategori_id')
            ->leftJoin('sesi_ujian as s', 's.pendaftaran_id', '=', 'd.id')
            ->where('i.status', StatusPembayaran::Lunas->value);

        $saring = fn (Builder $q, string $pilihan) => match ($pilihan) {
            'belum' => $q->whereNull('s.id'),
            'aktif' => $q->where('s.status', 'sedang_mengerjakan'),
            'selesai' => $q->whereIn('s.status', ['menunggu_penilaian', 'selesai']),
            default => $q,
        };

        $jumlah = [];
        foreach (['semua', 'belum', 'aktif', 'selesai'] as $kunci) {
            $jumlah[$kunci] = $saring($dasar(), $kunci)->count();
        }

        $ringkasLog = DB::table('audit_log')
            ->selectRaw('sesi_id, count(*) as total, max(waktu) as terakhir')
            ->groupBy('sesi_id');

        $peserta = $saring($dasar(), $status)
            ->leftJoinSub($ringkasLog, 'a', 'a.sesi_id', '=', 's.id')
            ->select('u.name', 'p.sekolah', 'k.nama as kategori', 'k.jumlah_soal',
                's.id as sesi_id', 's.status', 'a.total as pelanggaran')
            ->selectSub($this->jumlahDijawab(), 'dijawab')
            ->orderByRaw("s.status = 'sedang_mengerjakan' desc")
            ->orderBy('u.name')
            ->orderBy('d.id')
            ->paginate(25)
            ->withQueryString();

        $kasusQuery = $dasar()->joinSub($ringkasLog, 'a', 'a.sesi_id', '=', 's.id');
        $jumlahKasus = (clone $kasusQuery)->count();
        $kasus = $kasusQuery->orderByDesc('a.terakhir')->limit(9)
            ->get(['s.id as sesi_id', 'u.name', 'a.total', 'a.terakhir']);

        // Tiap sesi dibatasi 50 log terbaru, supaya banjir log tidak membengkakkan halaman
        $logs = $peserta->getCollection()->pluck('sesi_id')
            ->merge($kasus->pluck('sesi_id'))->filter()->unique()
            ->mapWithKeys(fn ($id) => [$id => DB::table('audit_log')
                ->where('sesi_id', $id)->orderByDesc('waktu')->limit(50)->get()])
            ->filter->isNotEmpty();

        return view('monitoring.pantauan', compact('jumlah', 'peserta', 'jumlahKasus', 'kasus', 'logs'));
    }

    public function rekap(Request $request): View
    {
        $filter = $request->validate([
            'kategori' => ['nullable', 'integer', 'min:1'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $kategoriId = (int) ($filter['kategori'] ?? 0);
        $cari = trim($filter['cari'] ?? '');

        $dasar = fn () => $this->sesi()
            ->when($kategoriId, fn (Builder $q) => $q->where('k.id', $kategoriId));

        $ranking = $this->ranking($kategoriId);
        $hasil = $this->saring($ranking, $cari);

        $halaman = LengthAwarePaginator::resolveCurrentPage();

        return view('monitoring.rekap', [
            'peserta' => new LengthAwarePaginator($hasil->forPage($halaman, 25), $hasil->count(), 25, $halaman, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]),
            'daftarKategori' => DB::table('kategori')->orderBy('nama')->pluck('nama', 'id'),
            'kategoriId' => $kategoriId,
            'cari' => $cari,
            'tertinggi' => $ranking->first(),
            'rataRata' => $ranking->avg('nilai'),
            'jumlahSelesai' => $ranking->count(),
            'menunggu' => $dasar()->where('s.status', 'menunggu_penilaian')->count(),
        ]);
    }

    private function sesi(): Builder
    {
        return DB::table('sesi_ujian as s')
            ->join('pendaftaran as d', 'd.id', '=', 's.pendaftaran_id')
            ->join('peserta as p', 'p.id', '=', 'd.peserta_id')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->join('kategori as k', 'k.id', '=', 'd.kategori_id');
    }

    private function jumlahDijawab(): Builder
    {
        return DB::table('jawaban')->selectRaw('count(*)')
            ->whereColumn('sesi_id', 's.id')->whereNotNull('isi')->where('isi', '!=', '');
    }

    public function ekspor(Request $request): Response
    {
        $filter = $request->validate([
            'format' => ['required', 'in:pdf,excel'],
            'kategori' => ['nullable', 'integer', 'min:1'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $kategoriId = (int) ($filter['kategori'] ?? 0);
        $peserta = $this->saring($this->ranking($kategoriId), trim($filter['cari'] ?? ''));
        $namaFile = 'rekap-nilai-'.now()->format('Ymd-His');

        if ($filter['format'] === 'pdf') {
            return Pdf::loadView('pdf.rekap', [
                'peserta' => $peserta,
                'namaKategori' => $kategoriId
                    ? DB::table('kategori')->where('id', $kategoriId)->value('nama')
                    : null,
            ])->setPaper('a4', 'landscape')->download($namaFile.'.pdf');
        }

        $aman = fn (?string $teks) => preg_match('/^\s*[=+\-@]/', (string) $teks) ? "'".$teks : (string) $teks;

        return response()->streamDownload(function () use ($peserta, $aman) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Peringkat', 'Nama', 'Sekolah', 'Kategori', 'Waktu (detik)', 'Skor'], ';', '"', '');

            foreach ($peserta as $s) {
                fputcsv($file, [
                    $s->peringkat,
                    $aman($s->name),
                    $aman($s->sekolah),
                    $aman($s->kategori),
                    $s->selesai ? $s->detik : '-',
                    number_format($s->nilai, 2, ',', ''),
                ], ';', '"', '');
            }

            fclose($file);
        }, $namaFile.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function ranking(int $kategoriId): Collection
    {
        return $this->sesi()
            ->when($kategoriId, fn (Builder $q) => $q->where('k.id', $kategoriId))
            ->where('s.status', 'selesai')
            ->whereNotNull('s.skor_akhir')
            ->get(['u.name', 'p.sekolah', 'k.nama as kategori', 's.mulai', 's.selesai', 's.skor_akhir'])
            ->map(function ($s) {
                $s->nilai = (float) $s->skor_akhir;
                $s->detik = $s->selesai ? strtotime($s->selesai) - strtotime($s->mulai) : PHP_INT_MAX;

                return $s;
            })
            ->sortBy([['nilai', 'desc'], ['detik', 'asc']])
            ->values()
            ->each(fn ($s, $i) => $s->peringkat = $i + 1);
    }

    private function saring(Collection $ranking, string $cari): Collection
    {
        return $cari === ''
            ? $ranking
            : $ranking->filter(fn ($s) => mb_stripos($s->name.' '.$s->sekolah, $cari) !== false)->values();
    }
}
