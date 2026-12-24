<?php

return [
    'accepted' => ':attribute harus disetujui.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'max' => [
        'string' => ':attribute maksimal :max karakter.',
    ],
    'min' => [
        'string' => ':attribute minimal :min karakter.',
    ],
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah terdaftar.',

    'custom' => [
        'persetujuan_wali' => [
            'accepted' => 'Centang persetujuan orang tua/wali terlebih dahulu.',
        ],
    ],

    'attributes' => [
        'nama' => 'nama lengkap siswa',
        'tanggal_lahir' => 'tanggal lahir',
        'kelas' => 'kelas SD',
        'sekolah' => 'asal sekolah',
        'nama_wali' => 'nama orang tua/wali',
        'no_wa' => 'nomor WhatsApp orang tua',
        'email' => 'email orang tua/wali',
        'password' => 'kata sandi',
        'persetujuan_wali' => 'persetujuan orang tua/wali',
    ],
];
