<?php
// === BAGIAN A: KONEKSI & PENGAMBILAN DATA ===
require_once __DIR__ . '/../includes/awal.php';

$tujuan = '';
if (isset($_GET['lanjut'])) {
    $tujuan = $_GET['lanjut'];
} elseif (isset($_POST['lanjut'])) {
    $tujuan = $_POST['lanjut'];
}

// Alihkan pengguna jika sudah dalam keadaan login
if (sudah_login()) {
    if (adalah_admin()) {
        arahkan(BASE_URL . 'admin/index.php');
    } else {
        arahkan(BASE_URL . 'public/index.php');
    }
}

$galat = [];
$email = '';

// Proses data form saat tombol Masuk ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post();

    if (isset($_POST['email'])) {
        $email = trim($_POST['email']);
    }
    $password = '';
    if (isset($_POST['password'])) {
        $password = $_POST['password'];
    }

    // Cari akun pengguna berdasarkan alamat email
    $pengguna = db_satu('SELECT id_pembeli, nama, password, role FROM pembeli WHERE email = ?', 's', [$email]);

    // Cocokkan password input dengan hash password di database
    if ($pengguna && password_verify($password, $pengguna['password'])) {
        session_regenerate_id(true);
        $_SESSION['id_pengguna'] = (int) $pengguna['id_pembeli'];
        $_SESSION['nama'] = $pengguna['nama'];
        $_SESSION['role'] = $pengguna['role'];

        if ($pengguna['role'] === 'admin') {
            $halaman_bawaan = BASE_URL . 'admin/index.php';
        } else {
            $halaman_bawaan = BASE_URL . 'public/index.php';
        }
        arahkan(url_aman($tujuan, $halaman_bawaan));
    }

    $galat['umum'] = 'Email atau password salah.';
}

$url_daftar = BASE_URL . 'login-page/register.php';
if ($tujuan !== '') {
    $url_daftar = $url_daftar . '?lanjut=' . urlencode($tujuan);
}

$judul = 'Masuk';
$menu_aktif = '';

// === BAGIAN B: TAMPILAN HTML / BOOTSTRAP ===
require __DIR__ . '/../includes/auth_atas.php';
?>
            <h1>Masuk ke akun</h1>
            <?php tampil_pesan(); ?>
            <?php if (isset($galat['umum'])): ?>
                <div class="alert alert-danger" role="alert"><?= e($galat['umum']) ?></div>
            <?php endif; ?>
            <form method="post" action="" data-validasi>
                <?= csrf_input() ?>
                <input type="hidden" name="lanjut" value="<?= e($tujuan) ?>">
                <?php field('email', 'Email', 'email', $email, [], 'data-wajib data-tipe="email" autocomplete="email"'); ?>
                <?php field('password', 'Password', 'password', '', [], 'data-wajib autocomplete="current-password"'); ?>
                <button type="submit" class="btn btn-biru w-100">Masuk</button>
            </form>
            <p class="mt-3 mb-0">Belum punya akun? <a href="<?= $url_daftar ?>">Daftar akun pembeli</a></p>
<?php require __DIR__ . '/../includes/auth_bawah.php'; ?>
