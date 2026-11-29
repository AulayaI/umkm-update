<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
require_once __DIR__ . '/../includes/awal.php';

// Ambil parameter filter kategori, kata kunci pencarian, urutan, dan nomor halaman
$kat = '';
if (isset($_GET['kategori'])) {
    $kat = trim($_GET['kategori']);
}
$cari = '';
if (isset($_GET['q'])) {
    $cari = trim($_GET['q']);
}
$urut = 'terbaru';
if (isset($_GET['urut'])) {
    $urut = $_GET['urut'];
}
$halaman = 1;
if (isset($_GET['hal'])) {
    $halaman = max(1, (int) $_GET['hal']);
}
$per_halaman = 12;

// Daftar pilihan pengurutan SQL yang diizinkan
$urutan_sql = [
    'terbaru'  => 'p.id_produk DESC',
    'termurah' => 'p.harga ASC, p.id_produk DESC',
    'termahal' => 'p.harga DESC, p.id_produk DESC',
    'nama'     => 'p.nama_produk ASC',
    'kategori' => 'p.kategori ASC, p.nama_produk ASC',
];
if (!isset($urutan_sql[$urut])) {
    $urut = 'terbaru';
}

// Susun syarat pencarian WHERE untuk query produk
$syarat = ["p.status = 'aktif'"];
$tipe = '';
$param = [];
if ($kat !== '') {
    $syarat[] = 'p.kategori = ?';
    $tipe = $tipe . 's';
    $param[] = $kat;
}
if ($cari !== '') {
    $syarat[] = '(p.nama_produk LIKE ? OR p.merk LIKE ?)';
    $tipe = $tipe . 'ss';
    $kata_kunci = '%' . $cari . '%';
    $param[] = $kata_kunci;
    $param[] = $kata_kunci;
}
$where = implode(' AND ', $syarat);

// Hitung total produk dan jumlah halaman paginasi
$data_hitung = db_satu("SELECT COUNT(*) AS n FROM produk p WHERE $where", $tipe, $param);
$total = (int) $data_hitung['n'];
$jumlah_halaman = max(1, (int) ceil($total / $per_halaman));
if ($halaman > $jumlah_halaman) {
    $halaman = $jumlah_halaman;
}

// Ambil daftar produk sesuai halaman dan urutan
$offset = ($halaman - 1) * $per_halaman;
$param_produk = $param;
$param_produk[] = $per_halaman;
$param_produk[] = $offset;
$kolom_urut = $urutan_sql[$urut];

$produk = db_semua(
    "SELECT p.*, p.kategori AS nama_kategori
     FROM produk p
     WHERE $where
     ORDER BY $kolom_urut
     LIMIT ? OFFSET ?",
    $tipe . 'ii',
    $param_produk
);

// Ambil semua nama kategori produk yang aktif untuk tombol filter
$kategori = db_semua("SELECT DISTINCT kategori AS nama_kategori FROM produk WHERE status = 'aktif' ORDER BY kategori");

// Fungsi untuk merangkai URL katalog produk beserta parameter filter aktif
function buat_url_katalog($perubahan, $kat_aktif, $cari_aktif, $urut_aktif)
{
    $parameter = [];
    if ($kat_aktif !== '') {
        $parameter['kategori'] = $kat_aktif;
    }
    if ($cari_aktif !== '') {
        $parameter['q'] = $cari_aktif;
    }
    if ($urut_aktif !== 'terbaru') {
        $parameter['urut'] = $urut_aktif;
    }

    foreach ($perubahan as $kunci => $nilai) {
        if ($nilai === null) {
            unset($parameter[$kunci]);
        } else {
            $parameter[$kunci] = $nilai;
        }
    }

    $url = BASE_URL . 'public/produk.php';
    if (!empty($parameter)) {
        $url = $url . '?' . http_build_query($parameter);
    }
    return $url;
}

$nama_kategori_aktif = '';
foreach ($kategori as $k) {
    if ($k['nama_kategori'] === $kat) {
        $nama_kategori_aktif = $k['nama_kategori'];
    }
}

if ($nama_kategori_aktif !== '') {
    $judul = $nama_kategori_aktif;
} else {
    $judul = 'Semua Produk';
}
$menu_aktif = 'produk';

$url_semua_kategori = BASE_URL . 'public/produk.php';
if ($cari !== '') {
    $url_semua_kategori = $url_semua_kategori . '?q=' . urlencode($cari);
}

// === BAGIAN B: TAMPILAN HTML / BOOTSTRAP ===
require __DIR__ . '/../includes/header.php';
?>
<div class="kepala-halaman">
    <div class="container">
        <p class="remah"><a href="<?= BASE_URL ?>public/index.php">Beranda</a> / Produk</p>
        <h1><?= e($judul) ?></h1>
    </div>
</div>

<div class="container seksi-kecil">
    <?php tampil_pesan(); ?>

    <form class="row g-2 align-items-end mb-3" method="get" action="<?= BASE_URL ?>public/produk.php">
        <?php if ($kat !== ''): ?><input type="hidden" name="kategori" value="<?= e($kat) ?>"><?php endif; ?>
        <div class="col-12 col-md-6">
            <label for="cari" class="form-label">Cari produk atau merk</label>
            <input type="search" class="form-control" id="cari" name="q" value="<?= e($cari) ?>" maxlength="60" placeholder="Contoh: nugget">
        </div>
        <div class="col-8 col-md-3">
            <label for="urut" class="form-label">Urutkan</label>
            <select class="form-select" id="urut" name="urut">
                <option value="terbaru"<?php if ($urut === 'terbaru') { echo ' selected'; } ?>>Terbaru</option>
                <option value="termurah"<?php if ($urut === 'termurah') { echo ' selected'; } ?>>Harga terendah</option>
                <option value="termahal"<?php if ($urut === 'termahal') { echo ' selected'; } ?>>Harga tertinggi</option>
                <option value="nama"<?php if ($urut === 'nama') { echo ' selected'; } ?>>Nama A sampai Z</option>
                <option value="kategori"<?php if ($urut === 'kategori') { echo ' selected'; } ?>>Kategori</option>
            </select>
        </div>
        <div class="col-4 col-md-3">
            <button type="submit" class="btn btn-biru w-100">Cari</button>
        </div>
    </form>

    <nav aria-label="Filter kategori" class="mb-4">
        <ul class="filter-kategori">
            <li><a href="<?= e($url_semua_kategori) ?>"<?php if ($kat === '') { echo ' aria-current="true"'; } ?>>Semua</a></li>
            <?php foreach ($kategori as $k): ?>
                <li><a href="<?= e(buat_url_katalog(['kategori' => $k['nama_kategori'], 'hal' => null], $kat, $cari, $urut)) ?>"<?php if ($k['nama_kategori'] === $kat) { echo ' aria-current="true"'; } ?>><?= e($k['nama_kategori']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <p class="text-muted" role="status"><?= $total ?> produk ditemukan</p>

    <?php if ($produk): ?>
        <div class="row g-3 g-lg-4 row-cols-2 row-cols-md-3 row-cols-xl-4">
            <?php foreach ($produk as $p): ?>
                <div class="col"><?php kartu_produk($p); ?></div>
            <?php endforeach; ?>
        </div>

        <?php if ($jumlah_halaman > 1): ?>
            <nav class="d-flex justify-content-between align-items-center mt-4" aria-label="Halaman produk">
                <?php if ($halaman > 1): ?>
                    <a class="btn btn-garis" href="<?= e(buat_url_katalog(['hal' => $halaman - 1], $kat, $cari, $urut)) ?>">Halaman sebelumnya</a>
                <?php else: ?><span></span><?php endif; ?>
                <span>Halaman <?= $halaman ?> dari <?= $jumlah_halaman ?></span>
                <?php if ($halaman < $jumlah_halaman): ?>
                    <a class="btn btn-garis" href="<?= e(buat_url_katalog(['hal' => $halaman + 1], $kat, $cari, $urut)) ?>">Halaman berikutnya</a>
                <?php else: ?><span></span><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="kosong">
            <p class="mb-2">Tidak ada produk yang cocok dengan pencarianmu.</p>
            <a href="<?= BASE_URL ?>public/produk.php">Tampilkan semua produk</a>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
