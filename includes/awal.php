<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/toko.php';
require_once __DIR__ . '/../config/gambar.php';

// Fungsi penangan error global agar halaman menampilkan pesan rapi saat gagal
function tangani_error_aplikasi($error)
{
    error_log($error->getMessage());
    http_response_code(500);
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Terjadi kesalahan</title></head>'
        . '<body style="font-family:sans-serif;max-width:36rem;margin:3rem auto;padding:0 1rem">'
        . '<h1>Terjadi kesalahan</h1>'
        . '<p>Halaman belum bisa dimuat. Coba muat ulang beberapa saat lagi.</p>';
    if (MODE_DEBUG) {
        echo '<pre style="white-space:pre-wrap">' . htmlspecialchars($error->getMessage()) . '</pre>';
    }
    echo '</body></html>';
}
set_exception_handler('tangani_error_aplikasi');

// Mulai session PHP dengan pengaturan keamanan cookie
$pakai_https = false;
if (!empty($_SERVER['HTTPS'])) {
    $pakai_https = true;
}
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => $pakai_https,
]);
session_start();

// Muat seluruh pustaka fungsi utama aplikasi
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/komponen.php';
require_once __DIR__ . '/keranjang.php';
require_once __DIR__ . '/pesanan.php';

// Batalkan otomatis pesanan yang sudah melewati batas waktu pembayaran
kedaluwarsakan_pesanan_lama();
