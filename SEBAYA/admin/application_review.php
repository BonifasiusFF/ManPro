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
           s.nama_program, s.penyelenggara, s.kategori, s.nominal_bantuan, s.nominal_potongan_bks, s.metode_pencairan, s.durasi_semester, s.kuota, s.tanggal_tutup, s.tanggal_pengumuman,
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

        $validStatuses = ['Terkirim', 'Sedang Ditinjau', 'Diterima', 'Ditolak'];
        if (!in_array($statusBaru, $validStatuses)) {
            $errors[] = 'Status yang dipilih tidak valid.';
        }

        // Aturan transisi status
        if ($statusBaru === 'Ditolak' && empty($catatanAdmin)) {
            $errors[] = 'Status "Ditolak" wajib disertai catatan alasan penolakan bagi mahasiswa.';
        }

        if (empty($errors)) {
            $db->beginTransaction();
            try {
                // Hitung masa berlaku penerimaan beasiswa (berlaku_sampai)
                $berlakuSampai = null;
                if ($statusBaru === 'Diterima') {
                    $durasiSem = (int)($app['durasi_semester'] ?? 1);
                    if ($durasiSem >= 8) {
                        $sisaSem = max(1, 8 - (int)($app['semester'] ?? 1) + 1);
                        $months = $sisaSem * 6;
                    } else {
                        $months = max(1, $durasiSem) * 6;
                    }
                    $berlakuSampai = date('Y-m-d', strtotime("+$months months"));
                }

                // Update applications
                $upStmt = $db->prepare("
                    UPDATE applications 
                    SET status = :status, catatan_admin = :catatan, berlaku_sampai = :berlaku, updated_at = NOW()
                    WHERE id = :id
                ");
                $upStmt->execute([
                    ':status'  => $statusBaru,
                    ':catatan' => $catatanAdmin,
                    ':berlaku' => $berlakuSampai,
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

                // Otomatis catat/hapus potongan BKS jika status Diterima dan metode pencairan potong_bks
                if ($statusBaru === 'Diterima' && ($app['metode_pencairan'] ?? 'potong_bks') === 'potong_bks' && (int)$app['nominal_potongan_bks'] > 0) {
                    $dedStmt = $db->prepare("
                        INSERT INTO bks_deductions (user_id, application_id, scholarship_id, nominal_potongan, status_pencairan, keterangan)
                        VALUES (:uid, :aid, :sid, :nom, 'Dipotong ke BKS', :ket)
                        ON DUPLICATE KEY UPDATE nominal_potongan = VALUES(nominal_potongan), keterangan = VALUES(keterangan)
                    ");
                    $dedStmt->execute([
                        ':uid' => $app['user_id'],
                        ':aid' => $appId,
                        ':sid' => $app['scholarship_id'],
                        ':nom' => (int)$app['nominal_potongan_bks'],
                        ':ket' => 'Potongan otomatis dari ' . $app['nama_program']
                    ]);
                } elseif ($statusBaru !== 'Diterima') {
                    $delDed = $db->prepare("DELETE FROM bks_deductions WHERE application_id = :aid");
                    $delDed->execute([':aid' => $appId]);
                }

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

<!-- Header Banner -->
<div class="py-5 mb-4" style="background: linear-gradient(135deg, #091a38 0%, #0f2b5c 60%, #1e3a8a 100%); color: white; border-bottom: 1px solid rgba(255,255,255,0.1);">
    <div class="container py-2">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-3">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/index.php" class="text-white-50 text-decoration-none">Panel Admin</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/applications.php" class="text-white-50 text-decoration-none">Daftar Pengajuan</a></li>
                <li class="breadcrumb-item text-white active" aria-current="page">Verifikasi #APP-<?= str_pad($app['id'], 5, '0', STR_PAD_LEFT) ?></li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-white text-primary fw-bold px-3 py-2 rounded-pill small mb-2 d-inline-block">
                    <i class="bi bi-shield-check text-warning me-1"></i> Verifikasi Berkas Mahasiswa
                </span>
                <h2 class="display-6 fw-bold mb-2 text-white">Pemeriksaan: <?= e($app['nama_lengkap']) ?></h2>
                <p class="text-white-50 lead fs-6 mb-0">
                    <i class="bi bi-award me-1"></i> Program: <strong class="text-white"><?= e($app['nama_program']) ?></strong>
                    &bull; NIM: <strong class="text-white"><?= e($app['nim']) ?></strong>
                    &bull; Diajukan: <?= format_date($app['submitted_at'], true) ?>
                    <?php if (!empty($app['tanggal_pengumuman'])): ?>
                        &bull; Pengumuman: <strong class="text-white"><?= format_date($app['tanggal_pengumuman']) ?></strong>
                    <?php endif; ?>
                </p>
            </div>
            <div class="text-md-end">
                <div class="fs-6 mb-2"><?= status_badge($app['status']) ?></div>
                <small class="text-white-50 d-block">ID #APP-<?= str_pad($app['id'], 5, '0', STR_PAD_LEFT) ?></small>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-4 small" role="alert">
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
            <div class="card card-sebaya p-4 p-md-5 mb-4 border-0 shadow-sm" style="transform: none;">
                <h5 class="fw-bold text-primary border-bottom pb-3 mb-4 d-flex align-items-center gap-2">
                    <span class="rounded-3 bg-primary-subtle text-primary p-2 d-inline-flex"><i class="bi bi-person-lines-fill"></i></span>
                    <span>Data Pelamar & Akademik</span>
                </h5>

                <div class="row g-3 small mb-4">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-4 border border-light-subtle h-100">
                            <span class="text-muted d-block mb-1"><i class="bi bi-person me-1 text-primary"></i> Nama Lengkap</span>
                            <strong class="text-dark fs-6"><?= e($app['nama_lengkap']) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-4 border border-light-subtle h-100">
                            <span class="text-muted d-block mb-1"><i class="bi bi-card-heading me-1 text-primary"></i> NIM</span>
                            <strong class="text-dark fs-6"><?= e($app['nim']) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-4 border border-light-subtle h-100">
                            <span class="text-muted d-block mb-1"><i class="bi bi-bank me-1 text-primary"></i> Fakultas / Program Studi</span>
                            <strong class="text-dark"><?= e($app['fakultas']) ?> &bull; <?= e($app['prodi']) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-4 border border-light-subtle h-100">
                            <span class="text-muted d-block mb-1"><i class="bi bi-envelope me-1 text-primary"></i> Kontak Pemohon</span>
                            <strong class="text-dark d-block"><?= e($app['email']) ?></strong>
                            <small class="text-muted"><i class="bi bi-whatsapp text-success me-1"></i><?= e($app['no_hp']) ?></small>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Nilai & Ekonomi -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="p-3 rounded-4 bg-primary-subtle bg-opacity-50 border border-primary-subtle h-100 d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-white text-primary p-2 d-flex shadow-xs"><i class="bi bi-mortarboard-fill fs-5"></i></div>
                            <div>
                                <small class="text-muted d-block">IPK Pelamar</small>
                                <span class="fw-bold fs-5 text-primary"><?= number_format($app['ipk'], 2) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded-4 bg-light border border-light-subtle h-100 d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-warning-subtle text-warning p-2 d-flex"><i class="bi bi-journal-bookmark-fill fs-5"></i></div>
                            <div>
                                <small class="text-muted d-block">Semester</small>
                                <span class="fw-bold fs-5 text-dark">Sem. <?= (int)$app['semester'] ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded-4 bg-light border border-light-subtle h-100 d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-success-subtle text-success p-2 d-flex"><i class="bi bi-cash-stack fs-5"></i></div>
                            <div>
                                <small class="text-muted d-block">Penghasilan Ortu</small>
                                <span class="fw-bold text-dark small"><?= e($app['penghasilan_ortu'] ?: '-') ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <span class="text-dark d-block mb-2 fw-bold small"><i class="bi bi-chat-square-text text-primary me-1"></i> Alasan & Motivasi Pengajuan</span>
                    <div class="p-3 p-md-4 bg-light rounded-4 border border-light-subtle text-secondary lh-lg small" style="white-space: pre-line;">
                        <?= e($app['alasan_pengajuan']) ?>
                    </div>
                </div>

                <?php if (!empty($app['prestasi_relevan'])): ?>
                    <div class="mb-0">
                        <span class="text-dark d-block mb-2 fw-bold small"><i class="bi bi-trophy text-warning me-1"></i> Prestasi / Portofolio Terkait</span>
                        <div class="p-3 p-md-4 bg-light rounded-4 border border-light-subtle text-secondary lh-lg small" style="white-space: pre-line;">
                            <?= e($app['prestasi_relevan']) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Berkas yang Diunggah -->
            <div class="card card-sebaya p-4 p-md-5 mb-4 border-0 shadow-sm" style="transform: none;">
                <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-4 gap-2">
                    <h5 class="fw-bold text-primary mb-0 d-flex align-items-center gap-2">
                        <span class="rounded-3 bg-primary-subtle text-primary p-2 d-inline-flex"><i class="bi bi-folder-check"></i></span>
                        <span>Berkas yang Diunggah Pelamar</span>
                    </h5>
                    <span class="badge bg-primary-subtle text-primary"><?= count($documents) ?> Berkas</span>
                </div>

                <?php if (!empty($documents)): ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($documents as $doc): ?>
                            <div class="p-3 rounded-4 border bg-light bg-opacity-75 d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 bg-primary-subtle text-primary p-3 d-flex fs-4">
                                        <i class="bi bi-file-earmark-pdf-fill"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1 fw-bold text-dark"><?= e($doc['jenis_dokumen']) ?></h6>
                                        <small class="text-muted d-block">
                                            <?= e($doc['nama_file']) ?> &bull; <?= number_format($doc['ukuran_file'] / 1024, 1) ?> KB &bull; <?= format_date($doc['uploaded_at'], true) ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <!-- Secure Download/Preview Endpoint (BR-10) -->
                                    <a href="<?= BASE_URL ?>/download.php?id=<?= $doc['id'] ?>" target="_blank" class="btn btn-sm btn-outline-sebaya px-3">
                                        <i class="bi bi-eye me-1"></i> Pratinjau
                                    </a>
                                    <a href="<?= BASE_URL ?>/download.php?id=<?= $doc['id'] ?>&mode=download" class="btn btn-sm btn-primary-sebaya px-3" title="Unduh Berkas">
                                        <i class="bi bi-download me-1"></i> Unduh
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="p-4 rounded-4 bg-light text-center text-muted small border">
                        <i class="bi bi-folder-x fs-3 d-block mb-2"></i>
                        Tidak ada dokumen yang ditemukan.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Kolom Kanan: Form Pembaruan Status & Riwayat -->
        <div class="col-lg-5">
            <!-- Form Pembaruan Status (A-06 & BR-05) -->
            <div class="card card-sebaya p-4 p-md-5 mb-4 border-0 shadow-sm" style="transform: none;">
                <h5 class="fw-bold text-primary border-bottom pb-3 mb-4 d-flex align-items-center gap-2">
                    <span class="rounded-3 bg-primary-subtle text-primary p-2 d-inline-flex"><i class="bi bi-pencil-square"></i></span>
                    <span>Pembaruan Status Administrasi</span>
                </h5>

                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_update_status" value="1">

                    <div class="mb-3">
                        <label for="status" class="form-label fw-bold small text-dark">Status Administrasi Baru <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="Sedang Ditinjau" <?= $app['status'] === 'Sedang Ditinjau' ? 'selected' : '' ?>>
                                Sedang Ditinjau (Pemeriksaan Berkas)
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
                        <div class="form-text small">Status "Ditolak" wajib menyertakan catatan penjelasan.</div>
                    </div>

                    <div class="mb-4">
                        <label for="catatan_admin" class="form-label fw-bold small text-dark">Catatan Pemeriksa / Instruksi untuk Mahasiswa</label>
                        <textarea class="form-control" id="catatan_admin" name="catatan_admin" rows="4" placeholder="Tuliskan catatan verifikasi berkas atau alasan penolakan..."><?= e($app['catatan_admin']) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary-sebaya w-100 py-3 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Simpan & Perbarui Status
                    </button>
                </form>
            </div>

            <!-- Timeline Riwayat Perubahan Status -->
            <div class="card card-sebaya p-4 p-md-5 mb-4 border-0 shadow-sm" style="transform: none;">
                <h5 class="fw-bold text-primary border-bottom pb-3 mb-4 d-flex align-items-center gap-2">
                    <span class="rounded-3 bg-primary-subtle text-primary p-2 d-inline-flex"><i class="bi bi-clock-history"></i></span>
                    <span>Log Riwayat Status</span>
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

                <hr class="my-4">
                <a href="<?= BASE_URL ?>/admin/applications.php" class="btn btn-outline-sebaya w-100">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pengajuan
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

