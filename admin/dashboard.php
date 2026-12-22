<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/supabase.php';

require_role('admin');

$resPenghuni = supabase_request('GET', 'penghuni?select=*&order=saldo_terkini.asc');
$penghuniList = $resPenghuni['ok'] ? ($resPenghuni['data'] ?? []) : [];

$totalPenghuniAktif   = 0;
$totalSaldoMengendap  = 0;
$totalKasbonMinus     = 0;
$jumlahPenghuniKasbon = 0;
$penghuniBermasalah   = [];

foreach ($penghuniList as $p) {
    $saldo = (float) $p['saldo_terkini'];

    if ($p['status_aktif']) {
        $totalPenghuniAktif++;
    }

    if ($saldo > 0) {
        $totalSaldoMengendap += $saldo;
    } elseif ($saldo < 0) {
        $totalKasbonMinus += abs($saldo);
        $jumlahPenghuniKasbon++;
    }

    if ($saldo < 20000 && $p['status_aktif']) {
        $penghuniBermasalah[] = $p;
    }
}

$awalBulan = date('Y-m-01T00:00:00');
$resTrxBulan = supabase_request('GET', 'transaksi?tanggal_waktu=gte.' . rawurlencode($awalBulan));
$totalTransaksiBulanIni = 0;
if ($resTrxBulan['ok'] && is_array($resTrxBulan['data'])) {
    foreach ($resTrxBulan['data'] as $trx) {
        $totalTransaksiBulanIni += (float) ($trx['total_harga'] ?? 0);
    }
}

$resTerbaru = supabase_request('GET', 'transaksi?select=*,penghuni(nama_lengkap,no_kamar)&order=tanggal_waktu.desc&limit=5');
$transaksiTerbaru = $resTerbaru['ok'] ? ($resTerbaru['data'] ?? []) : [];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1">Dashboard Pengelola Kantin</h3>
        <p class="text-muted mb-0">Pantau pergerakan saldo deposit, kasbon penghuni, dan ringkasan transaksi makan.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="/admin/transaksi.php" class="btn btn-primary fw-semibold" style="background-color: #0f766e; border-color: #0f766e;">
            <i class="bi bi-cart-plus-fill me-1"></i> Catat Belanja
        </a>
        <a href="/admin/topup.php" class="btn btn-outline-success fw-semibold">
            <i class="bi bi-wallet2 me-1"></i> Top Up Saldo
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat h-100 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Penghuni Aktif</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= number_format($totalPenghuniAktif) ?> Orang</h3>
                    <small class="text-muted">Dari total <?= count($penghuniList) ?> terdaftar</small>
                </div>
                <div class="rounded-3 p-3 bg-primary-subtle text-primary">
                    <i class="bi bi-people-fill fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat h-100 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Saldo Mengendap</span>
                    <h3 class="fw-bold text-success mb-0 mt-1"><?= format_rupiah($totalSaldoMengendap) ?></h3>
                    <small class="text-muted">Total deposit aman</small>
                </div>
                <div class="rounded-3 p-3 bg-success-subtle text-success">
                    <i class="bi bi-safe2-fill fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat h-100 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Omzet Bulan Ini</span>
                    <h3 class="fw-bold text-primary mb-0 mt-1"><?= format_rupiah($totalTransaksiBulanIni) ?></h3>
                    <small class="text-muted">Bulan <?= date('F Y') ?></small>
                </div>
                <div class="rounded-3 p-3 bg-info-subtle text-info">
                    <i class="bi bi-currency-dollar fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card card-stat h-100 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Penghuni Kasbon</span>
                    <h3 class="fw-bold text-danger mb-0 mt-1"><?= number_format($jumlahPenghuniKasbon) ?> Orang</h3>
                    <small class="text-danger fw-semibold">Piutang: <?= format_rupiah($totalKasbonMinus) ?></small>
                </div>
                <div class="rounded-3 p-3 bg-danger-subtle text-danger">
                    <i class="bi bi-exclamation-octagon-fill fs-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card card-custom h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold text-danger">
                    <i class="bi bi-bell-fill me-1"></i> Perhatian: Saldo Tipis & Kasbon
                </span>
                <span class="badge bg-danger"><?= count($penghuniBermasalah) ?> Penghuni</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama Penghuni</th>
                                <th>Kamar</th>
                                <th>Sisa Saldo</th>
                                <th class="text-end">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($penghuniBermasalah)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="bi bi-check-circle-fill text-success fs-3 d-block mb-1"></i>
                                        Semua saldo penghuni saat ini berada dalam kondisi aman (&ge; Rp 20.000).
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($penghuniBermasalah as $p): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($p['nama_lengkap']) ?></td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                Kmr <?= e($p['no_kamar']) ?>
                                            </span>
                                        </td>
                                        <td><?= render_badge_saldo($p['saldo_terkini']) ?></td>
                                        <td class="text-end">
                                            <a href="/admin/topup.php?penghuni_id=<?= e($p['id']) ?>" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-plus-lg me-1"></i> Top Up
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-custom h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold">
                    <i class="bi bi-clock-history me-1 text-primary"></i> 5 Transaksi Makanan Terkini
                </span>
                <a href="/admin/transaksi.php" class="btn btn-sm btn-link text-decoration-none">Kelola Semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Penghuni</th>
                                <th>Total Belanja</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transaksiTerbaru)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Belum ada riwayat transaksi yang tercatat.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transaksiTerbaru as $t): ?>
                                    <tr>
                                        <td class="small text-muted" style="white-space: nowrap;"><?= format_tanggal($t['tanggal_waktu']) ?></td>
                                        <td>
                                            <div class="fw-semibold"><?= e($t['penghuni']['nama_lengkap'] ?? '-') ?></div>
                                            <small class="text-muted">Kamar <?= e($t['penghuni']['no_kamar'] ?? '-') ?></small>
                                        </td>
                                        <td class="fw-bold text-dark"><?= format_rupiah($t['total_harga']) ?></td>
                                        <td>
                                            <?php if ($t['status_bayar'] === 'kasbon'): ?>
                                                <span class="badge bg-danger">Kasbon</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Lunas</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>