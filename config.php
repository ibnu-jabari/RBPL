<?php
session_start();

// ── Konfigurasi Database ────────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'rkpl_db');
define('DB_USER', 'root');          // ganti sesuai konfigurasi MySQL Anda
define('DB_PASS', '');              // ganti sesuai konfigurasi MySQL Anda
define('DB_CHAR', 'utf8mb4');

function getPDO(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHAR;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// ── Auth helpers ────────────────────────────────────────────────────────────
function requireLogin() {
    if (empty($_SESSION['user'])) {
        header('Location: login.php'); exit;
    }
}

function requireRole(string $role) {
    requireLogin();
    if ($_SESSION['user']['role'] !== $role) {
        header('Location: index.php'); exit;
    }
}

function currentUser(): array { return $_SESSION['user'] ?? []; }

// ── Badge HTML ──────────────────────────────────────────────────────────────
function badge(string $status): string {
    $map = [
        'Revisi Desain'     => 'badge-red',
        'Sedang Didesain'   => 'badge-blue',
        'Menunggu Review'   => 'badge-orange',
        'Selesai'           => 'badge-green',
        'Dicatat'           => 'badge-gray',
        'Baru'              => 'badge-blue',
        'Revisi'            => 'badge-red',
        'Diterima'          => 'badge-green',
        'Draft Awal'        => 'badge-blue',
        'Menunggu Feedback' => 'badge-orange',
        'Perlu Perubahan'   => 'badge-red',
        'Draft Final'       => 'badge-green',
        'Lunas'             => 'badge-green',
        'Belum Lunas'       => 'badge-orange',
        'Ditolak'           => 'badge-red',
        'Dp'                => 'badge-orange',
        'Pelunasan'         => 'badge-blue',
    ];
    $cls = $map[$status] ?? 'badge-gray';
    return '<span class="badge '.$cls.'">'.htmlspecialchars($status).'</span>';
}

// ── Layout ──────────────────────────────────────────────────────────────────
function layoutStart(string $pageKey = '') {
    $user  = currentUser();
    $role  = $user['role'] ?? '';
    $title = $role === 'Admin' ? 'Dashboard Admin'
           : ($role === 'Akuntan' ? 'Dashboard Akuntan' : 'Dashboard Desainer');
    echo '<!DOCTYPE html><html lang="id"><head>';
    echo '<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>RKPL System</title><link rel="stylesheet" href="style.css">';
    echo '</head><body><div class="app">';
    echo '<div class="header">'.htmlspecialchars($title).'</div>';
    echo '<div class="body"><div class="sidebar">';
    if ($role === 'Admin') {
        foreach ([
            ['pesanan','pesanan.php','Kelola Pesanan'],
            ['pelanggan','pelanggan.php','Kelola Data Pelanggan'],
            ['user','user.php','Kelola User'],
        ] as [$key,$href,$lbl]) {
            $a = $pageKey===$key?' active':'';
            echo '<a href="'.$href.'" class="'.$a.'">'.$lbl.'</a>';
        }
    } elseif ($role === 'Akuntan') {
        foreach ([
            ['akuntan',  'akuntan.php', 'Validasi Pembayaran'],
            ['laporan',  'akuntan.php?view=laporan&dari='.date('Y-m-01').'&sampai='.date('Y-m-d'), 'Laporan Keuangan'],
        ] as [$key,$href,$lbl]) {
            $a = $pageKey===$key?' active':'';
            echo '<a href="'.$href.'" class="'.$a.'">'.$lbl.'</a>';
        }
    } else {
        $a = $pageKey==='desainer'?' active':'';
        echo '<a href="desainer.php" class="'.$a.'">Dashboard</a>';
    }
    echo '<div class="spacer"></div><a href="logout.php" class="logout">Log out</a>';
    echo '</div><div class="main">';
}

function layoutEnd() { echo '</div></div></div></body></html>'; }

// ── Helpers ─────────────────────────────────────────────────────────────────
$STATUS_PESANAN = ['Dicatat','Sedang Didesain','Revisi Desain','Menunggu Review','Selesai'];
$STATUS_DRAFT   = ['Draft Awal','Menunggu Feedback','Perlu Perubahan','Draft Final'];

function rupiah(int $n): string { return 'Rp '.number_format($n,0,',','.'); }

function setFlash(string $type, string $msg) { $_SESSION['flash'] = compact('type','msg'); }
function showFlash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash']; unset($_SESSION['flash']);
        echo '<div class="alert alert-'.$f['type'].'">'.htmlspecialchars($f['msg']).'</div>';
    }
}

function uploadFile(string $field, string $prefix = ''): string {
    if (empty($_FILES[$field]['name'])) return '';
    $ext  = pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION);
    $name = $prefix . '_' . uniqid() . '.' . $ext;
    $dest = __DIR__ . '/uploads/' . $name;
    if (!is_dir(__DIR__.'/uploads')) mkdir(__DIR__.'/uploads', 0777, true);
    move_uploaded_file($_FILES[$field]['tmp_name'], $dest);
    return $name;
}
