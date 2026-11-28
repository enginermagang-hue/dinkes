<?php

/**
 * Pesan validasi bahasa Indonesia untuk aturan yang dipakai aplikasi.
 * Tambahkan entri baru saat aturan validasi baru digunakan.
 */
return [
    'required' => 'Kolom :attribute wajib diisi.',
    'string' => 'Kolom :attribute harus berupa teks.',
    'integer' => 'Kolom :attribute harus berupa angka bulat.',
    'numeric' => 'Kolom :attribute harus berupa angka.',
    'email' => 'Kolom :attribute harus berupa alamat surel yang valid.',
    'unique' => 'Nilai :attribute sudah digunakan.',
    'exists' => 'Nilai :attribute yang dipilih tidak valid.',
    'date' => 'Kolom :attribute bukan tanggal yang valid.',
    'after' => 'Kolom :attribute harus setelah :date.',
    'boolean' => 'Kolom :attribute harus berupa benar atau salah.',
    'array' => 'Kolom :attribute harus berupa daftar.',
    'in' => 'Nilai :attribute yang dipilih tidak valid.',

    'min' => [
        'numeric' => 'Kolom :attribute minimal :min.',
        'string' => 'Kolom :attribute minimal :min karakter.',
        'array' => 'Kolom :attribute minimal berisi :min item.',
    ],

    'max' => [
        'numeric' => 'Kolom :attribute maksimal :max.',
        'string' => 'Kolom :attribute maksimal :max karakter.',
        'array' => 'Kolom :attribute maksimal berisi :max item.',
    ],

    'custom' => [],

    'attributes' => [
        'kode' => 'kode',
        'nama' => 'nama',
        'email' => 'surel',
        'telepon' => 'telepon',
        'alamat' => 'alamat',
        'npwp' => 'NPWP',
        'kontak_person' => 'kontak person',
        'lead_time_hari' => 'lead time',
        'kategori' => 'kategori',
        'username' => 'nama pengguna',
        'password' => 'kata sandi',
        'kode_2fa' => 'kode 2FA',
    ],
];
