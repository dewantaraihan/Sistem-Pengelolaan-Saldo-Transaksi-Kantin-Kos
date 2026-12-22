<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/supabase.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
        $noKamar     = trim($_POST['no_kamar'] ?? '');
        $noHp        = trim($_POST['no_hp'] ?? '');
        $username    = trim($_POST['username'] ?? '');
        $password    = $_POST['password'] ?? '';
        $saldoAwal   = (float) ($_POST['saldo_awal'] ?? 0);

        if (empty($namaLengkap) || empty($noKamar) || empty($username) || empty($password)) {
            set_flash('danger', 'Nama lengkap, kamar, username, dan password wajib diisi!');
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $params = [
                'p_username'      => $username,
                'p_password_hash' => $passwordHash,
                'p_nama_lengkap'  => $namaLengkap,
                'p_no_kamar'      => $noKamar,
                'p_no_hp'         => $noHp,
                'p_saldo_awal'    => $saldoAwal,
            ];

            $res = supabase_rpc('rpc_tambah_penghuni', $params);
            if ($res['ok']) {
                set_flash('success', 'Penghuni baru "' . $namaLengkap . '" berhasil didaftarkan beserta saldo awal.');
            } else {
                set_flash('danger', 'Gagal mendaftarkan penghuni: ' . ($res['error'] ?? 'Terjadi kesalahan sistem'));
            }
        }
        header('Location: /admin/penghuni.php');
        exit;
    }

    if ($action === 'edit') {
        $penghuniId  = $_POST['penghuni_id'] ?? '';
        $userId      = $_POST['user_id'] ?? '';
        $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
        $noKamar     = trim($_POST['no_kamar'] ?? '');
        $noHp        = trim($_POST['no_hp'] ?? '');
        $statusAktif = isset($_POST['status_aktif']) && $_POST['status_aktif'] == '1';
        $newPassword = $_POST['new_password'] ?? '';

        if (empty($penghuniId) || empty($namaLengkap) || empty($noKamar)) {
            set_flash('danger', 'ID, nama lengkap, dan nomor kamar tidak boleh kosong!');
        } else {
            $payloadUpdate = [
                'nama_lengkap' => $namaLengkap,
                'no_kamar'     => $noKamar,
                'no_hp'        => $noHp,
                'status_aktif' => $statusAktif,
            ];

            $resUpdate = supabase_request('PATCH', 'penghuni?id=eq.' . rawurlencode($penghuniId), $payloadUpdate);

            if ($resUpdate['ok']) {
                if (!empty($newPassword) && !empty($userId)) {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    supabase_request('PATCH', 'users?id=eq.' . rawurlencode($userId), ['password_hash' => $newHash]);
                }
                set_flash('success', 'Data penghuni "' . $namaLengkap . '" berhasil diperbarui.');
            } else {
                set_flash('danger', 'Gagal memperbarui profil penghuni: ' . ($resUpdate['error'] ?? 'Error database'));
            }
        }
        header('Location: /admin/penghuni.php');
        exit;
    }

    if ($action === 'hapus') {
        $userId = $_POST['user_id'] ?? '';
        if (!empty($userId)) {
            $resDel = supabase_request('DELETE', 'users?id=eq.' . rawurlencode($userId));
            if ($resDel['ok']) {
                set_flash('success', 'Akun penghuni kos beserta seluruh datanya berhasil dihapus permanen.');
            } else {
                set_flash('danger', 'Gagal menghapus penghuni: ' . ($resDel['error'] ?? 'Gagal menghapus relasi database'));
            }
        }
        header('Location: /admin/penghuni.php');
        exit;
    }
}

$resPenghuni = supabase_request('GET', 'penghuni?select=*,users(username)&order=no_kamar.asc');
$penghuniList = $resPenghuni['ok'] ? ($resPenghuni['data'] ?? []) : [];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1">Manajemen Data Penghuni Kos</h3>
        <p class="text-muted mb-0">Kelola akun, kamar, nomor kontak, dan pantau saldo deposit masing-masing penghuni.</p>
    </div>
    <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahPenghuni" style="background-color: #0f766e; border-color: #0f766e;">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Penghuni Baru
    </button>
</div>

<div class="card card-custom">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-people-fill text-primary me-2"></i>Daftar Penghuni Kos (<?= count($penghuniList) ?> Orang)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nama Lengkap</th>
                        <th>Kamar</th>
                        <th>Username</th>
                        <th>WhatsApp / No HP</th>
                        <th>Saldo Awal</th>
                        <th>Saldo Terkini</th>
                        <th>Status Akun</th>
                        <th class="text-end" style="width: 110px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($penghuniList)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                Belum ada data penghuni kos. Silakan klik tombol "Tambah Penghuni Baru".
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($penghuniList as $idx => $p): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td class="fw-semibold text-dark"><?= e($p['nama_lengkap']) ?></td>
                                <td><span class="badge bg-light text-dark border">Kamar <?= e($p['no_kamar']) ?></span></td>
                                <td><code><?= e($p['users']['username'] ?? '-') ?></code></td>
                                <td>
                                    <?php if (!empty($p['no_hp'])): ?>
                                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $p['no_hp']) ?>" target="_blank" class="text-decoration-none text-success fw-semibold">
                                            <i class="bi bi-whatsapp me-1"></i><?= e($p['no_hp']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?= format_rupiah($p['saldo_awal']) ?></td>
                                <td class="fw-bold"><?= render_badge_saldo($p['saldo_terkini']) ?></td>
                                <td>
                                    <?php if ($p['status_aktif']): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditPenghuni<?= e($p['id']) ?>" title="Edit Data">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalHapusPenghuni<?= e($p['id']) ?>" title="Hapus Akun">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEditPenghuni<?= e($p['id']) ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="/admin/penghuni.php">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="penghuni_id" value="<?= e($p['id']) ?>">
                                            <input type="hidden" name="user_id" value="<?= e($p['user_id']) ?>">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Edit Profil Penghuni</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                                    <input type="text" name="nama_lengkap" class="form-control" value="<?= e($p['nama_lengkap']) ?>" required>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-semibold">Nomor Kamar <span class="text-danger">*</span></label>
                                                        <input type="text" name="no_kamar" class="form-control" value="<?= e($p['no_kamar']) ?>" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-semibold">Nomor WhatsApp / HP</label>
                                                        <input type="text" name="no_hp" class="form-control" value="<?= e($p['no_hp'] ?? '') ?>">
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Reset Password (Opsional)</label>
                                                    <input type="password" name="new_password" class="form-control" placeholder="Kosongkan jika password tidak diubah">
                                                </div>
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" name="status_aktif" value="1" id="aktifSwitch<?= e($p['id']) ?>" <?= $p['status_aktif'] ? 'checked' : '' ?>>
                                                    <label class="form-check-label fw-semibold" for="aktifSwitch<?= e($p['id']) ?>">Akun Aktif (Dapat Login & Berbelanja)</label>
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

                            <div class="modal fade" id="modalHapusPenghuni<?= e($p['id']) ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="/admin/penghuni.php">
                                            <input type="hidden" name="action" value="hapus">
                                            <input type="hidden" name="user_id" value="<?= e($p['user_id']) ?>">
                                            <div class="modal-header">
                                                <h5 class="modal-title text-danger fw-bold"><i class="bi bi-trash me-1"></i> Konfirmasi Hapus Akun</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                            </div>
                                            <div class="modal-body">
                                                Apakah Anda yakin ingin menghapus akun <strong><?= e($p['nama_lengkap']) ?></strong> (Kamar <?= e($p['no_kamar']) ?>)?
                                                <div class="alert alert-warning mt-3 small mb-0">
                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Perhatian: Penghapusan akun pengguna ini akan menghapus seluruh data mutasi saldo dan transaksi belanja secara permanen (Cascade).
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-danger">Hapus Permanen</button>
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

<div class="modal fade" id="modalTambahPenghuni" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="/admin/penghuni.php" autocomplete="off">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill text-primary me-2"></i>Pendaftaran Penghuni Kos Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" class="form-control" placeholder="Contoh: Muhammad Rizki" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Nomor Kamar <span class="text-danger">*</span></label>
                            <input type="text" name="no_kamar" class="form-control" placeholder="Contoh: A-05 / Lt. 2 No. 12" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Nomor WhatsApp / HP</label>
                            <input type="text" name="no_hp" class="form-control" placeholder="Contoh: 081234567890">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Saldo Awal Deposit (Rp)</label>
                            <input type="number" name="saldo_awal" class="form-control" value="0" min="0" step="1000" required>
                            <small class="text-muted">Akan otomatis masuk ke tabel mutasi saldo deposit awal.</small>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Username Login <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" placeholder="Contoh: rizki05" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Password Login <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold" style="background-color: #0f766e; border-color: #0f766e;">Daftarkan Penghuni</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>