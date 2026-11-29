<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
date_default_timezone_set('Asia/Jakarta');

// Aktifkan tampilan pesan error saat pengembangan
define('MODE_DEBUG', true);

// Hitung alamat dasar (BASE_URL) folder proyek secara otomatis
$base_manual = '';
if ($base_manual !== '') {
    $base_url = $base_manual;
} else {
    $jalur_proyek = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $jalur_root_web = '';
    if (!empty($_SERVER['DOCUMENT_ROOT'])) {
        $jalur_root_web = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT']));
    }
    $base_url = '/';
    if ($jalur_root_web !== '' && stripos($jalur_proyek, $jalur_root_web) === 0) {
        $panjang_root = strlen($jalur_root_web);
        $base_url = substr($jalur_proyek, $panjang_root) . '/';
    }
}
define('BASE_URL', $base_url);

// Lokasi folder penyimpanan dan URL untuk foto produk
$folder_utama = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
define('DIR_FOTO_PRODUK', $folder_utama . '/assets/img/produk/');
define('URL_FOTO_PRODUK', BASE_URL . 'assets/img/produk/');
