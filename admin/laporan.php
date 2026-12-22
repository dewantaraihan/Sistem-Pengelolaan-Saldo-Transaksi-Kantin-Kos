<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/supabase.php';

require_role('admin');

$tab = $_GET['tab'] ?? 'mode1';

$defaultTglMulai   = date('Y-m-01');
$defaultTglSelesai = date('Y-m-d');

$tglMulai   = $_GET['tgl_mulai'] ?? $defaultTglMulai;
$tglSelesai = $_GET['tgl_selesai'] ?? $defaultTglSelesai;
$penghuniId = $_GET['penghuni_id'] ?? '';

$resPenghuniAll = supabase_request('GET', 'penghuni?select=*&order=nama_lengkap.asc');
$penghuniList = $resPenghuniAll['ok'] ? ($resPenghuniAll['data'] ?? []) : [];

$isoMulai   = $tglMulai . 'T00:00:00';
$isoSelesai = $tglSelesai . 'T23:59:59';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="print-header">
    <h2 class="mb-1 fw-bold">KANTIN KOS</h2>
    <p class="mb-0">Laporan Keuangan & Pengelolaan Saldo Transaksi Warung Kos</p>
    <small class="text-muted">
        Periode Laporan: <?= date('d/m/Y', strtotime($tglMulai)) ?> s/d <?= date('d/m/Y', strtotime($tglSelesai)) ?> | Dicetak pada: <?= date('d/m/Y, H:i') ?> WIB
    </small>
</div>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3 gap-2 no-print">
    <div>
        <h3 class="fw-bold mb-1">Laporan & Rekapitulasi Keuangan</h3>
        <p class="text-muted mb-0">Audit rincian transaksi belanja, riwayat deposit, dan rekapitulasi saldo akhir.</p>
    </div>
    <button type="button" class="btn btn-outline-dark fw-semibold" onclick="window.print()">
        <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF
    </button>
</div>

<ul class="nav nav-tabs mb-4 no-print">
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'mode1' ? 'active fw-bold text-primary' : '' ?>" href="/admin/laporan.php?tab=mode1">
            <i class="bi bi-person-lines-fill me-1"></i> Mode 1: Riwayat Transaksi & Mutasi per Penghuni
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'mode2' ? 'active fw-bold text-primary' : '' ?>" href="/admin/laporan.php?tab=mode2">
            <i class="bi bi-table me-1"></i> Mode 2: Rekapitulasi Keuangan Seluruh Penghuni
        </a>
    </li>
</ul>

<?php if ($tab === 'mode1'): ?>
    <div class="card card-custom filter-card mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="/admin/laporan.php" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="mode1">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Pilih Penghuni Kos <span class="text-danger">*</span></label>
                    <select name="penghuni_id" class="form-select" required>
                        <option value="">-- Pilih Penghuni --</option>
                        <?php foreach ($penghuniList as $p): ?>
                            <option value="<?= e($p['id']) ?>" <?= $penghuniId == $p['id'] ? 'selected' : '' ?>>
                                <?= e($p['nama_lengkap']) ?> (Kamar <?= e($p['no_kamar']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tanggal Mulai</label>
                    <input type="date" name="tgl_mulai" class="form-control" value="<?= e($tglMulai) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tanggal Selesai</label>
                    <input type="date" name="tgl_selesai" class="form-control" value="<?= e($tglSelesai) ?>" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background-color: #0f766e; border-color: #0f766e;">
                        <i class="bi bi-filter me-1"></i> Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($penghuniId)): ?>
        <?php
        $resCurrentP = supabase_request('GET', 'penghuni?id=eq.' . rawurlencode($penghuniId) . '&limit=1');
        $currentP = ($resCurrentP['ok'] && !empty($resCurrentP['data'])) ? $resCurrentP['data'][0] : null;

        $resMutasiPeriode = supabase_request('GET', 'mutasi_saldo?penghuni_id=eq.' . rawurlencode($penghuniId) . '&tanggal_waktu=gte.' . rawurlencode($isoMulai) . '&tanggal_waktu=lte.' . rawurlencode($isoSelesai) . '&order=tanggal_waktu.asc');
        $mutasiPeriode = $resMutasiPeriode['ok'] ? ($resMutasiPeriode['data'] ?? []) : [];

        $resTrxPeriode = supabase_request('GET', 'transaksi?penghuni_id=eq.' . rawurlencode($penghuniId) . '&tanggal_waktu=gte.' . rawurlencode($isoMulai) . '&tanggal_waktu=lte.' . rawurlencode($isoSelesai) . '&select=*,detail_transaksi(*)&order=tanggal_waktu.asc');
        $trxPeriode = $resTrxPeriode['ok'] ? ($resTrxPeriode['data'] ?? []) : [];

        $totalTopupPeriode = 0;
        foreach ($mutasiPeriode as $m) {
            if ($m['jenis'] === 'topup') {
                $totalTopupPeriode += (float) $m['nominal'];
            }
        }

        $totalBelanjaPeriode = 0;
        foreach ($trxPeriode as $t) {
            $totalBelanjaPeriode += (float) $t['total_harga'];
        }
        ?>

        <?php if ($currentP): ?>
            <div class="card card-custom mb-4">
                <div class="card-body">
                    <div class="row align-items-center mb-3">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <h4 class="fw-bold mb-1"><?= e($currentP['nama_lengkap']) ?></h4>
                            <p class="text-muted mb-0">Nomor Kamar: <strong>Kamar <?= e($currentP['no_kamar']) ?></strong> | WhatsApp: <?= e($currentP['no_hp'] ?? '-') ?></p>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <span class="text-muted small d-block">Sisa Saldo Terkini</span>
                            <span class="fs-4 fw-bold me-2"><?= format_rupiah($currentP['saldo_terkini']) ?></span>
                            <?= render_badge_saldo($currentP['saldo_terkini']) ?>
                        </div>
                    </div>
                    <hr>
                    <div class="row text-center g-2">
                        <div class="col-4">
                            <small class="text-muted text-uppercase fw-semibold">Saldo Awal Terdaftar</small>
                            <h6 class="fw-bold mt-1 text-dark"><?= format_rupiah($currentP['saldo_awal']) ?></h6>
                        </div>
                        <div class="col-4">
                            <small class="text-muted text-uppercase fw-semibold">Top Up Pada Periode Ini</small>
                            <h6 class="fw-bold text-success mt-1">+<?= format_rupiah($totalTopupPeriode) ?></h6>
                        </div>
                        <div class="col-4">
                            <small class="text-muted text-uppercase fw-semibold">Total Belanja Pada Periode Ini</small>
                            <h6 class="fw-bold text-danger mt-1">-<?= format_rupiah($totalBelanjaPeriode) ?></h6>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-custom mb-4">
                <div class="card-header bg-white">
                    <span class="fw-bold"><i class="bi bi-wallet2 text-success me-2"></i>Riwayat Top Up & Mutasi Saldo Masuk</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Waktu (WIB)</th>
                                    <th>Jenis Mutasi</th>
                                    <th>Nominal</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($mutasiPeriode)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-muted">Tidak ada mutasi saldo dalam rentang tanggal ini.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($mutasiPeriode as $m): ?>
                                        <tr>
                                            <td style="white-space: nowrap;"><?= format_tanggal($m['tanggal_waktu']) ?></td>
                                            <td>
                                                <?php if ($m['jenis'] === 'saldo_awal'): ?>
                                                    <span class="badge bg-secondary-subtle text-secondary border">Saldo Awal</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Top Up</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-bold text-success">+<?= format_rupiah($m['nominal']) ?></td>
                                            <td><?= e($m['keterangan'] ?? '-') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card card-custom mb-4">
                <div class="card-header bg-white">
                    <span class="fw-bold"><i class="bi bi-cart-check-fill text-primary me-2"></i>Riwayat Transaksi Belanja Makanan</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Waktu (WIB)</th>
                                    <th>Rincian Menu Snapshot</th>
                                    <th>Total Bayar</th>
                                    <th>Status</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($trxPeriode)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-3 text-muted">Tidak ada transaksi makanan dalam rentang tanggal ini.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($trxPeriode as $t): ?>
                                        <tr>
                                            <td style="white-space: nowrap;"><?= format_tanggal($t['tanggal_waktu']) ?></td>
                                            <td>
                                                <ul class="list-unstyled mb-0 small">
                                                    <?php foreach ($t['detail_transaksi'] as $dt): ?>
                                                        <li>
                                                            &bull; <?= e($dt['nama_menu_snapshot']) ?>
                                                            (<?= $dt['qty'] ?>x @<?= format_rupiah($dt['harga_satuan']) ?>)
                                                            = <strong><?= format_rupiah($dt['subtotal']) ?></strong>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </td>
                                            <td class="fw-bold text-danger">-<?= format_rupiah($t['total_harga']) ?></td>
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
        <?php endif; ?>
    <?php else: ?>
        <div class="alert alert-info text-center py-4">
            <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
            Silakan pilih penghuni kos dan rentang tanggal untuk menampilkan riwayat mutasi serta rincian belanjanya.
        </div>
    <?php endif; ?>

<?php else: ?>
    <div class="card card-custom filter-card mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="/admin/laporan.php" class="row g-3 align-items-end">
                <input type="hidden" name="tab" value="mode2">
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
                        <i class="bi bi-filter me-1"></i> Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php
    $resMutasiAll = supabase_request('GET', 'mutasi_saldo?tanggal_waktu=gte.' . rawurlencode($isoMulai) . '&tanggal_waktu=lte.' . rawurlencode($isoSelesai));
    $mutasiAll = $resMutasiAll['ok'] ? ($resMutasiAll['data'] ?? []) : [];

    $resTrxAll = supabase_request('GET', 'transaksi?tanggal_waktu=gte.' . rawurlencode($isoMulai) . '&tanggal_waktu=lte.' . rawurlencode($isoSelesai));
    $trxAll = $resTrxAll['ok'] ? ($resTrxAll['data'] ?? []) : [];

    $rekapTopupPerPenghuni = [];
    $totalSetoranPeriode = 0;
    foreach ($mutasiAll as $m) {
        $pId = $m['penghuni_id'];
        $nom = (float) $m['nominal'];
        if ($m['jenis'] === 'topup') {
            $rekapTopupPerPenghuni[$pId] = ($rekapTopupPerPenghuni[$pId] ?? 0) + $nom;
            $totalSetoranPeriode += $nom;
        }
    }

    $rekapBelanjaPerPenghuni = [];
    $totalOmzetPeriode = 0;
    foreach ($trxAll as $t) {
        $pId = $t['penghuni_id'];
        $tot = (float) $t['total_harga'];
        $rekapBelanjaPerPenghuni[$pId] = ($rekapBelanjaPerPenghuni[$pId] ?? 0) + $tot;
        $totalOmzetPeriode += $tot;
    }

    $totalSaldoMengendapPositif = 0;
    $totalPiutangKasbonMinus    = 0;
    foreach ($penghuniList as $p) {
        $saldo = (float) $p['saldo_terkini'];
        if ($saldo > 0) {
            $totalSaldoMengendapPositif += $saldo;
        } else {
            $totalPiutangKasbonMinus += abs($saldo);
        }
    }
    ?>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card card-stat h-100 p-3">
                <span class="text-muted small fw-semibold text-uppercase">Total Setoran / Top Up</span>
                <h4 class="fw-bold text-success mb-0 mt-1"><?= format_rupiah($totalSetoranPeriode) ?></h4>
                <small class="text-muted">Dana masuk dalam periode</small>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card card-stat h-100 p-3">
                <span class="text-muted small fw-semibold text-uppercase">Total Omzet Belanja</span>
                <h4 class="fw-bold text-primary mb-0 mt-1"><?= format_rupiah($totalOmzetPeriode) ?></h4>
                <small class="text-muted">Total konsumsi makanan</small>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card card-stat h-100 p-3">
                <span class="text-muted small fw-semibold text-uppercase">Saldo Bersih Mengendap</span>
                <h4 class="fw-bold text-info mb-0 mt-1"><?= format_rupiah($totalSaldoMengendapPositif) ?></h4>
                <small class="text-muted">Total deposit aktif penghuni</small>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card card-stat h-100 p-3">
                <span class="text-muted small fw-semibold text-uppercase">Total Piutang Kasbon</span>
                <h4 class="fw-bold text-danger mb-0 mt-1"><?= format_rupiah($totalPiutangKasbonMinus) ?></h4>
                <small class="text-danger fw-semibold">Hutang belum terbayar</small>
            </div>
        </div>
    </div>

    <div class="card card-custom">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-bold"><i class="bi bi-file-earmark-spreadsheet-fill text-success me-2"></i>Rekap Saldo Akhir Seluruh Penghuni</span>
            <span class="badge bg-secondary"><?= count($penghuniList) ?> Orang Terdaftar</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Nama Penghuni</th>
                            <th>Kamar</th>
                            <th>Saldo Awal</th>
                            <th>Top Up Periode</th>
                            <th>Belanja Periode</th>
                            <th>Saldo Terkini</th>
                            <th>Status Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($penghuniList)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">Belum ada data penghuni.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($penghuniList as $idx => $p): ?>
                                <?php
                                $nominalTopup   = $rekapTopupPerPenghuni[$p['id']] ?? 0;
                                $nominalBelanja = $rekapBelanjaPerPenghuni[$p['id']] ?? 0;
                                ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td class="fw-semibold text-dark"><?= e($p['nama_lengkap']) ?></td>
                                    <td><span class="badge bg-light text-dark border">Kamar <?= e($p['no_kamar']) ?></span></td>
                                    <td class="text-muted"><?= format_rupiah($p['saldo_awal']) ?></td>
                                    <td class="text-success fw-semibold">
                                        <?= $nominalTopup > 0 ? '+' . format_rupiah($nominalTopup) : '-' ?>
                                    </td>
                                    <td class="text-danger fw-semibold">
                                        <?= $nominalBelanja > 0 ? '-' . format_rupiah($nominalBelanja) : '-' ?>
                                    </td>
                                    <td class="fw-bold"><?= format_rupiah($p['saldo_terkini']) ?></td>
                                    <td><?= render_badge_saldo($p['saldo_terkini']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>