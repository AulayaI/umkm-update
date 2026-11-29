<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
// Lokasi folder penyimpanan dan URL untuk gambar tampilan situs
$folder_utama = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
define('DIR_GAMBAR_TAMPILAN', $folder_utama . '/assets/img/tampilan/');
define('URL_GAMBAR_TAMPILAN', BASE_URL . 'assets/img/tampilan/');

// Daftar nama slot gambar tampilan beranda
$GAMBAR_SLOT = [
    'hero-1'    => 'Foto utama beranda (slide 1)',
    'hero-2'    => 'Foto beranda variasi 2 (slide 2, boleh dikosongkan)',
    'hero-3'    => 'Foto beranda variasi 3 (slide 3, boleh dikosongkan)',
    'tentang-1' => 'Foto besar bagian Tentang Kami',
    'tentang-2' => 'Foto kecil Tentang Kami kiri',
    'tentang-3' => 'Foto kecil Tentang Kami kanan',
];
