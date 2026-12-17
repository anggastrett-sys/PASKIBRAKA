<?php
error_reporting(0);
session_start();
date_default_timezone_set("Asia/Jakarta");

if (!isset($_SESSION['siswa']) || ($_SESSION['role'] ?? '') !== 'Siswa') {
  header("location: ../");
  exit;
}

require_once __DIR__ . '/../config.php';

$nama  = $_SESSION['username'] ?? '';
$galat = '';
$hasil = null;

try {
  $db = new Database();

  $hasil = $db->fetchOne(
    "SELECT n.nilai1, n.nilai2, n.nilai3, n.nilai4, n.nilai5, n.status, n.catatan
     FROM users u
     LEFT JOIN nilai n ON n.id_user = u.id
     WHERE u.user = ? AND u.role = 'Siswa'
     LIMIT 1",
    [$nama]
  ) ?: null;
} catch (Throwable $e) {
  $galat = $e->getMessage();
}

$status    = $hasil['status'] ?? 'Belum diputuskan';
$diumumkan = ($status === 'Lulus' || $status === 'Tidak Lulus');

$v = [];
if ($hasil) {
  for ($i = 1; $i <= 5; $i++) {
    if ($hasil["nilai$i"] !== null) {
      $v[] = (float)$hasil["nilai$i"];
    }
  }
}
$jumlah = count($v);
$rata   = $v ? round(array_sum($v) / $jumlah, 2) : null;
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8" />
  <title>HASIL SELEKSI - SELEKSI PASKIBRAKA</title>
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
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/css/adminlte.min.css" crossorigin="anonymous" />
  <link rel="stylesheet" href="../assets/css/style.css" />
</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary halaman-siswa">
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
                  <i class="bi bi-check-lg ms-auto d-none"></i>
                </button>
              </li>
              <li>
                <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="dark" aria-pressed="false">
                  <i class="bi bi-moon-fill me-2"></i> Dark
                  <i class="bi bi-check-lg ms-auto d-none"></i>
                </button>
              </li>
              <li>
                <button type="button" class="dropdown-item d-flex align-items-center active" data-bs-theme-value="auto" aria-pressed="true">
                  <i class="bi bi-circle-half me-2"></i> Auto
                  <i class="bi bi-check-lg ms-auto d-none"></i>
                </button>
              </li>
            </ul>
          </li>
        </ul>
      </div>
    </nav>

    <!-- Sidebar -->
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
                <p>Menu awal</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="formulir.php" class="nav-link">
                <i class="nav-icon bi bi-file-earmark-text"></i>
                <p>Formulir pendaftaran</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="hasil.php" class="nav-link active">
                <i class="nav-icon bi bi-clipboard-check"></i>
                <p>Hasil Seleksi</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="pengumuman.php" class="nav-link">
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
          <h1 class="mb-0 fs-3">Hasil Seleksi</h1>
          <p class="text-secondary mb-0">Halo, <?= htmlspecialchars($nama) ?>. Berikut perkembangan seleksi Paskibraka kamu.</p>
        </div>
      </div>

      <div class="app-content">
        <div class="container-fluid">

          <?php if ($galat): ?>
            <div class="alert alert-danger">
              <strong>Gagal memuat data.</strong> <?= htmlspecialchars($galat) ?><br>
              Jika pesannya soal koneksi, periksa pengaturan database di <code>config.php</code>.
            </div>
          <?php else: ?>

            <!-- Status -->
            <?php if ($diumumkan): ?>
              <div class="card shadow-sm mb-3 border-top border-3 border-<?= $status === 'Lulus' ? 'success' : 'danger' ?>">
                <div class="card-body text-center py-4">
                  <p class="mb-1 text-secondary">Status kamu</p>
                  <?php if ($status === 'Lulus'): ?>
                    <span class="badge text-bg-success fs-4 px-4 py-2">LULUS</span>
                    <p class="mt-3 mb-0">Selamat! Kamu melanjutkan seleksi ke <strong>tingkat kabupaten</strong>.</p>
                  <?php else: ?>
                    <span class="badge text-bg-danger fs-4 px-4 py-2">TIDAK LULUS</span>
                    <p class="mt-3 mb-0">Terima kasih sudah berpartisipasi. Tetap semangat!</p>
                  <?php endif; ?>
                  <?php if (!empty($hasil['catatan'])): ?>
                    <p class="mt-3 mb-0 text-secondary"><strong>Catatan panitia:</strong> <?= htmlspecialchars($hasil['catatan']) ?></p>
                  <?php endif; ?>
                </div>
              </div>
            <?php else: ?>
              <div class="card shadow-sm mb-3">
                <div class="card-body text-center py-4">
                  <i class="bi bi-hourglass-split fs-2 text-secondary"></i>
                  <h2 class="fs-5 mt-2 mb-1">Menunggu keputusan panitia</h2>
                  <p class="text-secondary mb-0">Status lulus atau tidak lulus akan muncul di sini setelah semua tes selesai dinilai.</p>
                </div>
              </div>
            <?php endif; ?>

            <!-- Nilai per tes -->
            <div class="card shadow-sm mb-3">
              <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h3 class="card-title mb-0">Nilai Tes Kamu</h3>
                <span class="badge text-bg-<?= $jumlah === 5 ? 'success' : 'secondary' ?>"><?= $jumlah ?> dari 5 tes sudah dinilai</span>
              </div>
              <div class="card-body table-responsive p-0">
                <table class="table table-striped align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Tes 1</th>
                      <th>Tes 2</th>
                      <th>Tes 3</th>
                      <th>Tes 4</th>
                      <th>Tes 5</th>
                      <th>Rata-rata</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <?php for ($i = 1; $i <= 5; $i++): ?>
                        <td><?= ($hasil === null || $hasil["nilai$i"] === null) ? '-' : number_format((float)$hasil["nilai$i"], 2, ',', '.') ?></td>
                      <?php endfor; ?>
                      <td class="fw-bold"><?= $rata === null ? '-' : number_format($rata, 2, ',', '.') ?></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

          <?php endif; ?>

          <div class="text-end mb-4">
            <a href="index.php" class="btn btn-outline-danger">Kembali</a>
          </div>

        </div>
      </div>
    </main>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
  <script>
    (() => {
      'use strict';
      const root = document.documentElement;
      const body = document.body;
      const KEY = 'lte-theme';
      const mq = globalThis.matchMedia('(prefers-color-scheme: dark)');

      /* ---------- Tema: Light / Dark / Auto ---------- */
      const getStored = () => { try { return localStorage.getItem(KEY); } catch { return null; } };
      const setStored = (v) => { try { localStorage.setItem(KEY, v); } catch {} };

      function applyTheme(mode) {
        const theme = mode === 'auto' ? (mq.matches ? 'dark' : 'light') : mode;
        root.setAttribute('data-bs-theme', theme);
        root.style.colorScheme = theme;

        document.querySelectorAll('[data-lte-theme-icon]').forEach((el) => {
          el.classList.toggle('d-none', el.getAttribute('data-lte-theme-icon') !== mode);
        });

        document.querySelectorAll('[data-bs-theme-value]').forEach((btn) => {
          const aktif = btn.getAttribute('data-bs-theme-value') === mode;
          btn.classList.toggle('active', aktif);
          btn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
          const cek = btn.querySelector('.bi-check-lg');
          if (cek) cek.classList.toggle('d-none', !aktif);
        });
      }

      const stored = getStored();
      let mode = (stored === 'light' || stored === 'dark' || stored === 'auto') ? stored : 'auto';
      applyTheme(mode);

      document.querySelectorAll('[data-bs-theme-value]').forEach((btn) => {
        btn.addEventListener('click', () => {
          mode = btn.getAttribute('data-bs-theme-value');
          setStored(mode);
          applyTheme(mode);
        });
      });

      mq.addEventListener('change', () => { if (mode === 'auto') applyTheme('auto'); });

      /* ---------- Sidebar: buka / tutup ---------- */
      const BREAKPOINT = 992;
      let overlay = document.querySelector('.sidebar-overlay');
      if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.querySelector('.app-wrapper').appendChild(overlay);
      }

      document.querySelectorAll('[data-lte-toggle="sidebar"]').forEach((el) => {
        el.addEventListener('click', (e) => {
          e.preventDefault();
          if (window.innerWidth >= BREAKPOINT) {
            body.classList.toggle('sidebar-collapse');
          } else {
            body.classList.toggle('sidebar-open');
          }
        });
      });

      overlay.addEventListener('click', () => body.classList.remove('sidebar-open'));
      window.addEventListener('resize', () => {
        if (window.innerWidth >= BREAKPOINT) body.classList.remove('sidebar-open');
      });

      /* ---------- Sidebar: filter menu ---------- */
      const cari = document.querySelector('[data-lte-toggle="sidebar-search"]');
      const kosong = document.querySelector('[data-lte-search-empty]');
      if (cari) {
        cari.addEventListener('input', () => {
          const q = cari.value.trim().toLowerCase();
          let ada = 0;
          document.querySelectorAll('#navigation > .nav-item').forEach((li) => {
            const cocok = li.textContent.toLowerCase().includes(q);
            li.hidden = !cocok;
            if (cocok) ada++;
          });
          if (kosong) kosong.hidden = ada !== 0;
        });
      }
    })();
  </script>
</body>

</html>
