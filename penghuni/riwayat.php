<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/supabase.php';

require_role('penghuni');

$penghuniId = (int) ($_SESSION['penghuni_id'] ?? 0);

$tglMulai   = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');

$isoMulai   = $tglMulai . 'T00:00:00';
$isoSelesai = $tglSelesai . 'T23:59:59';

$resTrx = supabase_request('GET', 'transaksi?penghuni_id=eq.' . rawurlencode($penghuniId) . '&tanggal_waktu=gte.' . rawurlencode($isoMulai) . '&tanggal_waktu=lte.' . rawurlencode($isoSelesai) . '&select=*,detail_transaksi(*)&order=tanggal_waktu.desc');
$trxList = $resTrx['ok'] ? ($resTrx['data'] ?? []) : [];

$resMutasi = supabase_request('GET', 'mutasi_saldo?penghuni_id=eq.' . rawurlencode($penghuniId) . '&tanggal_waktu=gte.' . rawurlencode($isoMulai) . '&tanggal_waktu=lte.' . rawurlencode($isoSelesai) . '&order=tanggal_waktu.desc');
$mutasiList = $resMutasi['ok'] ? ($resMutasi['data'] ?? []) : [];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="print-header">
    <h3 class="fw-bold mb-1">KANTIN KOS</h3>
    <p class="mb-0">
        Riwayat Mutasi Saldo & Transaksi Belanja:
        <strong><?= e($_SESSION['nama_lengkap'] ?? '') ?> (Kamar <?= e($_SESSION['no_kamar'] ?? '') ?>)</strong>
    </p>
    <small class="text-muted">
        Periode: <?= date('d/m/Y', strtotime($tglMulai)) ?> s/d <?= date('d/m/Y', strtotime($tglSelesai)) ?> | Dicetak pada: <?= date('d/m/Y, H:i') ?> WIB
    </small>
</div>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-2 no-print">
    <div>
        <h3 class="fw-bold mb-1">Riwayat Transaksi & Mutasi Saldo</h3>
        <p class="text-muted mb-0">Rincian lengkap riwayat konsumsi makanan serta setoran deposit saldo akun Anda.</p>
    </div>
    <button type="button" class="btn btn-outline-dark fw-semibold" onclick="window.print()">
        <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF
    </button>
</div>

<div class="card card-custom filter-card mb-4 no-print">
    <div class="card-body">
        <form method="GET" action="/penghuni/riwayat.php" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label fw-semibold">Tanggal Mulai</label>
                <input type="date" name="tgl_mulai" class="form-control" value="<?= e($tglMulai) ?>" required>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold">Tanggal Selesai</label>
                <input type="date" name="tgl_selesai" class="form-control" value="<?= e($tglSelesai) ?>" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background-color: #0f766e; border-color: #0f766e;">
                    <i class="bi bi-filter me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card card-custom mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-cart-check-fill text-primary me-2"></i>Riwayat Transaksi Makanan (<?= count($trxList) ?> Transaksi)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 170px;">Waktu (WIB)</th>
                        <th>Daftar Menu & Snapshot Harga Satuan</th>
                        <th>Total Bayar</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($trxList)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Tidak ada catatan transaksi makanan pada periode tanggal ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($trxList as $t): ?>
                            <tr>
                                <td class="small text-muted" style="white-space: nowrap;"><?= format_tanggal($t['tanggal_waktu']) ?></td>
                                <td>
                                    <ul class="list-unstyled mb-0 small">
                                        <?php if (!empty($t['detail_transaksi']) && is_array($t['detail_transaksi'])): ?>
                                            <?php foreach ($t['detail_transaksi'] as $dt): ?>
                                                <li>
                                                    &bull; <strong><?= e($dt['nama_menu_snapshot']) ?></strong>
                                                    (<?= $dt['qty'] ?>x @<?= format_rupiah($dt['harga_satuan']) ?>)
                                                    = <span class="fw-semibold text-dark"><?= format_rupiah($dt['subtotal']) ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <li class="text-muted">-</li>
                                        <?php endif; ?>
                                    </ul>
                                </td>
                                <td class="fw-bold text-danger" style="white-space: nowrap;">-<?= format_rupiah($t['total_harga']) ?></td>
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

<div class="card card-custom">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-wallet2 text-success me-2"></i>Riwayat Top Up & Mutasi Masuk (<?= count($mutasiList) ?> Mutasi)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 170px;">Waktu (WIB)</th>
                        <th>Jenis Mutasi</th>
                        <th>Nominal Masuk</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mutasiList)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">Tidak ada riwayat penambahan saldo pada periode tanggal ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($mutasiList as $m): ?>
                            <tr>
                                <td class="small text-muted" style="white-space: nowrap;"><?= format_tanggal($m['tanggal_waktu']) ?></td>
                                <td>
                                    <?php if ($m['jenis'] === 'saldo_awal'): ?>
                                        <span class="badge bg-secondary-subtle text-secondary border">Saldo Awal</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Top Up</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold text-success">+<?= format_rupiah($m['nominal']) ?></td>
                                <td class="small text-muted"><?= e($m['keterangan'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>