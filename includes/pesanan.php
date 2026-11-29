<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===

// Buat kode pesanan unik dengan format ORD-tanggal-urutan
function buat_kode_pesanan()
{
    $hasil = db_satu('SELECT COUNT(DISTINCT kode_pesanan) AS jumlah FROM membeli');
    $urutan = (int) $hasil['jumlah'];
    do {
        $urutan++;
        $nomor_urut = str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
        $kode = 'ORD-' . date('ymd') . '-' . $nomor_urut;
        $cek_ada = db_satu('SELECT 1 AS ada FROM membeli WHERE kode_pesanan = ?', 's', [$kode]);
    } while ($cek_ada);
    return $kode;
}

// Hitung waktu batas pembayaran pesanan dalam satuan detik (timestamp)
function batas_bayar($tgl_pesanan)
{
    return strtotime($tgl_pesanan) + (BATAS_BAYAR_MENIT * 60);
}

// Batalkan otomatis pesanan berstatus menunggu_bayar yang sudah melewati batas waktu
function kedaluwarsakan_pesanan_lama()
{
    $waktu_batas = date('Y-m-d H:i:s', time() - (BATAS_BAYAR_MENIT * 60));
    $pesanan_lama = db_semua(
        "SELECT DISTINCT kode_pesanan FROM membeli WHERE status = 'menunggu_bayar' AND tgl_pesanan <= ?",
        's',
        [$waktu_batas]
    );
    foreach ($pesanan_lama as $baris) {
        batalkan_pesanan($baris['kode_pesanan'], 'kedaluwarsa');
    }
}

// Ambil data lengkap satu pesanan beserta daftar barang dan total pembayarannya
function ambil_pesanan($kode)
{
    $daftar_item = db_semua(
        'SELECT m.id_membeli, m.id_pembeli, m.id_produk, m.jumlah AS jumlah_beli, m.harga_satuan,
                m.jumlah * m.harga_satuan AS subtotal, m.tgl_pesanan, m.metode_bayar, m.status,
                m.nama_penerima, m.email_penerima, m.no_wa_penerima, m.catatan,
                p.nama_produk
         FROM membeli m JOIN produk p ON p.id_produk = m.id_produk
         WHERE m.kode_pesanan = ?
         ORDER BY m.id_membeli',
        's',
        [$kode]
    );
    if (empty($daftar_item)) {
        return null;
    }

    $data_pesanan = $daftar_item[0];
    $data_pesanan['kode_pesanan'] = $kode;

    $total_bayar = 0;
    foreach ($daftar_item as $item) {
        $total_bayar = $total_bayar + $item['subtotal'];
    }
    $data_pesanan['total_bayar'] = $total_bayar;

    return [
        'pesanan' => $data_pesanan,
        'item'    => $daftar_item,
    ];
}

// Tentukan daftar pilihan status selanjutnya yang diizinkan untuk sebuah pesanan
function status_berikutnya($status)
{
    $alur_status = [
        'menunggu_bayar'      => ['diproses', 'batal'],
        'menunggu_konfirmasi' => ['diproses', 'batal'],
        'diproses'            => ['selesai', 'batal'],
        'selesai'             => [],
        'batal'               => [],
        'kedaluwarsa'         => [],
    ];
    if (isset($alur_status[$status])) {
        return $alur_status[$status];
    }
    return [];
}

// Batalkan pesanan dan kembalikan jumlah stok produk ke tabel produk
function batalkan_pesanan($kode, $status_akhir = 'batal')
{
    if ($status_akhir === 'kedaluwarsa') {
        $syarat_status = "status = 'menunggu_bayar'";
    } else {
        $syarat_status = "status NOT IN ('batal', 'kedaluwarsa', 'selesai')";
    }

    db_mulai();
    try {
        $jumlah_diubah = db_jalankan(
            "UPDATE membeli SET status = ? WHERE kode_pesanan = ? AND $syarat_status",
            'ss',
            [$status_akhir, $kode]
        );
        if ($jumlah_diubah < 1) {
            db_batal();
            return false;
        }

        // Kembalikan stok untuk setiap produk di dalam pesanan tersebut
        $daftar_barang = db_semua('SELECT id_produk, jumlah FROM membeli WHERE kode_pesanan = ?', 's', [$kode]);
        foreach ($daftar_barang as $barang) {
            db_jalankan(
                'UPDATE produk SET stok = stok + ? WHERE id_produk = ?',
                'ii',
                [$barang['jumlah'], $barang['id_produk']]
            );
        }
        db_simpan();
        return true;
    } catch (Throwable $error) {
        db_batal();
        throw $error;
    }
}

// Ubah status pesanan dari halaman admin sesuai aturan urutan status
function ubah_status_pesanan($kode, $status_baru)
{
    $pesanan = db_satu('SELECT status FROM membeli WHERE kode_pesanan = ?', 's', [$kode]);
    if (!$pesanan) {
        return 'Pesanan tidak ditemukan.';
    }

    $pilihan_diizinkan = status_berikutnya($pesanan['status']);
    if (!in_array($status_baru, $pilihan_diizinkan, true)) {
        return 'Perubahan status itu tidak diizinkan dari status sekarang.';
    }

    if ($status_baru === 'batal') {
        $berhasil_batal = batalkan_pesanan($kode);
        if ($berhasil_batal) {
            return '';
        }
        return 'Pesanan sudah tidak bisa dibatalkan.';
    }

    db_jalankan('UPDATE membeli SET status = ? WHERE kode_pesanan = ?', 'ss', [$status_baru, $kode]);
    return '';
}

// Susun teks pesan konfirmasi pembayaran untuk dikirim ke WhatsApp toko
function teks_konfirmasi_wa($pesanan, $item)
{
    $baris_pesan = [];
    $baris_pesan[] = 'Halo ' . NAMA_TOKO . ', saya ingin konfirmasi pembayaran.';
    $baris_pesan[] = '';
    $baris_pesan[] = 'No. pesanan: ' . $pesanan['kode_pesanan'];
    $baris_pesan[] = 'Nama: ' . $pesanan['nama_penerima'];
    $baris_pesan[] = 'Metode bayar: ' . nama_metode($pesanan['metode_bayar']);
    $baris_pesan[] = 'Pesanan diambil sendiri di toko.';
    $baris_pesan[] = '';
    $baris_pesan[] = 'Pesanan:';
    foreach ($item as $barang) {
        $baris_pesan[] = '- ' . $barang['nama_produk'] . ' x ' . $barang['jumlah_beli'] . ' = ' . rupiah($barang['subtotal']);
    }
    $baris_pesan[] = '';
    $baris_pesan[] = 'Total: ' . rupiah($pesanan['total_bayar']);
    $baris_pesan[] = '';
    $baris_pesan[] = 'Foto bukti pembayaran saya kirim di chat ini.';
    return implode("\n", $baris_pesan);
}
