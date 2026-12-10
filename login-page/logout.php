<?php
require_once __DIR__ . '/../includes/awal.php';

$_SESSION = [];
session_regenerate_id(true);
set_pesan('sukses', 'Kamu sudah keluar dari akun.');
arahkan(BASE_URL . 'public/index.php');
