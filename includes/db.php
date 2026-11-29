<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
require_once __DIR__ . '/../config/koneksi.php';

// Buka koneksi ke database MySQL
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAMA);
mysqli_set_charset($koneksi, 'utf8mb4');

// Jalankan query SQL menggunakan prepared statement
function db_eksekusi($sql, $tipe = '', $param = [])
{
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, $sql);
    if ($tipe !== '') {
        mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

// Ambil semua baris hasil query SELECT dalam bentuk array asosiatif
function db_semua($sql, $tipe = '', $param = [])
{
    $stmt = db_eksekusi($sql, $tipe, $param);
    $hasil = mysqli_stmt_get_result($stmt);
    $daftar_baris = mysqli_fetch_all($hasil, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $daftar_baris;
}

// Ambil satu baris pertama hasil query SELECT, atau null jika kosong
function db_satu($sql, $tipe = '', $param = [])
{
    $daftar_baris = db_semua($sql, $tipe, $param);
    if (isset($daftar_baris[0])) {
        return $daftar_baris[0];
    }
    return null;
}

// Jalankan query INSERT, UPDATE, atau DELETE dan kembalikan jumlah baris terpengaruh
function db_jalankan($sql, $tipe = '', $param = [])
{
    $stmt = db_eksekusi($sql, $tipe, $param);
    $jumlah_baris = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $jumlah_baris;
}

// Ambil ID auto-increment terakhir yang baru saja dimasukkan
function db_id_terakhir()
{
    global $koneksi;
    return mysqli_insert_id($koneksi);
}

// Mulai transaksi database
function db_mulai()
{
    global $koneksi;
    mysqli_begin_transaction($koneksi);
}

// Simpan perubahan transaksi database (commit)
function db_simpan()
{
    global $koneksi;
    mysqli_commit($koneksi);
}

// Batalkan perubahan transaksi database (rollback)
function db_batal()
{
    global $koneksi;
    mysqli_rollback($koneksi);
}
