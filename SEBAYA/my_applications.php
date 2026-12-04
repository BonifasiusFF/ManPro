<?php
// my_applications.php - P-07: Daftar Pengajuan Mahasiswa (Modernized UI/UX)
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

require_role('mahasiswa');
$user = current_user();

$pageTitle = 'Pengajuan Saya';

$db = get_db();
$stmt = $db->prepare("
    SELECT a.*, s.nama_program, s.penyelenggara, s.kategori, s.nominal_bantuan, s.tanggal_tutup, s.tanggal_pengumuman, s.bisa_double, s.metode_pencairan, s.durasi_beasiswa
    FROM applications a
    JOIN scholarships s ON a.scholarship_id = s.id
    WHERE a.user_id = :uid
    ORDER BY a.submitted_at DESC
");
$stmt->execute([':uid' => $user['id']]);
$applications = $stmt->fetchAll();

// Tentukan label status penerima beasiswa mahasiswa
$labelPenerima = 'Belum Menerima Beasiswa';
$labelBadgeClass = 'bg-secondary-subtle text-secondary border-secondary-subtle';
$acceptedApps = array_filter($applications, fn($a) => $a['status'] === 'Diterima');
if (!empty($acceptedApps)) {
    $hasExclusive = false;
    foreach ($acceptedApps as $acc) {
        if ((int)($acc['bisa_double'] ?? 0) === 0) {
            $hasExclusive = true;
            break;
        }
    }
    if ($hasExclusive) {
        $labelPenerima = 'Penerima Beasiswa Tunggal (Terkunci / Tidak Bisa Double)';
        $labelBadgeClass = 'bg-danger-subtle text-danger border-danger-subtle';
    } else {
        $labelPenerima = 'Penerima Aktif (Bisa Double Funding)';
        $labelBadgeClass = 'bg-success-subtle text-success border-success-subtle';
    }
}

// Ambil data tagihan BKS & potongan beasiswa mahasiswa
$stmtUser = $db->prepare("SELECT bks_tagihan FROM users WHERE id = :uid");
$stmtUser->execute([':uid' => $user['id']]);
$bksTagihan = (int)($stmtUser->fetchColumn() ?: 5000000);

$stmtDed = $db->prepare("
    SELECT d.*, s.nama_program
    FROM bks_deductions d
    JOIN scholarships s ON d.scholarship_id = s.id
    WHERE d.user_id = :uid
    ORDER BY d.created_at DESC
");
$stmtDed->execute([':uid' => $user['id']]);
$deductions = $stmtDed->fetchAll();

$totalPotongan = 0;
foreach ($deductions as $ded) {
    $totalPotongan += (int)$ded['nominal_potongan'];
}
$sisaBks = max(0, $bksTagihan - $totalPotongan);

require_once __DIR__ . '/includes/header.php';
?>

<div class="py-4 border-bottom mb-4 bg-white">
    <div class="container py-2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill mb-2">
                    <i class="bi bi-person-check-fill me-1"></i> Area Mahasiswa
                </span>
                <span class="badge <?= $labelBadgeClass ?> border px-3 py-1 rounded-pill mb-2 ms-1">
                    <i class="bi bi-tag-fill me-1"></i> <?= e($labelPenerima) ?>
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
    <!-- Ringkasan Tagihan BKS & Potongan Beasiswa -->
    <div class="card card-sebaya border-0 shadow-sm mb-4 p-4 bg-white">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-bold text-primary mb-1"><i class="bi bi-wallet2 me-2"></i>Ringkasan Tagihan BKS & Potongan Beasiswa</h5>
                <p class="text-muted small mb-0">Beasiswa yang berstatus <strong>Diterima</strong> setelah pengumuman otomatis memotong tagihan BKS semester berjalan.</p>
            </div>
            <?php if ($totalPotongan > 0): ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                    <i class="bi bi-check-circle-fill me-1"></i> Potongan BKS Aktif
                </span>
            <?php endif; ?>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 rounded-3 bg-light border">
                    <div class="small text-muted mb-1">Tagihan BKS Semester</div>
                    <div class="fs-5 fw-bold text-dark">Rp <?= number_format($bksTagihan, 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle">
                    <div class="small text-success-emphasis mb-1">Total Potongan Beasiswa</div>
                    <div class="fs-5 fw-bold text-success">- Rp <?= number_format($totalPotongan, 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle">
                    <div class="small text-primary-emphasis mb-1">Sisa Tagihan BKS</div>
                    <div class="fs-5 fw-bold text-primary">Rp <?= number_format($sisaBks, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
        <?php if (!empty($deductions)): ?>
            <div class="mt-3 pt-3 border-top">
                <div class="small fw-semibold text-muted mb-2">Rincian Potongan Beasiswa:</div>
                <ul class="list-unstyled mb-0 small">
                    <?php foreach ($deductions as $ded): ?>
                        <li class="d-flex justify-content-between align-items-center py-1">
                            <span><i class="bi bi-award-fill text-success me-1"></i> <?= e($ded['nama_program']) ?> <span class="badge bg-light text-dark border ms-1"><?= e($ded['status_pencairan']) ?></span></span>
                            <span class="fw-bold text-success">- Rp <?= number_format((int)$ded['nominal_potongan'], 0, ',', '.') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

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
