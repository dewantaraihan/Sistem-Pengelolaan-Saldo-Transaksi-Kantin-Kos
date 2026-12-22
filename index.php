<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/supabase.php';

if (is_logged_in()) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: /admin/dashboard.php');
        exit;
    } else {
        header('Location: /penghuni/dashboard.php');
        exit;
    }
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi!';
    } else {
        $endpoint = 'users?username=eq.' . rawurlencode($username) . '&limit=1';
        $resUser = supabase_request('GET', $endpoint);

        if (!$resUser['ok']) {
            $error = 'Gagal menghubungi database: ' . ($resUser['error'] ?? 'Koneksi error');
        } elseif (empty($resUser['data']) || count($resUser['data']) === 0) {
            $error = 'Username atau password yang Anda masukkan salah.';
        } else {
            $user = $resUser['data'][0];

            if (!password_verify($password, $user['password_hash'])) {
                $error = 'Username atau password yang Anda masukkan salah.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'admin') {
                    $_SESSION['nama_lengkap'] = 'Pengelola Kantin';
                    set_flash('success', 'Selamat datang kembali, Pengelola!');
                    header('Location: /admin/dashboard.php');
                    exit;
                } elseif ($user['role'] === 'penghuni') {
                    $resPenghuni = supabase_request('GET', 'penghuni?user_id=eq.' . rawurlencode($user['id']) . '&limit=1');

                    if (!$resPenghuni['ok'] || empty($resPenghuni['data'])) {
                        session_destroy();
                        $error = 'Data profil penghuni tidak ditemukan dalam sistem. Hubungi pengelola.';
                    } else {
                        $penghuni = $resPenghuni['data'][0];

                        if (!$penghuni['status_aktif']) {
                            session_destroy();
                            $error = 'Akun penghuni Anda telah dinonaktifkan. Silakan hubungi pengelola kantin.';
                        } else {
                            $_SESSION['penghuni_id'] = $penghuni['id'];
                            $_SESSION['nama_lengkap'] = $penghuni['nama_lengkap'];
                            $_SESSION['no_kamar'] = $penghuni['no_kamar'];

                            set_flash('success', 'Halo ' . $penghuni['nama_lengkap'] . ', selamat datang di Kantin Kos!');
                            header('Location: /penghuni/dashboard.php');
                            exit;
                        }
                    }
                } else {
                    session_destroy();
                    $error = 'Role akun tidak dikenali dalam sistem.';
                }
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-6 col-lg-5 col-xl-4">
        <div class="card card-custom border-0 shadow">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-teal-subtle text-teal rounded-circle mb-3" style="width: 70px; height: 70px; background-color: #ccfbf1;">
                        <i class="bi bi-shop fs-1" style="color: #0f766e;"></i>
                    </div>
                    <h3 class="fw-bold mb-1">Kantin Kos</h3>
                    <p class="text-muted small">Masuk untuk mengelola saldo & transaksi kos</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center py-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                        <div class="small"><?= e($error) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/index.php" autocomplete="off">
                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" style="background-color: #0f766e; border-color: #0f766e;">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                    </button>
                </form>
            </div>
            <div class="card-footer bg-light text-center py-3 border-0">
                <small class="text-muted">Lupa password? Hubungi pengelola kantin.</small>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>