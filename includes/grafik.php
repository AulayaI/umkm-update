<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===

// Tampilkan pesan teks jika grafik tidak memiliki data
function grafik_kosong($teks)
{
    echo '<p class="kosong">' . e($teks) . '</p>';
}

// Tampilkan grafik batang tegak tunggal menggunakan HTML dan CSS
function grafik_kolom($label, $nilai, $format, $judul_tip, $deskripsi)
{
    $nilai_maksimal = max($nilai);
    if ($nilai_maksimal <= 0) {
        grafik_kosong('Belum ada data untuk periode ini.');
        return;
    }

    $kelas_tambahan = '';
    if (count($label) > 8) {
        $kelas_tambahan = ' tanpa-nilai';
    }

    echo '<div class="grafik-kolom' . $kelas_tambahan . '" role="group" aria-label="' . e($deskripsi) . '">';
    foreach ($label as $i => $teks) {
        $persen_tinggi = 0;
        if ($nilai[$i] > 0) {
            $hitung_persen = round($nilai[$i] / $nilai_maksimal * 100);
            $persen_tinggi = max(3, $hitung_persen);
        }
        $teks_nilai = call_user_func($format, $nilai[$i]);
        echo '<div class="kolom" title="' . e($judul_tip[$i]) . '">';
        echo '<span class="nilai">' . e($teks_nilai) . '</span>';
        echo '<div class="area"><div class="batang" style="height:' . $persen_tinggi . '%"></div></div>';
        echo '<span class="label">' . e($teks) . '</span>';
        echo '</div>';
    }
    echo '</div>';
}

// Tampilkan grafik dua batang berdampingan untuk perbandingan stok masuk dan keluar
function grafik_ganda($label, $nilai_a, $nilai_b, $nama_a, $nama_b, $judul_tip, $deskripsi)
{
    $nilai_maksimal = max(max($nilai_a), max($nilai_b));
    if ($nilai_maksimal <= 0) {
        grafik_kosong('Belum ada pergerakan stok pada periode ini.');
        return;
    }

    echo '<div class="grafik-kolom ganda tanpa-nilai" role="group" aria-label="' . e($deskripsi) . '">';
    foreach ($label as $i => $teks) {
        $persen_a = 0;
        if ($nilai_a[$i] > 0) {
            $persen_a = max(3, round($nilai_a[$i] / $nilai_maksimal * 100));
        }
        $persen_b = 0;
        if ($nilai_b[$i] > 0) {
            $persen_b = max(3, round($nilai_b[$i] / $nilai_maksimal * 100));
        }
        echo '<div class="kolom" title="' . e($judul_tip[$i]) . '">';
        echo '<div class="area"><div class="batang a" style="height:' . $persen_a . '%"></div><div class="batang b" style="height:' . $persen_b . '%"></div></div>';
        echo '<span class="label">' . e($teks) . '</span>';
        echo '</div>';
    }
    echo '</div>';
    echo '<p class="legenda"><span class="kotak a"></span> ' . e($nama_a) . ' (' . array_sum($nilai_a) . ')'
        . ' <span class="kotak b"></span> ' . e($nama_b) . ' (' . array_sum($nilai_b) . ')</p>';
}

// Tampilkan grafik batang mendatar untuk daftar peringkat produk terlaris
function grafik_mendatar($label, $nilai, $satuan)
{
    if (empty($label)) {
        grafik_kosong('Belum ada penjualan.');
        return;
    }

    $nilai_maksimal = max($nilai);
    echo '<ol class="grafik-mendatar">';
    foreach ($label as $i => $teks) {
        $persen_lebar = 0;
        if ($nilai_maksimal > 0) {
            $persen_lebar = max(4, round($nilai[$i] / $nilai_maksimal * 100));
        }
        echo '<li><span class="nama">' . e($teks) . '</span>';
        echo '<span class="jalur"><span class="batang" style="width:' . $persen_lebar . '%"></span></span>';
        echo '<span class="angka">' . (int) $nilai[$i] . ' ' . e($satuan) . '</span></li>';
    }
    echo '</ol>';
}
