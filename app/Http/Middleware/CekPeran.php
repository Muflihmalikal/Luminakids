<?php

namespace App\Http\Middleware;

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
        
        $diizinkan = array_map('trim', $peranDiizinkan);

        if (! $user->peran()->whereIn('peran', $diizinkan)->exists()) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}