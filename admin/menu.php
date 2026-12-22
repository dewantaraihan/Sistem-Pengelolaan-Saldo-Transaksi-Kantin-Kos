<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/supabase.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $namaMenu  = trim($_POST['nama_menu'] ?? '');
        $kategori  = trim($_POST['kategori'] ?? 'Makanan');
        $harga     = (float) ($_POST['harga'] ?? 0);
        $tersedia  = isset($_POST['status_tersedia']) && $_POST['status_tersedia'] == '1';

        if (empty($namaMenu) || $harga <= 0) {
            set_flash('danger', 'Nama menu dan nominal harga valid wajib diisi!');
        } else {
            $payload = [
                'nama_menu'       => $namaMenu,
                'kategori'        => $kategori,
                'harga'           => $harga,
                'status_tersedia' => $tersedia,
            ];

            $res = supabase_request('POST', 'menu_makanan', $payload);
            if ($res['ok']) {
                set_flash('success', 'Menu "' . $namaMenu . '" berhasil ditambahkan ke katalog.');
            } else {
                set_flash('danger', 'Gagal menambahkan menu: ' . ($res['error'] ?? 'Terjadi kesalahan sistem'));
            }
        }
        header('Location: /admin/menu.php');
        exit;
    }

    if ($action === 'edit') {
        $menuId    = $_POST['menu_id'] ?? '';
        $namaMenu  = trim($_POST['nama_menu'] ?? '');
        $kategori  = trim($_POST['kategori'] ?? 'Makanan');
        $harga     = (float) ($_POST['harga'] ?? 0);
        $tersedia  = isset($_POST['status_tersedia']) && $_POST['status_tersedia'] == '1';

        if (empty($menuId) || empty($namaMenu) || $harga <= 0) {
            set_flash('danger', 'ID, nama menu, dan harga valid wajib diisi!');
        } else {
            $payload = [
                'nama_menu'       => $namaMenu,
                'kategori'        => $kategori,
                'harga'           => $harga,
                'status_tersedia' => $tersedia,
            ];

            $res = supabase_request('PATCH', 'menu_makanan?id=eq.' . rawurlencode($menuId), $payload);
            if ($res['ok']) {
                set_flash('success', 'Perubahan pada menu "' . $namaMenu . '" berhasil disimpan.');
            } else {
                set_flash('danger', 'Gagal memperbarui menu: ' . ($res['error'] ?? 'Terjadi kesalahan'));
            }
        }
        header('Location: /admin/menu.php');
        exit;
    }

    if ($action === 'hapus') {
        $menuId = $_POST['menu_id'] ?? '';
        if (!empty($menuId)) {
            $res = supabase_request('DELETE', 'menu_makanan?id=eq.' . rawurlencode($menuId));
            if ($res['ok']) {
                set_flash('success', 'Item menu berhasil dihapus dari daftar.');
            } else {
                set_flash('danger', 'Menu ini tidak dapat dihapus karena sudah memiliki riwayat pada transaksi makanan yang pernah dicatat.');
            }
        }
        header('Location: /admin/menu.php');
        exit;
    }
}

$resMenu = supabase_request('GET', 'menu_makanan?select=*&order=kategori.asc,nama_menu.asc');
$menuList = $resMenu['ok'] ? ($resMenu['data'] ?? []) : [];

$kategoriList = ['Makanan', 'Lauk', 'Sayur', 'Minuman', 'Camilan', 'Lainnya'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1">Daftar Menu Warung Kos</h3>
        <p class="text-muted mb-0">Kelola katalog makanan, minuman, harga satuan, dan status ketersediaan dapur.</p>
    </div>
    <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahMenu" style="background-color: #0f766e; border-color: #0f766e;">
        <i class="bi bi-plus-circle me-1"></i> Tambah Menu Baru
    </button>
</div>

<div class="card card-custom">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-egg-fried text-warning me-2"></i>Katalog Menu Tersedia (<?= count($menuList) ?> Item)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th>Harga Satuan</th>
                        <th>Status Stok</th>
                        <th class="text-end" style="width: 110px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($menuList)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Belum ada menu makanan yang terdaftar. Silakan klik tombol "Tambah Menu Baru".
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($menuList as $idx => $m): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td class="fw-bold text-dark"><?= e($m['nama_menu']) ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <?= e($m['kategori']) ?>
                                    </span>
                                </td>
                                <td class="fw-bold text-success"><?= format_rupiah($m['harga']) ?></td>
                                <td>
                                    <?php if ($m['status_tersedia']): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-check2 me-1"></i>Tersedia
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                            <i class="bi bi-x me-1"></i>Habis
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditMenu<?= e($m['id']) ?>" title="Edit Menu">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalHapusMenu<?= e($m['id']) ?>" title="Hapus Menu">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEditMenu<?= e($m['id']) ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="/admin/menu.php">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="menu_id" value="<?= e($m['id']) ?>">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Edit Menu Makanan</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Nama Menu <span class="text-danger">*</span></label>
                                                    <input type="text" name="nama_menu" class="form-control" value="<?= e($m['nama_menu']) ?>" required>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                                                        <select name="kategori" class="form-select" required>
                                                            <?php foreach ($kategoriList as $kat): ?>
                                                                <option value="<?= e($kat) ?>" <?= $m['kategori'] === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-semibold">Harga Satuan (Rp) <span class="text-danger">*</span></label>
                                                        <input type="number" name="harga" class="form-control" value="<?= e($m['harga']) ?>" min="500" step="500" required>
                                                    </div>
                                                </div>
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" name="status_tersedia" value="1" id="switchMenu<?= e($m['id']) ?>" <?= $m['status_tersedia'] ? 'checked' : '' ?>>
                                                    <label class="form-check-label fw-semibold" for="switchMenu<?= e($m['id']) ?>">Menu Tersedia untuk Dijual</label>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-primary" style="background-color: #0f766e; border-color: #0f766e;">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="modalHapusMenu<?= e($m['id']) ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="/admin/menu.php">
                                            <input type="hidden" name="action" value="hapus">
                                            <input type="hidden" name="menu_id" value="<?= e($m['id']) ?>">
                                            <div class="modal-header">
                                                <h5 class="modal-title text-danger fw-bold"><i class="bi bi-trash me-1"></i> Hapus Menu</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                            </div>
                                            <div class="modal-body">
                                                Apakah Anda yakin ingin menghapus menu <strong><?= e($m['nama_menu']) ?></strong>?
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-danger">Hapus Menu</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahMenu" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="/admin/menu.php" autocomplete="off">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary me-2"></i>Tambah Menu Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Menu <span class="text-danger">*</span></label>
                        <input type="text" name="nama_menu" class="form-control" placeholder="Contoh: Ayam Bakar Madu" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select name="kategori" class="form-select" required>
                                <?php foreach ($kategoriList as $kat): ?>
                                    <option value="<?= e($kat) ?>"><?= e($kat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Harga Satuan (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="harga" class="form-control" placeholder="15000" min="500" step="500" required>
                        </div>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="status_tersedia" value="1" id="switchMenuBaru" checked>
                        <label class="form-check-label fw-semibold" for="switchMenuBaru">Langsung Tersedia untuk Dijual</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold" style="background-color: #0f766e; border-color: #0f766e;">Simpan Menu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>