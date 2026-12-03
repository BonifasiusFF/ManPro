<?php
// apply.php - P-06: Formulir Pengajuan Beasiswa Mahasiswa
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

require_role('mahasiswa');
$user = current_user();

$scholarshipId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$scholarshipId) {
    header('Location: ' . BASE_URL . '/scholarships.php');
    exit;
}

$db = get_db();

// 1. Ambil data beasiswa
$stmt = $db->prepare("SELECT * FROM scholarships WHERE id = :id AND status_publikasi = 'dipublikasikan' LIMIT 1");
$stmt->execute([':id' => $scholarshipId]);
$scholarship = $stmt->fetch();

if (!$scholarship) {
    header('Location: ' . BASE_URL . '/error.php?code=404');
    exit;
}

// BR-01: Cek tenggat pendaftaran
if (strtotime($scholarship['tanggal_tutup']) < strtotime(date('Y-m-d'))) {
    set_flash('danger', 'Maaf, pendaftaran untuk program beasiswa ini telah ditutup.');
    header('Location: ' . BASE_URL . '/scholarship_detail.php?id=' . $scholarshipId);
    exit;
}

// BR-02: Cek apakah mahasiswa sudah pernah mengajukan program ini
$checkStmt = $db->prepare("SELECT id FROM applications WHERE user_id = :uid AND scholarship_id = :sid LIMIT 1");
$checkStmt->execute([
    ':uid' => $user['id'],
    ':sid' => $scholarshipId
]);
if ($checkStmt->fetch()) {
    set_flash('warning', 'Anda sudah pernah mengirimkan pengajuan untuk program beasiswa ini.');
    header('Location: ' . BASE_URL . '/my_applications.php');
    exit;
}

// Ambil data profil mahasiswa terkini dari DB
$uStmt = $db->prepare("SELECT * FROM users WHERE id = :uid LIMIT 1");
$uStmt->execute([':uid' => $user['id']]);
$userData = $uStmt->fetch();

$pageTitle = 'Formulir Pengajuan - ' . $scholarship['nama_program'];
$errors = [];

$ipk = $_POST['ipk'] ?? '';
$semester = $_POST['semester'] ?? '';
$penghasilan_ortu = $_POST['penghasilan_ortu'] ?? '';
$alasan_pengajuan = $_POST['alasan_pengajuan'] ?? '';
$prestasi_relevan = $_POST['prestasi_relevan'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Silakan coba kirim ulang.';
    } else {
        $ipk = trim($_POST['ipk'] ?? '');
        $semester = (int)($_POST['semester'] ?? 0);
        $penghasilan_ortu = trim($_POST['penghasilan_ortu'] ?? '');
        $alasan_pengajuan = trim($_POST['alasan_pengajuan'] ?? '');
        $prestasi_relevan = trim($_POST['prestasi_relevan'] ?? '');

        // Validasi input
        if (empty($ipk) || !is_numeric($ipk) || $ipk < 0 || $ipk > 4.00) {
            $errors[] = 'Nilai IPK wajib diisi dengan format angka valid antara 0.00 hingga 4.00.';
        }
        if ($semester < 1 || $semester > 14) {
            $errors[] = 'Semester berjalan wajib diisi antara semester 1 sampai 14.';
        }
        if (empty($penghasilan_ortu)) {
            $errors[] = 'Rentang penghasilan orang tua/wali wajib dipilih.';
        }
        if (empty($alasan_pengajuan)) {
            $errors[] = 'Alasan dan motivasi pengajuan beasiswa wajib diisi.';
        }

        // Validasi Berkas Dokumen (BR-03)
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        $maxFileSize = 2 * 1024 * 1024; // 2MB

        $docsToUpload = [
            'doc_transkrip' => 'Transkrip Nilai Terakhir',
            'doc_ktm'       => 'Kartu Tanda Mahasiswa (KTM)',
            'doc_pendukung' => 'Dokumen Pendukung / Sertifikat'
        ];

        // Transkrip dan KTM wajib diunggah
        if (empty($_FILES['doc_transkrip']['name']) || $_FILES['doc_transkrip']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Berkas Transkrip Nilai Terakhir wajib diunggah.';
        }
        if (empty($_FILES['doc_ktm']['name']) || $_FILES['doc_ktm']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Berkas Kartu Tanda Mahasiswa (KTM) wajib diunggah.';
        }

        foreach ($docsToUpload as $inputKey => $docLabel) {
            if (!empty($_FILES[$inputKey]['name']) && $_FILES[$inputKey]['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES[$inputKey];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                if (!in_array($ext, $allowedExtensions)) {
                    $errors[] = "Berkas {$docLabel} harus memiliki format PDF, JPG, atau PNG.";
                }
                if ($file['size'] > $maxFileSize) {
                    $errors[] = "Ukuran berkas {$docLabel} melebihi batas maksimal 2.00 MB.";
                }
            }
        }

        if (empty($errors)) {
            $db->beginTransaction();
            try {
                // 1. Insert application
                $appStmt = $db->prepare("
                    INSERT INTO applications (user_id, scholarship_id, ipk, semester, penghasilan_ortu, alasan_pengajuan, prestasi_relevan, status, submitted_at)
                    VALUES (:uid, :sid, :ipk, :sem, :ortu, :alasan, :prestasi, 'Terkirim', NOW())
                ");
                $appStmt->execute([
                    ':uid'      => $user['id'],
                    ':sid'      => $scholarshipId,
                    ':ipk'      => $ipk,
                    ':sem'      => $semester,
                    ':ortu'     => $penghasilan_ortu,
                    ':alasan'   => $alasan_pengajuan,
                    ':prestasi' => $prestasi_relevan
                ]);
                $applicationId = $db->lastInsertId();

                // 2. Upload documents
                $uploadDir = __DIR__ . '/uploads/documents/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $docInsertStmt = $db->prepare("
                    INSERT INTO application_documents (application_id, jenis_dokumen, nama_file, lokasi_file, tipe_file, ukuran_file, uploaded_at)
                    VALUES (:aid, :jenis, :nama, :lokasi, :tipe, :ukuran, NOW())
                ");

                foreach ($docsToUpload as $inputKey => $docLabel) {
                    if (!empty($_FILES[$inputKey]['name']) && $_FILES[$inputKey]['error'] === UPLOAD_ERR_OK) {
                        $file = $_FILES[$inputKey];
                        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                        $safeFileName = 'app_' . $applicationId . '_' . $inputKey . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        $targetPath = $uploadDir . $safeFileName;

                        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                            $docInsertStmt->execute([
                                ':aid'    => $applicationId,
                                ':jenis'  => $docLabel,
                                ':nama'   => $file['name'],
                                ':lokasi' => $safeFileName,
                                ':tipe'   => $file['type'],
                                ':ukuran' => $file['size']
                            ]);
                        } else {
                            throw new Exception("Gagal menyimpan file {$docLabel} ke server.");
                        }
                    }
                }

                // 3. Insert status history (Terkirim)
                $histStmt = $db->prepare("
                    INSERT INTO application_status_history (application_id, status_lama, status_baru, catatan, changed_at)
                    VALUES (:aid, NULL, 'Terkirim', 'Pengajuan berhasil dikirim oleh mahasiswa dan masuk ke antrean verifikasi.', NOW())
                ");
                $histStmt->execute([':aid' => $applicationId]);

                $db->commit();

                set_flash('success', 'Selamat! Pengajuan beasiswa Anda berhasil dikirim dan tersimpan dengan status "Terkirim". Silakan pantau perkembangan verifikasi berkas di sini.');
                header('Location: ' . BASE_URL . '/application_detail.php?id=' . $applicationId);
                exit;

            } catch (Exception $e) {
                $db->rollBack();
                $errors[] = 'Terjadi kesalahan sistem saat menyimpan pengajuan: ' . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="bg-light py-4 border-bottom mb-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/scholarships.php">Katalog Beasiswa</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $scholarship['id'] ?>"><?= e($scholarship['nama_program']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page">Formulir Pengajuan</li>
            </ol>
        </nav>
        <h2 class="fw-bold text-primary mb-1">Formulir Pengajuan Beasiswa</h2>
        <p class="text-muted mb-0">Program: <strong><?= e($scholarship['nama_program']) ?></strong> (<?= e($scholarship['penyelenggara']) ?>)</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <h6 class="fw-bold mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i> Perhatian: Terjadi Kesalahan Pengisian</h6>
                    <ul class="mb-0 ps-3 small">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <!-- Bagian 1: Identitas Mahasiswa (Readonly) -->
                <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                        <i class="bi bi-person-badge me-2"></i> 1. Identitas Pemohon
                    </h5>
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <label class="form-label text-muted mb-1">Nama Lengkap</label>
                            <input type="text" class="form-control bg-light" value="<?= e($userData['nama_lengkap']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted mb-1">Nomor Induk Mahasiswa (NIM)</label>
                            <input type="text" class="form-control bg-light" value="<?= e($userData['nim']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted mb-1">Fakultas</label>
                            <input type="text" class="form-control bg-light" value="<?= e($userData['fakultas']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted mb-1">Program Studi</label>
                            <input type="text" class="form-control bg-light" value="<?= e($userData['prodi']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted mb-1">Email Kampus</label>
                            <input type="text" class="form-control bg-light" value="<?= e($userData['email']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted mb-1">No. HP / WhatsApp</label>
                            <input type="text" class="form-control bg-light" value="<?= e($userData['no_hp']) ?>" readonly>
                        </div>
                    </div>
                </div>

                <!-- Bagian 2: Data Akademik & Kondisi Ekonomi -->
                <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                        <i class="bi bi-mortarboard me-2"></i> 2. Data Akademik & Ekonomi
                    </h5>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="ipk" class="form-label fw-semibold small">IPK Terakhir <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" max="4.00" class="form-control" id="ipk" name="ipk" value="<?= e($ipk) ?>" placeholder="Contoh: 3.75" required>
                            <div class="form-text small">Skala 4.00 sesuai transkrip resmi</div>
                        </div>

                        <div class="col-md-4">
                            <label for="semester" class="form-label fw-semibold small">Semester Berjalan <span class="text-danger">*</span></label>
                            <select class="form-select" id="semester" name="semester" required>
                                <option value="">Pilih Semester</option>
                                <?php for ($s = 1; $s <= 10; $s++): ?>
                                    <option value="<?= $s ?>" <?= (int)$semester === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="penghasilan_ortu" class="form-label fw-semibold small">Penghasilan Orang Tua/Wali <span class="text-danger">*</span></label>
                            <select class="form-select" id="penghasilan_ortu" name="penghasilan_ortu" required>
                                <option value="">Pilih Rentang</option>
                                <option value="< Rp 2.000.000" <?= $penghasilan_ortu === '< Rp 2.000.000' ? 'selected' : '' ?>>&lt; Rp 2.000.000</option>
                                <option value="Rp 2.000.000 - Rp 3.500.000" <?= $penghasilan_ortu === 'Rp 2.000.000 - Rp 3.500.000' ? 'selected' : '' ?>>Rp 2.000.000 - Rp 3.500.000</option>
                                <option value="Rp 3.500.000 - Rp 5.000.000" <?= $penghasilan_ortu === 'Rp 3.500.000 - Rp 5.000.000' ? 'selected' : '' ?>>Rp 3.500.000 - Rp 5.000.000</option>
                                <option value="Rp 5.000.000 - Rp 7.500.000" <?= $penghasilan_ortu === 'Rp 5.000.000 - Rp 7.500.000' ? 'selected' : '' ?>>Rp 5.000.000 - Rp 7.500.000</option>
                                <option value="> Rp 7.500.000" <?= $penghasilan_ortu === '> Rp 7.500.000' ? 'selected' : '' ?>>&gt; Rp 7.500.000</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="alasan_pengajuan" class="form-label fw-semibold small">Alasan & Motivasi Mengajukan Beasiswa <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="alasan_pengajuan" name="alasan_pengajuan" rows="4" placeholder="Jelaskan kondisi ekonomi, tujuan studi, dan kontribusi yang akan Anda berikan jika terpilih..." required><?= e($alasan_pengajuan) ?></textarea>
                    </div>

                    <div class="mb-0">
                        <label for="prestasi_relevan" class="form-label fw-semibold small">Prestasi / Pengalaman Organisasi Relevan (Opsional)</label>
                        <textarea class="form-control" id="prestasi_relevan" name="prestasi_relevan" rows="2" placeholder="Contoh: Juara 2 Lomba Web Programming Nasional 2025; Pengurus BEM Universitas..."><?= e($prestasi_relevan) ?></textarea>
                    </div>
                </div>

                <!-- Bagian 3: Unggah Berkas Dokumen Wajib -->
                <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                        <i class="bi bi-file-earmark-arrow-up me-2"></i> 3. Unggah Berkas Dokumen Pendukung
                    </h5>
                    
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i> Batas ukuran maksimal setiap dokumen adalah <strong>2.00 MB</strong>. Format file yang diterima: <strong>PDF, JPG, PNG</strong>.
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-3 small">
                        <div class="fw-bold text-primary mb-2"><i class="bi bi-file-earmark-arrow-down me-1"></i> Belum punya format berkas? Unduh Template Resmi:</div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= BASE_URL ?>/uploads/templates/Template_Surat_Pernyataan_Bebas_Beasiswa.docx" download class="btn btn-sm btn-outline-primary py-1">
                                <i class="bi bi-download me-1"></i> Surat Pernyataan
                            </a>
                            <a href="<?= BASE_URL ?>/uploads/templates/Template_Surat_Keterangan_Tidak_Mampu_SKTM.docx" download class="btn btn-sm btn-outline-primary py-1">
                                <i class="bi bi-download me-1"></i> Format SKTM
                            </a>
                            <a href="<?= BASE_URL ?>/uploads/templates/Template_Proposal_Riset_Tugas_Akhir.docx" download class="btn btn-sm btn-outline-primary py-1">
                                <i class="bi bi-download me-1"></i> Proposal Riset
                            </a>
                            <a href="<?= BASE_URL ?>/uploads/templates/Panduan_Scan_Transkrip_dan_KTM.pdf" target="_blank" class="btn btn-sm btn-outline-secondary py-1">
                                <i class="bi bi-eye me-1"></i> Panduan Scan
                            </a>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="doc_transkrip" class="form-label fw-semibold small">
                            1. Scan Transkrip Nilai Terakhir <span class="text-danger">*</span>
                        </label>
                        <input type="file" class="form-control validate-file" id="doc_transkrip" name="doc_transkrip" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text small">Disahkan fakultas / dekanat.</div>
                    </div>

                    <div class="mb-3">
                        <label for="doc_ktm" class="form-label fw-semibold small">
                            2. Scan Kartu Tanda Mahasiswa (KTM) & KTP <span class="text-danger">*</span>
                        </label>
                        <input type="file" class="form-control validate-file" id="doc_ktm" name="doc_ktm" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text small">Pastikan foto dan identitas terbaca dengan jelas.</div>
                    </div>

                    <div class="mb-0">
                        <label for="doc_pendukung" class="form-label fw-semibold small">
                            3. Berkas Tambahan (SKTM / Sertifikat Prestasi / Proposal Riset) (Opsional)
                        </label>
                        <input type="file" class="form-control validate-file" id="doc_pendukung" name="doc_pendukung" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text small">Lampirkan bukti pendukung seperti SKTM atau piagam penghargaan jika dipersyaratkan.</div>
                    </div>
                </div>

                <!-- Persetujuan Integritas -->
                <div class="card card-sebaya p-3 mb-4 bg-light border-0">
                    <div class="form-check small">
                        <input class="form-check-input" type="checkbox" id="affirmation" required>
                        <label class="form-check-label text-muted" for="affirmation">
                            Dengan ini saya menyatakan bahwa data dan berkas yang saya unggah adalah benar, asli, dan sah. Apabila di kemudian hari ditemukan ketidakbenaran atau pemalsuan data, saya bersedia menerima sanksi pembatalan beasiswa serta sanksi akademik sesuai peraturan yang berlaku di universitas.
                        </label>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $scholarship['id'] ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary-sebaya px-4 py-2">
                        <i class="bi bi-send-check me-2"></i> Kirim Pengajuan Beasiswa
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

