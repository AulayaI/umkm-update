<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===

// Buat tag HTML ikon Bootstrap Icons
function ikon($nama, $kelas = '')
{
    $tambahan_kelas = '';
    if ($kelas !== '') {
        $tambahan_kelas = ' ' . e($kelas);
    }
    return '<i class="bi bi-' . e($nama) . $tambahan_kelas . '" aria-hidden="true"></i>';
}

// Buat ikon kristal es
function ikon_kristal()
{
    return ikon('snow2', 'kristal');
}

// Buat ikon WhatsApp
function ikon_chat()
{
    return ikon('whatsapp', 'ikon-chat');
}

// Ubah teks nama kategori menjadi format nama file (huruf kecil dan tanda hubung)
function slug($teks)
{
    $teks = strtolower(trim((string) $teks));
    $teks = preg_replace('/[^a-z0-9]+/', '-', $teks);
    return trim($teks, '-');
}

// Cari URL file gambar tampilan berdasarkan nama slot
function url_gambar_tampilan($nama)
{
    $daftar_ekstensi = ['jpg', 'jpeg', 'png', 'webp'];
    foreach ($daftar_ekstensi as $ekstensi) {
        $jalur_file = DIR_GAMBAR_TAMPILAN . $nama . '.' . $ekstensi;
        if (is_file($jalur_file)) {
            return URL_GAMBAR_TAMPILAN . $nama . '.' . $ekstensi . '?v=' . filemtime($jalur_file);
        }
    }
    return '';
}

// Tampilkan elemen gambar tampilan atau kotak placeholder jika file belum ada
function gambar_slot($nama, $alt, $kelas = '', $keterangan = '')
{
    $url = url_gambar_tampilan($nama);
    if ($url !== '') {
        return '<img class="' . e($kelas) . '" src="' . e($url) . '" alt="' . e($alt) . '" loading="lazy">';
    }
    $html_keterangan = '';
    if ($keterangan !== '') {
        $html_keterangan = '<small>' . e($keterangan) . '</small>';
    }
    return '<div class="placeholder-gambar ' . e($kelas) . '" role="img" aria-label="Tempat gambar: ' . e($alt) . '">'
        . ikon('image') . '<span>Tempat gambar<br><code>' . e($nama) . '.jpg</code></span>'
        . $html_keterangan . '</div>';
}

// Tentukan lencana "Terlaris" atau "Baru" untuk sebuah produk
function lencana_produk($id)
{
    static $daftar_baru = null;
    static $daftar_laris = null;

    if ($daftar_baru === null) {
        $daftar_baru = [];
        $baris_baru = db_semua("SELECT id_produk FROM produk WHERE status = 'aktif' ORDER BY id_produk DESC LIMIT 3");
        foreach ($baris_baru as $b) {
            $daftar_baru[] = $b['id_produk'];
        }

        $daftar_laris = [];
        $baris_laris = db_semua(
            "SELECT dm.id_produk
             FROM detail_membeli dm
             JOIN membeli m ON m.id_membeli = dm.id_membeli
             WHERE m.status NOT IN ('batal', 'kedaluwarsa')
             GROUP BY dm.id_produk
             ORDER BY SUM(dm.jumlah) DESC
             LIMIT 3"
        );
        foreach ($baris_laris as $b) {
            $daftar_laris[] = $b['id_produk'];
        }
    }

    if (in_array($id, $daftar_laris)) {
        return ['Terlaris', 'lencana-laris'];
    }
    if (in_array($id, $daftar_baru)) {
        return ['Baru', 'lencana-baru'];
    }
    return null;
}

// Format angka berat gram menjadi satuan gr atau kg
function teks_berat($gram)
{
    $gram = (int) $gram;
    if ($gram >= 1000 && $gram % 1000 === 0) {
        return ($gram / 1000) . ' kg';
    }
    return $gram . ' gr';
}

// Cetak elemen input form beserta pesan validasi error
function field($nama, $label, $tipe, $nilai, $galat, $atribut = '')
{
    $ada_galat = isset($galat[$nama]);
    $kelas_invalid = '';
    $aria_invalid = '';
    $pesan_galat = '';
    if ($ada_galat) {
        $kelas_invalid = ' is-invalid';
        $aria_invalid = ' aria-invalid="true"';
        $pesan_galat = $galat[$nama];
    }

    echo '<div class="mb-3">';
    echo '<label for="f-' . $nama . '" class="form-label">' . e($label) . '</label>';
    echo '<input type="' . $tipe . '" class="form-control' . $kelas_invalid . '" id="f-' . $nama . '" name="' . $nama . '"'
        . ' value="' . e($nilai) . '" data-label="' . e($label) . '" ' . $atribut
        . ' aria-describedby="f-' . $nama . '-pesan"' . $aria_invalid . '>';
    echo '<div class="invalid-feedback" id="f-' . $nama . '-pesan">' . e($pesan_galat) . '</div>';
    echo '</div>';
}

// Cetak elemen textarea form beserta pesan validasi error
function field_area($nama, $label, $nilai, $galat, $atribut = '', $baris = 3)
{
    $ada_galat = isset($galat[$nama]);
    $kelas_invalid = '';
    $aria_invalid = '';
    $pesan_galat = '';
    if ($ada_galat) {
        $kelas_invalid = ' is-invalid';
        $aria_invalid = ' aria-invalid="true"';
        $pesan_galat = $galat[$nama];
    }

    echo '<div class="mb-3">';
    echo '<label for="f-' . $nama . '" class="form-label">' . e($label) . '</label>';
    echo '<textarea class="form-control' . $kelas_invalid . '" id="f-' . $nama . '" name="' . $nama . '" rows="' . $baris . '"'
        . ' data-label="' . e($label) . '" ' . $atribut
        . ' aria-describedby="f-' . $nama . '-pesan"' . $aria_invalid . '>' . e($nilai) . '</textarea>';
    echo '<div class="invalid-feedback" id="f-' . $nama . '-pesan">' . e($pesan_galat) . '</div>';
    echo '</div>';
}

// Cetak elemen dropdown select form beserta pesan validasi error
function field_pilih($nama, $label, $pilihan, $terpilih, $galat, $atribut = '')
{
    $ada_galat = isset($galat[$nama]);
    $kelas_invalid = '';
    $aria_invalid = '';
    $pesan_galat = '';
    if ($ada_galat) {
        $kelas_invalid = ' is-invalid';
        $aria_invalid = ' aria-invalid="true"';
        $pesan_galat = $galat[$nama];
    }

    echo '<div class="mb-3">';
    echo '<label for="f-' . $nama . '" class="form-label">' . e($label) . '</label>';
    echo '<select class="form-select' . $kelas_invalid . '" id="f-' . $nama . '" name="' . $nama . '"'
        . ' data-label="' . e($label) . '" ' . $atribut
        . ' aria-describedby="f-' . $nama . '-pesan"' . $aria_invalid . '>';
    foreach ($pilihan as $nilai => $teks) {
        $atribut_pilih = '';
        if ((string) $nilai === (string) $terpilih) {
            $atribut_pilih = ' selected';
        }
        echo '<option value="' . e($nilai) . '"' . $atribut_pilih . '>' . e($teks) . '</option>';
    }
    echo '</select>';
    echo '<div class="invalid-feedback" id="f-' . $nama . '-pesan">' . e($pesan_galat) . '</div>';
    echo '</div>';
}

// Cetak kartu tampilan produk untuk beranda dan halaman katalog
function kartu_produk($p)
{
    $id = (int) $p['id_produk'];
    $url_detail = BASE_URL . 'public/detail.php?id=' . $id;
    if ((int) $p['stok'] > 0) {
        $lencana = lencana_produk($id);
    } else {
        $lencana = ['Stok Habis', 'lencana-habis'];
    }
    ?>
    <article class="kartu-produk muncul">
        <?php if ($lencana): ?><span class="lencana <?= $lencana[1] ?>"><?= e($lencana[0]) ?></span><?php endif; ?>
        <a class="foto" href="<?= $url_detail ?>">
            <img src="<?= e(foto_produk($p['gambar'])) ?>" alt="<?= e($p['nama_produk']) ?>" loading="lazy" width="400" height="400">
        </a>
        <div class="isi">
            <p class="kategori-kecil"><?= e($p['nama_kategori']) ?></p>
            <h3 class="nama"><a href="<?= $url_detail ?>"><?= e($p['nama_produk']) ?></a></h3>
            <p class="berat"><?= e($p['merk']) ?>, <?= e(teks_berat($p['berat_gram'])) ?></p>
            <p class="harga"><?= rupiah($p['harga']) ?></p>
            <?php if ((int) $p['stok'] <= 0): ?>
                <button type="button" class="btn btn-secondary w-100" disabled>Stok Habis</button>
            <?php elseif (sudah_login()): ?>
                <form method="post" action="<?= BASE_URL ?>public/keranjang_aksi.php">
                    <?= csrf_input() ?>
                    <input type="hidden" name="aksi" value="tambah">
                    <input type="hidden" name="id_produk" value="<?= $id ?>">
                    <input type="hidden" name="jumlah" value="1">
                    <input type="hidden" name="kembali" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                    <button type="submit" class="btn btn-biru w-100" aria-label="Tambah <?= e($p['nama_produk']) ?> ke keranjang">+ Keranjang</button>
                </form>
            <?php else: ?>
                <a class="btn btn-biru w-100" href="<?= BASE_URL ?>login-page/login.php?lanjut=<?= urlencode($_SERVER['REQUEST_URI']) ?>" aria-label="Masuk untuk menambah <?= e($p['nama_produk']) ?> ke keranjang">+ Keranjang</a>
            <?php endif; ?>
        </div>
    </article>
    <?php
}
