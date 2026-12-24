<?php

namespace App\Http\Middleware;

use BackedEnum;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class CekPeran
{
    public function handle(Request $request, Closure $next, string ...$peranDiizinkan): Response
    {
        $user = $request->user();

        if (! $user) {
            if (Route::has('login')) {
                return redirect()->route('login');
            }

            abort(401, 'Silakan masuk terlebih dahulu.');
        }
        
        $peranPengguna = $user->peran instanceof BackedEnum
            ? $user->peran->value
            : (string) ($user->peran ?? '');

        $diizinkan = array_map('trim', $peranDiizinkan);

        if ($peranPengguna === '' || ! in_array($peranPengguna, $diizinkan, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}