<?php
require_once 'config.php';
$db = new Database();

$pesan = '';
$jenis = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user  = trim($_POST['tuser'] ?? '');
    $baru  = $_POST['pass_baru'] ?? '';
    $ulang = $_POST['pass_ulang'] ?? '';

    if ($user === '' || $baru === '' || $ulang === '') {
        $pesan = 'Semua kolom wajib diisi.';
        $jenis = 'warning';
    } elseif ($baru !== $ulang) {
        $pesan = 'Konfirmasi password baru tidak cocok.';
        $jenis = 'warning';
    } elseif (strlen($baru) < 6) {
        $pesan = 'Password baru minimal 6 karakter.';
        $jenis = 'warning';
    } else {
        // Hanya akun siswa yang bisa diganti lewat halaman ini
        $akun = $db->get('users', ['user' => $user]);

        if (!$akun || $akun['role'] !== 'Siswa') {
            $pesan = 'Username tidak ditemukan.';
            $jenis = 'warning';
        } elseif ($db->save('users', ['password' => md5($baru)], ['id' => $akun['id']]) === 1) {
            $pesan = 'Password berhasil diganti. Silakan masuk dengan password baru.';
            $jenis = 'success';
        } else {
            $pesan = 'Gagal mengganti password. Coba lagi.';
            $jenis = 'danger';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Lupa Password - SELEKSI PASKIBRAKA</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css" crossorigin="anonymous" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-rc2/dist/css/adminlte.min.css" crossorigin="anonymous" />
</head>
<body class="login-page bg-body-secondary">
  <main class="login-box">
    <div class="card">
      <div class="card-body login-card-body">
        <p class="login-box-msg">GANTI PASSWORD</p>

        <?php if ($pesan): ?>
          <div class="alert alert-<?= htmlspecialchars($jenis) ?> py-2" role="alert"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <form method="post" action="lupa.php">
          <div class="input-group mb-3">
            <input type="text" name="tuser" class="form-control" placeholder="Username" required>
            <div class="input-group-text"><span class="bi bi-person"></span></div>
          </div>
          <div class="input-group mb-3">
            <input type="password" name="pass_baru" class="form-control" placeholder="Password baru (minimal 6 karakter)" required>
            <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>
          </div>
          <div class="input-group mb-3">
            <input type="password" name="pass_ulang" class="form-control" placeholder="Ulangi password baru" required>
            <div class="input-group-text"><span class="bi bi-shield-lock"></span></div>
          </div>
          <div class="d-grid gap-2 mb-3">
            <button type="submit" class="btn btn-primary">Simpan Password Baru</button>
          </div>
        </form>

        <p class="mb-0 text-center">
          <a href="index.php">Kembali ke halaman masuk</a>
        </p>
        <p class="mb-0 text-center">
          <a href="register.php">Bikin akun baru</a>
        </p>
      </div>
    </div>
  </main>
</body>
</html>
