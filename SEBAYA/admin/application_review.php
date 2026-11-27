<?php
// admin/application_review.php - A-05 & A-06: Pemeriksaan Pengajuan & Pembaruan Status
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');
$user = current_user();

$appId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$appId) {
    header('Location: ' . BASE_URL . '/admin/applications.php');
    exit;
}

$db = get_db();

// 1. Ambil data pengajuan lengkap
$stmt = $db->prepare("
    SELECT a.*, 
           s.nama_program, s.penyelenggara, s.kategori, s.nominal_bantuan, s.kuota, s.tanggal_tutup,
           u.nama_lengkap, u.nim, u.fakultas, u.prodi, u.email, u.no_hp
    FROM applications a
    JOIN scholarships s ON a.scholarship_id = s.id
    JOIN users u ON a.user_id = u.id
    WHERE a.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $appId]);
$app = $stmt->fetch();

if (!$app) {
    header('Location: ' . BASE_URL . '/error.php?code=404');
    exit;
}

// 2. Ambil dokumen berkas
$docStmt = $db->prepare("SELECT * FROM application_documents WHERE application_id = :aid ORDER BY id ASC");
$docStmt->execute([':aid' => $appId]);
$documents = $docStmt->fetchAll();

// 3. Ambil riwayat status
$histStmt = $db->prepare("
    SELECT h.*, u.nama_lengkap as admin_name
    FROM application_status_history h
    LEFT JOIN users u ON h.admin_id = u.id
    WHERE h.application_id = :aid
    ORDER BY h.changed_at ASC
");
$histStmt->execute([':aid' => $appId]);
$history = $histStmt->fetchAll();

$errors = [];

// Handle update status (A-06 & BR-05)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_update_status'])) {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Silakan coba lagi.';
    } else {
        $statusBaru = trim($_POST['status'] ?? '');
        $catatanAdmin = trim($_POST['catatan_admin'] ?? '');

        $validStatuses = ['Terkirim', 'Sedang Ditinjau', 'Perlu Perbaikan', 'Diterima', 'Ditolak'];
        if (!in_array($statusBaru, $validStatuses)) {
            $errors[] = 'Status yang dipilih tidak valid.';
        }

        // Aturan transisi status (Section 2.10)
        if ($statusBaru === 'Perlu Perbaikan' && empty($catatanAdmin)) {
            $errors[] = 'Status "Perlu Perbaikan" wajib disertai catatan yang menjelaskan bagian yang perlu diperbaiki oleh mahasiswa.';
        }
        if ($statusBaru === 'Ditolak' && empty($catatanAdmin)) {
            $errors[] = 'Status "Ditolak" wajib disertai catatan alasan penolakan bagi mahasiswa.';
        }

        if (empty($errors)) {
            $db->beginTransaction();
            try {
                // Update applications
                $upStmt = $db->prepare("
                    UPDATE applications 
                    SET status = :status, catatan_admin = :catatan, updated_at = NOW()
                    WHERE id = :id
                ");
                $upStmt->execute([
                    ':status'  => $statusBaru,
                    ':catatan' => $catatanAdmin,
                    ':id'      => $appId
                ]);

                // Insert application_status_history
                $inHist = $db->prepare("
                    INSERT INTO application_status_history (application_id, status_lama, status_baru, catatan, admin_id, changed_at)
                    VALUES (:aid, :lama, :baru, :catatan, :admin_id, NOW())
                ");
                $inHist->execute([
                    ':aid'      => $appId,
                    ':lama'     => $app['status'],
                    ':baru'     => $statusBaru,
                    ':catatan'  => $catatanAdmin,
                    ':admin_id' => $user['id']
                ]);

                $db->commit();
                set_flash('success', "Status pengajuan berhasil diperbarui menjadi: \"$statusBaru\" dan tersimpan dalam riwayat.");
                header('Location: ' . BASE_URL . '/admin/application_review.php?id=' . $appId);
                exit;

            } catch (Exception $e) {
                $db->rollBack();
                $errors[] = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Pemeriksaan Pengajuan #' . $app['id'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-light py-4 border-bottom mb-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/index.php">Panel Admin</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/applications.php">Daftar Pengajuan</a></li>
                <li class="breadcrumb-item active" aria-current="page">Verifikasi Pengajuan #APP-<?= str_pad($app['id'], 5, '0', STR_PAD_LEFT) ?></li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-primary px-3 py-1 mb-1">Verifikasi Berkas Mahasiswa</span>
                <h2 class="fw-bold text-primary mb-1">Pemeriksaan Pengajuan: <?= e($app['nama_lengkap']) ?></h2>
                <p class="text-muted mb-0">Program: <strong><?= e($app['nama_program']) ?></strong> &bull; NIM: <?= e($app['nim']) ?></p>
            </div>
            <div>
                <span class="fs-6"><?= status_badge($app['status']) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4 small" role="alert">
            <h6 class="fw-bold mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i> Perhatian:</h6>
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Kolom Kiri: Detail Pelamar & Berkas -->
        <div class="col-lg-7">
            <!-- Profil Mahasiswa & Data Akademik -->
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                    <i class="bi bi-person-lines-fill me-2"></i> Data Pelamar & Akademik
                </h5>

                <div class="row g-3 small mb-3">
                    <div class="col-md-6">
                        <span class="text-muted d-block">Nama Lengkap</span>
                        <strong class="text-dark fs-6"><?= e($app['nama_lengkap']) ?></strong>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted d-block">NIM</span>
                        <strong class="text-dark fs-6"><?= e($app['nim']) ?></strong>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted d-block">Fakultas / Program Studi</span>
                        <span class="text-dark fw-semibold"><?= e($app['fakultas']) ?> &bull; <?= e($app['prodi']) ?></span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted d-block">Kontak Pemohon</span>
                        <span class="text-dark fw-semibold"><?= e($app['email']) ?> (<?= e($app['no_hp']) ?>)</span>
                    </div>
                </div>

                <div class="row g-3 small p-3 bg-light rounded-3 mb-3">
                    <div class="col-md-4">
                        <span class="text-muted d-block">IPK Pelamar</span>
                        <span class="fw-bold fs-5 text-primary"><?= number_format($app['ipk'], 2) ?></span>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted d-block">Semester</span>
                        <span class="fw-bold fs-5 text-dark">Semester <?= (int)$app['semester'] ?></span>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted d-block">Penghasilan Orang Tua</span>
                        <span class="fw-bold text-dark"><?= e($app['penghasilan_ortu'] ?: '-') ?></span>
                    </div>
                </div>

                <div class="mb-3 small">
                    <span class="text-muted d-block mb-1 fw-semibold">Alasan & Motivasi Pengajuan:</span>
                    <div class="p-3 bg-white border rounded text-secondary lh-base" style="white-space: pre-line;">
                        <?= e($app['alasan_pengajuan']) ?>
                    </div>
                </div>

                <?php if (!empty($app['prestasi_relevan'])): ?>
                    <div class="small">
                        <span class="text-muted d-block mb-1 fw-semibold">Prestasi / Portofolio Terkait:</span>
                        <div class="p-3 bg-white border rounded text-secondary lh-base" style="white-space: pre-line;">
                            <?= e($app['prestasi_relevan']) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Berkas yang Diunggah -->
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                    <i class="bi bi-folder-check me-2"></i> Berkas yang Diunggah Pelamar (A-05)
                </h5>

                <?php if (!empty($documents)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($documents as $doc): ?>
                            <div class="list-group-item px-0 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="p-2 bg-light rounded text-primary fs-3">
                                        <i class="bi bi-file-earmark-pdf-fill"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-semibold text-dark"><?= e($doc['jenis_dokumen']) ?></h6>
                                        <small class="text-muted d-block">
                                            <?= e($doc['nama_file']) ?> &bull; <?= number_format($doc['ukuran_file'] / 1024, 1) ?> KB &bull; <?= format_date($doc['uploaded_at'], true) ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <!-- Secure Download/Preview Endpoint (BR-10) -->
                                    <a href="<?= BASE_URL ?>/download.php?id=<?= $doc['id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i> Pratinjau
                                    </a>
                                    <a href="<?= BASE_URL ?>/download.php?id=<?= $doc['id'] ?>&mode=download" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-download"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted small">Tidak ada dokumen yang ditemukan.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Kolom Kanan: Form Pembaruan Status & Riwayat -->
        <div class="col-lg-5">
            <!-- Form Pembaruan Status (A-06 & BR-05) -->
            <div class="card card-sebaya p-4 mb-4 border-primary border-opacity-25 shadow-sm">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                    <i class="bi bi-pencil-square me-2"></i> Pembaruan Status Administrasi (A-06)
                </h5>

                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_update_status" value="1">

                    <div class="mb-3">
                        <label for="status" class="form-label fw-semibold small">Status Administrasi Baru <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="Sedang Ditinjau" <?= $app['status'] === 'Sedang Ditinjau' ? 'selected' : '' ?>>
                                Sedang Ditinjau (Pemeriksaan Berkas)
                            </option>
                            <option value="Perlu Perbaikan" <?= $app['status'] === 'Perlu Perbaikan' ? 'selected' : '' ?>>
                                Perlu Perbaikan (Minta Mahasiswa Revisi)
                            </option>
                            <option value="Diterima" <?= $app['status'] === 'Diterima' ? 'selected' : '' ?>>
                                Diterima (Lolos Seleksi Administrasi)
                            </option>
                            <option value="Ditolak" <?= $app['status'] === 'Ditolak' ? 'selected' : '' ?>>
                                Ditolak (Tidak Memenuhi Syarat)
                            </option>
                            <option value="Terkirim" <?= $app['status'] === 'Terkirim' ? 'selected' : '' ?>>
                                Terkirim (Antrean Awal)
                            </option>
                        </select>
                        <div class="form-text small">Status "Perlu Perbaikan" dan "Ditolak" wajib menyertakan catatan penjelasan.</div>
                    </div>

                    <div class="mb-4">
                        <label for="catatan_admin" class="form-label fw-semibold small">Catatan Pemeriksa / Instruksi untuk Mahasiswa</label>
                        <textarea class="form-control" id="catatan_admin" name="catatan_admin" rows="4" placeholder="Tuliskan catatan verifikasi berkas, bagian yang perlu diperbaiki, atau alasan penolakan..."><?= e($app['catatan_admin']) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary-sebaya w-100 py-2">
                        <i class="bi bi-check2-circle me-1"></i> Simpan & Perbarui Status
                    </button>
                </form>
            </div>

            <!-- Timeline Riwayat Perubahan Status -->
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                    <i class="bi bi-clock-history me-2"></i> Log Riwayat Status
                </h5>

                <div class="timeline">
                    <?php foreach ($history as $h): ?>
                        <div class="timeline-item active">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark small"><?= status_badge($h['status_baru']) ?></span>
                                    <small class="text-muted" style="font-size: 0.75rem;"><?= date('d/m/y H:i', strtotime($h['changed_at'])) ?></small>
                                </div>
                                <?php if (!empty($h['admin_name'])): ?>
                                    <small class="text-muted d-block mb-1" style="font-size: 0.78rem;">
                                        <i class="bi bi-person-check me-1"></i> Petugas: <?= e($h['admin_name']) ?>
                                    </small>
                                <?php endif; ?>
                                <?php if (!empty($h['catatan'])): ?>
                                    <div class="small text-secondary bg-light p-2 rounded border mt-2" style="font-size: 0.8rem;">
                                        <i class="bi bi-chat-left-text me-1 text-primary"></i> <?= e($h['catatan']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr class="my-3">
                <a href="<?= BASE_URL ?>/admin/applications.php" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pengajuan
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

