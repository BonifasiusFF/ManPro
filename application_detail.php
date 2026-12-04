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
    SELECT a.*, s.nama_program, s.penyelenggara, s.kategori, s.nominal_bantuan, s.tanggal_tutup, s.tanggal_pengumuman,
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
                <p class="text-muted mb-0">
                    ID Pengajuan: <strong>#APP-<?= str_pad($app['id'], 5, '0', STR_PAD_LEFT) ?></strong> | Diajukan pada: <?= format_date($app['submitted_at'], true) ?>
                    <?php if (!empty($app['tanggal_pengumuman'])): ?>
                        | Pengumuman Beasiswa: <strong class="text-primary"><?= format_date($app['tanggal_pengumuman']) ?></strong>
                    <?php endif; ?>
                </p>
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
    <?php if ($app['status'] === 'Diterima'): ?>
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

