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

// Tab khusus penilaian saja
$tab_valid = ['tes1', 'tes2', 'tes3', 'tes4', 'tes5', 'keputusan'];
$tab = $_GET['tab'] ?? 'tes1';
if (!in_array($tab, $tab_valid, true)) {
  $tab = 'tes1';
}

$galat = '';
$rows  = [];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Rata-rata dari nilai tes yang sudah diisi
function rata_rata($r) {
  $v = [];
  for ($i = 1; $i <= 5; $i++) {
    if ($r["nilai$i"] !== null && $r["nilai$i"] !== '') {
      $v[] = (float)$r["nilai$i"];
    }
  }
  return $v ? round(array_sum($v) / count($v), 2) : null;
}

// Simpan pesan lalu kembali ke tab tertentu di nilai.php
function kembali($tab, $jenis, $pesan) {
  $_SESSION['flash'] = [$jenis, $pesan];
  header('location: nilai.php?tab=' . urlencode($tab));
  exit;
}

try {
  $db = new Database();

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
      throw new Exception('Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
    $aksi = $_POST['aksi'] ?? '';

    // ---- Simpan nilai SATU tes untuk siswa yang nilainya BELUM terisi ----
    if ($aksi === 'simpan_tes') {
      $k = (int)($_POST['tes'] ?? 0);
      if ($k < 1 || $k > 5) {
        throw new Exception('Nomor tes tidak valid.');
      }
      $kolom  = "nilai$k";
      $daftar = $db->queryAll(
        "SELECT u.id, u.user, n.id_user AS sudah_ada, n.$kolom AS nilai_lama
         FROM users u
         LEFT JOIN nilai n ON n.id_user = u.id
         WHERE u.role = 'Siswa'"
      );

      $tersimpan = 0;
      $ditolak   = [];
      foreach ($daftar as $s) {
        $id = (int)$s['id'];

        if ($s['nilai_lama'] !== null) {
          continue;
        }

        $v = trim($_POST['nilai'][$id] ?? '');
        if ($v === '') {
          continue;
        }

        if (is_numeric($v) && $v >= 0 && $v <= 100) {
          $nilai = round((float)$v, 2);
        } else {
          $ditolak[] = $s['user'];
          continue;
        }

        if ($s['sudah_ada'] !== null) {
          $ok = $db->save('nilai', [$kolom => $nilai], ['id_user' => $id]);
        } else {
          $ok = $db->insert('nilai', ['id_user' => $id, $kolom => $nilai]);
        }

        if ($ok === 1) {
          $tersimpan++;
        }
      }

      if ($ditolak) {
        kembali("tes$k", 'warning', "Nilai harus 0 sampai 100. Belum tersimpan untuk: " . implode(', ', $ditolak) . ".");
      }
      if ($tersimpan === 0) {
        kembali("tes$k", 'info', "Tidak ada nilai baru yang disimpan untuk Tes $k.");
      }
      kembali("tes$k", 'success', "Nilai Tes $k untuk $tersimpan siswa berhasil disimpan dan dikunci.");
    }

    // ---- Keputusan akhir: Lulus / Tidak Lulus (terkunci setelah diputuskan) ----
    if ($aksi === 'simpan_keputusan') {
      $daftar = $db->queryAll(
        "SELECT u.id, n.id_user AS sudah_ada, n.status AS status_lama
         FROM users u
         LEFT JOIN nilai n ON n.id_user = u.id
         WHERE u.role = 'Siswa'"
      );

      $boleh = ['Belum diputuskan', 'Lulus', 'Tidak Lulus'];

      $tersimpan = 0;
      foreach ($daftar as $s) {
        $id          = (int)$s['id'];
        $status_lama = $s['status_lama'] ?: 'Belum diputuskan';

        if ($status_lama !== 'Belum diputuskan') {
          continue;
        }

        $st = $_POST['status'][$id] ?? 'Belum diputuskan';
        if (!in_array($st, $boleh, true)) {
          $st = 'Belum diputuskan';
        }

        if ($st === 'Belum diputuskan') {
          continue;
        }

        $cat = mb_substr(trim($_POST['catatan'][$id] ?? ''), 0, 255);
        if ($cat === '') {
          $cat = null;
        }

        if ($s['sudah_ada'] !== null) {
          $ok = $db->save('nilai', [
            'status'  => $st,
            'catatan' => $cat,
          ], ['id_user' => $id]);
        } else {
          $ok = $db->insert('nilai', [
            'id_user' => $id,
            'status'  => $st,
            'catatan' => $cat,
          ]);
        }

        if ($ok === 1) {
          $tersimpan++;
        }
      }

      if ($tersimpan === 0) {
        kembali('keputusan', 'info', 'Tidak ada keputusan baru yang disimpan. Pilih Lulus atau Tidak Lulus terlebih dahulu.');
      }
      kembali('keputusan', 'success', "Keputusan untuk $tersimpan siswa berhasil disimpan dan dikunci.");
    }
  }

  $rows = $db->queryAll(
    "SELECT u.id, u.user, n.nilai1, n.nilai2, n.nilai3, n.nilai4, n.nilai5, n.status, n.catatan
     FROM users u
     LEFT JOIN nilai n ON n.id_user = u.id
     WHERE u.role = 'Siswa'
     ORDER BY u.user"
  );
} catch (Throwable $e) {
  $galat = $e->getMessage();
}

// Ringkasan progres
$total  = count($rows);
$terisi = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
$hitung = ['Lulus' => 0, 'Tidak Lulus' => 0, 'Belum diputuskan' => 0];
foreach ($rows as $r) {
  for ($i = 1; $i <= 5; $i++) {
    if ($r["nilai$i"] !== null) {
      $terisi[$i]++;
    }
  }
  $stRingkas = $r['status'] ?: 'Belum diputuskan';
  if (!isset($hitung[$stRingkas])) {
    $stRingkas = 'Belum diputuskan';
  }
  $hitung[$stRingkas]++;
}
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8" />
  <title>BERI PENILAIAN - SELEKSI PASKIBRAKA</title>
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
              <a href="nilai.php" class="nav-link active">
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
          <h1 class="mb-0 fs-3">Ketikkan nilai sesuai hasil</h1>
          <p class="text-secondary mb-0">Masukkan nilai satu tes dulu. Nilai dan keputusan yang sudah disimpan akan <strong>dikunci permanen</strong> dan tidak bisa diubah lagi.</p>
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

          <!-- Tab Penilaian -->
          <ul class="nav nav-pills mb-3 flex-wrap gap-1">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <li class="nav-item">
                <a class="nav-link <?= $tab === "tes$i" ? 'active' : '' ?>" href="nilai.php?tab=tes<?= $i ?>">
                  Tes <?= $i ?>
                  <?php if ($total > 0 && $terisi[$i] === $total): ?>
                    <i class="bi bi-lock-fill ms-1"></i>
                  <?php endif; ?>
                </a>
              </li>
            <?php endfor; ?>
            <li class="nav-item">
              <a class="nav-link <?= $tab === 'keputusan' ? 'active' : '' ?>" href="nilai.php?tab=keputusan">
                Keputusan Akhir
                <?php if ($total > 0 && $hitung['Belum diputuskan'] === 0): ?>
                  <i class="bi bi-lock-fill ms-1"></i>
                <?php endif; ?>
              </a>
            </li>
          </ul>

          <?php if (strpos($tab, 'tes') === 0): ?>
            <?php
              $k = (int)substr($tab, 3);
              $semua_terkunci = ($total > 0 && $terisi[$k] === $total);
            ?>

            <!-- Input nilai satu tes -->
            <form method="post" action="nilai.php?tab=tes<?= $k ?>"
                  onsubmit="return confirm('Nilai yang sudah diisi akan dikunci permanen dan tidak bisa diubah lagi. Yakin ingin menyimpan?');">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
              <input type="hidden" name="aksi" value="simpan_tes">
              <input type="hidden" name="tes" value="<?= $k ?>">

              <div class="card shadow-sm mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <h3 class="card-title mb-0">Nilai Tes <?= $k ?></h3>
                  <span class="badge text-bg-<?= $semua_terkunci ? 'success' : 'secondary' ?>">
                    Terkunci <?= $terisi[$k] ?> dari <?= $total ?> siswa
                  </span>
                </div>
                <div class="card-body table-responsive p-0">
                  <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                      <tr>
                        <th style="width: 50px;">No</th>
                        <th>Username</th>
                        <th style="width: 220px;">Nilai Tes <?= $k ?> (0-100)</th>
                        <th>Keterangan</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($rows)): ?>
                        <tr>
                          <td colspan="4" class="text-center py-4 text-muted">Belum ada akun dengan role <strong>Siswa</strong>.</td>
                        </tr>
                      <?php endif; ?>

                      <?php foreach ($rows as $no => $r): ?>
                        <?php $id = (int)$r['id']; $val = $r["nilai$k"]; $sudah_isi = ($val !== null); ?>
                        <tr>
                          <td><?= $no + 1 ?></td>
                          <td class="fw-semibold"><?= htmlspecialchars((string)$r['user']) ?></td>
                          <td>
                            <?php if ($sudah_isi): ?>
                              <input type="number" class="form-control bg-body-secondary"
                                     value="<?= htmlspecialchars((string)$val) ?>"
                                     disabled readonly
                                     aria-label="Nilai tes <?= $k ?> <?= htmlspecialchars((string)$r['user']) ?> (terkunci)">
                            <?php else: ?>
                              <input type="number" class="form-control" name="nilai[<?= $id ?>]"
                                     value=""
                                     min="0" max="100" step="0.01"
                                     placeholder="Isi 0 - 100"
                                     aria-label="Nilai tes <?= $k ?> <?= htmlspecialchars((string)$r['user']) ?>">
                            <?php endif; ?>
                          </td>
                          <td>
                            <?php if ($sudah_isi): ?>
                              <span class="badge text-bg-success"><i class="bi bi-lock-fill me-1"></i>Terkunci</span>
                            <?php else: ?>
                              <span class="badge text-bg-secondary">Belum diisi</span>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
                <?php if (!empty($rows)): ?>
                  <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <?php if ($semua_terkunci): ?>
                      <small class="text-success fw-semibold">
                        <i class="bi bi-lock-fill me-1"></i>Semua nilai Tes <?= $k ?> sudah disimpan dan terkunci.
                      </small>
                      <button type="button" class="btn btn-secondary" disabled>
                        <i class="bi bi-lock-fill me-1"></i> Nilai Sudah Terkunci
                      </button>
                    <?php else: ?>
                      <small class="text-secondary">Kosongkan kolom jika siswa belum punya nilai tes ini. Nilai yang sudah disimpan tidak bisa diubah.</small>
                      <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Nilai Tes <?= $k ?>
                      </button>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            </form>

          <?php else: ?>
            <?php $semua_diputuskan = ($total > 0 && $hitung['Belum diputuskan'] === 0); ?>

            <!-- Keputusan akhir -->
            <form method="post" action="nilai.php?tab=keputusan"
                  onsubmit="return confirm('Keputusan Lulus atau Tidak Lulus yang dipilih akan dikunci permanen dan tidak bisa diubah lagi. Yakin ingin menyimpan?');">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
              <input type="hidden" name="aksi" value="simpan_keputusan">

              <div class="card shadow-sm mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <h3 class="card-title mb-0">Keputusan Akhir</h3>
                  <div>
                    <span class="badge text-bg-success">Lulus: <?= $hitung['Lulus'] ?></span>
                    <span class="badge text-bg-danger">Tidak lulus: <?= $hitung['Tidak Lulus'] ?></span>
                    <span class="badge text-bg-secondary">Belum diputuskan: <?= $hitung['Belum diputuskan'] ?></span>
                  </div>
                </div>
                <div class="card-body table-responsive p-0">
                  <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                      <tr>
                        <th style="width: 50px;">No</th>
                        <th>Username</th>
                        <th class="text-center">Tes 1</th>
                        <th class="text-center">Tes 2</th>
                        <th class="text-center">Tes 3</th>
                        <th class="text-center">Tes 4</th>
                        <th class="text-center">Tes 5</th>
                        <th class="text-center">Rata-rata</th>
                        <th>Status</th>
                        <th>Catatan</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($rows)): ?>
                        <tr>
                          <td colspan="10" class="text-center py-4 text-muted">Belum ada akun dengan role <strong>Siswa</strong>.</td>
                        </tr>
                      <?php endif; ?>

                      <?php foreach ($rows as $no => $r): ?>
                        <?php
                          $id       = (int)$r['id'];
                          $st       = $r['status'] ?: 'Belum diputuskan';
                          $terkunci = ($st !== 'Belum diputuskan');
                          $avg      = rata_rata($r);
                          $n_isi    = 0;
                          for ($i = 1; $i <= 5; $i++) {
                            if ($r["nilai$i"] !== null) { $n_isi++; }
                          }
                        ?>
                        <tr>
                          <td><?= $no + 1 ?></td>
                          <td class="fw-semibold">
                            <?= htmlspecialchars((string)$r['user']) ?><br>
                            <span class="badge text-bg-<?= $n_isi === 5 ? 'success' : 'warning' ?>"><?= $n_isi ?>/5 tes</span>
                          </td>
                          <?php for ($i = 1; $i <= 5; $i++): ?>
                            <td class="text-center"><?= $r["nilai$i"] === null ? '-' : number_format((float)$r["nilai$i"], 2, ',', '.') ?></td>
                          <?php endfor; ?>
                          <td class="text-center fw-bold"><?= $avg === null ? '-' : number_format($avg, 2, ',', '.') ?></td>
                          <td>
                            <?php if ($terkunci): ?>
                              <span class="badge text-bg-<?= $st === 'Lulus' ? 'success' : 'danger' ?> fs-6">
                                <i class="bi bi-lock-fill me-1"></i><?= htmlspecialchars($st) ?>
                              </span>
                            <?php else: ?>
                              <select name="status[<?= $id ?>]" class="form-select form-select-sm" style="min-width: 150px;">
                                <?php foreach (['Belum diputuskan', 'Lulus', 'Tidak Lulus'] as $opsi): ?>
                                  <option value="<?= $opsi ?>" <?= $st === $opsi ? 'selected' : '' ?>><?= $opsi ?></option>
                                <?php endforeach; ?>
                              </select>
                            <?php endif; ?>
                          </td>
                          <td>
                            <?php if ($terkunci): ?>
                              <span class="text-secondary"><?= !empty($r['catatan']) ? htmlspecialchars((string)$r['catatan']) : '-' ?></span>
                            <?php else: ?>
                              <input type="text" class="form-control form-control-sm" style="min-width: 170px;"
                                     name="catatan[<?= $id ?>]" maxlength="255"
                                     value="<?= htmlspecialchars((string)($r['catatan'] ?? '')) ?>"
                                     placeholder="Opsional">
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
                <?php if (!empty($rows)): ?>
                  <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <?php if ($semua_diputuskan): ?>
                      <small class="text-success fw-semibold">
                        <i class="bi bi-lock-fill me-1"></i>Semua keputusan siswa sudah disimpan dan terkunci.
                      </small>
                      <button type="button" class="btn btn-secondary" disabled>
                        <i class="bi bi-lock-fill me-1"></i> Keputusan Sudah Terkunci
                      </button>
                    <?php else: ?>
                      <small class="text-secondary">Pilih <strong>Lulus</strong> atau <strong>Tidak Lulus</strong> lalu simpan. Keputusan yang tersimpan otomatis dikunci.</small>
                      <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Keputusan
                      </button>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            </form>

          <?php endif; ?>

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
