<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
require_once __DIR__ . '/../includes/awal.php';
require_once __DIR__ . '/../includes/grafik.php';
wajib_admin();

$hari_ini = date('Y-m-d');
$awal_bulan = date('Y-m-01') . ' 00:00:00';

// Hitung ringkasan statistik utama dari tabel membeli dan detail_membeli
$data_pendapatan = db_satu(
    "SELECT COALESCE(SUM(dm.jumlah * dm.harga_satuan), 0) AS n
     FROM detail_membeli dm
     JOIN membeli m ON m.id_membeli = dm.id_membeli
     WHERE m.status IN ('diproses','selesai') AND m.tgl_pesanan >= ?",
    's',
    [$awal_bulan]
);
$pendapatan_bulan = (float) $data_pendapatan['n'];

$data_hari_ini = db_satu(
    'SELECT COUNT(*) AS n FROM membeli WHERE tgl_pesanan >= ?',
    's',
    [$hari_ini . ' 00:00:00']
);
$pesanan_hari_ini = (int) $data_hari_ini['n'];

$data_tindak = db_satu("SELECT COUNT(*) AS n FROM membeli WHERE status = 'menunggu_konfirmasi'");
$perlu_tindak = (int) $data_tindak['n'];

$data_produk = db_satu("SELECT COUNT(*) AS n FROM produk WHERE status = 'aktif'");
$total_produk = (int) $data_produk['n'];

// Siapkan data grafik pendapatan harian selama 7 hari terakhir
$label7 = [];
$nilai7 = [];
$tip7 = [];
$peta_tanggal = [];
for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i day"));
    $peta_tanggal[$tgl] = count($label7);
    $label7[] = date('d/m', strtotime($tgl));
    $nilai7[] = 0;
}

$batas_7_hari = date('Y-m-d', strtotime('-6 day')) . ' 00:00:00';
$baris_pendapatan = db_semua(
    "SELECT m.tgl_pesanan, (dm.jumlah * dm.harga_satuan) AS total_bayar
     FROM detail_membeli dm
     JOIN membeli m ON m.id_membeli = dm.id_membeli
     WHERE m.status IN ('diproses','selesai') AND m.tgl_pesanan >= ?",
    's',
    [$batas_7_hari]
);
foreach ($baris_pendapatan as $b) {
    $tanggal_saja = substr($b['tgl_pesanan'], 0, 10);
    if (isset($peta_tanggal[$tanggal_saja])) {
        $index_hari = $peta_tanggal[$tanggal_saja];
        $nilai7[$index_hari] = $nilai7[$index_hari] + $b['total_bayar'];
    }
}
foreach ($label7 as $i => $l) {
    $tip7[] = $l . ': ' . rupiah($nilai7[$i]);
}

// Fungsi bantu untuk menentukan indeks minggu (0 sampai 3) dalam 4 minggu terakhir
function hitung_indeks_minggu($waktu, $mulai_ts)
{
    $tanggal_saja = substr($waktu, 0, 10);
    $selisih_detik = strtotime($tanggal_saja) - $mulai_ts;
    $selisih_hari = (int) floor($selisih_detik / 86400);
    if ($selisih_hari < 0) {
        return -1;
    }
    $minggu = intdiv($selisih_hari, 7);
    if ($minggu > 3) {
        $minggu = 3;
    }
    return $minggu;
}

// Siapkan data grafik perbandingan stok masuk (detail_transaksi) dan stok keluar (detail_membeli)
$label_mgg = [];
$masuk = [0, 0, 0, 0];
$keluar = [0, 0, 0, 0];
$tip_mgg = [];
$mulai_ts = strtotime('-27 day', strtotime($hari_ini));
for ($i = 0; $i < 4; $i++) {
    $label_mgg[] = date('d/m', $mulai_ts + ($i * 7 * 86400));
}
$mulai_waktu = date('Y-m-d', $mulai_ts) . ' 00:00:00';

$baris_masuk = db_semua(
    'SELECT t.tgl_transaksi AS tgl, dt.jumlah AS jml
     FROM detail_transaksi dt
     JOIN transaksi t ON t.id_transaksi = dt.id_transaksi
     WHERE t.tgl_transaksi >= ?',
    's',
    [$mulai_waktu]
);
foreach ($baris_masuk as $b) {
    $indeks = hitung_indeks_minggu($b['tgl'], $mulai_ts);
    if ($indeks >= 0) {
        $masuk[$indeks] = $masuk[$indeks] + $b['jml'];
    }
}

$baris_keluar = db_semua(
    "SELECT m.tgl_pesanan AS tgl, dm.jumlah AS jml
     FROM detail_membeli dm
     JOIN membeli m ON m.id_membeli = dm.id_membeli
     WHERE m.status NOT IN ('batal', 'kedaluwarsa') AND m.tgl_pesanan >= ?",
    's',
    [$mulai_waktu]
);
foreach ($baris_keluar as $b) {
    $indeks = hitung_indeks_minggu($b['tgl'], $mulai_ts);
    if ($indeks >= 0) {
        $keluar[$indeks] = $keluar[$indeks] + $b['jml'];
    }
}
foreach ($label_mgg as $i => $l) {
    $tip_mgg[] = 'Minggu mulai ' . $l . ': masuk ' . $masuk[$i] . ', keluar ' . $keluar[$i];
}

// Ambil 5 produk terlaris beserta jumlah penjualannya
$terlaris = db_semua(
    "SELECT pr.nama_produk, SUM(dm.jumlah) AS terjual
     FROM detail_membeli dm
     JOIN membeli m ON m.id_membeli = dm.id_membeli
     JOIN produk pr ON pr.id_produk = dm.id_produk
     WHERE m.status NOT IN ('batal', 'kedaluwarsa')
     GROUP BY pr.id_produk, pr.nama_produk
     ORDER BY terjual DESC
     LIMIT 5"
);
$nama_terlaris = [];
$jumlah_terlaris = [];
foreach ($terlaris as $item_laris) {
    $nama_terlaris[] = $item_laris['nama_produk'];
    $jumlah_terlaris[] = $item_laris['terjual'];
}

// Ambil daftar produk dengan stok menipis, produk hampir kedaluwarsa, dan 6 pesanan terbaru
$menipis = db_semua(
    "SELECT id_produk, nama_produk, stok FROM produk WHERE status = 'aktif' AND stok <= ? ORDER BY stok ASC, nama_produk",
    'i',
    [BATAS_STOK_MENIPIS]
);
$batas_kadaluarsa = date('Y-m-d', strtotime('+30 day'));
$hampir_kadaluarsa = db_semua(
    "SELECT id_produk, nama_produk, tgl_kadaluarsa, stok FROM produk
     WHERE status = 'aktif' AND tgl_kadaluarsa IS NOT NULL AND tgl_kadaluarsa <= ?
     ORDER BY tgl_kadaluarsa ASC",
    's',
    [$batas_kadaluarsa]
);
$terbaru = db_semua(
    'SELECT m.kode_pesanan, m.tgl_pesanan, m.nama_penerima,
            COALESCE(SUM(dm.jumlah * dm.harga_satuan), 0) AS total_bayar, m.status
     FROM membeli m
     LEFT JOIN detail_membeli dm ON dm.id_membeli = m.id_membeli
     GROUP BY m.id_membeli, m.kode_pesanan, m.tgl_pesanan, m.nama_penerima, m.status
     ORDER BY m.id_membeli DESC
     LIMIT 6'
);

$judul = 'Dashboard';
$menu_aktif = 'dashboard';

// === BAGIAN B: TAMPILAN HTML / BOOTSTRAP ===
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="judul-halaman"><h1>Dashboard</h1><span class="text-muted"><?= e(tanggal_indo($hari_ini)) ?></span></div>

<div class="row g-3 mb-4">
    <div class="col-lg-3 col-md-6">
        <div class="perlu-tindak">
            <span>Menunggu konfirmasi pembayaran</span>
            <span class="besar"><?= $perlu_tindak ?></span>
            <a href="<?= BASE_URL ?>admin/pesanan.php?status=menunggu_konfirmasi">Periksa pesanan</a>
        </div>
    </div>
    <div class="col-lg-3 col-md-6"><div class="statistik"><span class="label">Pendapatan bulan ini</span><span class="nilai"><?= rupiah($pendapatan_bulan) ?></span></div></div>
    <div class="col-lg-3 col-md-6"><div class="statistik"><span class="label">Pesanan hari ini</span><span class="nilai"><?= $pesanan_hari_ini ?></span></div></div>
    <div class="col-lg-3 col-md-6"><div class="statistik"><span class="label">Produk aktif</span><span class="nilai"><?= $total_produk ?></span></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6"><section class="panel h-100"><h2>Pendapatan 7 hari terakhir</h2>
        <?php grafik_kolom($label7, $nilai7, 'rupiah_singkat', $tip7, 'Grafik pendapatan harian 7 hari terakhir'); ?>
    </section></div>
    <div class="col-lg-6"><section class="panel h-100"><h2>Stok masuk dan keluar, 4 minggu terakhir</h2>
        <?php grafik_ganda($label_mgg, $masuk, $keluar, 'Stok masuk', 'Stok keluar', $tip_mgg, 'Perbandingan stok masuk dan keluar per minggu'); ?>
    </section></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4"><section class="panel h-100"><h2>Produk terlaris</h2>
        <?php grafik_mendatar($nama_terlaris, $jumlah_terlaris, 'pcs'); ?>
    </section></div>
    <div class="col-lg-4"><section class="panel h-100"><h2>Stok menipis (&le; <?= BATAS_STOK_MENIPIS ?>)</h2>
        <?php if (!$menipis): ?><p class="kosong mb-0">Semua stok aman.</p><?php else: ?>
        <ul class="list-unstyled mb-0">
            <?php foreach ($menipis as $m): ?>
                <li class="d-flex justify-content-between gap-2 py-1">
                    <a href="<?= BASE_URL ?>admin/produk_form.php?id=<?= (int) $m['id_produk'] ?>"><?= e($m['nama_produk']) ?></a>
                    <strong><?php if ((int) $m['stok'] === 0) { echo 'Habis'; } else { echo (int) $m['stok'] . ' pcs'; } ?></strong>
                </li>
            <?php endforeach; ?>
        </ul><?php endif; ?>
    </section></div>
    <div class="col-lg-4"><section class="panel h-100"><h2>Hampir kedaluwarsa (30 hari)</h2>
        <?php if (!$hampir_kadaluarsa): ?><p class="kosong mb-0">Tidak ada.</p><?php else: ?>
        <ul class="list-unstyled mb-0">
            <?php foreach ($hampir_kadaluarsa as $m): ?>
                <li class="d-flex justify-content-between gap-2 py-1">
                    <a href="<?= BASE_URL ?>admin/produk_form.php?id=<?= (int) $m['id_produk'] ?>"><?= e($m['nama_produk']) ?></a>
                    <span><?= e(tanggal_indo($m['tgl_kadaluarsa'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul><?php endif; ?>
    </section></div>
</div>

<section class="panel">
    <h2>Pesanan terbaru</h2>
    <div class="table-responsive">
        <table class="table">
            <caption class="visually-hidden">Enam pesanan terbaru</caption>
            <thead><tr><th scope="col">No.</th><th scope="col">Tanggal</th><th scope="col">Penerima</th><th scope="col" class="angka">Total</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
            <tbody>
            <?php foreach ($terbaru as $p): ?>
                <tr>
                    <td><?= e($p['kode_pesanan']) ?></td>
                    <td><?= e(tanggal_indo($p['tgl_pesanan'], true)) ?></td>
                    <td><?= e($p['nama_penerima']) ?></td>
                    <td class="angka"><?= rupiah($p['total_bayar']) ?></td>
                    <td><?= label_status($p['status']) ?></td>
                    <td><a class="btn btn-garis btn-sm" href="<?= BASE_URL ?>admin/pesanan_detail.php?kode=<?= urlencode($p['kode_pesanan']) ?>">Buka<span class="visually-hidden"> <?= e($p['kode_pesanan']) ?></span></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
