<?php
// route.php = pengatur arah halaman.
// Contoh: index.php?page=data akan diarahkan ke data.php

// Ambil nilai "page" dari URL. Kalau tidak ada, anggap "beranda".
$page = $_GET['page'] ?? 'beranda';

// Cocokkan nilai page dengan file tujuan
switch ($page) {
    case 'data':
        header('location: data.php');
        exit;

    case 'nilai':
        header('location: nilai.php');
        exit;

    case 'pengumuman':
        header('location: pengumuman.php');
        exit;

    // "beranda" atau page yang tidak dikenal:
    // tidak dipindahkan, index.php lanjut menampilkan Beranda
    default:
        break;
}