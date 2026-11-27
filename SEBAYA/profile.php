<?php
// profile.php - P-09: Profil Mahasiswa
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

require_login();
$user = current_user();

$db = get_db();
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $user['id']]);
$profile = $stmt->fetch();

$pageTitle = 'Profil Pengguna';
$errors = [];
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
            $nim = trim($_POST['nim'] ?? '');
            $fakultas = trim($_POST['fakultas'] ?? '');
            $prodi = trim($_POST['prodi'] ?? '');
            $no_hp = trim($_POST['no_hp'] ?? '');

            if (empty($nama_lengkap)) $errors[] = 'Nama lengkap wajib diisi.';
            if (empty($nim)) $errors[] = 'NIM wajib diisi.';

            if (empty($errors)) {
                $upStmt = $db->prepare("
                    UPDATE users 
                    SET nama_lengkap = :nama, nim = :nim, fakultas = :fakultas, prodi = :prodi, no_hp = :no_hp 
                    WHERE id = :id
                ");
                $upStmt->execute([
                    ':nama'     => $nama_lengkap,
                    ':nim'      => $nim,
                    ':fakultas' => $fakultas,
                    ':prodi'    => $prodi,
                    ':no_hp'    => $no_hp,
                    ':id'       => $user['id']
                ]);

                // Update session
                $_SESSION['user_nama']     = $nama_lengkap;
                $_SESSION['user_nim']      = $nim;
                $_SESSION['user_fakultas'] = $fakultas;
                $_SESSION['user_prodi']    = $prodi;

                $profile['nama_lengkap'] = $nama_lengkap;
                $profile['nim'] = $nim;
                $profile['fakultas'] = $fakultas;
                $profile['prodi'] = $prodi;
                $profile['no_hp'] = $no_hp;

                set_flash('success', 'Profil Anda berhasil diperbarui!');
                header('Location: ' . BASE_URL . '/profile.php');
                exit;
            }
        } elseif ($action === 'change_password') {
            $old_pass = $_POST['old_password'] ?? '';
            $new_pass = $_POST['new_password'] ?? '';
            $confirm_pass = $_POST['confirm_password'] ?? '';

            if (empty($old_pass) || empty($new_pass)) {
                $errors[] = 'Semua field kata sandi wajib diisi.';
            } elseif (!password_verify($old_pass, $profile['password_hash'])) {
                $errors[] = 'Kata sandi saat ini tidak sesuai.';
            } elseif (strlen($new_pass) < 6) {
                $errors[] = 'Kata sandi baru minimal 6 karakter.';
            } elseif ($new_pass !== $confirm_pass) {
                $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
            } else {
                $newHash = password_hash($new_pass, PASSWORD_DEFAULT);
                $passStmt = $db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
                $passStmt->execute([':hash' => $newHash, ':id' => $user['id']]);

                set_flash('success', 'Kata sandi Anda berhasil diperbarui!');
                header('Location: ' . BASE_URL . '/profile.php');
                exit;
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="bg-light py-4 border-bottom mb-4">
    <div class="container">
        <h2 class="fw-bold text-primary mb-1">Pengaturan Profil Pengguna</h2>
        <p class="text-muted mb-0">Kelola informasi data diri dan keamanan akun SEBAYA Anda.</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Form Edit Profil -->
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                    <i class="bi bi-person-circle me-2"></i> Data Diri Mahasiswa
                </h5>

                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label fw-semibold small">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama_lengkap" value="<?= e($profile['nama_lengkap']) ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold small">NIM</label>
                            <input type="text" class="form-control" name="nim" value="<?= e($profile['nim']) ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Alamat Email (Akun)</label>
                            <input type="email" class="form-control bg-light" value="<?= e($profile['email']) ?>" readonly>
                            <div class="form-text small">Email akun tidak dapat diubah secara mandiri.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">No. HP / WhatsApp</label>
                            <input type="text" class="form-control" name="no_hp" value="<?= e($profile['no_hp']) ?>" placeholder="0812xxxxxxxx">
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Fakultas</label>
                            <input type="text" class="form-control" name="fakultas" value="<?= e($profile['fakultas']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Program Studi</label>
                            <input type="text" class="form-control" name="prodi" value="<?= e($profile['prodi']) ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary-sebaya px-4">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                    </button>
                </form>
            </div>

            <!-- Form Ganti Password -->
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                    <i class="bi bi-shield-lock me-2"></i> Keamanan & Kata Sandi
                </h5>

                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Kata Sandi Saat Ini</label>
                        <input type="password" class="form-control" name="old_password" required>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Kata Sandi Baru</label>
                            <input type="password" class="form-control" name="new_password" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-key me-1"></i> Perbarui Kata Sandi
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

