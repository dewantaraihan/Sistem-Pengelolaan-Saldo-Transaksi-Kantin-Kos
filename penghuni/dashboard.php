<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/supabase.php';

require_role('penghuni');

$penghuniId = (int) ($_SESSION['penghuni_id'] ?? 0);

$resProfil = supabase_request('GET', 'penghuni?id=eq.' . rawurlencode($penghuniId) . '&limit=1');
if (!$resProfil['ok'] || empty($resProfil['data'])) {
    set_flash('danger', 'Gagal memuat profil penghuni kos. Silakan coba login kembali.');
    header('Location: /logout.php');
    exit;
}
$profil = $resProfil['data'][0];
$saldoTerkini = (float) $profil['saldo_terkini'];

$resMutasiAll = supabase_request('GET', 'mutasi_saldo?penghuni_id=eq.' . rawurlencode($penghuniId));
$totalDanaMasuk = 0;
if ($resMutasiAll['ok'] && is_array($resMutasiAll['data'])) {
    foreach ($resMutasiAll['data'] as $m) {
        $totalDanaMasuk += (float) ($m['nominal'] ?? 0);
    }
}

$resTrxAll = supabase_request('GET', 'transaksi?penghuni_id=eq.' . rawurlencode($penghuniId));
$totalBelanjaSemua = 0;
if ($resTrxAll['ok'] && is_array($resTrxAll['data'])) {
    foreach ($resTrxAll['data'] as $t) {
        $totalBelanjaSemua += (float) ($t['total_harga'] ?? 0);
    }
}

$resTrxRecent = supabase_request('GET', 'transaksi?penghuni_id=eq.' . rawurlencode($penghuniId) . '&select=*,detail_transaksi(*)&order=tanggal_waktu.desc&limit=5');
$transaksiTerbaru = $resTrxRecent['ok'] ? ($resTrxRecent['data'] ?? []) : [];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Halo, <?= e($profil['nama_lengkap']) ?>!</h3>
    <p class="text-muted mb-0">Selamat datang di portal informasi saldo dan riwayat konsumsi Kantin Kos.</p>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 text-white p-4 h-100 d-flex flex-column justify-content-between" style="background: linear-gradient(135deg, #0f766e 0%, #115e59 100%);">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-white-50 small text-uppercase fw-semibold" style="letter-spacing: 0.5px;">Sisa Saldo Deposit Anda</span>
                    <span class="badge bg-white text-dark px-3 py-2 rounded-pill fw-bold">
                        <i class="bi bi-door-closed me-1"></i> Kamar <?= e($profil['no_kamar']) ?>
                    </span>
                </div>
                <h1 class="display-5 fw-bold mb-3"><?= format_rupiah($saldoTerkini) ?></h1>
            </div>
            <div class="d-flex align-items-center justify-content-between pt-2">
                <div>
                    <?php if ($saldoTerkini < 0): ?>
                        <span class="badge bg-danger text-white fs-6 px-3 py-2">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Kasbon (Minus)
                        </span>
                    <?php elseif ($saldoTerkini < 20000): ?>
                        <span class="badge bg-warning text-dark fs-6 px-3 py-2">
                            <i class="bi bi-exclamation-circle me-1"></i> Saldo Tipis
                        </span>
                    <?php else: ?>
                        <span class="badge bg-success text-white fs-6 px-3 py-2">
                            <i class="bi bi-check-circle me-1"></i> Saldo Aman
                        </span>
                    <?php endif; ?>
                </div>
                <small class="text-white-50">Diperbarui realtime</small>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="row g-3">
            <div class="col-sm-6">
                <div class="card card-stat h-100 p-3">
                    <div class="d-flex align-items-center mb-2">
                        <div class="rounded-3 p-2 bg-success-subtle text-success me-3">
                            <i class="bi bi-wallet-fill fs-4"></i>
                        </div>
                        <span class="text-muted small fw-semibold text-uppercase">Total Dana Masuk</span>
                    </div>
                    <h4 class="fw-bold text-success mb-1"><?= format_rupiah($totalDanaMasuk) ?></h4>
                    <small class="text-muted">Akumulasi deposit & saldo awal</small>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="card card-stat h-100 p-3">
                    <div class="d-flex align-items-center mb-2">
                        <div class="rounded-3 p-2 bg-danger-subtle text-danger me-3">
                            <i class="bi bi-cart-dash-fill fs-4"></i>
                        </div>
                        <span class="text-muted small fw-semibold text-uppercase">Total Pengeluaran</span>
                    </div>
                    <h4 class="fw-bold text-danger mb-1"><?= format_rupiah($totalBelanjaSemua) ?></h4>
                    <small class="text-muted">Total transaksi konsumsi kantin</small>
                </div>
            </div>
            <div class="col-12">
                <div class="alert alert-light border p-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-0 gap-2">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-info-circle-fill text-primary fs-4 me-3"></i>
                        <small class="text-muted">Ingin top up saldo deposit? Silakan hubungi pengelola via WhatsApp atau setor tunai di kantin.</small>
                    </div>
                    <a href="/penghuni/riwayat.php" class="btn btn-sm btn-outline-primary" style="white-space: nowrap;">
                        Riwayat Lengkap
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card card-custom">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-clock-history text-primary me-2"></i>5 Transaksi Terakhir Anda</span>
        <a href="/penghuni/riwayat.php" class="btn btn-sm btn-link text-decoration-none">Lihat Seluruh Riwayat</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 170px;">Waktu (WIB)</th>
                        <th>Menu Makanan</th>
                        <th>Total Bayar</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transaksiTerbaru)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat transaksi makanan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transaksiTerbaru as $t): ?>
                            <tr>
                                <td class="small text-muted" style="white-space: nowrap;"><?= format_tanggal($t['tanggal_waktu']) ?></td>
                                <td>
                                    <ul class="list-unstyled mb-0 small">
                                        <?php if (!empty($t['detail_transaksi']) && is_array($t['detail_transaksi'])): ?>
                                            <?php foreach ($t['detail_transaksi'] as $dt): ?>
                                                <li>&bull; <?= e($dt['nama_menu_snapshot']) ?> (<?= $dt['qty'] ?>x @<?= format_rupiah($dt['harga_satuan']) ?>)</li>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <li class="text-muted">-</li>
                                        <?php endif; ?>
                                    </ul>
                                </td>
                                <td class="fw-bold text-dark"><?= format_rupiah($t['total_harga']) ?></td>
                                <td>
                                    <?php if ($t['status_bayar'] === 'kasbon'): ?>
                                        <span class="badge bg-danger">Kasbon</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Lunas</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= e($t['catatan'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>