<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(): View
    {
        $kategori = Kategori::query()
            ->where('is_aktif', true)
            ->withCount('soal')
            ->orderBy('nama')
            ->get();

        return view('publik.kategori.index', [
            'kategori' => $kategori,
        ]);
    }
}
