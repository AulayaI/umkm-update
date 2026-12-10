<?php
require_once __DIR__ . '/../config/koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAMA);
mysqli_set_charset($koneksi, 'utf8mb4');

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

function db_semua($sql, $tipe = '', $param = [])
{
    $stmt = db_eksekusi($sql, $tipe, $param);
    $hasil = mysqli_stmt_get_result($stmt);
    $daftar_baris = mysqli_fetch_all($hasil, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $daftar_baris;
}

function db_satu($sql, $tipe = '', $param = [])
{
    $daftar_baris = db_semua($sql, $tipe, $param);
    if (isset($daftar_baris[0])) {
        return $daftar_baris[0];
    }
    return null;
}

function db_jalankan($sql, $tipe = '', $param = [])
{
    $stmt = db_eksekusi($sql, $tipe, $param);
    $jumlah_baris = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $jumlah_baris;
}

function db_id_terakhir()
{
    global $koneksi;
    return mysqli_insert_id($koneksi);
}

function db_mulai()
{
    global $koneksi;
    mysqli_begin_transaction($koneksi);
}

function db_simpan()
{
    global $koneksi;
    mysqli_commit($koneksi);
}

function db_batal()
{
    global $koneksi;
    mysqli_rollback($koneksi);
}
