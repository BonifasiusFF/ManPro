<?php
// admin/index.php - A-01: Dashboard Admin Pengelola Beasiswa SEBAYA
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');
$user = current_user();

$pageTitle = 'Dashboard Admin';

$db = get_db();

// 1. Statistik Program
$progStmt = $db->query("
    SELECT 
        COUNT(*) as total_programs,
        SUM(CASE WHEN status_publikasi = 'dipublikasikan' THEN 1 ELSE 0 END) as active_programs,
        SUM(CASE WHEN status_publikasi = 'draft' THEN 1 ELSE 0 END) as draft_programs
    FROM scholarships
");
$progStats = $progStmt->fetch();

// 2. Statistik Pengajuan per Status (FR-12)
$appStmt = $db->query("
    SELECT 
        COUNT(*) as total_applications,
        SUM(CASE WHEN status = 'Terkirim' THEN 1 ELSE 0 END) as count_terkirim,
        SUM(CASE WHEN status = 'Sedang Ditinjau' THEN 1 ELSE 0 END) as count_ditinjau,
        SUM(CASE WHEN status = 'Perlu Perbaikan' THEN 1 ELSE 0 END) as count_perbaikan,
        SUM(CASE WHEN status = 'Diterima' THEN 1 ELSE 0 END) as count_diterima,
        SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END) as count_ditolak
    FROM applications
");
$appStats = $appStmt->fetch();

// 3. Pengajuan Terbaru yang Memerlukan Tindakan (Terkirim / Sedang Ditinjau)
$recentStmt = $db->query("
    SELECT a.*, s.nama_program, u.nama_lengkap, u.nim, u.fakultas, u.prodi
    FROM applications a
    JOIN scholarships s ON a.scholarship_id = s.id
    JOIN users u ON a.user_id = u.id
    ORDER BY a.submitted_at DESC
    LIMIT 6
");
$recentApps = $recentStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-light py-4 border-bottom mb-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-primary px-3 py-1 mb-1">Panel Administrasi Beasiswa</span>
                <h2 class="fw-bold text-primary mb-1">Dashboard Pengelola SEBAYA</h2>
                <p class="text-muted mb-0">Selamat datang, <strong><?= e($user['nama_lengkap']) ?></strong>. Ringkasan operasional dan verifikasi berkas beasiswa.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/admin/scholarship_form.php" class="btn btn-primary-sebaya">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Program Baru
                </a>
                <a href="<?= BASE_URL ?>/admin/applications.php" class="btn btn-outline-sebaya">
                    <i class="bi bi-list-check me-1"></i> Semua Pengajuan
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">
    <div class="row">
        <!-- Admin Sidebar Navigation -->
        <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

        <!-- Main Content Area -->
        <div class="col-lg-9 col-md-8">
            <!-- Metric Cards (Overview) -->
            <div class="row g-3 mb-4">
                <div class="col-md-4 col-sm-6">
                    <div class="metric-card">
                        <div>
                            <small class="text-muted fw-semibold d-block">Program Beasiswa</small>
                            <h3 class="fw-bold text-primary mb-0"><?= (int)$progStats['total_programs'] ?></h3>
                            <small class="text-success"><i class="bi bi-check-circle"></i> <?= (int)$progStats['active_programs'] ?> Aktif Publik</small>
                        </div>
                        <div class="metric-icon bg-primary-subtle text-primary">
                            <i class="bi bi-award-fill"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 col-sm-6">
                    <div class="metric-card">
                        <div>
                            <small class="text-muted fw-semibold d-block">Total Pengajuan</small>
                            <h3 class="fw-bold text-dark mb-0"><?= (int)$appStats['total_applications'] ?></h3>
                            <small class="text-muted">Dari seluruh program</small>
                        </div>
                        <div class="metric-icon bg-secondary-subtle text-secondary">
                            <i class="bi bi-file-earmark-person-fill"></i>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 col-sm-12">
                    <div class="metric-card">
                        <div>
                            <small class="text-muted fw-semibold d-block">Perlu Verifikasi</small>
                            <h3 class="fw-bold text-warning mb-0"><?= (int)$appStats['count_terkirim'] ?></h3>
                            <small class="text-warning fw-semibold">Antrean berkas baru</small>
                        </div>
                        <div class="metric-icon bg-warning-subtle text-warning">
                            <i class="bi bi-inbox-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Distribution (FR-12 Breakdown) -->
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">
                    <i class="bi bi-pie-chart-fill me-2"></i> Rekapitulasi Pengajuan Berdasarkan Status (FR-12)
                </h5>

                <div class="row g-3 text-center">
                    <div class="col-md col-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="badge bg-primary px-2 py-1 mb-2">Terkirim</span>
                            <h4 class="fw-bold mb-0 text-primary"><?= (int)$appStats['count_terkirim'] ?></h4>
                            <small class="text-muted">Belum Ditinjau</small>
                        </div>
                    </div>

                    <div class="col-md col-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="badge bg-warning text-dark px-2 py-1 mb-2">Sedang Ditinjau</span>
                            <h4 class="fw-bold mb-0 text-warning"><?= (int)$appStats['count_ditinjau'] ?></h4>
                            <small class="text-muted">Pemeriksaan Berkas</small>
                        </div>
                    </div>

                    <div class="col-md col-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="badge bg-danger px-2 py-1 mb-2">Perlu Perbaikan</span>
                            <h4 class="fw-bold mb-0 text-danger"><?= (int)$appStats['count_perbaikan'] ?></h4>
                            <small class="text-muted">Menunggu Revisi Mhs</small>
                        </div>
                    </div>

                    <div class="col-md col-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="badge bg-success px-2 py-1 mb-2">Diterima</span>
                            <h4 class="fw-bold mb-0 text-success"><?= (int)$appStats['count_diterima'] ?></h4>
                            <small class="text-muted">Lolos Verifikasi</small>
                        </div>
                    </div>

                    <div class="col-md col-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="badge bg-secondary px-2 py-1 mb-2">Ditolak</span>
                            <h4 class="fw-bold mb-0 text-secondary"><?= (int)$appStats['count_ditolak'] ?></h4>
                            <small class="text-muted">Tidak Memenuhi Syarat</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Pengajuan Terbaru -->
            <div class="card card-sebaya border-0 shadow-sm overflow-hidden mb-4">
                <div class="card-sebaya-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-clock-history me-2"></i> Pengajuan Masuk Terbaru</span>
                    <a href="<?= BASE_URL ?>/admin/applications.php" class="btn btn-outline-sebaya btn-sm">
                        Lihat Semua <i class="bi bi-chevron-right ms-1"></i>
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted small">
                            <tr>
                                <th scope="col" class="ps-3">Pemohon</th>
                                <th scope="col">Program Beasiswa</th>
                                <th scope="col">IPK / Sem</th>
                                <th scope="col">Status</th>
                                <th scope="col">Tgl Kirim</th>
                                <th scope="col" class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentApps)): ?>
                                <?php foreach ($recentApps as $row): ?>
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-bold text-dark"><?= e($row['nama_lengkap']) ?></div>
                                            <small class="text-muted"><?= e($row['nim']) ?> &bull; <?= e($row['prodi']) ?></small>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold text-primary"><?= e($row['nama_program']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= number_format($row['ipk'], 2) ?></span>
                                            <small class="text-muted">Sem <?= (int)$row['semester'] ?></small>
                                        </td>
                                        <td>
                                            <?= status_badge($row['status']) ?>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?= format_date($row['submitted_at']) ?></small>
                                        </td>
                                        <td class="text-end pe-3">
                                            <a href="<?= BASE_URL ?>/admin/application_review.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary-sebaya">
                                                <i class="bi bi-search me-1"></i> Periksa
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        Belum ada data pengajuan masuk.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

