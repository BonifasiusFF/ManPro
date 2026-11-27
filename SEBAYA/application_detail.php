<?php
// application_detail.php - P-08: Detail Status & Catatan Pengajuan Mahasiswa
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

require_login();
$user = current_user();

$appId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$appId) {
    header('Location: ' . BASE_URL . '/my_applications.php');
    exit;
}

$db = get_db();

// Ambil pengajuan beserta detail program dan pemohon
$stmt = $db->prepare("
    SELECT a.*, s.nama_program, s.penyelenggara, s.kategori, s.nominal_bantuan, s.tanggal_tutup,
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

// BR-04: Periksa kepemilikan pengajuan (hanya pemilik atau admin yang berhak)
if ($user['role'] !== 'admin' && (int)$user['id'] !== (int)$app['user_id']) {
    header('Location: ' . BASE_URL . '/error.php?code=403');
    exit;
}

// Ambil dokumen-dokumen pengajuan
$docStmt = $db->prepare("SELECT * FROM application_documents WHERE application_id = :aid ORDER BY id ASC");
$docStmt->execute([':aid' => $appId]);
$documents = $docStmt->fetchAll();

// Ambil riwayat status (application_status_history)
$histStmt = $db->prepare("
    SELECT h.*, u.nama_lengkap as admin_name
    FROM application_status_history h
    LEFT JOIN users u ON h.admin_id = u.id
    WHERE h.application_id = :aid
    ORDER BY h.changed_at ASC
");
$histStmt->execute([':aid' => $appId]);
$history = $histStmt->fetchAll();

$isClosed = strtotime($app['tanggal_tutup']) < strtotime(date('Y-m-d'));
$errors = [];

// Penanganan UC-09: Mahasiswa mengirim perbaikan pengajuan saat status 'Perlu Perbaikan' (BR-07)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_resubmit']) && $user['role'] === 'mahasiswa') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Silakan coba lagi.';
    } elseif ($app['status'] !== 'Perlu Perbaikan') {
        $errors[] = 'Pengajuan ini tidak dalam status Perlu Perbaikan.';
    } elseif ($isClosed) {
        $errors[] = 'Batas waktu pendaftaran untuk program beasiswa ini telah lewat, perbaikan tidak dapat dikirim.';
    } else {
        $catatan_perbaikan = trim($_POST['catatan_perbaikan'] ?? '');
        $alasan_update = trim($_POST['alasan_pengajuan'] ?? $app['alasan_pengajuan']);
        
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        $maxFileSize = 2 * 1024 * 1024; // 2MB

        $db->beginTransaction();
        try {
            // Upload dokumen perbaikan baru bila ada file yang diunggah
            if (!empty($_FILES['doc_perbaikan']['name']) && $_FILES['doc_perbaikan']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['doc_perbaikan'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                if (!in_array($ext, $allowedExtensions)) {
                    throw new Exception("Berkas perbaikan harus berformat PDF, JPG, atau PNG.");
                }
                if ($file['size'] > $maxFileSize) {
                    throw new Exception("Ukuran berkas perbaikan melebihi batas maksimal 2.00 MB.");
                }

                $uploadDir = __DIR__ . '/uploads/documents/';
                $safeFileName = 'app_' . $appId . '_revised_' . time() . '.' . $ext;
                $targetPath = $uploadDir . $safeFileName;

                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    $insertDoc = $db->prepare("
                        INSERT INTO application_documents (application_id, jenis_dokumen, nama_file, lokasi_file, tipe_file, ukuran_file, uploaded_at)
                        VALUES (:aid, :jenis, :nama, :lokasi, :tipe, :ukuran, NOW())
                    ");
                    $jenisDok = !empty($_POST['jenis_dokumen_perbaikan']) ? trim($_POST['jenis_dokumen_perbaikan']) : 'Dokumen Perbaikan Revisi';
                    $insertDoc->execute([
                        ':aid'    => $appId,
                        ':jenis'  => $jenisDok,
                        ':nama'   => $file['name'],
                        ':lokasi' => $safeFileName,
                        ':tipe'   => $file['type'],
                        ':ukuran' => $file['size']
                    ]);
                }
            }

            // Update status kembali ke 'Terkirim' (BR-07)
            $updateStmt = $db->prepare("
                UPDATE applications 
                SET status = 'Terkirim', alasan_pengajuan = :alasan, updated_at = NOW() 
                WHERE id = :aid
            ");
            $updateStmt->execute([
                ':alasan' => $alasan_update,
                ':aid'    => $appId
            ]);

            // Catat ke riwayat perubahan status
            $histInsert = $db->prepare("
                INSERT INTO application_status_history (application_id, status_lama, status_baru, catatan, changed_at)
                VALUES (:aid, 'Perlu Perbaikan', 'Terkirim', :catatan, NOW())
            ");
            $logCatatan = 'Mahasiswa mengirim ulang berkas perbaikan. ' . (!empty($catatan_perbaikan) ? 'Catatan: ' . $catatan_perbaikan : '');
            $histInsert->execute([
                ':aid'     => $appId,
                ':catatan' => $logCatatan
            ]);

            $db->commit();
            set_flash('success', 'Perbaikan berhasil dikirim ulang! Status pengajuan kini kembali "Terkirim" untuk diperiksa admin.');
            header('Location: ' . BASE_URL . '/application_detail.php?id=' . $appId);
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Gagal mengirim perbaikan: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Status Pengajuan - ' . $app['nama_program'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="bg-light py-4 border-bottom mb-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                <?php if ($user['role'] === 'admin'): ?>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/applications.php">Verifikasi Pengajuan</a></li>
                <?php else: ?>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/my_applications.php">Pengajuan Saya</a></li>
                <?php endif; ?>
                <li class="breadcrumb-item active" aria-current="page">Detail Pengajuan #<?= $app['id'] ?></li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge-category mb-1 d-inline-block"><?= e($app['kategori']) ?></span>
                <h2 class="fw-bold text-primary mb-1"><?= e($app['nama_program']) ?></h2>
                <p class="text-muted mb-0">ID Pengajuan: <strong>#APP-<?= str_pad($app['id'], 5, '0', STR_PAD_LEFT) ?></strong> | Diajukan pada: <?= format_date($app['submitted_at'], true) ?></p>
            </div>
            <div>
                <span class="fs-6"><?= status_badge($app['status']) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <h6 class="fw-bold mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i> Perhatian:</h6>
            <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Status Banner Alert -->
    <?php if ($app['status'] === 'Perlu Perbaikan'): ?>
        <div class="alert alert-warning border-warning p-4 rounded-3 shadow-sm mb-4">
            <div class="d-flex gap-3">
                <i class="bi bi-exclamation-triangle-fill fs-2 text-warning"></i>
                <div>
                    <h5 class="fw-bold text-dark mb-1">Pengajuan Membutuhkan Perbaikan / Kelengkapan Berkas</h5>
                    <p class="mb-2 text-dark">
                        Admin verifikator telah memeriksa berkas Anda dan meminta perbaikan data atau unggahan dokumen baru.
                    </p>
                    <div class="p-3 bg-white rounded border border-warning-subtle text-dark small mb-3">
                        <strong>Catatan Resmi Pengelola:</strong><br>
                        <i class="bi bi-chat-quote-fill text-muted me-1"></i> <?= e($app['catatan_admin'] ?: 'Mohon periksa dan lengkapi berkas yang dipersyaratkan.') ?>
                    </div>
                    <?php if ($user['role'] === 'mahasiswa' && !$isClosed): ?>
                        <a href="#formPerbaikanSection" class="btn btn-warning fw-bold btn-sm">
                            <i class="bi bi-pencil-square me-1"></i> Lengkapi Berkas / Kirim Ulang Perbaikan
                        </a>
                    <?php elseif ($isClosed): ?>
                        <span class="badge bg-secondary">Batas waktu program beasiswa telah berakhir.</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php elseif ($app['status'] === 'Diterima'): ?>
        <div class="alert alert-success border-success p-4 rounded-3 shadow-sm mb-4">
            <div class="d-flex gap-3">
                <i class="bi bi-check-circle-fill fs-2 text-success"></i>
                <div>
                    <h5 class="fw-bold text-success mb-1">Selamat! Pengajuan Beasiswa Anda Diterima</h5>
                    <p class="mb-0 text-dark">
                        Pengajuan Anda telah disetujui oleh tim verifikator dan komite beasiswa universitas.
                        <?= !empty($app['catatan_admin']) ? '<br><strong>Catatan:</strong> ' . e($app['catatan_admin']) : '' ?>
                    </p>
                </div>
            </div>
        </div>
    <?php elseif ($app['status'] === 'Ditolak'): ?>
        <div class="alert alert-secondary p-4 rounded-3 shadow-sm mb-4">
            <div class="d-flex gap-3">
                <i class="bi bi-x-circle-fill fs-2 text-danger"></i>
                <div>
                    <h5 class="fw-bold text-dark mb-1">Pengajuan Belum Dapat Diterima</h5>
                    <p class="mb-0 text-muted">
                        Terima kasih telah berpartisipasi. Mohon maaf, pengajuan Anda belum dapat diloloskan pada periode ini.<br>
                        <strong>Alasan / Catatan:</strong> <?= e($app['catatan_admin'] ?: 'Tidak memenuhi kriteria kualifikasi atau kuota penerima telah penuh.') ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Kolom Kiri: Rincian Pengajuan & Berkas -->
        <div class="col-lg-8">
            <!-- Data Akademik & Ekonomi -->
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                    <i class="bi bi-person-lines-fill me-2"></i> Informasi Pelamar & Data Pengajuan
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
                        <strong class="text-dark"><?= e($app['fakultas']) ?> &bull; <?= e($app['prodi']) ?></strong>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted d-block">Kontak Pemohon</span>
                        <strong class="text-dark"><?= e($app['email']) ?> (<?= e($app['no_hp']) ?>)</strong>
                    </div>
                </div>

                <div class="row g-3 small p-3 bg-light rounded-3 mb-3">
                    <div class="col-md-4">
                        <span class="text-muted d-block">IPK Terakhir</span>
                        <span class="fw-bold fs-5 text-primary"><?= number_format($app['ipk'], 2) ?></span>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted d-block">Semester</span>
                        <span class="fw-bold fs-5 text-dark">Semester <?= (int)$app['semester'] ?></span>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted d-block">Penghasilan Ortu/Wali</span>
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
                        <span class="text-muted d-block mb-1 fw-semibold">Prestasi / Organisasi:</span>
                        <div class="p-3 bg-white border rounded text-secondary lh-base" style="white-space: pre-line;">
                            <?= e($app['prestasi_relevan']) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Dokumen yang Diunggah -->
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                    <i class="bi bi-file-earmark-check me-2"></i> Berkas Dokumen Terunggah
                </h5>

                <?php if (!empty($documents)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($documents as $doc): ?>
                            <div class="list-group-item px-0 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="p-2 bg-light rounded text-primary fs-3">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-semibold text-dark"><?= e($doc['jenis_dokumen']) ?></h6>
                                        <small class="text-muted d-block">
                                            <?= e($doc['nama_file']) ?> &bull; <?= number_format($doc['ukuran_file'] / 1024, 1) ?> KB &bull; <?= format_date($doc['uploaded_at'], true) ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <!-- Secure Preview & Download Endpoints (BR-10) -->
                                    <a href="<?= BASE_URL ?>/download.php?id=<?= $doc['id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i> Lihat Dokumen
                                    </a>
                                    <a href="<?= BASE_URL ?>/download.php?id=<?= $doc['id'] ?>&mode=download" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-download"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted small">Belum ada dokumen yang tercatat.</div>
                <?php endif; ?>
            </div>

            <!-- Form Perbaikan Berkas (Hanya Tampil Jika Status 'Perlu Perbaikan') -->
            <?php if ($app['status'] === 'Perlu Perbaikan' && $user['role'] === 'mahasiswa' && !$isClosed): ?>
                <div class="card card-sebaya p-4 mb-4 border-warning shadow-sm" id="formPerbaikanSection">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        <i class="bi bi-pencil-square text-warning me-2"></i> Formulir Perbaikan Pengajuan (UC-09)
                    </h5>
                    <p class="text-muted small mb-3">
                        Silakan perbarui alasan motivasi dan unggah berkas yang diminta oleh pengelola beasiswa. Setelah dikirim, status akan otomatis kembali menjadi <strong>"Terkirim"</strong> untuk ditinjau ulang.
                    </p>

                    <form method="POST" action="" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action_resubmit" value="1">

                        <div class="mb-3">
                            <label for="alasan_pengajuan" class="form-label fw-semibold small">Perbarui Alasan / Keterangan Tambahan</label>
                            <textarea class="form-control" id="alasan_pengajuan" name="alasan_pengajuan" rows="3" required><?= e($app['alasan_pengajuan']) ?></textarea>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="jenis_dokumen_perbaikan" class="form-label fw-semibold small">Jenis Berkas yang Diunggah Ulang</label>
                                <input type="text" class="form-control" id="jenis_dokumen_perbaikan" name="jenis_dokumen_perbaikan" placeholder="Contoh: SKTM Legalisir 2026 / Transkrip Revisi">
                            </div>
                            <div class="col-md-6">
                                <label for="doc_perbaikan" class="form-label fw-semibold small">Pilih File Baru (PDF/JPG/PNG, Max 2MB)</label>
                                <input type="file" class="form-control validate-file" id="doc_perbaikan" name="doc_perbaikan" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="catatan_perbaikan" class="form-label fw-semibold small">Catatan Mahasiswa untuk Verifikator</label>
                            <input type="text" class="form-control" id="catatan_perbaikan" name="catatan_perbaikan" placeholder="Contoh: Saya telah mengunggah SKTM berstempel basah kelurahan terbaru sesuai arahan.">
                        </div>

                        <button type="submit" class="btn btn-warning fw-bold px-4 py-2">
                            <i class="bi bi-send-check me-1"></i> Kirim Ulang Perbaikan Pengajuan
                        </button>
                    </form>
                </div>
            <?php endif; ?>

        </div>

        <!-- Kolom Kanan: Timeline Riwayat Status & Catatan -->
        <div class="col-lg-4">
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm sticky-top" style="top: 80px;">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                    <i class="bi bi-clock-history me-2"></i> Riwayat Perkembangan
                </h5>

                <div class="timeline">
                    <?php foreach ($history as $h): ?>
                        <div class="timeline-item active">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content shadow-xs">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark small"><?= status_badge($h['status_baru']) ?></span>
                                    <small class="text-muted" style="font-size: 0.75rem;"><?= date('d/m/y H:i', strtotime($h['changed_at'])) ?></small>
                                </div>
                                <?php if (!empty($h['admin_name'])): ?>
                                    <small class="text-muted d-block mb-1" style="font-size: 0.78rem;">
                                        <i class="bi bi-person-check me-1"></i> Oleh: <?= e($h['admin_name']) ?>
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

                <div class="d-grid gap-2">
                    <?php if ($user['role'] === 'admin'): ?>
                        <a href="<?= BASE_URL ?>/admin/application_review.php?id=<?= $app['id'] ?>" class="btn btn-primary-sebaya">
                            <i class="bi bi-shield-check me-1"></i> Panel Verifikasi Admin
                        </a>
                        <a href="<?= BASE_URL ?>/admin/applications.php" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pengajuan
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/my_applications.php" class="btn btn-outline-sebaya">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Pengajuan Saya
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

