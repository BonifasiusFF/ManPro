<?php
// admin/scholarships.php - A-02: Kelola Program Beasiswa Admin
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');
$user = current_user();

$pageTitle = 'Kelola Program Beasiswa';

$db = get_db();

// Handle Delete Program
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_delete'])) {
    if (!verify_csrf()) {
        set_flash('danger', 'Token keamanan tidak valid.');
    } else {
        $delId = (int)($_POST['scholarship_id'] ?? 0);
        // Cek apakah ada pengajuan
        $checkStmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE scholarship_id = :sid");
        $checkStmt->execute([':sid' => $delId]);
        $appCount = $checkStmt->fetchColumn();

        if ($appCount > 0) {
            set_flash('danger', "Program tidak dapat dihapus karena sudah memiliki $appCount pengajuan mahasiswa. Sesuai aturan sistem (BR-08), Anda dapat menonaktifkan status publikasi program.");
        } else {
            $delStmt = $db->prepare("DELETE FROM scholarships WHERE id = :id");
            $delStmt->execute([':id' => $delId]);
            set_flash('success', 'Program beasiswa berhasil dihapus dari sistem.');
        }
        header('Location: ' . BASE_URL . '/admin/scholarships.php');
        exit;
    }
}

// Ambil semua program beserta jumlah pelamar
$query = "
    SELECT s.*, 
           COUNT(a.id) as total_applicants,
           SUM(CASE WHEN a.status = 'Diterima' THEN 1 ELSE 0 END) as accepted_count
    FROM scholarships s
    LEFT JOIN applications a ON s.id = a.scholarship_id
    GROUP BY s.id
    ORDER BY s.id DESC
";
$scholarships = $db->query($query)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-light py-4 border-bottom mb-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-primary px-3 py-1 mb-1">Manajemen Beasiswa</span>
                <h2 class="fw-bold text-primary mb-1">Kelola Program Beasiswa (A-02)</h2>
                <p class="text-muted mb-0">Tambah, ubah data kriteria, kelola kuota, dan atur status publikasi program beasiswa.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/admin/scholarship_form.php" class="btn btn-primary-sebaya">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Program Baru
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
            <div class="card card-sebaya border-0 shadow-sm overflow-hidden">
                <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center">
                    <div class="input-group" style="max-width: 320px;">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" class="form-control border-start-0" id="tableSearchInput" placeholder="Cari program...">
                    </div>
                    <small class="text-muted">Total: <strong><?= count($scholarships) ?></strong> Program</small>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 searchable-table">
                        <thead class="table-light text-muted small">
                            <tr>
                                <th scope="col" class="ps-3">Nama Program</th>
                                <th scope="col">Kategori & Kuota</th>
                                <th scope="col">Periode Pendaftaran</th>
                                <th scope="col">Pelamar</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($scholarships)): ?>
                                <?php foreach ($scholarships as $item): ?>
                                    <?php
                                    $isClosed = strtotime($item['tanggal_tutup']) < strtotime(date('Y-m-d'));
                                    ?>
                                    <tr>
                                        <td class="ps-3" style="max-width: 250px;">
                                            <div class="fw-bold text-primary text-truncate-2"><?= e($item['nama_program']) ?></div>
                                            <small class="text-muted"><i class="bi bi-building me-1"></i> <?= e($item['penyelenggara']) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge-category d-inline-block mb-1"><?= e($item['kategori']) ?></span>
                                            <div class="small text-muted"><i class="bi bi-people me-1"></i> <?= (int)$item['kuota'] ?> Kuota</div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= format_date($item['tanggal_buka']) ?></div>
                                            <div class="small text-muted">s.d. <?= format_date($item['tanggal_tutup']) ?></div>
                                            <div class="small text-primary mt-1">
                                                <i class="bi bi-megaphone me-1"></i>Pengumuman: <?= !empty($item['tanggal_pengumuman']) ? format_date($item['tanggal_pengumuman']) : '-' ?>
                                            </div>
                                            <?php if ($isClosed): ?>
                                                <span class="badge bg-secondary-subtle text-secondary small mt-1">Telah Lewat</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/admin/applications.php?scholarship_id=<?= $item['id'] ?>" class="text-decoration-none">
                                                <span class="badge bg-primary fs-6"><?= (int)$item['total_applicants'] ?></span>
                                                <div class="small text-success"><?= (int)$item['accepted_count'] ?> Diterima</div>
                                            </a>
                                        </td>
                                        <td>
                                            <?php if ($item['status_publikasi'] === 'dipublikasikan'): ?>
                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Publik</span>
                                            <?php elseif ($item['status_publikasi'] === 'draft'): ?>
                                                <span class="badge bg-warning text-dark"><i class="bi bi-pencil me-1"></i> Draft</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?= e($item['status_publikasi']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-3">
                                            <div class="btn-group btn-group-sm">
                                                <a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $item['id'] ?>" target="_blank" class="btn btn-outline-secondary" title="Lihat Tampilan Publik">
                                                    <i class="bi bi-box-arrow-up-right"></i>
                                                </a>
                                                <a href="<?= BASE_URL ?>/admin/scholarship_form.php?id=<?= $item['id'] ?>" class="btn btn-outline-primary" title="Edit Program">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                <a href="<?= BASE_URL ?>/admin/scholarship_toggle.php?id=<?= $item['id'] ?>&token=<?= csrf_token() ?>" class="btn btn-outline-warning" title="Ubah Status Publik/Draft">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </a>
                                                <form method="POST" action="" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus program beasiswa ini?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action_delete" value="1">
                                                    <input type="hidden" name="scholarship_id" value="<?= $item['id'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger" title="Hapus Program">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        Belum ada program beasiswa. Silakan klik tombol "Tambah Program Baru".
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

