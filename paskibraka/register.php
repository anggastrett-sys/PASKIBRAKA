<?php
session_start();

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'paskibraka';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$error = '';
$tuser = '';
$roleDipilih = 'Siswa';

if (isset($_POST['cregister'])) {
    $tuser       = trim($_POST['tuser'] ?? '');
    $tpass       = $_POST['tpass'] ?? '';
    $tpass2      = $_POST['tpass2'] ?? '';
    $roleDipilih = $_POST['role'] ?? 'Siswa';

    // Hanya dua role yang diterima. Selain itu dianggap Siswa
    if (!in_array($roleDipilih, ['Siswa', 'Panitia'], true)) {
        $roleDipilih = 'Siswa';
    }

    if ($tuser === '' || $tpass === '' || $tpass2 === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif ($tpass !== $tpass2) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (strlen($tpass) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        try {
            $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
            $conn->set_charset('utf8mb4');

            $cek = $conn->prepare("SELECT id FROM users WHERE user = ? LIMIT 1");
            $cek->bind_param('s', $tuser);
            $cek->execute();
            $cek->store_result();

            if ($cek->num_rows > 0) {
                $error = 'Username sudah digunakan, silakan pilih username lain.';
            } else {
                $pass_hash = md5($tpass); // sama dengan md5() di login
                $ins = $conn->prepare("INSERT INTO users (user, password, role) VALUES (?, ?, ?)");
                $ins->bind_param('sss', $tuser, $pass_hash, $roleDipilih);
                $ins->execute();
                $ins->close();

                header("Location: index.php?daftar=sukses");
                exit;
            }
            $cek->close();
        } catch (Throwable $e) {
            $error = 'Gagal mendaftar: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Daftar Akun - SELEKSI PASKIBRAKA</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="./assets/css/adminlte.css" />
  </head>

  <body class="register-page bg-body-secondary">
    <main class="register-box">
      <div class="card">
        <div class="card-body register-card-body">
          <p class="register-box-msg fw-semibold">DAFTAR AKUN SELEKSI PASKIBRAKA</p>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2" role="alert">
              <i class="bi bi-exclamation-triangle me-1"></i> <?= htmlspecialchars($error) ?>
            </div>
          <?php endif; ?>

          <form action="" method="post">
            <div class="input-group mb-3">
              <input type="text" name="tuser" class="form-control" placeholder="Username"
                     value="<?= htmlspecialchars($tuser) ?>" required>
              <div class="input-group-text"><span class="bi bi-person"></span></div>
            </div>

            <div class="input-group mb-3">
              <input type="password" name="tpass" class="form-control" placeholder="Password (minimal 6 karakter)" required>
              <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>
            </div>

            <div class="input-group mb-3">
              <input type="password" name="tpass2" class="form-control" placeholder="Ulangi password" required>
              <div class="input-group-text"><span class="bi bi-shield-lock"></span></div>
            </div>

            <div class="input-group mb-3">
              <select name="role" class="form-select" required>
                <option value="Siswa" <?= $roleDipilih === 'Siswa' ? 'selected' : '' ?>>Siswa</option>
                <option value="Panitia" <?= $roleDipilih === 'Panitia' ? 'selected' : '' ?>>Panitia</option>
              </select>
              <div class="input-group-text"><span class="bi bi-person-badge"></span></div>
            </div>

            <div class="d-flex justify-content-between align-items-center">
              <small class="text-secondary">Pilih role sesuai akun yang dibuat.</small>
              <button type="submit" name="cregister" class="btn btn-primary">Daftar</button>
            </div>
          </form>

          <p class="mt-3 mb-0 text-center">
            <a href="index.php">Sudah punya akun? Masuk di sini</a>
          </p>
        </div>
      </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="./assets/js/adminlte.js"></script>
  </body>
</html>