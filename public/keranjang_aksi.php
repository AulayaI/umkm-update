<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
require_once __DIR__ . '/../includes/awal.php';

// Cek apakah permintaan datang dari AJAX JavaScript atau form biasa
$lewat_js = false;
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    $lewat_js = true;
}
$halaman_keranjang = BASE_URL . 'public/keranjang.php';

// Kirim respons dalam format JSON untuk pemanggilan AJAX
function jawab_json($data, $kode_http = 200)
{
    http_response_code($kode_http);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// Selesaikan aksi keranjang dengan JSON (jika AJAX) atau redirect halaman (jika form biasa)
function selesai($berhasil, $pesan, $tujuan, $tambahan = [])
{
    global $lewat_js;
    if ($lewat_js) {
        $data_dasar = [
            'ok'               => $berhasil,
            'pesan'            => $pesan,
            'jumlah_keranjang' => jumlah_keranjang(),
        ];
        jawab_json(array_merge($data_dasar, $tambahan));
    }
    if ($berhasil) {
        set_pesan('sukses', $pesan);
    } else {
        set_pesan('gagal', $pesan);
    }
    arahkan($tujuan);
}

// Pastikan pembeli sudah login
if (!sudah_login()) {
    if ($lewat_js) {
        jawab_json([
            'ok'    => false,
            'pesan' => 'Masuk dulu untuk berbelanja.',
            'login' => BASE_URL . 'login-page/login.php',
        ], 401);
    }
    wajib_login();
}
wajib_post();

$aksi = '';
if (isset($_POST['aksi'])) {
    $aksi = $_POST['aksi'];
}
$id_produk = 0;
if (isset($_POST['id_produk'])) {
    $id_produk = (int) $_POST['id_produk'];
}
$url_asal = '';
if (isset($_POST['kembali'])) {
    $url_asal = $_POST['kembali'];
}
$kembali = url_aman($url_asal, $halaman_keranjang);
$keranjang = keranjang_ambil();

// Aksi 1: Hapus produk dari keranjang
if ($aksi === 'hapus') {
    unset($keranjang[$id_produk]);
    keranjang_simpan($keranjang);
    selesai(true, 'Produk dihapus dari keranjang.', $halaman_keranjang);
}

// Ambil data produk dari database untuk aksi tambah atau ubah jumlah
$produk = db_satu("SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ? AND status = 'aktif'", 'i', [$id_produk]);
if (!$produk) {
    unset($keranjang[$id_produk]);
    keranjang_simpan($keranjang);
    selesai(false, 'Produk itu sudah tidak dijual.', $halaman_keranjang);
}

$jumlah_input = 1;
if (isset($_POST['jumlah'])) {
    $jumlah_input = (int) $_POST['jumlah'];
}
if ($jumlah_input < 1) {
    $jumlah_input = 1;
}
if ($jumlah_input > 999) {
    $jumlah_input = 999;
}

// Hitung jumlah baru sesuai jenis aksi
if ($aksi === 'tambah') {
    $jumlah_lama = 0;
    if (isset($keranjang[$id_produk])) {
        $jumlah_lama = (int) $keranjang[$id_produk];
    }
    $jumlah_baru = $jumlah_lama + $jumlah_input;
} elseif ($aksi === 'ubah') {
    $jumlah_baru = $jumlah_input;
} else {
    arahkan($halaman_keranjang);
}

// Batasi jumlah beli agar tidak melebihi stok yang tersedia
$terpotong = false;
$stok_tersedia = (int) $produk['stok'];
if ($jumlah_baru > $stok_tersedia) {
    $jumlah_baru = $stok_tersedia;
    $terpotong = true;
}
if ($jumlah_baru < 1) {
    selesai(false, 'Stok ' . $produk['nama_produk'] . ' sedang habis.', $kembali);
}

$keranjang[$id_produk] = $jumlah_baru;
keranjang_simpan($keranjang);

// Hitung ulang total harga seluruh keranjang
$total_belanja = 0;
$daftar_isi = isi_keranjang();
foreach ($daftar_isi as $item) {
    $total_belanja = $total_belanja + ($item['harga'] * $item['jumlah']);
}

$info_tambahan = [
    'jumlah'   => $jumlah_baru,
    'subtotal' => rupiah($produk['harga'] * $jumlah_baru),
    'total'    => rupiah($total_belanja),
    'jenis'    => count($keranjang),
    'barang'   => jumlah_keranjang(),
    'stok'     => $stok_tersedia,
];

if ($terpotong) {
    $pesan = 'Jumlah ' . $produk['nama_produk'] . ' disesuaikan dengan stok yang tersedia (' . $jumlah_baru . ').';
    if ($aksi === 'tambah') {
        $tujuan_potong = $kembali;
    } else {
        $tujuan_potong = $halaman_keranjang;
    }
    selesai(false, $pesan, $tujuan_potong, $info_tambahan);
}

if ($aksi === 'tambah') {
    selesai(true, $produk['nama_produk'] . ' berhasil masuk ke keranjang.', $kembali, $info_tambahan);
}
selesai(true, 'Jumlah produk diperbarui.', $halaman_keranjang, $info_tambahan);
