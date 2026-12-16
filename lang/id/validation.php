<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pesan Validasi
    |--------------------------------------------------------------------------
    |
    | Hanya aturan yang dipakai aplikasi ini yang diterjemahkan; aturan lain
    | memakai pesan bawaan bahasa cadangan (en).
    |
    */

    'after' => ':attribute harus setelah :date.',
    'after_or_equal' => ':attribute harus sama dengan atau setelah :date.',
    'before_or_equal' => ':attribute harus sama dengan atau sebelum :date.',
    'boolean' => ':attribute harus bernilai benar atau salah.',
    'date' => ':attribute bukan tanggal yang valid.',
    'date_format' => ':attribute harus berformat :format.',
    'email' => ':attribute harus alamat email yang valid.',
    'enum' => ':attribute yang dipilih tidak valid.',
    'exists' => ':attribute yang dipilih tidak ditemukan.',
    'gt' => [
        'numeric' => ':attribute harus lebih besar dari :value.',
    ],
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => [
        'numeric' => ':attribute tidak boleh lebih dari :max.',
        'string' => ':attribute tidak boleh lebih dari :max karakter.',
    ],
    'min' => [
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah digunakan.',

    /*
    |--------------------------------------------------------------------------
    | Nama Atribut
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'username' => 'nama pengguna',
        'email' => 'email',
        'password' => 'kata sandi',
        'full_name' => 'nama lengkap',
        'role' => 'role',
        'code' => 'kode',
        'name' => 'nama',
        'status' => 'status',
        'capacity_per_hour' => 'kapasitas per jam',
        'sku' => 'SKU',
        'cycle_time' => 'cycle time',
        'description' => 'deskripsi',
        'start_time' => 'jam mulai',
        'end_time' => 'jam selesai',
        'planned_duration_minutes' => 'durasi rencana',
        'category' => 'kategori',
        'mesin_id' => 'mesin',
        'product_id' => 'produk',
        'shift_id' => 'shift',
        'reason_id' => 'penyebab downtime',
        'target_id' => 'target',
        'production_date' => 'tanggal produksi',
        'target_date' => 'tanggal target',
        'target_quantity' => 'target kuantitas',
        'good_quantity' => 'jumlah bagus',
        'reject_quantity' => 'jumlah reject',
        'total_quantity' => 'jumlah total',
        'notes' => 'catatan',
        'action_taken' => 'tindakan perbaikan',
        'dari' => 'tanggal dari',
        'sampai' => 'tanggal sampai',
    ],

];
