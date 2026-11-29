<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
require_once __DIR__ . '/../includes/awal.php';

// Kosongkan data session login lalu alihkan ke beranda
$_SESSION = [];
session_regenerate_id(true);
set_pesan('sukses', 'Kamu sudah keluar dari akun.');
arahkan(BASE_URL . 'public/index.php');
