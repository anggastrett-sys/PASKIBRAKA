<?php
error_reporting(0);
session_start();
date_default_timezone_set("Asia/Jakarta");

if (!isset($_SESSION['siswa']) || ($_SESSION['role'] ?? '') !== 'Siswa') {
  header("location: ../");
  exit;
}

if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../config.php';

$nama    = $_SESSION['username'] ?? '';
$galat   = '';
$sukses  = $_SESSION['flash_sukses'] ?? '';
unset($_SESSION['flash_sukses']);

$idUser    = null;
$dataLama  = null;
$uploadDir = __DIR__ . '/../uploads/berkas/';
$uploadUrl = '../uploads/berkas/';

try {
  $db = new Database();

  // Ambil ID siswa yang sedang login
  $userRow = $db->get('users', ['user' => $nama, 'role' => 'Siswa']);
  $idUser  = $userRow['id'] ?? null;

  if (!$idUser) {
    throw new RuntimeException('Akun siswa tidak ditemukan di database.');
  }

  // Ambil data pendaftaran jika siswa sudah pernah mengisi
  $dataLama = $db->get('pendaftaran', ['id_user' => $idUser]) ?: null;

  // Proses kirim formulir
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_formulir') {

    // Formulir yang sudah terkirim terkunci
    if ($dataLama) {
      throw new RuntimeException('Formulir sudah dikirim dan tidak dapat diubah lagi.');
    }

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
      throw new RuntimeException('Token keamanan tidak valid. Silakan muat ulang halaman.');
    }

    $namaLengkap  = trim($_POST['nama_lengkap'] ?? '');
    $kelas        = trim($_POST['kelas'] ?? '');
    $tanggalLahir = trim($_POST['tanggal_lahir'] ?? '');
    $jenisKelamin = $_POST['jenis_kelamin'] ?? '';
    $tinggiBadan  = ($_POST['tinggi_badan'] ?? '') !== '' ? (int)$_POST['tinggi_badan'] : null;
    $beratBadan   = ($_POST['berat_badan'] ?? '') !== '' ? (int)$_POST['berat_badan'] : null;
    $noHp         = trim($_POST['no_hp'] ?? '');

    if ($namaLengkap === '' || $kelas === '' || $tanggalLahir === '') {
      throw new RuntimeException('Nama lengkap, kelas, dan tanggal lahir wajib diisi.');
    }

    if (!in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true)) {
      throw new RuntimeException('Silakan pilih jenis kelamin yang valid.');
    }

    // Penanganan upload file
    $namaFileSimpan = '';
    $tujuan         = null;
    $fileDiunggah   = isset($_FILES['berkas']) && $_FILES['berkas']['error'] !== UPLOAD_ERR_NO_FILE;

    if (!$fileDiunggah) {
      throw new RuntimeException('Berkas pendaftaran wajib diunggah.');
    }

    $file = $_FILES['berkas'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
      throw new RuntimeException('Gagal mengunggah berkas. Pastikan ukuran file tidak melebihi batas server.');
    }

    if ($file['size'] > 2 * 1024 * 1024) {
      throw new RuntimeException('Ukuran berkas maksimal 2 MB.');
    }

    $ekstensiDiizinkan = ['pdf', 'jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $ekstensiDiizinkan, true)) {
      throw new RuntimeException('Format berkas harus PDF, JPG, JPEG, atau PNG.');
    }

    if (class_exists('finfo')) {
      $finfo = new finfo(FILEINFO_MIME_TYPE);
      $mime  = $finfo->file($file['tmp_name']);
      $mimeDiizinkan = ['application/pdf', 'image/jpeg', 'image/png'];
      if (!in_array($mime, $mimeDiizinkan, true)) {
        throw new RuntimeException('Isi file tidak sesuai dengan format PDF atau gambar.');
      }
    }

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
      throw new RuntimeException('Gagal membuat folder penyimpanan berkas.');
    }

    $namaFileBaru = 'berkas_' . $idUser . '_' . time() . '.' . $ext;
    $tujuan       = $uploadDir . $namaFileBaru;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
      throw new RuntimeException('Gagal menyimpan file yang diunggah.');
    }

    $namaFileSimpan = $namaFileBaru;

    $simpan = $db->insert('pendaftaran', [
      'id_user'       => $idUser,
      'nama_lengkap'  => $namaLengkap,
      'kelas'         => $kelas,
      'tanggal_lahir' => $tanggalLahir,
      'jenis_kelamin' => $jenisKelamin,
      'tinggi_badan'  => $tinggiBadan,
      'berat_badan'   => $beratBadan,
      'no_hp'         => $noHp,
      'berkas'        => $namaFileSimpan,
    ]);

    if ($simpan !== 1) {
      if ($tujuan && is_file($tujuan)) {
        @unlink($tujuan);
      }
      throw new RuntimeException('Gagal menyimpan formulir pendaftaran ke database.');
    }

    $_SESSION['flash_sukses'] = 'Formulir pendaftaran berhasil dikirim.';
    header('Location: formulir.php');
    exit;
  }
} catch (Throwable $e) {
  $galat = $e->getMessage();
}

$val = [
  'nama_lengkap'  => $_POST['nama_lengkap']  ?? ($dataLama['nama_lengkap']  ?? ''),
  'kelas'         => $_POST['kelas']         ?? ($dataLama['kelas']         ?? ''),
  'tanggal_lahir' => $_POST['tanggal_lahir'] ?? ($dataLama['tanggal_lahir'] ?? ''),
  'jenis_kelamin' => $_POST['jenis_kelamin'] ?? ($dataLama['jenis_kelamin'] ?? ''),
  'tinggi_badan'  => $_POST['tinggi_badan']  ?? ($dataLama['tinggi_badan']  ?? ''),
  'berat_badan'   => $_POST['berat_badan']   ?? ($dataLama['berat_badan']   ?? ''),
  'no_hp'         => $_POST['no_hp']         ?? ($dataLama['no_hp']         ?? ''),
];
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8" />
  <title>FORMULIR PENDAFTARAN - SELEKSI PASKIBRAKA</title>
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
              <a href="index.php" class="nav-link">
                <i class="nav-icon bi bi-house-door"></i>
                <p>Menu awal</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="formulir.php" class="nav-link active">
                <i class="nav-icon bi bi-file-earmark-text"></i>
                <p>Formulir pendaftaran</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="hasil.php" class="nav-link">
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
          <h1 class="mb-0 fs-3">Formulir Pendaftaran</h1>
          <p class="text-secondary mb-0">Lengkapi biodata dan unggah berkas persyaratan Seleksi Paskibraka SMA N 3 Pemalang.</p>
        </div>
      </div>

      <div class="app-content">
        <div class="container-fluid">

          <?php if ($sukses): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($sukses) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
          <?php endif; ?>

          <?php if ($galat): ?>
            <div class="alert alert-danger" role="alert">
              <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Terjadi kesalahan:</strong> <?= htmlspecialchars($galat) ?>
            </div>
          <?php endif; ?>

          <div class="row">
            <!-- Kolom Form Pendaftaran -->
            <div class="col-lg-7">
              <form method="post" action="formulir.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                <input type="hidden" name="aksi" value="simpan_formulir">

                <fieldset <?= $dataLama ? 'disabled' : '' ?>>
                <div class="card shadow-sm mb-3">
                  <div class="card-header">
                    <h3 class="card-title">
                      <?= $dataLama ? 'Data Pendaftaran Kamu' : 'Isi Formulir Pendaftaran' ?>
                    </h3>
                  </div>

                  <div class="card-body">
                    <div class="mb-3">
                      <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                      <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control"
                        maxlength="150" placeholder="Masukkan nama lengkap sesuai rapor"
                        value="<?= htmlspecialchars((string)$val['nama_lengkap']) ?>" required>
                    </div>

                    <div class="row">
                      <div class="col-md-6 mb-3">
                        <label for="kelas" class="form-label">Kelas <span class="text-danger">*</span></label>
                        <input type="text" id="kelas" name="kelas" class="form-control"
                          maxlength="50" placeholder="Contoh: X-1 / XI MIPA 2"
                          value="<?= htmlspecialchars((string)$val['kelas']) ?>" required>
                      </div>

                      <div class="col-md-6 mb-3">
                        <label for="tanggal_lahir" class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control"
                          value="<?= htmlspecialchars((string)$val['tanggal_lahir']) ?>" required>
                      </div>
                    </div>

                    <div class="row">
                      <div class="col-md-6 mb-3">
                        <label for="jenis_kelamin" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select id="jenis_kelamin" name="jenis_kelamin" class="form-select" required>
                          <option value="">-- Pilih Jenis Kelamin --</option>
                          <option value="Laki-laki" <?= $val['jenis_kelamin'] === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                          <option value="Perempuan" <?= $val['jenis_kelamin'] === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                      </div>

                      <div class="col-md-6 mb-3">
                        <label for="no_hp" class="form-label">No. HP / WhatsApp</label>
                        <input type="tel" id="no_hp" name="no_hp" class="form-control"
                          maxlength="20" placeholder="Contoh: 081234567890"
                          value="<?= htmlspecialchars((string)$val['no_hp']) ?>">
                      </div>
                    </div>

                    <div class="row">
                      <div class="col-md-6 mb-3">
                        <label for="tinggi_badan" class="form-label">Tinggi Badan (cm)</label>
                        <input type="number" id="tinggi_badan" name="tinggi_badan" class="form-control"
                          min="100" max="250" placeholder="Contoh: 170"
                          value="<?= htmlspecialchars((string)$val['tinggi_badan']) ?>">
                      </div>

                      <div class="col-md-6 mb-3">
                        <label for="berat_badan" class="form-label">Berat Badan (kg)</label>
                        <input type="number" id="berat_badan" name="berat_badan" class="form-control"
                          min="30" max="150" placeholder="Contoh: 58"
                          value="<?= htmlspecialchars((string)$val['berat_badan']) ?>">
                      </div>
                    </div>

                    <div class="mb-0">
                      <label for="berkas" class="form-label">
                        Unggah Berkas (Surat Izin Orang Tua / Persyaratan)
                        <?php if (!$dataLama): ?>
                          <span class="text-danger">*</span>
                        <?php endif; ?>
                      </label>
                      <input type="file" id="berkas" name="berkas" class="form-control"
                        accept=".pdf,.jpg,.jpeg,.png" <?= $dataLama ? '' : 'required' ?>>
                      <div class="form-text">
                        Format: PDF, JPG, atau PNG (maksimal 2 MB).
                      </div>
                    </div>
                  </div>

                  <div class="card-footer text-end">
                    <?php if ($dataLama): ?>
                      <span class="text-secondary">
                        <i class="bi bi-lock-fill me-1"></i> Formulir sudah dikirim dan tidak bisa diubah lagi.
                      </span>
                    <?php else: ?>
                      <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send me-1"></i> Kirim Formulir
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
                </fieldset>
              </form>
            </div>

            <!-- Kolom Ringkasan Data Terkirim -->
            <div class="col-lg-5">
              <div class="card shadow-sm mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                  <h3 class="card-title mb-0">Status Pendaftaran</h3>
                  <?php if ($dataLama): ?>
                    <span class="badge text-bg-success">Sudah Terdaftar</span>
                  <?php else: ?>
                    <span class="badge text-bg-secondary">Belum Mengisi</span>
                  <?php endif; ?>
                </div>

                <div class="card-body">
                  <?php if (!$dataLama): ?>
                    <p class="text-secondary mb-0">
                      Kamu belum mengirimkan formulir pendaftaran. Silakan lengkapi data di samping dan unggah berkas yang diminta.
                    </p>
                  <?php else: ?>
                    <dl class="row mb-0">
                      <dt class="col-sm-5">Nama Lengkap</dt>
                      <dd class="col-sm-7"><?= htmlspecialchars((string)$dataLama['nama_lengkap']) ?></dd>

                      <dt class="col-sm-5">Kelas</dt>
                      <dd class="col-sm-7"><?= htmlspecialchars((string)$dataLama['kelas']) ?></dd>

                      <dt class="col-sm-5">Tanggal Lahir</dt>
                      <dd class="col-sm-7"><?= !empty($dataLama['tanggal_lahir']) ? htmlspecialchars(date('d/m/Y', strtotime($dataLama['tanggal_lahir']))) : '-' ?></dd>

                      <dt class="col-sm-5">Jenis Kelamin</dt>
                      <dd class="col-sm-7"><?= htmlspecialchars((string)$dataLama['jenis_kelamin']) ?></dd>

                      <dt class="col-sm-5">Postur</dt>
                      <dd class="col-sm-7">
                        <?= !empty($dataLama['tinggi_badan']) ? (int)$dataLama['tinggi_badan'] . ' cm' : '-' ?> /
                        <?= !empty($dataLama['berat_badan']) ? (int)$dataLama['berat_badan'] . ' kg' : '-' ?>
                      </dd>

                      <dt class="col-sm-5">No. HP / WA</dt>
                      <dd class="col-sm-7"><?= !empty($dataLama['no_hp']) ? htmlspecialchars((string)$dataLama['no_hp']) : '-' ?></dd>

                      <dt class="col-sm-5">Berkas</dt>
                      <dd class="col-sm-7">
                        <?php if (!empty($dataLama['berkas'])): ?>
                          <a href="<?= htmlspecialchars($uploadUrl . $dataLama['berkas']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-file-earmark-arrow-down me-1"></i> Lihat Berkas
                          </a>
                        <?php else: ?>
                          -
                        <?php endif; ?>
                      </dd>

                      <dt class="col-sm-5 mb-0">Terakhir Diubah</dt>
                      <dd class="col-sm-7 mb-0 text-secondary">
                        <small><?= !empty($dataLama['diperbarui_pada']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($dataLama['diperbarui_pada']))) : '-' ?></small>
                      </dd>
                    </dl>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>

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
