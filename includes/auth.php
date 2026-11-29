<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===

// Periksa apakah pengunjung sudah login
function sudah_login()
{
    if (!empty($_SESSION['id_pengguna'])) {
        return true;
    }
    return false;
}

// Periksa apakah pengguna yang login memiliki peran admin
function adalah_admin()
{
    if (!sudah_login()) {
        return false;
    }
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        return true;
    }
    return false;
}

// Wajibkan pengunjung login sebelum mengakses halaman
function wajib_login()
{
    if (!sudah_login()) {
        set_pesan('gagal', 'Masuk dulu untuk melanjutkan.');
        arahkan(BASE_URL . 'login-page/login.php?lanjut=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

// Wajibkan pengguna berstatus admin untuk mengakses halaman dashboard
function wajib_admin()
{
    wajib_login();
    if (!adalah_admin()) {
        set_pesan('gagal', 'Halaman itu khusus admin.');
        arahkan(BASE_URL . 'public/index.php');
    }
}

// Ambil ID pengguna yang sedang login dari session
function id_pengguna()
{
    if (isset($_SESSION['id_pengguna'])) {
        return (int) $_SESSION['id_pengguna'];
    }
    return 0;
}
