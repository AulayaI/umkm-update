<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
require_once __DIR__ . '/../includes/awal.php';
wajib_login();

// Ambil daftar riwayat pesanan milik pembeli dengan menggabungkan membeli dan detail_membeli
$pesanan = db_semua(
    'SELECT m.kode_pesanan, m.tgl_pesanan,
            COALESCE(SUM(dm.jumlah * dm.harga_satuan), 0) AS total_bayar,
            COALESCE(SUM(dm.jumlah), 0) AS jumlah_barang, m.status
     FROM membeli m
     LEFT JOIN detail_membeli dm ON dm.id_membeli = m.id_membeli
     WHERE m.id_pembeli = ?
     GROUP BY m.id_membeli, m.kode_pesanan, m.tgl_pesanan, m.status
     ORDER BY m.id_membeli DESC',
    'i',
    [id_pengguna()]
);

$judul = 'Pesanan Saya';
$menu_aktif = '';

// === BAGIAN B: TAMPILAN HTML / BOOTSTRAP ===
require __DIR__ . '/../includes/header.php';
?>
<div class="kepala-halaman">
    <div class="container"><h1>Pesanan saya</h1></div>
</div>

<div class="container seksi-kecil">
    <?php tampil_pesan(); ?>
    <?php if (!$pesanan): ?>
        <div class="kosong">
            <p class="mb-2">Kamu belum punya pesanan.</p>
            <a class="btn btn-biru" href="<?= BASE_URL ?>public/produk.php">Lihat Produk</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <caption class="visually-hidden">Daftar pesanan</caption>
                <thead>
                    <tr><th scope="col">No. pesanan</th><th scope="col">Tanggal</th><th scope="col">Barang</th><th scope="col" class="angka">Total</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr>
                </thead>
                <tbody>
                <?php foreach ($pesanan as $p): ?>
                    <tr>
                        <td><?= e($p['kode_pesanan']) ?></td>
                        <td><?= e(tanggal_indo($p['tgl_pesanan'], true)) ?></td>
                        <td><?= (int) $p['jumlah_barang'] ?></td>
                        <td class="angka"><?= rupiah($p['total_bayar']) ?></td>
                        <td><?= label_status($p['status']) ?></td>
                        <td><a class="btn btn-garis btn-sm" href="<?= BASE_URL ?>public/pembayaran.php?kode=<?= urlencode($p['kode_pesanan']) ?>">Lihat<span class="visually-hidden"> pesanan <?= e($p['kode_pesanan']) ?></span></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
