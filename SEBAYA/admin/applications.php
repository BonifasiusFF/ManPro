<?php
// admin/applications.php - A-04: Daftar Pengajuan Beasiswa Mahasiswa
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');
$user = current_user();

$pageTitle = 'Daftar Pengajuan Mahasiswa';

$db = get_db();

// Ambil daftar program beasiswa untuk dropdown filter
$progStmt = $db->query("SELECT id, nama_program FROM scholarships ORDER BY id DESC");
$programs = $progStmt->fetchAll();

// Filter parameters
$scholarshipFilter = isset($_GET['scholarship_id']) && $_GET['scholarship_id'] !== '' ? (int)$_GET['scholarship_id'] : null;
$statusFilter = trim($_GET['status'] ?? '');
$search = trim($_GET['q'] ?? '');

$query = "
    SELECT a.*, 
           s.nama_program, s.penyelenggara, s.kategori,
           u.nama_lengkap, u.nim, u.fakultas, u.prodi, u.email, u.no_hp
    FROM applications a
    JOIN scholarships s ON a.scholarship_id = s.id
    JOIN users u ON a.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($scholarshipFilter) {
    $query .= " AND a.scholarship_id = :sid";
    $params[':sid'] = $scholarshipFilter;
}

if (!empty($statusFilter)) {
    $query .= " AND a.status = :status";
    $params[':status'] = $statusFilter;
}

if (!empty($search)) {
    $query .= " AND (u.nama_lengkap LIKE :q OR u.nim LIKE :q OR u.prodi LIKE :q)";
    $params[':q'] = '%' . $search . '%';
}

$query .= " ORDER BY a.submitted_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$applications = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-light py-4 border-bottom mb-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-primary px-3 py-1 mb-1">Verifikasi & Administrasi</span>
                <h2 class="fw-bold text-primary mb-1">Daftar Pengajuan Beasiswa (A-04)</h2>
                <p class="text-muted mb-0">Periksa kelengkapan berkas, validasi kualifikasi pelamar, dan perbarui status seleksi administrasi.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline-sebaya">
                    <i class="bi bi-speedometer2 me-1"></i> Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">
    <div class="row">
        <!-- Sidebar Navigation -->
        <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

        <div class="col-lg-9 col-md-8">
            <!-- Filter Box -->
            <div class="card card-sebaya p-3 mb-4 border-0 shadow-sm">
                <form method="GET" action="" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Pencarian Mahasiswa</label>
                        <input type="text" class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Nama, NIM, atau Prodi...">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Filter Program</label>
                        <select class="form-select form-select-sm" name="scholarship_id">
                            <option value="">Semua Program</option>
                            <?php foreach ($programs as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $scholarshipFilter === (int)$p['id'] ? 'selected' : '' ?>>
                                    <?= e($p['nama_program']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Filter Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">Semua Status</option>
                            <option value="Terkirim" <?= $statusFilter === 'Terkirim' ? 'selected' : '' ?>>Terkirim</option>
                            <option value="Sedang Ditinjau" <?= $statusFilter === 'Sedang Ditinjau' ? 'selected' : '' ?>>Sedang Ditinjau</option>
                            <option value="Perlu Perbaikan" <?= $statusFilter === 'Perlu Perbaikan' ? 'selected' : '' ?>>Perlu Perbaikan</option>
                            <option value="Diterima" <?= $statusFilter === 'Diterima' ? 'selected' : '' ?>>Diterima</option>
                            <option value="Ditolak" <?= $statusFilter === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </div>

                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-primary-sebaya btn-sm w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                        <?php if ($scholarshipFilter || !empty($statusFilter) || !empty($search)): ?>
                            <a href="<?= BASE_URL ?>/admin/applications.php" class="btn btn-outline-secondary btn-sm" title="Reset">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Table of Applications -->
            <div class="card card-sebaya border-0 shadow-sm overflow-hidden">
                <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center">
                    <span class="small fw-bold text-muted">
                        Ditemukan: <strong><?= count($applications) ?></strong> pengajuan
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted small">
                            <tr>
                                <th scope="col" class="ps-3">No</th>
                                <th scope="col">Mahasiswa Pemohon</th>
                                <th scope="col">Program Beasiswa</th>
                                <th scope="col">IPK / Sem</th>
                                <th scope="col">Tgl Pengajuan</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($applications)): ?>
                                <?php foreach ($applications as $idx => $row): ?>
                                    <tr>
                                        <td class="ps-3 text-muted fw-semibold small"><?= $idx + 1 ?></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= e($row['nama_lengkap']) ?></div>
                                            <small class="text-muted"><?= e($row['nim']) ?> &bull; <?= e($row['prodi']) ?></small>
                                        </td>
                                        <td style="max-width: 220px;">
                                            <div class="small fw-semibold text-primary text-truncate-2"><?= e($row['nama_program']) ?></div>
                                            <small class="badge-category d-inline-block mt-1"><?= e($row['kategori']) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= number_format($row['ipk'], 2) ?></span>
                                            <div class="small text-muted">Sem <?= (int)$row['semester'] ?></div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= format_date($row['submitted_at']) ?></div>
                                            <small class="text-muted"><?= date('H:i', strtotime($row['submitted_at'])) ?> WIB</small>
                                        </td>
                                        <td>
                                            <?= status_badge($row['status']) ?>
                                        </td>
                                        <td class="text-end pe-3">
                                            <a href="<?= BASE_URL ?>/admin/application_review.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary-sebaya">
                                                <i class="bi bi-file-earmark-check me-1"></i> Periksa
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        Tidak ada data pengajuan yang sesuai dengan kriteria filter.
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

