<?php
session_start();

require_once("config.php");
$db = new Database();

$error = '';
$sukses = (isset($_GET['daftar']) && $_GET['daftar'] === 'sukses')
    ? 'Akun berhasil dibuat. Silakan login.'
    : '';

if (isset($_POST['clogin'])) {
    $tuser = trim($_POST['tusers'] ?? '');
    $tpass = md5($_POST['tpass'] ?? '');

    $d = $db->get("users", ['user' => $tuser, 'password' => $tpass]);

    if ($d) {
        $_SESSION['username'] = $d['user'];
        $_SESSION['role'] = $d['role'];

        if ($d['role'] === "Panitia") {
            $_SESSION['panitia'] = true;
            header("location: ./panitia/index.php");
            exit;
        } elseif ($d['role'] === "Siswa") {
            $_SESSION['siswa'] = true;
            header("location: ./siswa/index.php");
            exit;
        }
    } else {
        $error = 'Username atau Password Salah!';
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <title>SELEKSI PASKIBRAKA</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/styles/overlayscrollbars.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-rc2/dist/css/adminlte.min.css" crossorigin="anonymous" />
  </head>

  <body class="login-page bg-body-secondary">
    <main class="login-box">
      <div class="card">
        <div class="card-body login-card-body">
          <p class="login-box-msg">SELEKSI PASKIBRAKA</p>

          <?php if ($sukses !== ''): ?>
            <div class="alert alert-success py-2" role="alert"><?= htmlspecialchars($sukses) ?></div>
          <?php endif; ?>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2" role="alert"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>

          <form action="" method="post">
            <label class="visually-hidden" for="loginEmail">Username</label>
            <div class="input-group mb-3">
              <input id="loginEmail" name="tusers" type="text" class="form-control" placeholder="Username" required />
              <div class="input-group-text">
                <span class="bi bi-person"></span>
              </div>
            </div>

            <label class="visually-hidden" for="loginPassword">Password</label>
            <div class="input-group mb-3">
              <input id="loginPassword" name="tpass" type="password" class="form-control" placeholder="Password" required />
              <div class="input-group-text">
                <span class="bi bi-lock-fill"></span>
              </div>
            </div>

            <div class="row">
              <div class="col-8"></div>
              <div class="col-4">
                <div class="d-grid gap-2">
                  <button type="submit" name="clogin" class="btn btn-primary">Sign In</button>
                </div>
              </div>
            </div>
          </form>

          <p class="mt-3 mb-0 text-center">
            <a href="lupa.php">Lupa password</a>
          </p>
          <p class="mb-0 text-center">
            <a href="register.php" class="text-center">Buat akun baru</a>
          </p>
        </div>
      </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-rc2/dist/js/adminlte.min.js" crossorigin="anonymous"></script>
  </body>
</html>
