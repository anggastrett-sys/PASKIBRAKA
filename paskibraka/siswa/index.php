<?php
error_reporting(0);
session_start();
date_default_timezone_set("asia/jakarta");
if(!isset($_SESSION['siswa'])){
  header("location: ../");
  exit;
}
require_once 'route.php';
require_once '../config.php';
$db=new Database();
?>

<!doctype html>
<html lang="en">
<!--begin::Head-->

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>SELEKSI PASKIBRAKA</title>

  <!--begin::Theme Init (prevents flash of incorrect theme on load, #6043)-->
  <script>
    (() => {
      'use strict';
      const root = document.documentElement;

      if (root.getAttribute('data-lte-color-mode') === 'off') {
        return;
      }

      const STORAGE_KEY = 'lte-theme';
      let stored = null;
      try {
        stored = localStorage.getItem(STORAGE_KEY);
      } catch {
      }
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
      if (resolved !== authored) {
        root.setAttribute('data-lte-theme-resolved', '');
      }
    })();
  </script>
  <!--end::Theme Init-->

  <!--begin::Accessibility Meta Tags-->
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
  <meta name="color-scheme" content="light dark" />
  <meta name="theme-color" content="#007bff" media="(prefers-color-scheme: light)" />
  <meta name="theme-color" content="#1a1a1a" media="(prefers-color-scheme: dark)" />
  <!--end::Accessibility Meta Tags-->

  <!--begin::Primary Meta Tags-->
  <meta name="title" content="SELEKSI PASKIBRAKA" />
  <meta name="author" content="ColorlibHQ" />
  <meta name="description"
    content="AdminLTE is a free Bootstrap 5 admin dashboard template with almost 50 example pages, built with vanilla JS and designed with accessibility in mind." />
  <meta name="keywords"
    content="bootstrap 5, bootstrap, bootstrap 5 admin dashboard, bootstrap 5 dashboard, bootstrap 5 charts, bootstrap 5 calendar, bootstrap 5 datepicker, bootstrap 5 tables, bootstrap 5 datatable, vanilla js datatable, colorlibhq, colorlibhq dashboard, colorlibhq admin dashboard, accessible admin panel" />
  <!--end::Primary Meta Tags-->

  <!--begin::Accessibility Features-->
  <!-- Skip links will be dynamically added by accessibility.js -->
  <meta name="supported-color-schemes" content="light dark" />
  <link rel="preload" href="../assets/css/adminlte.css" as="style" />
  <!--end::Accessibility Features-->

  <!--begin::Fonts-->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css"
    integrity="sha256-5UwXtC6TaPHCAbVQ59waEAqOssHyhn/twyuLRRWszzo=" crossorigin="anonymous" media="print"
    onload="this.media = 'all'" />
  <!--end::Fonts-->

  <!--begin::Third Party Plugin(OverlayScrollbars)-->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css"
    crossorigin="anonymous" />
  <!--end::Third Party Plugin(OverlayScrollbars)-->

  <!--begin::Third Party Plugin(Bootstrap Icons)-->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
    crossorigin="anonymous" />
  <!--end::Third Party Plugin(Bootstrap Icons)-->

  <!--begin::Required Plugin(AdminLTE)-->
  <link rel="stylesheet" href="../assets/css/adminlte.css" />
  <!--end::Required Plugin(AdminLTE)-->

  <!-- jsvectormap -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jsvectormap@1.7.0/dist/jsvectormap.min.css"
    integrity="sha256-Zshqz6X+Rs2Rf5sPtiSba+rwLBL1ZTyLBppbYOstR9M=" crossorigin="anonymous" />
</head>
<!--end::Head-->
<!--begin::Body-->

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary halaman-panitia">
  <!--begin::App Wrapper-->
  <div class="app-wrapper">
    <!--begin::Header-->
    <nav class="app-header navbar navbar-expand bg-body">
      <!--begin::Container-->
      <div class="container-fluid">
        <!--begin::Start Navbar Links-->
        <ul class="navbar-nav">
          <li class="nav-item">
            <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle sidebar">
              <i class="bi bi-list"></i>
            </a>
          </li>
        </ul>
        <!--end::Start Navbar Links-->

        <!--begin::End Navbar Links-->
        <ul class="navbar-nav ms-auto">
          <!--begin::Search (small screens: the field above is hidden, so link to the search page)-->
          <li class="nav-item dropdown">
            <a class="nav-link" href="#" id="bd-theme" aria-label="Toggle color scheme" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-sun-fill" data-lte-theme-icon="light"></i>
              <i class="bi bi-moon-fill d-none" data-lte-theme-icon="dark"></i>
              <i class="bi bi-circle-half d-none" data-lte-theme-icon="auto"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="bd-theme"
              style="--bs-dropdown-min-width: 8rem">
              <li>
                <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="light"
                  aria-pressed="false">
                  <i class="bi bi-sun-fill me-2"></i>
                  Light
                  <i class="bi bi-check-lg ms-auto d-none"></i>
                </button>
              </li>
              <li>
                <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="dark"
                  aria-pressed="false">
                  <i class="bi bi-moon-fill me-2"></i>
                  Dark
                  <i class="bi bi-check-lg ms-auto d-none"></i>
                </button>
              </li>
              <li>
                <button type="button" class="dropdown-item d-flex align-items-center active" data-bs-theme-value="auto"
                  aria-pressed="true">
                  <i class="bi bi-circle-half me-2"></i>
                  Auto
                  <i class="bi bi-check-lg ms-auto d-none"></i>
                </button>
              </li>
            </ul>
          </li>
            </ul>
          </li>
          <!--end::User Menu Dropdown-->
        </ul>
        <!--end::End Navbar Links-->
      </div>
      <!--end::Container-->
    </nav>
    <aside class="app-sidebar bg-body-secondary shadow">
      <!--begin::Sidebar Brand-->
      <div class="sidebar-brand">
        <!--begin::Brand Link-->
        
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
      <!--end::Sidebar Search-->
      <!--begin::Sidebar Wrapper-->
      
      <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="Main navigation">
          <!--begin::Sidebar Menu-->

          <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false" id="navigation">
          <li class="nav-item">
          <a href="index.php" class="nav-link active">
                <i class="nav-icon bi bi-house-door"></i>
                <p>
                  Menu awal
                </p>
              </a>  
            </li>  
            <li class="nav-item">
            <a href="./?page=formulir" class="nav-link">
                <i class="nav-icon bi bi-file-earmark-text"></i>
                <p>
                  Formulir pendaftaran
                </p>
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
      <!--end::Sidebar Wrapper-->
    </aside>
    <!--end::Sidebar-->
    <!--begin::App Main-->
    <main class="app-main">
      <!--begin::App Content Header-->
      <div class="app-content-header">
        <!--begin::Container-->
        <div class="container-fluid">
          <!--begin::Row-->
          <div class="row">
            <div class="col-sm-6">
              <h1 class="mb-0 fs-3">SELAMAT DATANG SISWA</h1>
              <p> Seleksi Paskibraka SMA N 3 Pemalang</p>
            </div>
          </div>
        </div>
      </div>

      <!--begin::Informasi Seleksi Paskibraka-->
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
      
      <!--end::Informasi Seleksi Paskibraka-->
    </main>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"
    crossorigin="anonymous"></script>
  <!--end::Third Party Plugin(OverlayScrollbars)--><!--begin::Required Plugin(popperjs for Bootstrap 5)-->
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
    crossorigin="anonymous"></script>
  <!--end::Required Plugin(popperjs for Bootstrap 5)--><!--begin::Required Plugin(Bootstrap 5)-->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
  <!--end::Required Plugin(Bootstrap 5)--><!--begin::Required Plugin(AdminLTE)-->
  <script src="../assets/js/adminlte.js"></script>
  <script>
    const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
    const Default = {
      scrollbarTheme: 'os-theme-light',
      scrollbarAutoHide: 'leave',
      scrollbarClickScroll: true,
    };
    document.addEventListener('DOMContentLoaded', function () {
      const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);

      // Disable OverlayScrollbars on mobile devices to prevent touch interference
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
  
  <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.7/Sortable.min.js" crossorigin="anonymous"></script>
  <script>
    new Sortable(document.querySelector('.connectedSortable'), {
      group: 'shared',
      handle: '.card-header',
    });

    const cardHeaders = document.querySelectorAll('.connectedSortable .card-header');
    cardHeaders.forEach((cardHeader) => {
      cardHeader.style.cursor = 'move';
    });
  </script>
  <!-- Chart.js + AdminLTE chart theme -->
  <!--begin::Third Party Plugin(Chart.js)-->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"
    integrity="sha256-SERKgtTty1vsDxll+qzd4Y2cF9swY9BCq62i9wXJ9Uo=" crossorigin="anonymous"></script>
  <!--end::Third Party Plugin(Chart.js)-->
  <!--begin::Chart.js theme preset-->
  <script>
    (() => {
      'use strict';
      const { Chart } = globalThis;
      if (!Chart) {
        return;
      }

      const root = document.documentElement;
      const cssVar = (name, fallback = '') =>
        getComputedStyle(root).getPropertyValue(name).trim() || fallback;

      // "#0d6efd" (or "#06f") + 0.3 -> "rgba(13, 110, 253, 0.3)"; anything else is returned as is.
      const alpha = (color, opacity) => {
        let hex = String(color).trim().replace(/^#/, '');
        if (!/^[\da-f]{3}([\da-f]{3})?$/i.test(hex)) {
          return color;
        }

        if (hex.length === 3) {
          hex = [...hex].map((c) => c + c).join('');
        }

        const [r, g, b] = [0, 2, 4].map((i) => Number.parseInt(hex.slice(i, i + 2), 16));
        return `rgba(${r}, ${g}, ${b}, ${opacity})`;
      };

      // Scriptable backgroundColor for area charts: the line colour fading to transparent.
      const areaFill =
        (color, from = 0.35, to = 0) =>
          (context) => {
            const { ctx, chartArea } = context.chart;
            if (!chartArea) {
              return alpha(color, from);
            }

            const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
            gradient.addColorStop(0, alpha(color, from));
            gradient.addColorStop(1, alpha(color, to));
            return gradient;
          };

      let applied = [];

      const apply = () => {
        const text = cssVar('--bs-secondary-color', '#6c757d');
        const body = cssVar('--bs-body-color', '#212529');
        const surface = cssVar('--bs-body-bg', '#fff');
        const grid = `rgba(${cssVar('--bs-emphasis-color-rgb', '0, 0, 0')}, 0.08)`;
        const rtl = root.getAttribute('dir') === 'rtl';
        const d = Chart.defaults;
        applied = [text, grid];

        d.font.family = cssVar('--bs-body-font-family', d.font.family);
        d.font.size = 12;
        d.color = text;
        d.borderColor = grid;
        d.maintainAspectRatio = false;

        d.scale.grid.color = grid;
        d.scale.border.color = grid;
        d.scale.ticks.padding = 8;
        // Value axes float, category axes keep only their baseline.
        d.set('scales.linear', { border: { display: false } });
        d.set('scales.category', { grid: { display: false } });

        d.elements.line.borderWidth = 2;
        d.elements.point.radius = 0;
        d.elements.point.hoverRadius = 5;
        d.elements.point.hitRadius = 8;
        d.elements.point.hoverBorderWidth = 2;
        d.elements.point.borderColor = surface;
        d.elements.bar.borderRadius = 4;
        d.elements.arc.borderColor = surface;
        d.elements.arc.borderWidth = 2;

        const { legend, tooltip } = d.plugins;
        legend.position = 'bottom';
        legend.rtl = rtl;
        Object.assign(legend.labels, {
          color: body,
          usePointStyle: true,
          pointStyle: 'circle',
          boxWidth: 8,
          boxHeight: 8,
          padding: 16,
        });

        Object.assign(tooltip, {
          rtl,
          backgroundColor: surface,
          borderColor: cssVar('--bs-border-color', '#dee2e6'),
          borderWidth: 1,
          titleColor: cssVar('--bs-emphasis-color', '#000'),
          bodyColor: body,
          titleFont: { weight: '600' },
          padding: 10,
          cornerRadius: 6,
          caretSize: 5,
          boxPadding: 4,
          usePointStyle: true,
        });

        // Line and bar charts share one tooltip per x value, like a dashboard should.
        for (const type of ['line', 'bar']) {
          Chart.overrides[type].interaction = { mode: 'index', intersect: false };
        }
      };

      const forgetThemeColors = (options, stale) => {
        for (const [key, value] of Object.entries(options)) {
          if (value && typeof value === 'object' && !Array.isArray(value)) {
            forgetThemeColors(value, stale);
          } else if (/color$/i.test(key) && stale.includes(value)) {
            delete options[key];
          }
        }
      };

      const refresh = () => {
        const stale = applied;
        apply();
        for (const chart of Object.values(Chart.instances)) {
          forgetThemeColors(chart.config.options.scales || {}, stale);
          chart.update('none');
        }
      };

      apply();
      new MutationObserver(refresh).observe(root, {
        attributes: true,
        attributeFilter: ['data-bs-theme', 'dir'],
      });
      document.fonts?.addEventListener('loadingdone', refresh);

      globalThis.lteChartTheme = { cssVar, alpha, areaFill, refresh };
    })();
  </script>
  <!--end::Chart.js theme preset-->

  <!-- Chart.js -->
  <script>
    const { areaFill } = globalThis.lteChartTheme;

    new Chart(document.querySelector('#revenue-chart'), {
      type: 'line',
      data: {
        labels: ["Jan '23", "Feb '23", "Mar '23", "Apr '23", "May '23", "Jun '23", "Jul '23"],
        datasets: [
          {
            label: 'Digital Goods',
            data: [28, 48, 40, 19, 86, 27, 90],
            borderColor: '#0d6efd',
            backgroundColor: areaFill('#0d6efd'),
            pointBackgroundColor: '#0d6efd',
            fill: true,
            tension: 0.4,
          },
          {
            label: 'Electronics',
            data: [65, 59, 80, 81, 56, 55, 40],
            borderColor: '#20c997',
            backgroundColor: areaFill('#20c997'),
            pointBackgroundColor: '#20c997',
            fill: true,
            tension: 0.4,
          },
        ],
      },
      options: {
        plugins: {
          legend: {
            display: false,
          },
          tooltip: {
            callbacks: {
              title: ([item]) =>
                `${new Date(2023, item.dataIndex).toLocaleString('en', { month: 'long' })} 2023`,
            },
          },
        },
        scales: {
          y: {
            beginAtZero: true,
          },
        },
      },
    });
  </script>
  <!-- jsvectormap -->
  <script src="https://cdn.jsdelivr.net/npm/jsvectormap@1.7.0/dist/jsvectormap.min.js"
    integrity="sha256-yjoBT8ZtgknE2gcA8yvWExzw8LsIAfj6/r/XAw889Qw=" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/jsvectormap@1.7.0/dist/maps/world.js"
    integrity="sha256-3jwsIc9jvdlaTPxHelZqSxiVedrrJhV+jssQEAAiTt0=" crossorigin="anonymous"></script>
  <!-- jsvectormap -->
  <script>
    // World map by jsVectorMap
    new jsVectorMap({
      selector: '#world-map',
      map: 'world',
    });

    // Sparkline charts
    const sparkline = (selector, data) =>
      new Chart(document.querySelector(selector), {
        type: 'line',
        data: {
          labels: data.map((value, index) => index + 1),
          datasets: [
            {
              data,
              borderColor: '#DCE6EC',
              backgroundColor: 'rgba(220, 230, 236, 0.3)',
              pointBackgroundColor: '#DCE6EC',
              fill: true,
            },
          ],
        },
        options: {
          layout: { padding: { top: 2 } },
          plugins: {
            legend: { display: false },
            tooltip: {
              displayColors: false,
              callbacks: { title: () => '' },
            },
          },
          scales: {
            x: { display: false },
            y: { display: false, min: 0 },
          },
        },
      });

    sparkline('#sparkline-1', [1000, 1200, 920, 927, 931, 1027, 819, 930, 1021]);
    sparkline('#sparkline-2', [515, 519, 520, 522, 652, 810, 370, 627, 319, 630, 921]);
    sparkline('#sparkline-3', [15, 19, 20, 22, 33, 27, 31, 27, 19, 30, 21]);
  </script>
</body>
</html>