<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===

// Amankan teks sebelum ditampilkan ke HTML untuk mencegah XSS
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Format angka menjadi mata uang Rupiah
function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

// Format angka Rupiah versi singkat untuk label grafik
function rupiah_singkat($angka)
{
    $angka = (float) $angka;
    if ($angka >= 1000000) {
        return number_format($angka / 1000000, 1, ',', '.') . ' jt';
    }
    if ($angka >= 1000) {
        return number_format($angka / 1000, 0, ',', '.') . ' rb';
    }
    return number_format($angka, 0, ',', '.');
}

// Ubah format tanggal database menjadi format tanggal Indonesia
function tanggal_indo($waktu, $dengan_jam = false)
{
    $daftar_bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $detik = strtotime($waktu);
    $index_bulan = (int) date('n', $detik) - 1;
    $hasil = date('j', $detik) . ' ' . $daftar_bulan[$index_bulan] . ' ' . date('Y', $detik);
    if ($dengan_jam) {
        $hasil = $hasil . ', ' . date('H.i', $detik);
    }
    return $hasil;
}

// Seragamkan nomor WhatsApp agar diawali kode negara 62
function nomor_wa($nomor)
{
    $angka = preg_replace('/\D/', '', (string) $nomor);
    if (strpos($angka, '0') === 0) {
        $angka = '62' . substr($angka, 1);
    }
    return $angka;
}

// Periksa apakah format nomor WhatsApp valid
function nomor_wa_valid($nomor)
{
    $angka = preg_replace('/[\s\-+]/', '', (string) $nomor);
    $cocok = preg_match('/^(62|0)[0-9]{8,13}$/', $angka);
    if ($cocok === 1) {
        return true;
    }
    return false;
}

// Buat tautan chat WhatsApp (wa.me) beserta teks pesan awal
function link_wa($nomor, $teks = '')
{
    $url = 'https://wa.me/' . nomor_wa($nomor);
    if ($teks !== '') {
        $url = $url . '?text=' . rawurlencode($teks);
    }
    return $url;
}

// Alihkan browser ke halaman tujuan
function arahkan($tujuan)
{
    header('Location: ' . $tujuan);
    exit;
}

// Pastikan URL pengalihan masih berada di dalam website ini
function url_aman($url, $cadangan)
{
    if (is_string($url) && strpos($url, BASE_URL) === 0 && strpos($url, '//') === false && strpos($url, "\n") === false) {
        return $url;
    }
    return $cadangan;
}

// Simpan pesan notifikasi sementara (flash message) ke dalam session
function set_pesan($jenis, $teks)
{
    $_SESSION['pesan'] = [
        'jenis' => $jenis,
        'teks'  => $teks,
    ];
}

// Tampilkan pesan notifikasi dari session lalu hapus agar hanya muncul sekali
function tampil_pesan()
{
    if (empty($_SESSION['pesan'])) {
        return;
    }
    $pesan = $_SESSION['pesan'];
    unset($_SESSION['pesan']);

    if ($pesan['jenis'] === 'sukses') {
        $kelas_alert = 'alert-success';
    } else {
        $kelas_alert = 'alert-danger';
    }
    echo '<div class="alert ' . $kelas_alert . '" role="alert">' . e($pesan['teks']) . '</div>';
}

// Ambil atau buat token keamanan CSRF pada session
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Buat elemen input hidden berisi token CSRF untuk form
function csrf_input()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

// Pastikan request menggunakan metode POST dan token CSRF cocok
function wajib_post()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        arahkan(BASE_URL . 'public/index.php');
    }
    $token_kirim = '';
    if (isset($_POST['csrf'])) {
        $token_kirim = (string) $_POST['csrf'];
    }
    $token_sesi = '';
    if (isset($_SESSION['csrf'])) {
        $token_sesi = (string) $_SESSION['csrf'];
    }
    if (!hash_equals($token_sesi, $token_kirim)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman, lalu coba lagi.');
    }
}

// Buat lencana HTML berwarna sesuai status pesanan
function label_status($status)
{
    $daftar_status = [
        'menunggu_bayar'      => ['Menunggu pembayaran', 'status-tunggu'],
        'menunggu_konfirmasi' => ['Menunggu konfirmasi', 'status-konfirmasi'],
        'diproses'            => ['Diproses', 'status-proses'],
        'selesai'             => ['Selesai', 'status-selesai'],
        'batal'               => ['Dibatalkan', 'status-batal'],
        'kedaluwarsa'         => ['Kedaluwarsa', 'status-batal'],
    ];
    if (isset($daftar_status[$status])) {
        $item = $daftar_status[$status];
    } else {
        $item = [$status, 'status-tunggu'];
    }
    return '<span class="status ' . $item[1] . '">' . e($item[0]) . '</span>';
}

// Ambil teks nama status pesanan yang mudah dibaca
function nama_status($status)
{
    $daftar_nama = [
        'menunggu_bayar'      => 'Menunggu pembayaran',
        'menunggu_konfirmasi' => 'Menunggu konfirmasi',
        'diproses'            => 'Diproses',
        'selesai'             => 'Selesai',
        'batal'               => 'Dibatalkan',
        'kedaluwarsa'         => 'Kedaluwarsa',
    ];
    if (isset($daftar_nama[$status])) {
        return $daftar_nama[$status];
    }
    return $status;
}

// Ambil nama metode pembayaran
function nama_metode($metode)
{
    if ($metode === 'qris') {
        return 'QRIS';
    }
    return 'Transfer ' . EWALLET_NAMA;
}

// Ambil URL foto produk atau gambar placeholder jika kosong
function foto_produk($nama_file)
{
    if ($nama_file === null || $nama_file === '') {
        return URL_FOTO_PRODUK . 'kosong.svg';
    }
    return URL_FOTO_PRODUK . rawurlencode($nama_file);
}

// Validasi dan simpan file foto produk yang diunggah admin
function simpan_gambar_produk($berkas, &$galat)
{
    $galat = '';
    if (!isset($berkas['error']) || $berkas['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($berkas['error'] !== UPLOAD_ERR_OK) {
        $galat = 'Gambar gagal diunggah. Coba lagi.';
        return '';
    }
    if ($berkas['size'] > 2 * 1024 * 1024) {
        $galat = 'Ukuran gambar maksimal 2 MB.';
        return '';
    }

    $info_gambar = @getimagesize($berkas['tmp_name']);
    $format_diizinkan = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!$info_gambar || !isset($format_diizinkan[$info_gambar[2]])) {
        $galat = 'Format gambar harus JPG, PNG, atau WEBP.';
        return '';
    }

    $ekstensi = $format_diizinkan[$info_gambar[2]];
    $nama_baru = 'produk-' . bin2hex(random_bytes(6)) . '.' . $ekstensi;
    if (!move_uploaded_file($berkas['tmp_name'], DIR_FOTO_PRODUK . $nama_baru)) {
        $galat = 'Gambar tidak bisa disimpan. Periksa izin tulis folder assets/img/produk.';
        return '';
    }
    return $nama_baru;
}

// Hapus file foto produk lama dari folder penyimpanan
function hapus_gambar_produk($nama_file)
{
    if ($nama_file === null || $nama_file === '') {
        return;
    }
    $nama_bersih = basename($nama_file);
    $jalur_file = DIR_FOTO_PRODUK . $nama_bersih;
    if (is_file($jalur_file) && strpos($nama_bersih, 'produk-') === 0) {
        unlink($jalur_file);
    }
}

// Validasi dan simpan gambar kategori untuk tampilan beranda
function simpan_gambar_kategori($berkas, $slug_kategori, &$galat)
{
    $galat = '';
    if ($berkas['error'] !== UPLOAD_ERR_OK) {
        $galat = 'Gambar gagal diunggah. Coba lagi.';
        return false;
    }
    if ($berkas['size'] > 2 * 1024 * 1024) {
        $galat = 'Ukuran gambar maksimal 2 MB.';
        return false;
    }

    $info_gambar = @getimagesize($berkas['tmp_name']);
    $format_diizinkan = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!$info_gambar || !isset($format_diizinkan[$info_gambar[2]])) {
        $galat = 'Format gambar harus JPG, PNG, atau WEBP.';
        return false;
    }

    hapus_gambar_kategori($slug_kategori);
    $ekstensi = $format_diizinkan[$info_gambar[2]];
    $jalur_tujuan = DIR_GAMBAR_TAMPILAN . 'kategori-' . $slug_kategori . '.' . $ekstensi;
    if (!move_uploaded_file($berkas['tmp_name'], $jalur_tujuan)) {
        $galat = 'Gambar tidak bisa disimpan. Periksa izin tulis folder assets/img/tampilan.';
        return false;
    }
    return true;
}

// Hapus gambar kategori lama di semua kemungkinan ekstensi file
function hapus_gambar_kategori($slug_kategori)
{
    $daftar_ekstensi = ['jpg', 'jpeg', 'png', 'webp'];
    foreach ($daftar_ekstensi as $ekstensi) {
        $jalur_file = DIR_GAMBAR_TAMPILAN . 'kategori-' . $slug_kategori . '.' . $ekstensi;
        if (is_file($jalur_file)) {
            unlink($jalur_file);
        }
    }
}
