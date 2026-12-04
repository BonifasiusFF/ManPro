<?php
// scholarships.php - P-04: Katalog Beasiswa (Search & Filter)
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'Katalog Program Beasiswa';

$db = get_db();

// Ambil kategori unik untuk filter
$catStmt = $db->query("SELECT DISTINCT kategori FROM scholarships WHERE status_publikasi = 'dipublikasikan' ORDER BY kategori ASC");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

// Filter dan Search
$search = trim($_GET['q'] ?? '');
$filterCategory = trim($_GET['category'] ?? '');
$filterStatus = trim($_GET['status'] ?? 'open'); // default open

$query = "SELECT scholarships.*, (SELECT COUNT(*) FROM applications a WHERE a.scholarship_id = scholarships.id AND a.status = 'Diterima') AS diterima_count FROM scholarships WHERE status_publikasi = 'dipublikasikan'";
$params = [];

if (!empty($search)) {
    $query .= " AND (nama_program LIKE :search OR deskripsi LIKE :search OR penyelenggara LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if (!empty($filterCategory)) {
    $query .= " AND kategori = :cat";
    $params[':cat'] = $filterCategory;
}

if ($filterStatus === 'open') {
    $query .= " AND tanggal_tutup >= CURDATE()";
} elseif ($filterStatus === 'closed') {
    $query .= " AND tanggal_tutup < CURDATE()";
}

$query .= " ORDER BY tanggal_tutup ASC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$scholarships = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Header Banner -->
<div class="py-5 mb-4" style="background: linear-gradient(135deg, #091a38 0%, #0f2b5c 60%, #1e3a8a 100%); color: white; border-bottom: 1px solid rgba(255,255,255,0.1);">
    <div class="container py-2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-white bg-opacity-20 text-primary px-3 py-2 rounded-pill small mb-2 d-inline-block">
                    <i class="bi bi-mortarboard-fill text-warning me-1"></i> Informasi Pendanaan Studi
                </span>
                <h2 class="display-6 fw-bold mb-2">Katalog Program Beasiswa</h2>
                <p class="text-white-50 lead fs-6 mb-0">Temukan berbagai peluang beasiswa prestasi, bantuan UKT, dan hibah riset universitas.</p>
            </div>
            <div class="d-none d-md-block text-end">
                <div class="badge bg-warning text-dark px-4 py-2 fs-6 rounded-pill fw-bold shadow-sm">
                    <i class="bi bi-award-fill me-1"></i> <?= count($scholarships) ?> Program Tersedia
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">
    <!-- Filter Card Modern Floating -->
    <div class="card card-sebaya p-4 mb-5 border-0 shadow-sm" style="margin-top: -45px;">
        <form method="GET" action="" class="row g-3 align-items-end">
            <div class="col-lg-5 col-md-6">
                <label for="q" class="form-label fw-bold small text-muted text-uppercase" style="letter-spacing: 0.5px;">Cari Program</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted ps-3"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" id="q" name="q" value="<?= e($search) ?>" placeholder="Ketik nama beasiswa atau penyelenggara...">
                </div>
            </div>

            <div class="col-lg-3 col-md-3">
                <label for="category" class="form-label fw-bold small text-muted text-uppercase" style="letter-spacing: 0.5px;">Kategori</label>
                <select class="form-select" id="category" name="category">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $filterCategory === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-2 col-md-3">
                <label for="status" class="form-label fw-bold small text-muted text-uppercase" style="letter-spacing: 0.5px;">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Semua</option>
                    <option value="open" <?= $filterStatus === 'open' ? 'selected' : '' ?>>Masih Buka</option>
                    <option value="closed" <?= $filterStatus === 'closed' ? 'selected' : '' ?>>Telah Tutup</option>
                </select>
            </div>

            <div class="col-lg-2 col-md-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary-sebaya w-100 py-2">
                    <i class="bi bi-funnel-fill me-1"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($filterCategory) || $filterStatus !== 'open'): ?>
                    <a href="<?= BASE_URL ?>/scholarships.php" class="btn btn-outline-secondary" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Scholarships Grid -->
    <div class="row g-4">
        <?php if (!empty($scholarships)): ?>
            <?php foreach ($scholarships as $item): ?>
                <?php
                $isClosed = strtotime($item['tanggal_tutup']) < strtotime(date('Y-m-d'));
                ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card card-sebaya h-100 d-flex flex-column border-0 p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge-category">
                                <i class="bi bi-tag-fill"></i> <?= e($item['kategori']) ?>
                            </span>
                            <?php if ($isClosed): ?>
                                <span class="badge bg-secondary-subtle text-secondary border">Telah Ditutup</span>
                            <?php else: ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-clock me-1"></i> Buka s.d <?= format_date($item['tanggal_tutup']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h5 class="fw-bold text-primary mb-2 lh-base">
                            <a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $item['id'] ?>" class="text-decoration-none text-primary">
                                <?= e($item['nama_program']) ?>
                            </a>
                        </h5>

                        <div class="text-muted small mb-3">
                            <i class="bi bi-building text-secondary me-1"></i> <?= e($item['penyelenggara']) ?>
                        </div>

                        <p class="text-secondary small mb-3 flex-grow-1" style="line-height: 1.6;">
                            <?= e(mb_strimwidth($item['deskripsi'], 0, 135, '...')) ?>
                        </p>

                        <!-- Ketentuan Singkat (Durasi, Double Funding, Pencairan) -->
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <span class="badge bg-light text-dark border small fw-normal">
                                <i class="bi bi-clock-history text-primary me-1"></i><?= e($item['durasi_beasiswa'] ?? '1 Semester') ?>
                            </span>
                            <?php if ((int)($item['bisa_double'] ?? 0) === 1): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle small fw-normal">
                                    <i class="bi bi-layers-fill me-1"></i>Bisa Double Funding
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle small fw-normal">
                                    <i class="bi bi-shield-lock-fill me-1"></i>Tidak Bisa Double
                                </span>
                            <?php endif; ?>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle small fw-normal">
                                <i class="bi bi-bank me-1"></i><?= ($item['metode_pencairan'] ?? 'potong_bks') === 'potong_bks' ? 'Potong BKS' : 'Transfer Pribadi' ?>
                            </span>
                        </div>

                        <!-- Highlights Box -->
                        <div class="p-3 bg-light bg-opacity-75 rounded-3 mb-4 border border-light-subtle small">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted"><i class="bi bi-cash-stack text-success me-1"></i> Bantuan:</span>
                                <strong class="text-dark"><?= e($item['nominal_bantuan'] ?: 'Sesuai Ketentuan') ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted"><i class="bi bi-people-fill text-primary me-1"></i> Sisa Kuota:</span>
                                <?php $sisaKuota = max(0, (int)$item['kuota'] - (int)$item['diterima_count']); ?>
                                <strong class="<?= $sisaKuota > 0 ? 'text-dark' : 'text-danger' ?>">
                                    <?= $sisaKuota > 0 ? $sisaKuota . ' / ' . (int)$item['kuota'] . ' Mahasiswa' : 'Kuota Penuh' ?>
                                </strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted"><i class="bi bi-megaphone-fill text-info me-1"></i> Pengumuman:</span>
                                <strong class="text-dark"><?= !empty($item['tanggal_pengumuman']) ? format_date($item['tanggal_pengumuman']) : 'Menunggu Konfirmasi' ?></strong>
                            </div>
                        </div>

                        <div class="pt-3 border-top d-flex justify-content-between align-items-center mt-auto">
                            <small class="text-muted">
                                <i class="bi bi-calendar3 me-1"></i> <?= format_date($item['tanggal_tutup']) ?>
                            </small>
                            <a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $item['id'] ?>" class="btn btn-outline-sebaya btn-sm px-3 py-2">
                                Detail & Ajukan <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="card card-sebaya p-5 text-center border-0 shadow-sm">
                    <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center p-4 mx-auto mb-3" style="width: 80px; height: 80px;">
                        <i class="bi bi-search display-6 text-muted"></i>
                    </div>
                    <h5 class="fw-bold">Tidak ada beasiswa yang cocok</h5>
                    <p class="text-muted mb-4">Silakan atur kembali kata kunci atau coba opsi filter kategori lainnya.</p>
                    <div>
                        <a href="<?= BASE_URL ?>/scholarships.php" class="btn btn-primary-sebaya px-4">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Pencarian
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
