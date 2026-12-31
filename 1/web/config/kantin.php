<?php

return [
    // Isi MIDTRANS_SERVER_KEY di .env untuk menyalakan QRIS otomatis.
    // Kalau kosong, pembeli memindai gambar QRIS kios dan mengirim bukti.
    'midtrans_key' => env('MIDTRANS_SERVER_KEY'),
    'midtrans_url' => env('MIDTRANS_URL', env('MIDTRANS_PRODUCTION', false)
        ? 'https://api.midtrans.com'
        : 'https://api.sandbox.midtrans.com'),

    // Batas untuk mencegah pesanan tunai yang tidak diambil.
    'tunai_aktif_maks' => 2,      // pesanan tunai yang boleh berjalan bersamaan
    'qris_belum_maks' => 2,       // pesanan QRIS yang belum dibayar, supaya stok tidak tertahan
    'tidak_diambil_maks' => 2,    // setelah sebanyak ini, hanya boleh QRIS
    'tidak_diambil_hari' => 30,   // dihitung dalam sekian hari terakhir
    'tunggu_ambil_menit' => 30,   // penjual baru bisa menandai tidak diambil setelah ini
];
