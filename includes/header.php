<?php
require_once __DIR__ . '/../config/auth.php';

$currentRole = $_SESSION['role'] ?? null;
$namaPengguna = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna');
$activeUri = $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kantin Kos - Sistem Pengelolaan Saldo Kos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top no-print">
    <div class="container-fluid px-lg-4">
        <a class="navbar-brand d-flex align-items-center" href="<?= $currentRole === 'admin' ? '/admin/dashboard.php' : ($currentRole === 'penghuni' ? '/penghuni/dashboard.php' : '/index.php') ?>">
            <i class="bi bi-shop me-2 fs-4 text-warning"></i>
            <span>Kantin Kos</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMain">
            <?php if (is_logged_in()): ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <?php if ($currentRole === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($activeUri, '/admin/dashboard.php') !== false ? 'active' : '' ?>" href="/admin/dashboard.php">
                                <i class="bi bi-speedometer2 me-1"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($activeUri, '/admin/penghuni.php') !== false ? 'active' : '' ?>" href="/admin/penghuni.php">
                                <i class="bi bi-people-fill me-1"></i> Penghuni
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($activeUri, '/admin/menu.php') !== false ? 'active' : '' ?>" href="/admin/menu.php">
                                <i class="bi bi-egg-fried me-1"></i> Menu Makanan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($activeUri, '/admin/topup.php') !== false ? 'active' : '' ?>" href="/admin/topup.php">
                                <i class="bi bi-wallet2 me-1"></i> Top Up Saldo
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($activeUri, '/admin/transaksi.php') !== false ? 'active' : '' ?>" href="/admin/transaksi.php">
                                <i class="bi bi-cart-check-fill me-1"></i> Transaksi
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($activeUri, '/admin/laporan.php') !== false ? 'active' : '' ?>" href="/admin/laporan.php">
                                <i class="bi bi-file-earmark-bar-graph-fill me-1"></i> Laporan
                            </a>
                        </li>
                    <?php elseif ($currentRole === 'penghuni'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($activeUri, '/penghuni/dashboard.php') !== false ? 'active' : '' ?>" href="/penghuni/dashboard.php">
                                <i class="bi bi-wallet-fill me-1"></i> Saldo & Ringkasan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($activeUri, '/penghuni/riwayat.php') !== false ? 'active' : '' ?>" href="/penghuni/riwayat.php">
                                <i class="bi bi-clock-history me-1"></i> Riwayat Transaksi
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-white d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-5 me-2"></i>
                            <span><?= e($namaPengguna) ?> (<?= ucfirst(e($currentRole)) ?>)</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li><h6 class="dropdown-header">Akun Masuk</h6></li>
                            <li><span class="dropdown-item-text text-muted small"><?= e($_SESSION['username'] ?? '') ?></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger d-flex align-items-center" href="/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i> Keluar
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            <?php else: ?>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="/index.php"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</a>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="py-4">
    <div class="container-fluid px-lg-4">
        <?php $flash = get_flash(); ?>
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show no-print shadow-sm" role="alert">
                <div class="d-flex align-items-center">
                    <?php if ($flash['type'] === 'success'): ?>
                        <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                    <?php elseif ($flash['type'] === 'danger'): ?>
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <?php elseif ($flash['type'] === 'warning'): ?>
                        <i class="bi bi-exclamation-circle-fill me-2 fs-5"></i>
                    <?php else: ?>
                        <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                    <?php endif; ?>
                    <div><?= e($flash['message']) ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>