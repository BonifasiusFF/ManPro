<?php
// my_applications.php - P-07: Daftar Pengajuan Mahasiswa (Modernized UI/UX)
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

require_role('mahasiswa');
$user = current_user();

$pageTitle = 'Pengajuan Saya';

$db = get_db();
$stmt = $db->prepare("
    SELECT a.*, s.nama_program, s.penyelenggara, s.kategori, s.nominal_bantuan, s.tanggal_tutup, s.tanggal_pengumuman
    FROM applications a
    JOIN scholarships s ON a.scholarship_id = s.id
    WHERE a.user_id = :uid
    ORDER BY a.submitted_at DESC
");
$stmt->execute([':uid' => $user['id']]);
$applications = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="py-4 border-bottom mb-4 bg-white">
    <div class="container py-2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill mb-2">
                    <i class="bi bi-person-check-fill me-1"></i> Area Mahasiswa
                </span>
                <h2 class="fw-bold text-primary mb-1">Pengajuan Beasiswa Saya</h2>
                <p class="text-muted mb-0">Pantau proses verifikasi berkas dan catatan resmi dari pengelola beasiswa.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/scholarships.php" class="btn btn-primary-sebaya btn-sm px-3">
                    <i class="bi bi-plus-circle me-1"></i> Ajukan Beasiswa Baru
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">
    <?php if (!empty($applications)): ?>
        <div class="card card-sebaya border-0 shadow-sm overflow-hidden p-2">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-muted small">
                        <tr>
                            <th scope="col" class="ps-3">No</th>
                            <th scope="col">Program Beasiswa</th>
                            <th scope="col">Kategori & Bantuan</th>
                            <th scope="col">Tanggal Pengajuan</th>
                            <th scope="col">Status Terkini</th>
                            <th scope="col">Catatan Verifikator</th>
                            <th scope="col" class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $idx => $app): ?>
                            <tr>
                                <td class="ps-3 text-muted fw-bold"><?= $idx + 1 ?></td>
                                <td>
                                    <div class="fw-bold text-primary mb-1"><?= e($app['nama_program']) ?></div>
                                    <small class="text-muted d-block"><i class="bi bi-building me-1"></i> <?= e($app['penyelenggara']) ?></small>
                                    <?php if (!empty($app['tanggal_pengumuman'])): ?>
                                        <small class="text-info-emphasis"><i class="bi bi-megaphone me-1"></i> Pengumuman: <?= format_date($app['tanggal_pengumuman']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge-category mb-1"><?= e($app['kategori']) ?></span>
                                    <div class="small text-muted fw-semibold"><?= e($app['nominal_bantuan'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <div class="small fw-semibold"><?= format_date($app['submitted_at']) ?></div>
                                    <div class="text-muted small"><?= date('H:i', strtotime($app['submitted_at'])) ?> WIB</div>
                                </td>
                                <td>
                                    <?= status_badge($app['status']) ?>
                                </td>
                                <td>
                                    <?php if (!empty($app['catatan_admin'])): ?>
                                        <div class="small text-secondary p-2 rounded-3 bg-light border border-light-subtle" style="max-width: 260px;" title="<?= e($app['catatan_admin']) ?>">
                                            <i class="bi bi-chat-quote-fill me-1 text-primary"></i> <?= e($app['catatan_admin']) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3">
                                    <a href="<?= BASE_URL ?>/application_detail.php?id=<?= $app['id'] ?>" class="btn btn-outline-sebaya btn-sm px-3">
                                        <i class="bi bi-eye me-1"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="card card-sebaya p-5 text-center border-0 shadow-sm">
            <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center p-4 mx-auto mb-3" style="width: 80px; height: 80px;">
                <i class="bi bi-folder2-open display-6 text-muted"></i>
            </div>
            <h5 class="fw-bold">Belum Ada Pengajuan Beasiswa</h5>
            <p class="text-muted mb-4">Anda belum pernah mengajukan program beasiswa apa pun saat ini.</p>
            <div>
                <a href="<?= BASE_URL ?>/scholarships.php" class="btn btn-primary-sebaya px-4">
                    <i class="bi bi-search me-1"></i> Jelajahi Beasiswa Tersedia
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
