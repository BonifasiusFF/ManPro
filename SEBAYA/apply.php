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

// Cek aturan double funding: jika sudah diterima di beasiswa tunggal (bisa_double=0) atau target beasiswa tunggal tapi sudah punya beasiswa lain
$accStmt = $db->prepare("
    SELECT s.nama_program, s.bisa_double
    FROM applications a
    JOIN scholarships s ON a.scholarship_id = s.id
    WHERE a.user_id = :uid AND a.status = 'Diterima' AND (a.berlaku_sampai IS NULL OR a.berlaku_sampai >= CURDATE())
");
$accStmt->execute([':uid' => $user['id']]);
$acceptedList = $accStmt->fetchAll();
$isBlockedDouble = false;
foreach ($acceptedList as $acc) {
    if ((int)$acc['bisa_double'] === 0) {
        $isBlockedDouble = true;
        break;
    }
}
if (!$isBlockedDouble && (int)($scholarship['bisa_double'] ?? 0) === 0 && count($acceptedList) > 0) {
    $isBlockedDouble = true;
}
if ($isBlockedDouble) {
    set_flash('error', 'Anda tidak dapat mengajukan beasiswa ini karena terikat aturan batas penerima beasiswa (tidak bisa double funding).');
    header('Location: ' . BASE_URL . '/scholarship_detail.php?id=' . $scholarship['id']);
    exit;
}

$isTransferPribadi = (($scholarship['metode_pencairan'] ?? 'potong_bks') === 'transfer_pribadi');
$allowedBanks = (($scholarship['jenis_beasiswa'] ?? 'nasional') === 'nasional')
    ? ['BNI', 'Mandiri', 'BRI']
    : ['BCA', 'CIMB Niaga', 'Bank Danamon', 'PermataBank', 'Bank Mega', 'OCBC NISP'];

$pageTitle = 'Formulir Pengajuan - ' . $scholarship['nama_program'];
$errors = [];

$ipk = $_POST['ipk'] ?? '';
$semester = $_POST['semester'] ?? '';
$penghasilan_ortu = $_POST['penghasilan_ortu'] ?? '';
$alasan_pengajuan = $_POST['alasan_pengajuan'] ?? '';
$prestasi_relevan = $_POST['prestasi_relevan'] ?? '';
$nama_bank = $_POST['nama_bank'] ?? '';
$no_rekening = $_POST['no_rekening'] ?? '';
$atas_nama_rekening = $_POST['atas_nama_rekening'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Silakan coba kirim ulang.';
    } else {
        $ipk = trim($_POST['ipk'] ?? '');
        $semester = (int)($_POST['semester'] ?? 0);
        $penghasilan_ortu = trim($_POST['penghasilan_ortu'] ?? '');
        $alasan_pengajuan = trim($_POST['alasan_pengajuan'] ?? '');
        $prestasi_relevan = trim($_POST['prestasi_relevan'] ?? '');
        $nama_bank = trim($_POST['nama_bank'] ?? '');
        $no_rekening = trim($_POST['no_rekening'] ?? '');
        $atas_nama_rekening = trim($_POST['atas_nama_rekening'] ?? '');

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
        if ($isTransferPribadi) {
            if (empty($nama_bank) || !in_array($nama_bank, $allowedBanks, true)) {
                $errors[] = 'Nama bank wajib dipilih sesuai ketentuan (' . implode(', ', $allowedBanks) . ').';
            }
            if (empty($no_rekening) || !preg_match('/^[0-9]{6,25}$/', $no_rekening)) {
                $errors[] = 'Nomor rekening wajib diisi dengan angka yang valid (6-25 digit).';
            }
            if (empty($atas_nama_rekening)) {
                $errors[] = 'Nama pemilik rekening wajib diisi.';
            }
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
                    INSERT INTO applications (user_id, scholarship_id, ipk, semester, penghasilan_ortu, alasan_pengajuan, prestasi_relevan, nama_bank, no_rekening, atas_nama_rekening, status, submitted_at)
                    VALUES (:uid, :sid, :ipk, :sem, :ortu, :alasan, :prestasi, :bank, :norek, :an_rek, 'Terkirim', NOW())
                ");
                $appStmt->execute([
                    ':uid'      => $user['id'],
                    ':sid'      => $scholarshipId,
                    ':ipk'      => $ipk,
                    ':sem'      => $semester,
                    ':ortu'     => $penghasilan_ortu,
                    ':alasan'   => $alasan_pengajuan,
                    ':prestasi' => $prestasi_relevan,
                    ':bank'     => $isTransferPribadi ? $nama_bank : null,
                    ':norek'    => $isTransferPribadi ? $no_rekening : null,
                    ':an_rek'   => $isTransferPribadi ? $atas_nama_rekening : null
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

<!-- Header Banner -->
<div class="py-5 mb-4" style="background: linear-gradient(135deg, #091a38 0%, #0f2b5c 60%, #1e3a8a 100%); color: white; border-bottom: 1px solid rgba(255,255,255,0.1);">
    <div class="container py-2">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-3">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-white-50 text-decoration-none">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/scholarships.php" class="text-white-50 text-decoration-none">Katalog Beasiswa</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $scholarship['id'] ?>" class="text-white-50 text-decoration-none"><?= e($scholarship['nama_program']) ?></a></li>
                <li class="breadcrumb-item text-white active" aria-current="page">Formulir Pengajuan</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-white text-primary fw-bold px-3 py-2 rounded-pill small mb-2 d-inline-block">
                    <i class="bi bi-pencil-square text-warning me-1"></i> <?= e($scholarship['kategori']) ?> &bull; Pengajuan Daring
                </span>
                <h2 class="display-6 fw-bold mb-2 text-white">Formulir Pengajuan Beasiswa</h2>
                <p class="text-white-50 lead fs-6 mb-0">
                    <i class="bi bi-award me-1"></i> Program: <strong class="text-white"><?= e($scholarship['nama_program']) ?></strong> &bull; <?= e($scholarship['penyelenggara']) ?>
                </p>
            </div>
            <div class="d-none d-md-block text-end">
                <div class="badge bg-warning text-dark px-4 py-2 fs-6 rounded-pill fw-bold shadow-sm">
                    <i class="bi bi-calendar-event-fill me-1"></i> Tutup: <?= format_date($scholarship['tanggal_tutup']) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">
    <div class="row g-4">
        <!-- Main Form Column -->
        <div class="col-lg-8">

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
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

                <!-- Bagian 1: Identitas Pemohon -->
                <div class="card card-sebaya p-4 p-md-5 mb-4 border-0 shadow-sm" style="transform: none;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-4 gap-2">
                        <h5 class="fw-bold text-primary mb-0 d-flex align-items-center gap-2">
                            <span class="rounded-3 bg-primary-subtle text-primary p-2 d-inline-flex"><i class="bi bi-person-badge-fill"></i></span>
                            <span>1. Identitas Pemohon</span>
                        </h5>
                        <a href="<?= BASE_URL ?>/profile.php" class="btn btn-sm btn-outline-sebaya py-1 px-3">
                            <i class="bi bi-pencil me-1"></i> Perbarui Profil
                        </a>
                    </div>

                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-4 border border-light-subtle h-100">
                                <span class="text-muted d-block mb-1"><i class="bi bi-person me-1 text-primary"></i> Nama Lengkap</span>
                                <strong class="text-dark fs-6"><?= e($userData['nama_lengkap']) ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-4 border border-light-subtle h-100">
                                <span class="text-muted d-block mb-1"><i class="bi bi-card-heading me-1 text-primary"></i> Nomor Induk Mahasiswa (NIM)</span>
                                <strong class="text-dark fs-6"><?= e($userData['nim']) ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-4 border border-light-subtle h-100">
                                <span class="text-muted d-block mb-1"><i class="bi bi-bank me-1 text-primary"></i> Fakultas</span>
                                <strong class="text-dark"><?= e($userData['fakultas']) ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-4 border border-light-subtle h-100">
                                <span class="text-muted d-block mb-1"><i class="bi bi-book me-1 text-primary"></i> Program Studi</span>
                                <strong class="text-dark"><?= e($userData['prodi']) ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-4 border border-light-subtle h-100">
                                <span class="text-muted d-block mb-1"><i class="bi bi-envelope me-1 text-primary"></i> Email Kampus</span>
                                <strong class="text-dark"><?= e($userData['email']) ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-4 border border-light-subtle h-100">
                                <span class="text-muted d-block mb-1"><i class="bi bi-whatsapp me-1 text-success"></i> No. HP / WhatsApp</span>
                                <strong class="text-dark"><?= e($userData['no_hp']) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bagian 2: Data Akademik & Kondisi Ekonomi -->
                <div class="card card-sebaya p-4 p-md-5 mb-4 border-0 shadow-sm" style="transform: none;">
                    <h5 class="fw-bold text-primary border-bottom pb-3 mb-4 d-flex align-items-center gap-2">
                        <span class="rounded-3 bg-primary-subtle text-primary p-2 d-inline-flex"><i class="bi bi-mortarboard-fill"></i></span>
                        <span>2. Data Akademik & Ekonomi</span>
                    </h5>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="ipk" class="form-label fw-bold small text-dark">IPK Terakhir <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" max="4.00" class="form-control" id="ipk" name="ipk" value="<?= e($ipk) ?>" placeholder="Contoh: 3.75" required>
                            <div class="form-text small">Skala 4.00 sesuai transkrip resmi</div>
                        </div>

                        <div class="col-md-4">
                            <label for="semester" class="form-label fw-bold small text-dark">Semester Berjalan <span class="text-danger">*</span></label>
                            <select class="form-select" id="semester" name="semester" required>
                                <option value="">Pilih Semester</option>
                                <?php for ($s = 1; $s <= 10; $s++): ?>
                                    <option value="<?= $s ?>" <?= (int)$semester === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="penghasilan_ortu" class="form-label fw-bold small text-dark">Penghasilan Orang Tua/Wali <span class="text-danger">*</span></label>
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

                    <div class="mb-4">
                        <label for="alasan_pengajuan" class="form-label fw-bold small text-dark">Alasan & Motivasi Mengajukan Beasiswa <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="alasan_pengajuan" name="alasan_pengajuan" rows="4" placeholder="Jelaskan kondisi ekonomi, tujuan studi, dan kontribusi yang akan Anda berikan jika terpilih..." required><?= e($alasan_pengajuan) ?></textarea>
                    </div>

                    <?php if ($isTransferPribadi): ?>
                    <div class="p-3 rounded-4 bg-info-subtle bg-opacity-25 border border-info-subtle mb-4">
                        <h6 class="fw-bold text-primary mb-1"><i class="bi bi-bank me-1"></i> Rekening Pencairan Dana (Transfer Pribadi)</h6>
                        <p class="text-muted small mb-3">
                            Beasiswa ini dicairkan langsung ke rekening mahasiswa.
                            <?= ($scholarship['jenis_beasiswa'] ?? 'nasional') === 'nasional'
                                ? 'Khusus <strong>Beasiswa Nasional</strong> hanya mendukung bank <strong>BNI, Mandiri, atau BRI</strong>.'
                                : 'Khusus <strong>Beasiswa Swasta</strong> mendukung bank swasta (BCA, CIMB Niaga, Bank Danamon, dll).' ?>
                        </p>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="nama_bank" class="form-label fw-bold small text-dark">Nama Bank <span class="text-danger">*</span></label>
                                <select class="form-select" id="nama_bank" name="nama_bank" required>
                                    <option value="">-- Pilih Bank --</option>
                                    <?php foreach ($allowedBanks as $bank): ?>
                                        <option value="<?= e($bank) ?>" <?= $nama_bank === $bank ? 'selected' : '' ?>><?= e($bank) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="no_rekening" class="form-label fw-bold small text-dark">Nomor Rekening <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="no_rekening" name="no_rekening" value="<?= e($no_rekening) ?>" placeholder="Contoh: 1234567890" required>
                            </div>
                            <div class="col-md-4">
                                <label for="atas_nama_rekening" class="form-label fw-bold small text-dark">Atas Nama <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="atas_nama_rekening" name="atas_nama_rekening" value="<?= e($atas_nama_rekening ?: $userData['nama_lengkap']) ?>" required>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="mb-0">
                        <label for="prestasi_relevan" class="form-label fw-bold small text-dark">Prestasi / Pengalaman Organisasi Relevan <span class="badge bg-secondary-subtle text-secondary ms-1">Opsional</span></label>
                        <textarea class="form-control" id="prestasi_relevan" name="prestasi_relevan" rows="3" placeholder="Contoh: Juara 2 Lomba Web Programming Nasional 2025; Pengurus BEM Universitas..."><?= e($prestasi_relevan) ?></textarea>
                    </div>
                </div>

                <!-- Bagian 3: Unggah Berkas Dokumen Pendukung -->
                <div class="card card-sebaya p-4 p-md-5 mb-4 border-0 shadow-sm" style="transform: none;">
                    <h5 class="fw-bold text-primary border-bottom pb-3 mb-4 d-flex align-items-center gap-2">
                        <span class="rounded-3 bg-primary-subtle text-primary p-2 d-inline-flex"><i class="bi bi-file-earmark-arrow-up-fill"></i></span>
                        <span>3. Unggah Berkas Dokumen Pendukung</span>
                    </h5>

                    <div class="p-3 bg-primary-subtle rounded-4 text-primary small d-flex align-items-center gap-3 mb-4">
                        <i class="bi bi-shield-check fs-2"></i>
                        <div>
                            <strong>Ketentuan Berkas:</strong> Ukuran maksimal setiap dokumen adalah <strong>2.00 MB</strong>. Format file yang diterima: <strong>PDF, JPG, atau PNG</strong>.
                        </div>
                    </div>

                    <!-- Template Berkas -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark mb-3 small text-uppercase" style="letter-spacing: 0.5px;">
                            <i class="bi bi-download me-2 text-primary"></i>Unduh Template & Panduan Berkas
                        </h6>
                        <div class="row g-2 small">
                            <div class="col-md-6">
                                <a href="<?= BASE_URL ?>/uploads/templates/Template_Surat_Pernyataan_Bebas_Beasiswa.docx" download class="btn btn-outline-secondary btn-sm w-100 text-start d-flex justify-content-between align-items-center py-2">
                                    <span><i class="bi bi-file-earmark-word text-primary me-1"></i> Surat Pernyataan Bebas Beasiswa</span>
                                    <i class="bi bi-download"></i>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="<?= BASE_URL ?>/uploads/templates/Template_Surat_Keterangan_Tidak_Mampu_SKTM.docx" download class="btn btn-outline-secondary btn-sm w-100 text-start d-flex justify-content-between align-items-center py-2">
                                    <span><i class="bi bi-file-earmark-word text-primary me-1"></i> Format SKTM / Penghasilan Ortu</span>
                                    <i class="bi bi-download"></i>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="<?= BASE_URL ?>/uploads/templates/Template_Proposal_Riset_Tugas_Akhir.docx" download class="btn btn-outline-secondary btn-sm w-100 text-start d-flex justify-content-between align-items-center py-2">
                                    <span><i class="bi bi-file-earmark-word text-primary me-1"></i> Template Proposal Riset & RAB</span>
                                    <i class="bi bi-download"></i>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="<?= BASE_URL ?>/uploads/templates/Panduan_Scan_Transkrip_dan_KTM.pdf" target="_blank" class="btn btn-outline-secondary btn-sm w-100 text-start d-flex justify-content-between align-items-center py-2">
                                    <span><i class="bi bi-file-earmark-pdf text-danger me-1"></i> Panduan Scan Transkrip & KTM</span>
                                    <i class="bi bi-eye"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Input File Cards -->
                    <div class="p-3 p-md-4 rounded-4 border bg-light bg-opacity-75 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="doc_transkrip" class="form-label fw-bold text-dark mb-0">
                                <i class="bi bi-file-earmark-text text-primary me-1"></i> 1. Scan Transkrip Nilai Terakhir <span class="text-danger">*</span>
                            </label>
                            <span class="badge bg-danger-subtle text-danger">Wajib</span>
                        </div>
                        <input type="file" class="form-control validate-file" id="doc_transkrip" name="doc_transkrip" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text small mt-2">Disahkan fakultas / dekanat (PDF/JPG/PNG, maks. 2 MB).</div>
                    </div>

                    <div class="p-3 p-md-4 rounded-4 border bg-light bg-opacity-75 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="doc_ktm" class="form-label fw-bold text-dark mb-0">
                                <i class="bi bi-person-vcard text-primary me-1"></i> 2. Scan Kartu Tanda Mahasiswa (KTM) & KTP <span class="text-danger">*</span>
                            </label>
                            <span class="badge bg-danger-subtle text-danger">Wajib</span>
                        </div>
                        <input type="file" class="form-control validate-file" id="doc_ktm" name="doc_ktm" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text small mt-2">Pastikan foto dan identitas terbaca dengan jelas (PDF/JPG/PNG, maks. 2 MB).</div>
                    </div>

                    <div class="p-3 p-md-4 rounded-4 border bg-light bg-opacity-75 mb-0">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="doc_pendukung" class="form-label fw-bold text-dark mb-0">
                                <i class="bi bi-folder-plus text-primary me-1"></i> 3. Berkas Tambahan (SKTM / Sertifikat Prestasi / Proposal Riset)
                            </label>
                            <span class="badge bg-secondary-subtle text-secondary">Opsional</span>
                        </div>
                        <input type="file" class="form-control validate-file" id="doc_pendukung" name="doc_pendukung" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text small mt-2">Lampirkan bukti pendukung seperti SKTM, piagam penghargaan, atau proposal sesuai persyaratan program.</div>
                    </div>
                </div>

                <!-- Persetujuan Integritas & Tombol Aksi -->
                <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm" style="transform: none;">
                    <div class="p-3 rounded-4 bg-light border border-light-subtle mb-4">
                        <div class="form-check small mb-0">
                            <input class="form-check-input" type="checkbox" id="affirmation" required>
                            <label class="form-check-label text-secondary lh-base" for="affirmation">
                                <strong class="text-dark d-block mb-1">Pernyataan Integritas Pemohon</strong>
                                Dengan ini saya menyatakan bahwa data dan berkas yang saya unggah adalah benar, asli, dan sah. Apabila di kemudian hari ditemukan ketidakbenaran atau pemalsuan data, saya bersedia menerima sanksi pembatalan beasiswa serta sanksi akademik sesuai peraturan yang berlaku di universitas.
                            </label>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $scholarship['id'] ?>" class="btn btn-outline-sebaya px-4">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
                        </a>
                        <button type="submit" class="btn btn-primary-sebaya px-4 py-3 fw-bold">
                            <i class="bi bi-send-check-fill me-2"></i> Kirim Pengajuan Beasiswa
                        </button>
                    </div>
                </div>

            </form>
        </div>

        <!-- Sidebar Summary -->
        <div class="col-lg-4">
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm sticky-top" style="top: 90px; transform: none;">
                <span class="badge-category mb-3 align-self-start">
                    <i class="bi bi-tag-fill"></i> <?= e($scholarship['kategori']) ?>
                </span>
                <h5 class="fw-bold text-primary mb-1"><?= e($scholarship['nama_program']) ?></h5>
                <p class="text-muted small mb-4"><i class="bi bi-building me-1"></i> <?= e($scholarship['penyelenggara']) ?></p>

                <div class="d-flex flex-column gap-3 mb-4">
                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle bg-success-subtle text-success p-3 d-flex"><i class="bi bi-cash-coin fs-5"></i></div>
                        <div>
                            <small class="text-muted d-block">Nominal / Bantuan</small>
                            <span class="fw-bold text-dark small"><?= e($scholarship['nominal_bantuan'] ?: 'Ditentukan Penyelenggara') ?></span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle bg-primary-subtle text-primary p-3 d-flex"><i class="bi bi-people-fill fs-5"></i></div>
                        <div>
                            <small class="text-muted d-block">Alokasi Kuota</small>
                            <span class="fw-bold text-dark small"><?= (int)$scholarship['kuota'] ?> Mahasiswa</span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle bg-warning-subtle text-warning p-3 d-flex"><i class="bi bi-calendar-check-fill fs-5"></i></div>
                        <div>
                            <small class="text-muted d-block">Periode Pendaftaran</small>
                            <span class="fw-semibold text-dark small">
                                <?= format_date($scholarship['tanggal_buka']) ?> &ndash; <strong><?= format_date($scholarship['tanggal_tutup']) ?></strong>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle bg-info-subtle text-info p-3 d-flex"><i class="bi bi-megaphone-fill fs-5"></i></div>
                        <div>
                            <small class="text-muted d-block">Tanggal Pengumuman</small>
                            <span class="fw-bold text-dark small">
                                <?= !empty($scholarship['tanggal_pengumuman']) ? format_date($scholarship['tanggal_pengumuman']) : 'Menunggu Konfirmasi' ?>
                            </span>
                        </div>
                    </div>
                </div>

                <?php if (!empty($scholarship['dokumen_wajib'])): ?>
                    <div class="border-top pt-3">
                        <h6 class="fw-bold text-dark small mb-2">
                            <i class="bi bi-card-checklist text-primary me-1"></i> Dokumen Wajib Program Ini
                        </h6>
                        <div class="text-secondary small lh-base" style="white-space: pre-line;">
                            <?= e($scholarship['dokumen_wajib']) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

