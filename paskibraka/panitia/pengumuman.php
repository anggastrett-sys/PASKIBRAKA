<?php
error_reporting(0);
session_start();
date_default_timezone_set("Asia/Jakarta");

if (!isset($_SESSION['panitia']) || ($_SESSION['role'] ?? '') !== 'Panitia') {
  header("location: ../");
  exit;
}

require_once __DIR__ . '/../config.php';

if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$galat = '';
$info  = [];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function kembali($jenis, $pesan) {
  $_SESSION['flash'] = [$jenis, $pesan];
  header('location: pengumuman.php');
  exit;
}

try {
  $db = new Database();

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
      throw new Exception('Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah_pengumuman') {
      $judul = mb_substr(trim($_POST['judul'] ?? ''), 0, 150);
      $isi   = mb_substr(trim($_POST['isi'] ?? ''), 0, 2000);
      if ($judul === '') {
        kembali('warning', 'Judul pengumuman wajib diisi.');
      }
      if ($db->insert('pengumuman', ['judul' => $judul, 'isi' => $isi]) === 1) {
        kembali('success', 'Pengumuman berhasil ditambahkan.');
      }
      kembali('danger', 'Gagal menambahkan pengumuman.');
    }

    if ($aksi === 'hapus_pengumuman') {
      $idp = (int)($_POST['id'] ?? 0);
      if ($idp <= 0) {
        kembali('warning', 'ID pengumuman tidak valid.');
      }
      $db->del('pengumuman', ['id' => $idp]);
      kembali('success', 'Pengumuman berhasil dihapus.');
    }
  }

  $info = $db->queryAll("SELECT id, judul, isi, dibuat_pada FROM pengumuman ORDER BY id DESC");
} catch (Throwable $e) {
  $galat = $e->getMessage();
}
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8" />
  <title>KELOLA PENGUMUMAN - SELEKSI PASKIBRAKA</title>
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
          <h1 class="mb-0 fs-3">Kelola Pengumuman</h1>
          <p class="text-secondary mb-0">Buat, ubah, atau hapus informasi pengumuman yang akan tampil di halaman siswa.</p>
        </div>
      </div>

      <div class="app-content">
        <div class="container-fluid">

          <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash[0]) ?> alert-dismissible fade show" role="alert">
              <?= htmlspecialchars($flash[1]) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
          <?php endif; ?>

          <?php if ($galat): ?>
            <div class="alert alert-danger">
              <strong>Gagal memuat data.</strong> <?= htmlspecialchars($galat) ?><br>
              Jika pesannya soal koneksi, periksa pengaturan database di <code>config.php</code>.
            </div>
          <?php else: ?>

            <div class="row">
              <!-- Form Tambah Pengumuman -->
              <div class="col-lg-5">
                <form method="post" action="pengumuman.php">
                  <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                  <input type="hidden" name="aksi" value="tambah_pengumuman">
                  <div class="card shadow-sm mb-3">
                    <div class="card-header">
                      <h3 class="card-title mb-0">Tambah Pengumuman</h3>
                    </div>
                    <div class="card-body">
                      <div class="mb-3">
                        <label for="judul" class="form-label">Judul <span class="text-danger">*</span></label>
                        <input type="text" id="judul" name="judul" class="form-control" maxlength="150" placeholder="Contoh: Jadwal Latihan Gabungan" required>
                      </div>
                      <div class="mb-0">
                        <label for="isi" class="form-label">Isi pengumuman</label>
                        <textarea id="isi" name="isi" class="form-control" rows="4" maxlength="2000" placeholder="Tuliskan detail informasi untuk peserta..."></textarea>
                      </div>
                    </div>
                    <div class="card-footer text-end">
                      <button type="submit" class="btn btn-primary">
                        <i class="bi bi-megaphone me-1"></i> Tambah
                      </button>
                    </div>
                  </div>
                </form>
              </div>

              <!-- Daftar Pengumuman -->
              <div class="col-lg-7">
                <div class="card shadow-sm mb-3">
                  <div class="card-header">
                    <h3 class="card-title mb-0">Daftar Pengumuman (<?= count($info) ?>)</h3>
                  </div>
                  <ul class="list-group list-group-flush">
                    <?php if (empty($info)): ?>
                      <li class="list-group-item text-secondary">Belum ada pengumuman.</li>
                    <?php endif; ?>
                    <?php foreach ($info as $p): ?>
                      <li class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                          <div>
                            <strong><?= htmlspecialchars((string)$p['judul']) ?></strong><br>
                            <small class="text-secondary">
                              <i class="bi bi-clock me-1"></i><?= !empty($p['dibuat_pada']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($p['dibuat_pada']))) : '-' ?>
                            </small>
                            <?php if (!empty($p['isi'])): ?>
                              <div class="mt-2"><?= nl2br(htmlspecialchars((string)$p['isi'])) ?></div>
                            <?php endif; ?>
                          </div>

                          <div class="d-flex gap-1 flex-shrink-0">
                            <a href="edit_pengumuman.php?id=<?= (int)$p['id'] ?>"
                               class="btn btn-sm btn-outline-warning"
                               title="Edit pengumuman"
                               aria-label="Edit pengumuman">
                              <i class="bi bi-pencil-square"></i> Edit
                            </a>

                            <form method="post" action="pengumuman.php" onsubmit="return confirm('Yakin ingin menghapus pengumuman ini?');">
                              <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                              <input type="hidden" name="aksi" value="hapus_pengumuman">
                              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                              <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus pengumuman" aria-label="Hapus pengumuman">
                                <i class="bi bi-trash"></i> Hapus
                              </button>
                            </form>
                          </div>
                        </div>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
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
