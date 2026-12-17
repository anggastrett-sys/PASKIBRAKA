<?php
error_reporting(0);
session_start();
date_default_timezone_set("Asia/Jakarta");

if (!isset($_SESSION['siswa']) || ($_SESSION['role'] ?? '') !== 'Siswa') {
  header("location: ../");
  exit;
}

require_once 'route.php';
require_once __DIR__ . '/../config.php';
$db = new Database();
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8" />
  <title>SELEKSI PASKIBRAKA</title>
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
              <a href="index.php" class="nav-link active">
                <i class="nav-icon bi bi-house-door"></i>
                <p>Menu awal</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="./?page=formulir" class="nav-link">
                <i class="nav-icon bi bi-file-earmark-text"></i>
                <p>Formulir pendaftaran</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="./?page=hasil" class="nav-link">
                <i class="nav-icon bi bi-clipboard-check"></i>
                <p>Hasil Seleksi</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="./?page=pengumuman" class="nav-link">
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
          <div class="row">
            <div class="col-sm-6">
              <h1 class="mb-0 fs-3">SELAMAT DATANG SISWA</h1>
              <p class="text-secondary mb-0">Seleksi Paskibraka SMA N 3 Pemalang</p>
            </div>
          </div>
        </div>
      </div>

      <div class="app-content">
        <div class="container-fluid">

          <div class="row">
            <div class="col-lg-5">
              <div class="card mb-4">
                <div class="card-header">
                  <h3 class="card-title">Tentang Seleksi</h3>
                </div>
                <div class="card-body">
                  <p>
                    Seleksi ini menjaring calon Paskibraka dari siswa SMA N 3 Pemalang. Peserta dinilai secara
                    langsung oleh panitia pada setiap tahap, kemudian nilainya dimasukkan ke sistem agar hasilnya
                    bisa dilihat peserta beserta status <strong>lulus</strong> atau <strong>tidak lulus</strong>.
                  </p>
                  <p class="mb-0">
                    Peserta yang dinyatakan lulus akan melanjutkan seleksi ke <strong>tingkat kabupaten</strong>.
                  </p>
                </div>
              </div>
            </div>

            <div class="col-lg-7">
              <div class="card mb-4">
                <div class="card-header">
                  <h3 class="card-title">Tahapan Seleksi</h3>
                </div>
                <div class="card-body p-0">
                  <ol class="list-group list-group-flush list-group-numbered">
                    <li class="list-group-item">
                      <strong>Seleksi Tinggi badan, Berat badan, Postur badan</strong><br>
                      <span class="text-secondary">Peserta diukur tinggi badan, berat badan, bentuk tubuh sesuai dengan kriteria</span>
                    </li>
                    <li class="list-group-item">
                      <strong>Tes fisik</strong><br>
                      <span class="text-secondary">Lari, push up, sit up dll</span>
                    </li>
                    <li class="list-group-item">
                      <strong>Seleksi WASBANG</strong><br>
                      <span class="text-secondary">Peserta mengerjakan soal WASBANG</span>
                    </li>
                    <li class="list-group-item">
                      <strong>Tes baris-berbaris (PBB)</strong><br>
                      <span class="text-secondary">Ketepatan gerakan, kerapian, dan kekompakan.</span>
                    </li>
                    <li class="list-group-item">
                      <strong>Seleksi wawancara</strong><br>
                      <span class="text-secondary">Pengetahuan, sikap, motivasi, dan kedisiplinan peserta.</span>
                    </li>
                  </ol>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-lg-6">
              <div class="card mb-4">
                <div class="card-header">
                  <h3 class="card-title">Syarat Umum Peserta</h3>
                </div>
                <div class="card-body">
                  <ul class="mb-0 ps-3">
                    <li>Siswa aktif SMA N 3 Pemalang.</li>
                    <li>Sehat jasmani dan rohani.</li>
                    <li>Berkelakuan baik dan disiplin.</li>
                    <li>Memenuhi ketentuan postur yang ditetapkan panitia.</li>
                    <li>Mendapat izin orang tua/wali.</li>
                    <li>Bersedia mengikuti seluruh rangkaian seleksi dan latihan.</li>
                  </ul>
                </div>
              </div>
            </div>

            <div class="col-lg-6">
              <div class="card mb-4">
                <div class="card-header">
                  <h3 class="card-title">Ketentuan Penilaian dan Kelulusan</h3>
                </div>
                <div class="card-body">
                  <ul class="mb-3 ps-3">
                    <li>Tahap administrasi dan kesehatan bersifat gugur: peserta yang tidak memenuhi tidak lanjut ke tahap berikutnya.</li>
                    <li>Nilai akhir dihitung dari nilai tiap aspek dikalikan bobotnya.</li>
                    <li>Peserta dinyatakan lulus jika nilai akhir mencapai batas minimal yang ditetapkan panitia.</li>
                    <li>Panitia memasukkan nilai langsung saat seleksi berlangsung.</li>
                  </ul>
                  <span class="badge text-bg-success me-1">Lulus: lanjut ke tingkat kabupaten</span>
                  <span class="badge text-bg-secondary">Tidak lulus</span>
                </div>
              </div>
            </div>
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
  <script>
    const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
    const Default = {
      scrollbarTheme: 'os-theme-light',
      scrollbarAutoHide: 'leave',
      scrollbarClickScroll: true,
    };
    document.addEventListener('DOMContentLoaded', function () {
      const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);
      const isMobile = window.innerWidth <= 992;

      if (
        sidebarWrapper &&
        globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined &&
        !isMobile
      ) {
        OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
          scrollbars: {
            theme: Default.scrollbarTheme,
            autoHide: Default.scrollbarAutoHide,
            clickScroll: Default.scrollbarClickScroll,
          },
        });
      }
    });
  </script>
</body>

</html>
