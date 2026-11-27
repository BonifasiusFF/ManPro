<?php
// admin/scholarship_form.php - A-03: Form Program Beasiswa (Tambah / Edit)
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');
$user = current_user();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = ($id > 0);

$db = get_db();
$scholarship = [
    'nama_program'     => '',
    'penyelenggara'    => 'Biro Kemahasiswaan Universitas',
    'kategori'         => 'Prestasi',
    'nominal_bantuan'  => '',
    'kuota'            => 50,
    'tanggal_buka'     => date('Y-m-d'),
    'tanggal_tutup'    => date('Y-m-d', strtotime('+30 days')),
    'status_publikasi' => 'dipublikasikan',
    'deskripsi'        => '',
    'persyaratan'      => '',
    'dokumen_wajib'    => "Scan Kartu Tanda Mahasiswa (KTM) & KTP\nTranskrip Nilai Terakhir (Legalisir)\nSurat Pernyataan Bebas Beasiswa Lain"
];

if ($isEdit) {
    $stmt = $db->prepare("SELECT * FROM scholarships WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        header('Location: ' . BASE_URL . '/error.php?code=404');
        exit;
    }
    $scholarship = $existing;
    $pageTitle = 'Edit Program Beasiswa';
} else {
    $pageTitle = 'Tambah Program Beasiswa Baru';
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $nama_program     = trim($_POST['nama_program'] ?? '');
        $penyelenggara    = trim($_POST['penyelenggara'] ?? '');
        $kategori         = trim($_POST['kategori'] ?? '');
        $nominal_bantuan  = trim($_POST['nominal_bantuan'] ?? '');
        $kuota            = (int)($_POST['kuota'] ?? 0);
        $tanggal_buka     = trim($_POST['tanggal_buka'] ?? '');
        $tanggal_tutup    = trim($_POST['tanggal_tutup'] ?? '');
        $status_publikasi = trim($_POST['status_publikasi'] ?? 'draft');
        $deskripsi        = trim($_POST['deskripsi'] ?? '');
        $persyaratan      = trim($_POST['persyaratan'] ?? '');
        $dokumen_wajib    = trim($_POST['dokumen_wajib'] ?? '');

        if (empty($nama_program)) $errors[] = 'Nama program beasiswa wajib diisi.';
        if (empty($penyelenggara)) $errors[] = 'Penyelenggara beasiswa wajib diisi.';
        if (empty($kategori)) $errors[] = 'Kategori beasiswa wajib dipilih.';
        if ($kuota <= 0) $errors[] = 'Alokasi kuota harus lebih besar dari 0.';
        if (empty($tanggal_buka) || empty($tanggal_tutup)) $errors[] = 'Tanggal buka dan tanggal tutup pendaftaran wajib diisi.';
        if ($tanggal_tutup < $tanggal_buka) $errors[] = 'Tanggal tutup pendaftaran tidak boleh lebih awal dari tanggal buka.';
        if (empty($deskripsi)) $errors[] = 'Deskripsi program beasiswa wajib diisi.';
        if (empty($persyaratan)) $errors[] = 'Kriteria dan persyaratan beasiswa wajib diisi.';
        if (empty($dokumen_wajib)) $errors[] = 'Daftar dokumen wajib harus diisi.';

        if (empty($errors)) {
            if ($isEdit) {
                $upStmt = $db->prepare("
                    UPDATE scholarships SET
                        nama_program = :nama,
                        penyelenggara = :penyelenggara,
                        kategori = :kategori,
                        nominal_bantuan = :nominal,
                        kuota = :kuota,
                        tanggal_buka = :tbuka,
                        tanggal_tutup = :ttutup,
                        status_publikasi = :status,
                        deskripsi = :deskripsi,
                        persyaratan = :syarat,
                        dokumen_wajib = :dok
                    WHERE id = :id
                ");
                $upStmt->execute([
                    ':nama'          => $nama_program,
                    ':penyelenggara' => $penyelenggara,
                    ':kategori'      => $kategori,
                    ':nominal'       => $nominal_bantuan,
                    ':kuota'         => $kuota,
                    ':tbuka'         => $tanggal_buka,
                    ':ttutup'        => $tanggal_tutup,
                    ':status'        => $status_publikasi,
                    ':deskripsi'     => $deskripsi,
                    ':syarat'        => $persyaratan,
                    ':dok'           => $dokumen_wajib,
                    ':id'            => $id
                ]);
                set_flash('success', "Program beasiswa \"$nama_program\" berhasil diperbarui!");
            } else {
                $inStmt = $db->prepare("
                    INSERT INTO scholarships (nama_program, penyelenggara, kategori, nominal_bantuan, kuota, tanggal_buka, tanggal_tutup, status_publikasi, deskripsi, persyaratan, dokumen_wajib, created_by)
                    VALUES (:nama, :penyelenggara, :kategori, :nominal, :kuota, :tbuka, :ttutup, :status, :deskripsi, :syarat, :dok, :created_by)
                ");
                $inStmt->execute([
                    ':nama'          => $nama_program,
                    ':penyelenggara' => $penyelenggara,
                    ':kategori'      => $kategori,
                    ':nominal'       => $nominal_bantuan,
                    ':kuota'         => $kuota,
                    ':tbuka'         => $tanggal_buka,
                    ':ttutup'        => $tanggal_tutup,
                    ':status'        => $status_publikasi,
                    ':deskripsi'     => $deskripsi,
                    ':syarat'        => $persyaratan,
                    ':dok'           => $dokumen_wajib,
                    ':created_by'    => $user['id']
                ]);
                set_flash('success', "Program beasiswa \"$nama_program\" berhasil ditambahkan dan disimpan!");
            }
            header('Location: ' . BASE_URL . '/admin/scholarships.php');
            exit;
        } else {
            // Repopulate form with user inputs
            $scholarship = array_merge($scholarship, $_POST);
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-light py-4 border-bottom mb-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/index.php">Panel Admin</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/scholarships.php">Kelola Program</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= $isEdit ? 'Edit Program' : 'Tambah Program' ?></li>
            </ol>
        </nav>
        <h2 class="fw-bold text-primary mb-1"><?= $isEdit ? 'Ubah Program Beasiswa' : 'Buat Program Beasiswa Baru' ?></h2>
        <p class="text-muted mb-0">Isi kelengkapan informasi, kuota, persyaratan, dan jadwal pendaftaran beasiswa.</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row">
        <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

        <div class="col-lg-9 col-md-8">
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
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
                        <div class="col-md-8">
                            <label for="nama_program" class="form-label fw-semibold small">Nama Program Beasiswa <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_program" name="nama_program" value="<?= e($scholarship['nama_program']) ?>" placeholder="Contoh: Beasiswa Prestasi Akademik Unggulan 2026/2027" required>
                        </div>
                        <div class="col-md-4">
                            <label for="kategori" class="form-label fw-semibold small">Kategori Program <span class="text-danger">*</span></label>
                            <select class="form-select" id="kategori" name="kategori" required>
                                <option value="Prestasi" <?= $scholarship['kategori'] === 'Prestasi' ? 'selected' : '' ?>>Prestasi Akademik</option>
                                <option value="Bantuan Biaya" <?= $scholarship['kategori'] === 'Bantuan Biaya' ? 'selected' : '' ?>>Bantuan Biaya / Afirmasi</option>
                                <option value="Riset" <?= $scholarship['kategori'] === 'Riset' ? 'selected' : '' ?>>Riset & Tugas Akhir</option>
                                <option value="Bakat Minat" <?= $scholarship['kategori'] === 'Bakat Minat' ? 'selected' : '' ?>>Bakat, Seni & Olahraga</option>
                                <option value="Ikatan Dinas" <?= $scholarship['kategori'] === 'Ikatan Dinas' ? 'selected' : '' ?>>Ikatan Dinas & Mitra</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="penyelenggara" class="form-label fw-semibold small">Instansi / Penyelenggara <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="penyelenggara" name="penyelenggara" value="<?= e($scholarship['penyelenggara']) ?>" placeholder="Contoh: Biro Kemahasiswaan & Alumni Universitas" required>
                        </div>
                        <div class="col-md-3">
                            <label for="nominal_bantuan" class="form-label fw-semibold small">Nominal / Bantuan</label>
                            <input type="text" class="form-control" id="nominal_bantuan" name="nominal_bantuan" value="<?= e($scholarship['nominal_bantuan']) ?>" placeholder="Rp 4.000.000 / Sem">
                        </div>
                        <div class="col-md-3">
                            <label for="kuota" class="form-label fw-semibold small">Alokasi Kuota (Orang) <span class="text-danger">*</span></label>
                            <input type="number" min="1" class="form-control" id="kuota" name="kuota" value="<?= (int)$scholarship['kuota'] ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="tanggal_buka" class="form-label fw-semibold small">Tanggal Buka Pendaftaran <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="tanggal_buka" name="tanggal_buka" value="<?= e($scholarship['tanggal_buka']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="tanggal_tutup" class="form-label fw-semibold small">Tanggal Tutup Pendaftaran <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="tanggal_tutup" name="tanggal_tutup" value="<?= e($scholarship['tanggal_tutup']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="status_publikasi" class="form-label fw-semibold small">Status Publikasi <span class="text-danger">*</span></label>
                            <select class="form-select" id="status_publikasi" name="status_publikasi" required>
                                <option value="dipublikasikan" <?= $scholarship['status_publikasi'] === 'dipublikasikan' ? 'selected' : '' ?>>Dipublikasikan (Tampil di Katalog)</option>
                                <option value="draft" <?= $scholarship['status_publikasi'] === 'draft' ? 'selected' : '' ?>>Draft (Hanya Admin)</option>
                                <option value="dinonaktifkan" <?= $scholarship['status_publikasi'] === 'dinonaktifkan' ? 'selected' : '' ?>>Dinonaktifkan</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="deskripsi" class="form-label fw-semibold small">Deskripsi Lengkap Program <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" placeholder="Jelaskan tujuan dan latar belakang program beasiswa ini..." required><?= e($scholarship['deskripsi']) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="persyaratan" class="form-label fw-semibold small">Kriteria & Persyaratan Pendaftaran <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="persyaratan" name="persyaratan" rows="4" placeholder="Tuliskan syarat IPK, semester, status mahasiswa, dan kriteria lainnya..." required><?= e($scholarship['persyaratan']) ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label for="dokumen_wajib" class="form-label fw-semibold small">Daftar Dokumen yang Wajib Diunggah Mahasiswa <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="dokumen_wajib" name="dokumen_wajib" rows="3" placeholder="Satu dokumen per baris..." required><?= e($scholarship['dokumen_wajib']) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-top pt-3">
                        <a href="<?= BASE_URL ?>/admin/scholarships.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-primary-sebaya px-4">
                            <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Terbitkan Program Beasiswa' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

