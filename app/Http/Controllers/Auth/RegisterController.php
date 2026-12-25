<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['nama'],
                'email' => $data['email'],
                'no_wa' => $data['no_wa'],
                'password' => Hash::make($data['password']),
            ]);

            DB::table('pengguna_peran')->insert([
                'user_id' => $user->id,
                'peran' => 'peserta',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('peserta')->insert([
                'user_id' => $user->id,
                'tanggal_lahir' => $data['tanggal_lahir'],
                'sekolah' => $data['sekolah'],
                'kelas' => $data['kelas'],
                'no_wa' => $data['no_wa'],
                'nama_wali' => $data['nama_wali'],
                'persetujuan_wali' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('pendaftaran.paket')
            ->with('status', 'Akun peserta berhasil dibuat. Silakan pilih kategori lomba dan paket.');
    }
}
