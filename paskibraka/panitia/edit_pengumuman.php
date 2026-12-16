<?php
error_reporting(0);
session_start();
date_default_timezone_set("asia/jakarta");

if (!isset($_SESSION['panitia']) || ($_SESSION['role'] ?? '') !== 'Panitia') {
  header("location: ../");
  exit;
}

// ====== Pengaturan database (samakan dengan config.php kamu) ======
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'paskibraka';
// ==================================================================

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function kembali($jenis, $pesan) {
  $_SESSION['flash'] = [$jenis, $pesan];
  header('location: pengumuman.php');
  exit;
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
  kembali('warning', 'ID pengumuman tidak valid.');
}

$galat = '';
$data  = null;

try {
  $db = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
  $db->set_charset('utf8mb4');

  // Ambil data pengumuman yang akan diedit
  $stmt = $db->prepare("SELECT id, judul, isi, dibuat_pada FROM pengumuman WHERE id = ? LIMIT 1");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $data = $stmt->get_result()->fetch_assoc();

  if (!$data) {
    kembali('warning', 'Data pengumuman tidak ditemukan atau sudah dihapus.');
  }

  // Simpan perubahan
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_edit') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
      throw new Exception('Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }

    $judul = mb_substr(trim($_POST['judul'] ?? ''), 0, 150);
    $isi   = mb_substr(trim($_POST['isi'] ?? ''), 0, 2000);

    if ($judul === '') {
      throw new Exception('Judul pengumuman wajib diisi.');
    }

    $stmtUpd = $db->prepare("UPDATE pengumuman SET judul = ?, isi = ? WHERE id = ?");
    $stmtUpd->bind_param('ssi', $judul, $isi, $id);
    $stmtUpd->execute();

    kembali('success', 'Pengumuman berhasil diperbarui.');
  }
} catch (Throwable $e) {
  $galat = $e->getMessage();
}

$valJudul = $_POST['judul'] ?? ($data['judul'] ?? '');
$valIsi   = $_POST['isi']   ?? ($data['isi']   ?? '');
?>

<!doctype html>
<html lang="id">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>EDIT PENGUMUMAN - SELEKSI PASKIBRAKA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />

  <script>
    (() => {
      'use strict';
      const root = document.documentElement;
      if (root.getAttribute('data-lte-color-mode') === 'off') return;
      const STORAGE_KEY = 'lte-theme';
      let stored = null;
      try { stored = localStorage.getItem(STORAGE_KEY); } catch {}
      const authored = root.getAttribute('data-bs-theme');
      let resolved = 'light';
      if (stored === 'dark' || stored === 'light') {
        resolved = stored;
      } else if (authored === 'dark' || authored === 'light') {
        resolved = authored;
      } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
        resolved = 'dark';
      }
      root.setAttribute('data-bs-theme', resolved);
      root.style.colorScheme = resolved;
    })();
  </script>

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css" crossorigin="anonymous" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css" crossorigin="anonymous" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
  <link rel="stylesheet" href="../assets/css/adminlte.css" />
  <link rel="stylesheet" href="../assets/css/style.css" />
</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary halaman-panitia">
  <div class="app-wrapper">
    <nav class="app-header navbar navbar-expand bg-body">
      <div class="container-fluid">
        <ul class="navbar-nav">
          <li class="nav-item">
            <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle sidebar">
              <i class="bi bi-list"></i>
            </a>
          </li>
        </ul>

        <ul class="navbar-nav ms-auto">
          <li class="nav-item dropdown">
            <a class="nav-link" href="#" id="bd-theme" aria-label="Toggle color scheme" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-sun-fill" data-lte-theme-icon="light"></i>
              <i class="bi bi-moon-fill d-none" data-lte-theme-icon="dark"></i>
              <i class="bi bi-circle-half d-none" data-lte-theme-icon="auto"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="bd-theme" style="--bs-dropdown-min-width: 8rem">
              <li>
                <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="light" aria-pressed="false">
                  <i class="bi bi-sun-fill me-2"></i> Light
                </button>
              </li>
              <li>
                <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="dark" aria-pressed="false">
                  <i class="bi bi-moon-fill me-2"></i> Dark
                </button>
              </li>
              <li>
                <button type="button" class="dropdown-item d-flex align-items-center active" data-bs-theme-value="auto" aria-pressed="true">
                  <i class="bi bi-circle-half me-2"></i> Auto
                </button>
              </li>
            </ul>
          </li>
        </ul>
      </div>
    </nav>

    <!-- Sidebar Sebelah Kiri -->
    <aside class="app-sidebar bg-body-secondary shadow">
      <div class="sidebar-brand">
        <span class="brand-text fw-light">SELEKSI PASKIBRAKA</span>
      </div>

      <div class="sidebar-search" role="search">
        <label for="sidebar-search-input" class="visually-hidden">Filter menu</label>
        <input type="search" id="sidebar-search-input" class="form-control form-control-sm" placeholder="Filter menu…"
          autocomplete="off" data-lte-toggle="sidebar-search" data-lte-target="#navigation" />
        <p class="fs-7 text-secondary mt-2 mb-0" data-lte-search-empty role="status" hidden>
          No matching pages.
        </p>
      </div>
      <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="Main navigation">
          <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false" id="navigation">
            <li class="nav-item">
              <a href="index.php" class="nav-link">
                <i class="nav-icon bi bi-house-door"></i>
                <p>Beranda</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="data.php" class="nav-link">
                <i class="nav-icon bi bi-people"></i>
                <p>Data Peserta</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="nilai.php" class="nav-link">
                <i class="nav-icon bi bi-book"></i>
                <p>Beri Penilaian</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="pengumuman.php" class="nav-link active">
                <i class="nav-icon bi bi-megaphone"></i>
                <p>Pengumuman</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="../logout.php" class="nav-link">
                <i class="nav-icon bi bi-door-open"></i>
                <p>Keluar Akun</p>
              </a>
            </li>
          </ul>
        </nav>
      </div>
    </aside>

    <!-- Konten Utama -->
    <main class="app-main">
      <div class="app-content-header">
        <div class="container-fluid">
          <h1 class="mb-0 fs-3">Edit Pengumuman</h1>
          <p class="text-secondary mb-0">Perbarui judul atau isi pengumuman seleksi Paskibraka.</p>
        </div>
      </div>

      <div class="app-content">
        <div class="container-fluid">

          <?php if ($galat): ?>
            <div class="alert alert-danger">
              <strong>Terjadi kesalahan:</strong> <?= htmlspecialchars($galat) ?>
            </div>
          <?php endif; ?>

          <div class="row">
            <div class="col-lg-7">
              <form method="post" action="edit_pengumuman.php?id=<?= (int)$id ?>">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                <input type="hidden" name="aksi" value="simpan_edit">
                <input type="hidden" name="id" value="<?= (int)$id ?>">

                <div class="card shadow-sm mb-3">
                  <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Form Edit Pengumuman</h3>
                    <?php if (!empty($data['dibuat_pada'])): ?>
                      <small class="text-secondary">
                        Dibuat: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($data['dibuat_pada']))) ?>
                      </small>
                    <?php endif; ?>
                  </div>

                  <div class="card-body">
                    <div class="mb-3">
                      <label for="judul" class="form-label">Judul <span class="text-danger">*</span></label>
                      <input type="text" id="judul" name="judul" class="form-control" maxlength="150"
                             value="<?= htmlspecialchars($valJudul) ?>" required>
                    </div>
                    <div class="mb-0">
                      <label for="isi" class="form-label">Isi pengumuman</label>
                      <textarea id="isi" name="isi" class="form-control" rows="6" maxlength="2000"><?= htmlspecialchars($valIsi) ?></textarea>
                    </div>
                  </div>

                  <div class="card-footer d-flex justify-content-between align-items-center">
                    <a href="pengumuman.php" class="btn btn-outline-secondary">
                      <i class="bi bi-arrow-left me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                      <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                  </div>
                </div>
              </form>
            </div>
          </div>

        </div>
      </div>
    </main>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
  <script src="../assets/js/adminlte.js"></script>
</body>

</html>