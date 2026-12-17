<?php
error_reporting(0);
session_start();
date_default_timezone_set("Asia/Jakarta");

if (!isset($_SESSION['panitia']) || ($_SESSION['role'] ?? '') !== 'Panitia') {
  header("location: ../");
  exit;
}

require_once __DIR__ . '/../config.php';

$role_target = 'Siswa';
$filter      = $_GET['filter'] ?? 'semua';
if (!in_array($filter, ['semua', 'sudah', 'belum'], true)) {
  $filter = 'semua';
}

$galat        = '';
$semuaPeserta = [];
$uploadDir    = __DIR__ . '/../uploads/berkas/';
$uploadUrl    = '../uploads/berkas/';

try {
  $db = new Database();

  $semuaPeserta = $db->queryAll(
    "SELECT
        u.id AS id_user,
        u.user,
        u.role,
        p.id AS id_pendaftaran,
        p.nama_lengkap,
        p.kelas,
        p.tanggal_lahir,
        p.jenis_kelamin,
        p.tinggi_badan,
        p.berat_badan,
        p.no_hp,
        p.berkas,
        p.diperbarui_pada
     FROM users u
     LEFT JOIN pendaftaran p ON p.id_user = u.id
     WHERE u.role = ?
     ORDER BY (p.id IS NULL) ASC, u.user ASC",
    [$role_target]
  );
} catch (Throwable $e) {
  $galat = $e->getMessage();
}

// Hitung ringkasan & terapkan filter tampilan
$totalSiswa = count($semuaPeserta);
$sudahIsi   = 0;
$belumIsi   = 0;
$dataTampil = [];

foreach ($semuaPeserta as $row) {
  $terisi = !empty($row['id_pendaftaran']);
  if ($terisi) {
    $sudahIsi++;
  } else {
    $belumIsi++;
  }

  if (
    $filter === 'semua' ||
    ($filter === 'sudah' && $terisi) ||
    ($filter === 'belum' && !$terisi)
  ) {
    $dataTampil[] = $row;
  }
}
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8" />
  <title>DATA PESERTA - SELEKSI PASKIBRAKA</title>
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
    <!-- Header -->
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
                <p>Beranda</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="data.php" class="nav-link active">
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
          <h1 class="mb-0 fs-3">Data Peserta (<?= htmlspecialchars($role_target) ?>)</h1>
          <p class="text-secondary mb-0">Daftar biodata formulir pendaftaran beserta berkas yang diunggah oleh siswa.</p>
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

            <!-- Filter Tab -->
            <ul class="nav nav-pills mb-3 flex-wrap gap-1">
              <li class="nav-item">
                <a class="nav-link <?= $filter === 'semua' ? 'active' : '' ?>" href="data.php?filter=semua">
                  Semua <span class="badge text-bg-light ms-1"><?= $totalSiswa ?></span>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link <?= $filter === 'sudah' ? 'active' : '' ?>" href="data.php?filter=sudah">
                  Sudah Mengisi <span class="badge text-bg-success ms-1"><?= $sudahIsi ?></span>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link <?= $filter === 'belum' ? 'active' : '' ?>" href="data.php?filter=belum">
                  Belum Mengisi <span class="badge text-bg-secondary ms-1"><?= $belumIsi ?></span>
                </a>
              </li>
            </ul>

            <div class="card shadow-sm">
              <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h3 class="card-title mb-0">Daftar Formulir &amp; Berkas <?= htmlspecialchars($role_target) ?></h3>
                <div class="d-flex gap-1 flex-wrap">
                  <span class="badge text-bg-success">Sudah mengisi: <?= $sudahIsi ?></span>
                  <span class="badge text-bg-secondary">Belum mengisi: <?= $belumIsi ?></span>
                </div>
              </div>

              <div class="card-body table-responsive p-0">
                <table class="table table-striped table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th style="width: 50px;">No</th>
                      <th>Username</th>
                      <th>Nama Lengkap</th>
                      <th>Kelas</th>
                      <th>Tanggal Lahir</th>
                      <th>Jenis Kelamin</th>
                      <th>TB / BB</th>
                      <th>No. HP / WA</th>
                      <th>Status</th>
                      <th style="min-width: 170px;">Berkas</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!empty($dataTampil)): ?>
                      <?php $no = 1; ?>
                      <?php foreach ($dataTampil as $row): ?>
                        <?php
                          $sudah    = !empty($row['id_pendaftaran']);
                          $namaFile = !empty($row['berkas']) ? basename($row['berkas']) : '';
                          $fileAda  = $namaFile !== '' && is_file($uploadDir . $namaFile);
                          $fileUrl  = $fileAda ? $uploadUrl . rawurlencode($namaFile) : '';
                          $extFile  = $fileAda ? strtolower(pathinfo($namaFile, PATHINFO_EXTENSION)) : '';
                        ?>
                        <tr>
                          <td><?= $no++ ?></td>
                          <td class="fw-semibold"><?= htmlspecialchars((string)$row['user']) ?></td>
                          <td><?= $sudah ? htmlspecialchars((string)$row['nama_lengkap']) : '<span class="text-muted">-</span>' ?></td>
                          <td><?= $sudah ? htmlspecialchars((string)$row['kelas']) : '<span class="text-muted">-</span>' ?></td>
                          <td>
                            <?= ($sudah && !empty($row['tanggal_lahir']))
                              ? htmlspecialchars(date('d/m/Y', strtotime($row['tanggal_lahir'])))
                              : '<span class="text-muted">-</span>' ?>
                          </td>
                          <td><?= $sudah ? htmlspecialchars((string)$row['jenis_kelamin']) : '<span class="text-muted">-</span>' ?></td>
                          <td>
                            <?php if ($sudah && ($row['tinggi_badan'] || $row['berat_badan'])): ?>
                              <?= $row['tinggi_badan'] ? (int)$row['tinggi_badan'] . ' cm' : '-' ?> /
                              <?= $row['berat_badan'] ? (int)$row['berat_badan'] . ' kg' : '-' ?>
                            <?php else: ?>
                              <span class="text-muted">-</span>
                            <?php endif; ?>
                          </td>
                          <td>
                            <?= ($sudah && !empty($row['no_hp']))
                              ? htmlspecialchars((string)$row['no_hp'])
                              : '<span class="text-muted">-</span>' ?>
                          </td>
                          <td>
                            <?php if ($sudah): ?>
                              <span class="badge text-bg-success">Sudah Mengisi</span><br>
                              <small class="text-secondary">
                                <?= !empty($row['diperbarui_pada']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($row['diperbarui_pada']))) : '-' ?>
                              </small>
                            <?php else: ?>
                              <span class="badge text-bg-secondary">Belum Mengisi</span>
                            <?php endif; ?>
                          </td>
                          <td>
                            <?php if ($fileAda): ?>
                              <div class="btn-group btn-group-sm" role="group">
                                <button type="button"
                                  class="btn btn-outline-primary"
                                  data-bs-toggle="modal"
                                  data-bs-target="#modalBerkas"
                                  data-nama="<?= htmlspecialchars((string)($row['nama_lengkap'] ?: $row['user']), ENT_QUOTES, 'UTF-8') ?>"
                                  data-url="<?= htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                  data-ext="<?= htmlspecialchars($extFile, ENT_QUOTES, 'UTF-8') ?>">
                                  <i class="bi bi-eye me-1"></i>Lihat
                                </button>
                                <a href="<?= htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                   class="btn btn-outline-secondary"
                                   download>
                                  <i class="bi bi-download"></i>
                                </a>
                              </div>
                            <?php elseif ($sudah): ?>
                              <span class="badge text-bg-warning">File tidak ditemukan</span>
                            <?php else: ?>
                              <span class="text-muted">-</span>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <tr>
                        <td colspan="10" class="text-center py-4 text-muted">
                          Tidak ada data peserta untuk filter ini.
                        </td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

          <?php endif; ?>

          <div class="text-end my-3">
            <a href="index.php" class="btn btn-outline-danger">Kembali</a>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Modal Pratinjau Berkas -->
  <div class="modal fade" id="modalBerkas" tabindex="-1" aria-labelledby="modalBerkasLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalBerkasLabel">Pratinjau Berkas</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body text-center" id="kontenBerkas">
          <p class="text-secondary mb-0">Memuat berkas...</p>
        </div>
        <div class="modal-footer">
          <a href="#" id="btnTabBaru" target="_blank" rel="noopener" class="btn btn-outline-primary">
            <i class="bi bi-box-arrow-up-right me-1"></i> Buka di Tab Baru
          </a>
          <a href="#" id="btnUnduh" download class="btn btn-primary">
            <i class="bi bi-download me-1"></i> Unduh Berkas
          </a>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>

  <!-- Tema, sidebar, dan filter menu -->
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

  <!-- Pratinjau berkas -->
  <script>
    const modalBerkas = document.getElementById('modalBerkas');
    if (modalBerkas) {
      modalBerkas.addEventListener('show.bs.modal', (event) => {
        const tombol = event.relatedTarget;
        const nama   = tombol.getAttribute('data-nama') || 'Peserta';
        const url    = tombol.getAttribute('data-url') || '#';
        const ext    = (tombol.getAttribute('data-ext') || '').toLowerCase();

        document.getElementById('modalBerkasLabel').textContent = 'Berkas: ' + nama;
        document.getElementById('btnTabBaru').href = url;
        document.getElementById('btnUnduh').href   = url;

        const wadah = document.getElementById('kontenBerkas');
        wadah.innerHTML = '';

        if (ext === 'pdf') {
          const iframe = document.createElement('iframe');
          iframe.src = url;
          iframe.style.width = '100%';
          iframe.style.height = '70vh';
          iframe.style.border = '0';
          wadah.appendChild(iframe);
        } else if (['jpg', 'jpeg', 'png'].includes(ext)) {
          const img = document.createElement('img');
          img.src = url;
          img.alt = 'Berkas ' + nama;
          img.className = 'img-fluid rounded border';
          wadah.appendChild(img);
        } else {
          wadah.innerHTML = '<p class="text-secondary mb-0">Pratinjau tidak tersedia untuk format ini. Silakan klik <strong>Unduh Berkas</strong>.</p>';
        }
      });

      modalBerkas.addEventListener('hidden.bs.modal', () => {
        document.getElementById('kontenBerkas').innerHTML = '';
      });
    }
  </script>
</body>

</html>
