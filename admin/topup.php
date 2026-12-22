<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/supabase.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $penghuniId = $_POST['penghuni_id'] ?? '';
    $nominal    = (float) ($_POST['nominal'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (empty($penghuniId) || $nominal <= 0) {
        set_flash('danger', 'Harap pilih penghuni dan masukkan nominal top up valid (lebih dari 0)!');
    } else {
        $params = [
            'p_penghuni_id' => (int) $penghuniId,
            'p_nominal'     => $nominal,
            'p_keterangan'  => !empty($keterangan) ? $keterangan : 'Top up saldo deposit',
        ];

        $res = supabase_rpc('rpc_topup_saldo', $params);

        if ($res['ok']) {
            set_flash('success', 'Top up saldo sebesar ' . format_rupiah($nominal) . ' berhasil ditambahkan!');
            header('Location: /admin/topup.php');
            exit;
        } else {
            set_flash('danger', 'Gagal memproses top up: ' . ($res['error'] ?? 'Terjadi kesalahan sistem'));
        }
    }
}

$resPenghuni = supabase_request('GET', 'penghuni?status_aktif=eq.true&order=nama_lengkap.asc');
$penghuniList = $resPenghuni['ok'] ? ($resPenghuni['data'] ?? []) : [];

$resMutasi = supabase_request('GET', 'mutasi_saldo?select=*,penghuni(nama_lengkap,no_kamar)&order=tanggal_waktu.desc&limit=20');
$mutasiList = $resMutasi['ok'] ? ($resMutasi['data'] ?? []) : [];

$selectedPenghuniId = $_GET['penghuni_id'] ?? '';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Top Up Saldo Deposit Penghuni</h3>
    <p class="text-muted mb-0">Tambahkan saldo deposit makan penghuni kos dan pantau riwayat mutasi dana masuk.</p>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card card-custom">
            <div class="card-header bg-white">
                <span class="fw-bold"><i class="bi bi-wallet2 text-success me-2"></i>Formulir Tambah Saldo</span>
            </div>
            <div class="card-body">
                <form method="POST" action="/admin/topup.php" id="formTopup" autocomplete="off">
                    <div class="mb-3">
                        <label for="penghuni_id" class="form-label fw-semibold">Pilih Penghuni Kos <span class="text-danger">*</span></label>
                        <select name="penghuni_id" id="penghuni_id" class="form-select" required>
                            <option value="">-- Pilih Penghuni Aktif --</option>
                            <?php foreach ($penghuniList as $p): ?>
                                <option value="<?= e($p['id']) ?>"
                                        data-saldo="<?= (float)$p['saldo_terkini'] ?>"
                                        data-kamar="<?= e($p['no_kamar']) ?>"
                                        <?= $selectedPenghuniId == $p['id'] ? 'selected' : '' ?>>
                                    <?= e($p['nama_lengkap']) ?> (Kamar <?= e($p['no_kamar']) ?>) - Saldo: <?= format_rupiah($p['saldo_terkini']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="alert alert-light border p-3 mb-3 d-flex justify-content-between align-items-center" id="boxSaldo" style="display: none;">
                        <div>
                            <span class="text-muted small d-block">Saldo Saat Ini</span>
                            <span class="fw-bold fs-5" id="displaySaldo">Rp 0</span>
                        </div>
                        <div id="badgeStatusSaldo"></div>
                    </div>

                    <div class="mb-3">
                        <label for="nominal" class="form-label fw-semibold">Nominal Top Up (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="nominal" id="nominal" class="form-control form-control-lg fw-bold text-success" placeholder="0" min="1000" step="1000" required>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-quick" data-amount="20000">+20rb</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-quick" data-amount="50000">+50rb</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-quick" data-amount="100000">+100rb</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-quick" data-amount="200000">+200rb</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-quick" data-amount="500000">+500rb</button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="keterangan" class="form-label fw-semibold">Metode Pembayaran / Keterangan</label>
                        <input type="text" name="keterangan" id="keterangan" class="form-control" placeholder="Contoh: Transfer Mandiri / Tunai di Meja">
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Konfirmasi & Tambah Saldo
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-custom">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat 20 Top Up & Mutasi Masuk</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Waktu (WIB)</th>
                                <th>Penghuni</th>
                                <th>Jenis</th>
                                <th>Nominal</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($mutasiList)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Belum ada mutasi saldo deposit yang tercatat.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($mutasiList as $m): ?>
                                    <tr>
                                        <td class="small text-muted" style="white-space: nowrap;"><?= format_tanggal($m['tanggal_waktu']) ?></td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= e($m['penghuni']['nama_lengkap'] ?? '-') ?></div>
                                            <small class="text-muted">Kamar <?= e($m['penghuni']['no_kamar'] ?? '-') ?></small>
                                        </td>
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
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectPenghuni = document.getElementById('penghuni_id');
    const boxSaldo       = document.getElementById('boxSaldo');
    const displaySaldo   = document.getElementById('displaySaldo');
    const badgeStatus    = document.getElementById('badgeStatusSaldo');
    const inputNominal   = document.getElementById('nominal');
    const quickButtons   = document.querySelectorAll('.btn-quick');

    function updateSaldoView() {
        const selected = selectPenghuni.options[selectPenghuni.selectedIndex];
        if (selected && selected.value !== '') {
            const saldo = parseFloat(selected.getAttribute('data-saldo') || 0);
            boxSaldo.style.display = 'flex';
            displaySaldo.textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(saldo);

            if (saldo < 0) {
                badgeStatus.innerHTML = '<span class="badge bg-danger">Kasbon</span>';
                displaySaldo.className = 'fw-bold fs-5 text-danger';
            } else if (saldo < 20000) {
                badgeStatus.innerHTML = '<span class="badge bg-warning text-dark">Saldo Tipis</span>';
                displaySaldo.className = 'fw-bold fs-5 text-warning';
            } else {
                badgeStatus.innerHTML = '<span class="badge bg-success">Aman</span>';
                displaySaldo.className = 'fw-bold fs-5 text-success';
            }
        } else {
            boxSaldo.style.display = 'none';
        }
    }

    selectPenghuni.addEventListener('change', updateSaldoView);
    updateSaldoView();

    quickButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            inputNominal.value = this.getAttribute('data-amount');
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>