<?php
// route.php halaman siswa: membaca ?page=... lalu membuka file tujuan
$page = $_GET['page'] ?? 'beranda';

switch ($page) {
    case 'formulir':
        header('location: formulir.php');
        exit;

    case 'hasil':
        header('location: hasil.php');
        exit;

    case 'pengumuman':
        header('location: pengumuman.php');
        exit;

    // beranda atau page tidak dikenal: tetap di index.php
    default:
        break;
}