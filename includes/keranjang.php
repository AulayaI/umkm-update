<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===

// Ambil data array keranjang dari session
function keranjang_ambil()
{
    if (isset($_SESSION['keranjang'])) {
        return $_SESSION['keranjang'];
    }
    return [];
}

// Simpan data array keranjang ke dalam session
function keranjang_simpan($isi)
{
    $_SESSION['keranjang'] = $isi;
}

// Hitung total seluruh barang yang ada di keranjang
function jumlah_keranjang()
{
    $keranjang = keranjang_ambil();
    $total_barang = 0;
    foreach ($keranjang as $jumlah) {
        $total_barang = $total_barang + (int) $jumlah;
    }
    return $total_barang;
}

// Ambil rincian lengkap produk di keranjang beserta harga dan stok terbaru dari database
function isi_keranjang()
{
    $keranjang = keranjang_ambil();
    if (empty($keranjang)) {
        return [];
    }

    // Siapkan daftar ID produk dan tanda tanya untuk query SQL IN (...)
    $daftar_id = [];
    $daftar_tanda_tanya = [];
    $tipe_parameter = '';
    foreach ($keranjang as $id_produk => $jumlah) {
        $daftar_id[] = (int) $id_produk;
        $daftar_tanda_tanya[] = '?';
        $tipe_parameter = $tipe_parameter . 'i';
    }

    $teks_tanda_tanya = implode(',', $daftar_tanda_tanya);
    $sql = "SELECT id_produk, nama_produk, merk, berat_gram, harga, stok, gambar, status
            FROM produk WHERE id_produk IN ($teks_tanda_tanya)";
    $baris_produk = db_semua($sql, $tipe_parameter, $daftar_id);

    // Kelompokkan data produk berdasarkan id_produk agar mudah dicocokkan
    $produk_per_id = [];
    foreach ($baris_produk as $produk) {
        $id = $produk['id_produk'];
        $produk_per_id[$id] = $produk;
    }

    // Gabungkan data produk database dengan jumlah beli di session
    $hasil_keranjang = [];
    foreach ($keranjang as $id_produk => $jumlah) {
        if (isset($produk_per_id[$id_produk])) {
            $item = $produk_per_id[$id_produk];
            $item['jumlah'] = (int) $jumlah;
            $hasil_keranjang[] = $item;
        }
    }
    return $hasil_keranjang;
}
