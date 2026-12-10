<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
require_once __DIR__ . '/../includes/awal.php';
wajib_admin();
wajib_post();

$id = 0;
if (isset($_POST['id_produk'])) {
    $id = (int) $_POST['id_produk'];
}
$p = db_satu('SELECT nama_produk, gambar FROM produk WHERE id_produk = ?', 'i', [$id]);
if (!$p) {
    set_pesan('gagal', 'Produk tidak ditemukan.');
    arahkan(BASE_URL . 'admin/produk.php');
}

// Cek apakah produk sudah pernah tercatat di detail_membeli atau detail_transaksi
$data_pakai = db_satu(
    'SELECT (SELECT COUNT(*) FROM detail_membeli WHERE id_produk = ?) + (SELECT COUNT(*) FROM detail_transaksi WHERE id_produk = ?) AS n',
    'ii',
    [$id, $id]
);
$dipakai = (int) $data_pakai['n'];

// Nonaktifkan produk jika sudah punya riwayat, atau hapus permanen jika belum pernah dipakai
if ($dipakai > 0) {
    db_jalankan("UPDATE produk SET status = 'nonaktif' WHERE id_produk = ?", 'i', [$id]);
    set_pesan('sukses', $p['nama_produk'] . ' sudah punya riwayat, jadi dinonaktifkan (tidak tampil di toko) dan tidak dihapus.');
} else {
    db_jalankan('DELETE FROM produk WHERE id_produk = ?', 'i', [$id]);
    hapus_gambar_produk($p['gambar']);
    set_pesan('sukses', 'Produk dihapus.');
}
arahkan(BASE_URL . 'admin/produk.php');
