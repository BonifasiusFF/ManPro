<?php
// login.php - P-03: Halaman Masuk Akun (Modernized UI/UX)
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    $user = current_user();
    if ($user['role'] === 'admin') {
        header('Location: ' . BASE_URL . '/admin/index.php');
    } else {
        header('Location: ' . BASE_URL . '/scholarships.php');
    }
    exit;
}

$pageTitle = 'Masuk Akun';
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email)) {
            $errors[] = 'Alamat email wajib diisi.';
        }
        if (empty($password)) {
            $errors[] = 'Kata sandi wajib diisi.';
        }

        if (empty($errors)) {
            $db = get_db();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                if ($user['status_akun'] !== 'aktif') {
                    $errors[] = 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin pengelola beasiswa.';
                } else {
                    login_user($user);
                    set_flash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');

                    if ($user['role'] === 'admin') {
                        header('Location: ' . BASE_URL . '/admin/index.php');
                    } else {
                        header('Location: ' . BASE_URL . '/scholarships.php');
                    }
                    exit;
                }
            } else {
                $errors[] = 'Alamat email atau kata sandi yang Anda masukkan salah.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5 my-3">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card card-sebaya border-0 shadow-lg p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="brand-badge mb-3 d-inline-flex" style="background: var(--primary-gradient); color: white; padding: 6px 14px; border-radius: 12px; font-weight: 800; font-size: 0.95rem;">
                        <i class="bi bi-mortarboard-fill me-1"></i> SEBAYA
                    </span>
                    <h3 class="fw-bold mb-1 text-primary">Masuk ke Portal</h3>
                    <p class="text-muted small">Sistem Beasiswa & Bantuan Biaya Universitas</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show small rounded-3" role="alert">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <?= csrf_field() ?>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold small text-muted">Email Pengguna</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control border-start-0" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@sebaya.ac.id" required autofocus>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold small text-muted">Kata Sandi</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="••••••••" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary-sebaya w-100 py-2 mb-3">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Masuk Sekarang
                    </button>
                </form>

                <div class="text-center small text-muted border-top pt-3">
                    Belum memiliki akun mahasiswa? <a href="<?= BASE_URL ?>/register.php" class="fw-bold text-primary text-decoration-none">Daftar Akun Baru</a>
                </div>

                <!-- Demo Credentials Box -->
                <div class="mt-4 p-3 bg-light rounded-4 border border-light-subtle small">
                    <div class="fw-bold text-secondary mb-2 d-flex align-items-center gap-1">
                        <i class="bi bi-info-circle-fill text-primary"></i> Akun Uji Coba Demo:
                    </div>
                    <div class="d-flex flex-column gap-2">
                        <div class="d-flex justify-content-between align-items-center bg-white p-2 rounded-3 border">
                            <div>
                                <span class="badge bg-primary">Admin</span>
                                <span class="ms-1 fw-semibold">admin@sebaya.ac.id</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 rounded-pill" onclick="fillLogin('admin@sebaya.ac.id', 'admin123')">Gunakan</button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center bg-white p-2 rounded-3 border">
                            <div>
                                <span class="badge bg-success">Mahasiswa</span>
                                <span class="ms-1 fw-semibold">mahasiswa@sebaya.ac.id</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success py-1 px-2 rounded-pill" onclick="fillLogin('mahasiswa@sebaya.ac.id', 'mhs123')">Gunakan</button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
function fillLogin(email, pass) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = pass;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
