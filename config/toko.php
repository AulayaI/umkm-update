<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
// Data identitas dan informasi dasar toko
define('NAMA_TOKO', 'Mlandang Frozen Food');
define('TAGLINE', 'Nugget, sosis, dan bakso beku untuk stok rumah dan reseller.');
define('TENTANG_TOKO', 'Mlandang Frozen Food menjual nugget, sosis, bakso beku, kentang beku, dan aneka frozen food lain. Pembelinya warga sekitar dan reseller. Usaha ini berjalan sejak Juni 2026. Lewat website ini, pembeli bisa melihat daftar produk, memesan, dan membayar tanpa harus menghubungi toko satu per satu.');

// Nomor WhatsApp dan batas waktu pembayaran pesanan (menit)
define('NOMOR_WA_TOKO', '6281259204220');
define('BATAS_BAYAR_MENIT', 10);

// Tautan media sosial dan lokasi peta Google Maps
define('LINK_INSTAGRAM', 'https://www.instagram.com/');
define('LINK_TIKTOK', 'https://www.tiktok.com/@mlandangff');
define('ALAMAT_TOKO', '8WG6+8HV, Babadan, Kec. Pace, Kabupaten Nganjuk, Jawa Timur 64472');
define('KATA_KUNCI_PETA', '-7.674127629053657, 111.9114002907133');
define('LINK_GOOGLE_MAPS', 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(KATA_KUNCI_PETA));
define('EMBED_PETA', 'https://www.google.com/maps?q=' . rawurlencode(KATA_KUNCI_PETA) . '&output=embed');

// Pengaturan pembayaran QRIS, E-Wallet, dan batas peringatan stok
define('GAMBAR_QRIS', 'assets/img/qris.jpg');
define('EWALLET_NAMA', 'DANA');
define('EWALLET_NOMOR', '081259204220');
define('EWALLET_ATAS_NAMA', 'Mlandang Frozen Food');
define('BATAS_STOK_MENIPIS', 10);
define('MODE_DEMO', false);
