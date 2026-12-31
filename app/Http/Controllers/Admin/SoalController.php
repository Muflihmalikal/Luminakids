<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportSoalRequest;
use App\Http\Requests\Admin\SoalRequest;
use App\Models\Jawaban;
use App\Models\Kategori;
use App\Models\Soal;
use App\Services\Soal\ImportSoalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SoalController extends Controller
{
    public function index(): View
    {
        return view('admin.soal.index', [
            'kategori' => Kategori::with(['soal' => fn ($q) => $q->orderBy('id'), 'soal.opsi'])->orderBy('nama')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new Soal(['kategori_id' => $request->integer('kategori') ?: null]));
    }

    public function edit(Soal $soal): View
    {
        return $this->form($soal->load('opsi'));
    }

    public function store(SoalRequest $request): RedirectResponse
    {
        $this->simpan($request, new Soal);

        return redirect()->route('admin.soal.index')->with('success', 'Soal ditambahkan.');
    }

    public function update(SoalRequest $request, Soal $soal): RedirectResponse
    {
        if ($this->sudahDijawab($soal)) {
            return back()->with('error', 'Soal sudah dijawab peserta, tidak bisa diubah.');
        }

        $this->simpan($request, $soal);

        return redirect()->route('admin.soal.index')->with('success', 'Soal diperbarui.');
    }

    public function destroy(Soal $soal): RedirectResponse
    {
        if ($this->sudahDijawab($soal)) {
            return back()->with('error', 'Soal sudah dijawab peserta, tidak bisa dihapus.');
        }

        if ($soal->gambar) {
            Storage::disk('public')->delete($soal->gambar);
        }
        $soal->delete();

        return back()->with('success', 'Soal dihapus.');
    }

    public function importForm(): View
    {
        return view('admin.soal.import', [
            'kategori' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-soal.csv"',
        ];

        $columns = [
            'kategori',
            'tipe',
            'isi',
            'poin',
            'opsi_a',
            'opsi_b',
            'opsi_c',
            'opsi_d',
            'kunci',
            'rubrik',
        ];

        $sample = [
            'Umum',
            'pg',
            'Contoh soal pilihan ganda',
            '10',
            'Opsi A',
            'Opsi B',
            'Opsi C',
            'Opsi D',
            'A',
            '',
        ];

        return response()->stream(function () use ($columns, $sample): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $columns);
            fputcsv($handle, $sample);
            fclose($handle);
        }, 200, $headers);
    }

    public function import(ImportSoalRequest $request, ImportSoalService $service): RedirectResponse
    {
        $result = $service->import($request->file('file'), $request->validated());

        if (! empty($result['errors'])) {
            return back()
                ->withInput()
                ->with('error', 'Sebagian atau seluruh baris gagal diimpor.')
                ->with('import_errors', $result['errors'])
                ->with('import_summary', $result['summary'] ?? null);
        }

        $imported = $result['summary']['berhasil'] ?? $result['imported'] ?? 0;

        return redirect()
            ->route('admin.soal.index')
            ->with('success', "Berhasil mengimpor {$imported} soal.");
    }

    private function form(Soal $soal): View
    {
        return view('admin.soal.form', ['soal' => $soal, 'kategori' => Kategori::orderBy('nama')->get()]);
    }

    private function sudahDijawab(Soal $soal): bool
    {
        return Jawaban::where('soal_id', $soal->id)->exists();
    }

    private function simpan(SoalRequest $request, Soal $soal): void
    {
        $data = $request->validated();
        $esai = $data['tipe'] === 'esai';
        $lama = $soal->gambar;

        DB::transaction(function () use ($request, $soal, $data, $esai) {
            $soal->fill([
                'kategori_id' => $data['kategori_id'],
                'tipe' => $data['tipe'],
                'isi' => $data['isi'],
                'poin' => $data['poin'],
                'rubrik' => $esai ? $data['rubrik'] : null,
            ]);
            if ($request->hasFile('gambar')) {
                $soal->gambar = $request->file('gambar')->store('soal', 'public');
            }
            $soal->save();

            $soal->opsi()->delete();
            if ($esai) {
                return;
            }
            foreach ($data['opsi'] as $i => $teks) {
                if (filled($teks)) {
                    $soal->opsi()->create(['isi' => $teks, 'benar' => in_array($i, $data['kunci'])]);
                }
            }
        });

        if ($lama && $lama !== $soal->gambar) {
            Storage::disk('public')->delete($lama);
        }
    }
}