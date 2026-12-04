<?php
// register.php - P-02: Pendaftaran Akun Mahasiswa
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$pageTitle = 'Pendaftaran Akun Mahasiswa';
$errors = [];
$nama_lengkap = '';
$nim = '';
$email = '';
$fakultas = '';
$prodi = '';
$no_hp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $nim = trim($_POST['nim'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $fakultas = trim($_POST['fakultas'] ?? '');
        $prodi = trim($_POST['prodi'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        if (empty($nama_lengkap)) $errors[] = 'Nama lengkap wajib diisi.';
        if (empty($nim)) $errors[] = 'Nomor Induk Mahasiswa (NIM) wajib diisi.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Alamat email valid wajib diisi.';
        } elseif (!is_sebaya_email($email)) {
            $errors[] = 'Pendaftaran wajib menggunakan email resmi dengan domain @sebaya.ac.id.';
        }
        if (empty($fakultas)) $errors[] = 'Fakultas wajib diisi.';
        if (empty($prodi)) $errors[] = 'Program Studi wajib diisi.';
        if (empty($no_hp)) $errors[] = 'Nomor HP/WhatsApp aktif wajib diisi.';
        if (strlen($password) < 6) $errors[] = 'Kata sandi minimal terdiri dari 6 karakter.';
        if ($password !== $password_confirm) $errors[] = 'Konfirmasi kata sandi tidak cocok.';

        if (empty($errors)) {
            $db = get_db();
            // Cek duplikasi email
            $stmt = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = 'Alamat email ini sudah terdaftar. Silakan gunakan email lain atau langsung masuk.';
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $insertStmt = $db->prepare("
                    INSERT INTO users (nama_lengkap, email, password_hash, role, nim, fakultas, prodi, no_hp, status_akun)
                    VALUES (:nama, :email, :pass, 'mahasiswa', :nim, :fakultas, :prodi, :no_hp, 'aktif')
                ");
                $insertStmt->execute([
                    ':nama'     => $nama_lengkap,
                    ':email'    => $email,
                    ':pass'     => $password_hash,
                    ':nim'      => $nim,
                    ':fakultas' => $fakultas,
                    ':prodi'    => $prodi,
                    ':no_hp'    => $no_hp
                ]);

                $newUserId = $db->lastInsertId();
                $newUser = [
                    'id'           => $newUserId,
                    'nama_lengkap' => $nama_lengkap,
                    'email'        => $email,
                    'role'         => 'mahasiswa',
                    'nim'          => $nim,
                    'fakultas'     => $fakultas,
                    'prodi'        => $prodi
                ];
                login_user($newUser);
                set_flash('success', 'Pendaftaran akun mahasiswa berhasil! Selamat datang di SEBAYA.');
                header('Location: ' . BASE_URL . '/index.php');
                exit;
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="card card-sebaya border-0 shadow p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="badge bg-primary px-3 py-2 fs-6 mb-2">
                        <i class="bi bi-person-plus-fill me-1"></i> Registrasi
                    </span>
                    <h3 class="fw-bold mb-1">Pendaftaran Akun Mahasiswa</h3>
                    <p class="text-muted small">Lengkapi data diri Anda untuk mengajukan beasiswa di SEBAYA</p>
                </div>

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

                <form method="POST" action="">
                    <?= csrf_field() ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label for="nama_lengkap" class="form-label fw-semibold small">Nama Lengkap Sesuai KTM <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($nama_lengkap) ?>" placeholder="Contoh: Budi Pratama Wijaya" required>
                        </div>
                        <div class="col-md-5">
                            <label for="nim" class="form-label fw-semibold small">Nomor Induk Mahasiswa (NIM) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nim" name="nim" value="<?= e($nim) ?>" placeholder="Contoh: 230101001" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold small">Alamat Email Aktif <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="mahasiswa@sebaya.ac.id" pattern="[^@\s]+@[sS][eE][bB][aA][yY][aA]\.[aA][cC]\.[iI][dD]" title="Wajib menggunakan email resmi dengan domain @sebaya.ac.id" required>
                            <div class="form-text small">Wajib menggunakan email resmi <strong>@sebaya.ac.id</strong>.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="no_hp" class="form-label fw-semibold small">Nomor WhatsApp / HP <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="no_hp" name="no_hp" value="<?= e($no_hp) ?>" placeholder="0812xxxxxxxx" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="fakultas" class="form-label fw-semibold small">Fakultas <span class="text-danger">*</span></label>
                            <select class="form-select" id="fakultas" name="fakultas" required>
                                <option value="">-- Pilih Fakultas --</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="prodi" class="form-label fw-semibold small">Program Studi <span class="text-danger">*</span></label>
                            <select class="form-select" id="prodi" name="prodi" required disabled>
                                <option value="">-- Pilih Fakultas Terlebih Dahulu --</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold small">Kata Sandi (Min. 6 Karakter) <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirm" class="form-label fw-semibold small">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="••••••••" required>
                        </div>
                    </div>

                    <div class="form-check mb-4 small">
                        <input class="form-check-input" type="checkbox" id="termsCheck" required>
                        <label class="form-check-label text-muted" for="termsCheck">
                            Saya menyatakan bahwa data yang saya masukkan adalah benar, absah, dan bersedia mempertanggungjawabkannya sesuai ketentuan universitas.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary-sebaya w-100 py-2">
                        <i class="bi bi-person-check-fill me-2"></i> Daftarkan Akun Saya
                    </button>
                </form>

                <div class="text-center small text-muted border-top pt-3 mt-4">
                    Sudah memiliki akun? <a href="<?= BASE_URL ?>/login.php" class="fw-bold text-decoration-none">Masuk di Sini</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script>
(function() {
    const dataProdi = {
        "Fakultas Ilmu Komputer": ["Teknik Informatika", "Sistem Informasi", "Ilmu Komputer", "Desain Komunikasi Visual"],
        "Fakultas Ekonomi dan Bisnis": ["Manajemen", "Akuntansi", "Ekonomi Pembangunan", "Bisnis Digital"],
        "Fakultas Teknik": ["Teknik Elektro", "Teknik Sipil", "Teknik Mesin", "Arsitektur", "Teknik Industri"],
        "Fakultas Kedokteran": ["Kedokteran Umum", "Ilmu Keperawatan", "Farmasi", "Kesehatan Masyarakat"],
        "Fakultas Hukum": ["Ilmu Hukum"],
        "Fakultas Ilmu Sosial & Politik": ["Ilmu Komunikasi", "Hubungan Internasional", "Administrasi Publik", "Sosiologi"],
        "Fakultas Matematika & IPA": ["Statistika", "Matematika", "Biologi", "Kimia", "Fisika"],
        "Fakultas Pertanian": ["Agroteknologi", "Agribisnis", "Teknologi Pangan"],
        "Fakultas Psikologi": ["Psikologi"],
        "Fakultas Ilmu Budaya": ["Sastra Inggris", "Sastra Indonesia", "Sejarah"]
    };

    const fakSelect = document.getElementById('fakultas');
    const prodiSelect = document.getElementById('prodi');
    const oldFak = <?= json_encode($fakultas) ?>;
    const oldProdi = <?= json_encode($prodi) ?>;

    Object.keys(dataProdi).forEach(fak => {
        const opt = document.createElement('option');
        opt.value = fak;
        opt.textContent = fak;
        if (fak === oldFak) opt.selected = true;
        fakSelect.appendChild(opt);
    });

    function populateProdi(selectedFak, selectedProdi = '') {
        prodiSelect.innerHTML = '';
        if (!selectedFak || !dataProdi[selectedFak]) {
            prodiSelect.disabled = true;
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = '-- Pilih Fakultas Terlebih Dahulu --';
            prodiSelect.appendChild(opt);
            return;
        }
        prodiSelect.disabled = false;
        const defOpt = document.createElement('option');
        defOpt.value = '';
        defOpt.textContent = '-- Pilih Program Studi --';
        prodiSelect.appendChild(defOpt);

        dataProdi[selectedFak].forEach(p => {
            const opt = document.createElement('option');
            opt.value = p;
            opt.textContent = p;
            if (p === selectedProdi) opt.selected = true;
            prodiSelect.appendChild(opt);
        });
    }

    fakSelect.addEventListener('change', function() {
        populateProdi(this.value);
    });

    if (oldFak) {
        populateProdi(oldFak, oldProdi);
    }
})();
</script>

