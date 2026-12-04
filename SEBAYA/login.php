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
        } elseif (!is_sebaya_email($email)) {
            $errors[] = 'Login wajib menggunakan email resmi dengan domain @sebaya.ac.id.';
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
                            <input type="email" class="form-control border-start-0" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@sebaya.ac.id" pattern="[^@\s]+@[sS][eE][bB][aA][yY][aA]\.[aA][cC]\.[iI][dD]" title="Wajib menggunakan email resmi dengan domain @sebaya.ac.id" required autofocus>
                        </div>
                        <div class="form-text small">Wajib menggunakan akun email <strong>@sebaya.ac.id</strong>.</div>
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

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
