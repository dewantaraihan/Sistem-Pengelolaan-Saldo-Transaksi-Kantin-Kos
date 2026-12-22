<?php

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $str): string {
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

function format_rupiah($angka): string {
    $val = (float) $angka;
    if ($val < 0) {
        return '-Rp ' . number_format(abs($val), 0, ',', '.');
    }
    return 'Rp ' . number_format($val, 0, ',', '.');
}

function format_tanggal(?string $datetime, string $format = 'd M Y, H:i'): string {
    if (empty($datetime)) {
        return '-';
    }
    $timestamp = strtotime($datetime);
    if (!$timestamp) {
        return $datetime;
    }

    $bulanIndo = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    $d = date('d', $timestamp);
    $m = (int) date('m', $timestamp);
    $y = date('Y', $timestamp);
    $time = date('H:i', $timestamp);

    if ($format === 'd M Y, H:i') {
        return sprintf('%s %s %s, %s WIB', $d, $bulanIndo[$m], $y, $time);
    } elseif ($format === 'd/m/Y') {
        return date('d/m/Y', $timestamp);
    }

    return date($format, $timestamp);
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        set_flash('danger', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        header('Location: /index.php');
        exit;
    }
}

function require_role(string $expectedRole): void {
    require_login();
    $currentRole = $_SESSION['role'] ?? '';

    if ($currentRole !== $expectedRole) {
        set_flash('danger', 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman tersebut.');
        if ($currentRole === 'admin') {
            header('Location: /admin/dashboard.php');
        } elseif ($currentRole === 'penghuni') {
            header('Location: /penghuni/dashboard.php');
        } else {
            header('Location: /index.php');
        }
        exit;
    }
}

function render_badge_saldo($saldo): string {
    $saldo = (float) $saldo;
    if ($saldo < 0) {
        return '<span class="badge bg-danger text-white"><i class="bi bi-exclamation-triangle-fill me-1"></i>Kasbon (' . format_rupiah($saldo) . ')</span>';
    } elseif ($saldo < 20000) {
        return '<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-circle me-1"></i>Saldo Tipis (' . format_rupiah($saldo) . ')</span>';
    } else {
        return '<span class="badge bg-success text-white"><i class="bi bi-check-circle me-1"></i>Aman (' . format_rupiah($saldo) . ')</span>';
    }
}