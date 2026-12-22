<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/supabase.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $penghuniId    = (int) ($_POST['penghuni_id'] ?? 0);
    $izinkanKasbon = isset($_POST['izinkan_kasbon']) && $_POST['izinkan_kasbon'] == '1';
    $catatan       = trim($_POST['catatan'] ?? '');
    $menuIds       = $_POST['menu_id'] ?? [];
    $qtys          = $_POST['qty'] ?? [];

    $items = [];
    if (is_array($menuIds) && is_array($qtys)) {
        for ($i = 0; $i < count($menuIds); $i++) {
            $mId = (int) ($menuIds[$i] ?? 0);
            $qty = (int) ($qtys[$i] ?? 0);
            if ($mId > 0 && $qty > 0) {
                $items[] = [
                    'menu_id' => $mId,
                    'qty'     => $qty,
                ];
            }
        }
    }

    if ($penghuniId <= 0) {
        set_flash('danger', 'Harap pilih penghuni kos yang melakukan pembelian!');
    } elseif (empty($items)) {
        set_flash('danger', 'Harap masukkan minimal 1 menu makanan dengan jumlah (qty) minimal 1 porsi!');
    } else {
        $params = [
            'p_penghuni_id'    => $penghuniId,
            'p_items'          => $items,
            'p_izinkan_kasbon' => $izinkanKasbon,
            'p_catatan'        => $catatan,
        ];

        $res = supabase_rpc('rpc_catat_transaksi', $params);

        if ($res['ok']) {
            set_flash('success', 'Transaksi makanan berhasil dicatat dan saldo deposit penghuni telah dipotong.');
            header('Location: /admin/transaksi.php');
            exit;
        } else {
            $errorMsg = $res['error'] ?? '';
            if (strpos($errorMsg, 'SALDO_TIDAK_CUKUP') !== false) {
                set_flash('danger', 'TRANSAKSI DITOLAK: Saldo penghuni tidak mencukupi untuk pembayaran ini! Silakan centang kotak "Izinkan Kasbon (Saldo Minus)" jika diperbolehkan berhutang, atau lakukan Top Up saldo terlebih dahulu.');
            } else {
                set_flash('danger', 'Gagal memproses transaksi belanja: ' . $errorMsg);
            }
        }
    }
}

$resPenghuni = supabase_request('GET', 'penghuni?status_aktif=eq.true&order=nama_lengkap.asc');
$penghuniList = $resPenghuni['ok'] ? ($resPenghuni['data'] ?? []) : [];

$resMenu = supabase_request('GET', 'menu_makanan?status_tersedia=eq.true&order=kategori.asc,nama_menu.asc');
$menuList = $resMenu['ok'] ? ($resMenu['data'] ?? []) : [];

$resTrx = supabase_request('GET', 'transaksi?select=*,penghuni(nama_lengkap,no_kamar),detail_transaksi(*)&order=tanggal_waktu.desc&limit=10');
$trxList = $resTrx['ok'] ? ($resTrx['data'] ?? []) : [];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h3 class="fw-bold mb-1">Pencatatan Transaksi Makanan</h3>
    <p class="text-muted mb-0">Input menu makanan yang dipesan penghuni, kalkulasi otomatis, dan potong saldo deposit.</p>
</div>

<div class="card card-custom mb-4">
    <div class="card-header bg-white">
        <span class="fw-bold"><i class="bi bi-cart-plus-fill text-primary me-2"></i>Form Pemesanan Menu Makanan</span>
    </div>
    <div class="card-body">
        <form method="POST" action="/admin/transaksi.php" id="formTransaksi" autocomplete="off">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="selectPenghuni" class="form-label fw-semibold">Pilih Penghuni Kos <span class="text-danger">*</span></label>
                    <select name="penghuni_id" id="selectPenghuni" class="form-select form-select-lg" required>
                        <option value="">-- Pilih Penghuni Aktif --</option>
                        <?php foreach ($penghuniList as $p): ?>
                            <option value="<?= e($p['id']) ?>" data-saldo="<?= (float)$p['saldo_terkini'] ?>">
                                <?= e($p['nama_lengkap']) ?> (Kamar <?= e($p['no_kamar']) ?>) - Saldo: <?= format_rupiah($p['saldo_terkini']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <div class="alert alert-light border h-100 d-flex align-items-center justify-content-between p-3 mb-0" id="boxStatusSaldo" style="display: none;">
                        <div>
                            <span class="text-muted small d-block">Sisa Saldo Penghuni Terpilih</span>
                            <span class="fw-bold fs-4" id="txtSaldoPenghuni">Rp 0</span>
                        </div>
                        <div id="badgeStatusSaldo"></div>
                    </div>
                </div>
            </div>

            <div class="table-responsive mb-3">
                <table class="table table-bordered align-middle" id="tableItems">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width: 250px;">Menu Makanan / Minuman <span class="text-danger">*</span></th>
                            <th style="width: 180px;">Harga Satuan</th>
                            <th style="width: 130px;">Jumlah (Qty)</th>
                            <th style="width: 180px;">Subtotal</th>
                            <th style="width: 60px;" class="text-center">Hapus</th>
                        </tr>
                    </thead>
                    <tbody id="itemsContainer">
                        <tr class="item-row">
                            <td>
                                <select name="menu_id[]" class="form-select select-menu" required>
                                    <option value="">-- Pilih Menu --</option>
                                    <?php foreach ($menuList as $m): ?>
                                        <option value="<?= e($m['id']) ?>" data-harga="<?= (float)$m['harga'] ?>">
                                            <?= e($m['nama_menu']) ?> (<?= format_rupiah($m['harga']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input type="text" class="form-control text-harga bg-light" value="Rp 0" readonly>
                            </td>
                            <td>
                                <input type="number" name="qty[]" class="form-control input-qty" value="1" min="1" required>
                            </td>
                            <td>
                                <input type="text" class="form-control fw-bold text-subtotal bg-light" value="Rp 0" readonly>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-danger btn-sm btn-hapus-row" disabled>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3">
                                <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" id="btnTambahBaris">
                                    <i class="bi bi-plus-lg me-1"></i> + Tambah Menu Lain
                                </button>
                            </td>
                            <td colspan="2" class="bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold">Total Pembayaran:</span>
                                    <span class="fw-bold fs-5 text-primary" id="txtGrandTotal">Rp 0</span>
                                </div>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="alert alert-danger d-flex align-items-center mb-3" id="alertSaldoKurang" style="display: none;">
                <i class="bi bi-exclamation-triangle-fill fs-3 me-3"></i>
                <div>
                    <strong>Peringatan Saldo Tidak Mencukupi!</strong><br>
                    Total belanja melebihi sisa saldo penghuni ini. Jika tetap ingin melanjutkan dan mencatat sebagai hutang/kasbon, silakan centang kotak persetujuan di bawah.
                </div>
            </div>

            <div class="row align-items-center mb-4 g-3">
                <div class="col-md-7">
                    <div class="form-check p-3 bg-light rounded border ps-5">
                        <input class="form-check-input" type="checkbox" name="izinkan_kasbon" value="1" id="checkKasbon">
                        <label class="form-check-label fw-bold text-danger" for="checkKasbon">
                            Izinkan Kasbon (Saldo Minus) jika saldo deposit penghuni tidak mencukupi
                        </label>
                    </div>
                </div>
                <div class="col-md-5">
                    <input type="text" name="catatan" class="form-control py-3" placeholder="Catatan transaksi opsional (Contoh: Bungkus / Pedas)">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg fw-semibold px-4" style="background-color: #0f766e; border-color: #0f766e;">
                <i class="bi bi-check-circle me-1"></i> Simpan Transaksi & Potong Saldo
            </button>
        </form>
    </div>
</div>

<div class="card card-custom">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-clock-history text-primary me-2"></i>10 Transaksi Belanja Terakhir</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 170px;">Waktu (WIB)</th>
                        <th>Penghuni</th>
                        <th>Rincian Menu Snapshot</th>
                        <th>Total Belanja</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($trxList)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Belum ada riwayat transaksi belanja makanan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($trxList as $t): ?>
                            <tr>
                                <td class="small text-muted" style="white-space: nowrap;"><?= format_tanggal($t['tanggal_waktu']) ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($t['penghuni']['nama_lengkap'] ?? '-') ?></div>
                                    <small class="text-muted">Kamar <?= e($t['penghuni']['no_kamar'] ?? '-') ?></small>
                                </td>
                                <td>
                                    <ul class="list-unstyled mb-0 small">
                                        <?php if (!empty($t['detail_transaksi']) && is_array($t['detail_transaksi'])): ?>
                                            <?php foreach ($t['detail_transaksi'] as $dt): ?>
                                                <li>
                                                    &bull; <?= e($dt['nama_menu_snapshot']) ?>
                                                    (<?= $dt['qty'] ?>x @<?= format_rupiah($dt['harga_satuan']) ?>)
                                                    = <strong><?= format_rupiah($dt['subtotal']) ?></strong>
                                                </li>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <li class="text-muted">-</li>
                                        <?php endif; ?>
                                    </ul>
                                </td>
                                <td class="fw-bold text-dark" style="white-space: nowrap;"><?= format_rupiah($t['total_harga']) ?></td>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectPenghuni   = document.getElementById('selectPenghuni');
    const boxStatusSaldo   = document.getElementById('boxStatusSaldo');
    const txtSaldoPenghuni = document.getElementById('txtSaldoPenghuni');
    const badgeStatusSaldo = document.getElementById('badgeStatusSaldo');
    const alertSaldoKurang = document.getElementById('alertSaldoKurang');
    const txtGrandTotal    = document.getElementById('txtGrandTotal');
    const itemsContainer   = document.getElementById('itemsContainer');
    const btnTambahBaris   = document.getElementById('btnTambahBaris');

    let currentSaldo = 0;

    function formatRupiah(num) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(num);
    }

    function hitungKalkulasi() {
        let grandTotal = 0;
        const rows = itemsContainer.querySelectorAll('.item-row');

        rows.forEach(row => {
            const selectMenu   = row.querySelector('.select-menu');
            const inputQty     = row.querySelector('.input-qty');
            const textHarga    = row.querySelector('.text-harga');
            const textSubtotal = row.querySelector('.text-subtotal');

            const selectedOption = selectMenu.options[selectMenu.selectedIndex];
            const harga = selectedOption && selectedOption.value !== '' ? parseFloat(selectedOption.getAttribute('data-harga') || 0) : 0;
            const qty   = parseInt(inputQty.value) || 0;
            const subtotal = harga * qty;

            textHarga.value = formatRupiah(harga);
            textSubtotal.value = formatRupiah(subtotal);
            grandTotal += subtotal;
        });

        txtGrandTotal.textContent = formatRupiah(grandTotal);

        const selectedPenghuni = selectPenghuni.options[selectPenghuni.selectedIndex];
        if (selectedPenghuni && selectedPenghuni.value !== '') {
            if (grandTotal > currentSaldo) {
                alertSaldoKurang.style.display = 'flex';
            } else {
                alertSaldoKurang.style.display = 'none';
            }
        } else {
            alertSaldoKurang.style.display = 'none';
        }
    }

    function perbaruiTombolHapus() {
        const rows = itemsContainer.querySelectorAll('.item-row');
        rows.forEach(r => {
            const btnDel = r.querySelector('.btn-hapus-row');
            if (btnDel) {
                btnDel.disabled = (rows.length === 1);
            }
        });
    }

    selectPenghuni.addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        if (opt && opt.value !== '') {
            currentSaldo = parseFloat(opt.getAttribute('data-saldo') || 0);
            boxStatusSaldo.style.display = 'flex';
            txtSaldoPenghuni.textContent = formatRupiah(currentSaldo);

            if (currentSaldo < 0) {
                badgeStatusSaldo.innerHTML = '<span class="badge bg-danger">Kasbon</span>';
                txtSaldoPenghuni.className = 'fw-bold fs-4 text-danger';
            } else if (currentSaldo < 20000) {
                badgeStatusSaldo.innerHTML = '<span class="badge bg-warning text-dark">Saldo Tipis</span>';
                txtSaldoPenghuni.className = 'fw-bold fs-4 text-warning';
            } else {
                badgeStatusSaldo.innerHTML = '<span class="badge bg-success">Aman</span>';
                txtSaldoPenghuni.className = 'fw-bold fs-4 text-success';
            }
        } else {
            boxStatusSaldo.style.display = 'none';
            currentSaldo = 0;
        }
        hitungKalkulasi();
    });

    itemsContainer.addEventListener('change', function(e) {
        if (e.target.classList.contains('select-menu') || e.target.classList.contains('input-qty')) {
            hitungKalkulasi();
        }
    });

    itemsContainer.addEventListener('input', function(e) {
        if (e.target.classList.contains('input-qty')) {
            hitungKalkulasi();
        }
    });

    itemsContainer.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-hapus-row');
        if (btn) {
            const row = btn.closest('.item-row');
            if (itemsContainer.querySelectorAll('.item-row').length > 1) {
                row.remove();
                perbaruiTombolHapus();
                hitungKalkulasi();
            }
        }
    });

    btnTambahBaris.addEventListener('click', function() {
        const firstRow = itemsContainer.querySelector('.item-row');
        const newRow   = firstRow.cloneNode(true);

        newRow.querySelector('.select-menu').selectedIndex = 0;
        newRow.querySelector('.input-qty').value = 1;
        newRow.querySelector('.text-harga').value = 'Rp 0';
        newRow.querySelector('.text-subtotal').value = 'Rp 0';

        itemsContainer.appendChild(newRow);
        perbaruiTombolHapus();
    });

    perbaruiTombolHapus();
    hitungKalkulasi();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>