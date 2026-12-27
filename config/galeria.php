<?php

return [
    // Setoran jaminan untuk mendapatkan nomor paddle (rupiah)
    'deposit' => (int) env('GALERIA_DEPOSIT', 1_000_000),

    // Anti-sniping: jika tawaran masuk saat sisa waktu <= window, waktu ditambah extension (detik)
    'snipe_window' => (int) env('GALERIA_SNIPE_WINDOW', 120),
    'snipe_extension' => (int) env('GALERIA_SNIPE_EXTENSION', 120),

    // Bagi hasil harga palu (jumlah = 100)
    'split' => ['artist' => 70, 'gallery' => 25, 'platform' => 5],

    // Batas waktu pelunasan setelah lot terjual (jam)
    'order_due_hours' => (int) env('GALERIA_ORDER_DUE_HOURS', 48),

    // Rahasia penandatanganan webhook payment gateway
    'gateway_secret' => env('GALERIA_GATEWAY_SECRET') ?: env('APP_KEY'),

    // Rekening tujuan transfer (contoh untuk tugas, ganti lewat .env)
    'rekening' => env('GALERIA_REKENING', 'Bank Contoh 0000-0000-00 a.n. Galeria'),

    // Kelipatan tawaran minimum berdasarkan harga saat ini: [batas atas harga => kelipatan]
    'increments' => [
        5_000_000 => 250_000,
        20_000_000 => 500_000,
        100_000_000 => 1_000_000,
        PHP_INT_MAX => 5_000_000,
    ],

    // Papan akun demo di halaman Masuk (untuk penilaian). Matikan di produksi: GALERIA_DEMO_LOGIN=false
    'demo_login' => (bool) env('GALERIA_DEMO_LOGIN', true),
    'demo_password' => 'password',
    'demo_accounts' => [
        ['role' => 'admin', 'name' => 'Admin Galeria', 'email' => 'admin@galeria.test', 'note' => 'Dasbor, pengguna, pesanan, bagi hasil, audit log'],
        ['role' => 'curator', 'name' => 'Kurator Dewi', 'email' => 'kurator@galeria.test', 'note' => 'Kurasi karya, menyusun sesi dan lot'],
        ['role' => 'artist', 'name' => 'Rani Wulandari', 'email' => 'rani@galeria.test', 'note' => 'Mengajukan karya, melihat pendapatan'],
        ['role' => 'artist', 'name' => 'Dika Prasetya', 'email' => 'dika@galeria.test', 'note' => 'Seniman'],
        ['role' => 'bidder', 'name' => 'Sarah Khan', 'email' => 'sarah@galeria.test', 'note' => 'Penawar dengan nomor paddle, bisa menawar'],
        ['role' => 'bidder', 'name' => 'Ayesha Malik', 'email' => 'ayesha@galeria.test', 'note' => 'Penawar kedua untuk menguji lelang dua arah'],
        ['role' => 'bidder', 'name' => 'Hira Fatima', 'email' => 'hira@galeria.test', 'note' => 'Penawar ketiga'],
    ],

    'mediums' => ['Lukisan', 'Patung', 'Fotografi', 'Tekstil', 'Cetak seni', 'Instalasi'],
];
