<?php
// scholarship_detail.php - P-05: Detail Program Beasiswa (Modernized UI/UX)
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header('Location: ' . BASE_URL . '/scholarships.php');
    exit;
}

$db = get_db();
$stmt = $db->prepare("SELECT * FROM scholarships WHERE id = :id AND status_publikasi = 'dipublikasikan' LIMIT 1");
$stmt->execute([':id' => $id]);
$scholarship = $stmt->fetch();

if (!$scholarship) {
    header('Location: ' . BASE_URL . '/error.php?code=404');
    exit;
}

$pageTitle = $scholarship['nama_program'];
$isClosed = strtotime($scholarship['tanggal_tutup']) < strtotime(date('Y-m-d'));

// Cek apakah mahasiswa yang sedang login sudah pernah mengajukan (BR-02)
$user = current_user();
$existingApplication = null;
$blockedByDoubleRule = false;
$blockReason = '';

if ($user && $user['role'] === 'mahasiswa') {
    $checkStmt = $db->prepare("SELECT id, status FROM applications WHERE user_id = :uid AND scholarship_id = :sid LIMIT 1");
    $checkStmt->execute([
        ':uid' => $user['id'],
        ':sid' => $scholarship['id']
    ]);
    $existingApplication = $checkStmt->fetch();

    if (!$existingApplication) {
        $accStmt = $db->prepare("
            SELECT s.nama_program, s.bisa_double
            FROM applications a
            JOIN scholarships s ON a.scholarship_id = s.id
            WHERE a.user_id = :uid AND a.status = 'Diterima' AND (a.berlaku_sampai IS NULL OR a.berlaku_sampai >= CURDATE())
        ");
        $accStmt->execute([':uid' => $user['id']]);
        $acceptedList = $accStmt->fetchAll();

        foreach ($acceptedList as $acc) {
            if ((int)$acc['bisa_double'] === 0) {
                $blockedByDoubleRule = true;
                $blockReason = 'Anda sudah berstatus Penerima Beasiswa Tunggal (' . $acc['nama_program'] . ') yang tidak mengizinkan double funding.';
                break;
            }
        }
        if (!$blockedByDoubleRule && (int)($scholarship['bisa_double'] ?? 0) === 0 && count($acceptedList) > 0) {
            $blockedByDoubleRule = true;
            $blockReason = 'Beasiswa ini tidak mengizinkan double funding, sedangkan Anda sudah menerima beasiswa lain.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="py-5 mb-4" style="background: linear-gradient(135deg, #091a38 0%, #0f2b5c 60%, #1e3a8a 100%); color: white;">
    <div class="container py-2">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-3">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-white-50 text-decoration-none">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/scholarships.php" class="text-white-50 text-decoration-none">Katalog Beasiswa</a></li>
                <li class="breadcrumb-item text-white active" aria-current="page"><?= e($scholarship['nama_program']) ?></li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-white bg-opacity-20 text-primary fw-bold px-3 py-2 rounded-pill small mb-2 d-inline-block">
                    <i class="bi bi-tag-fill text-warning me-1"></i> <?= e($scholarship['kategori']) ?>
                </span>
                <h2 class="display-6 fw-bold mb-2 text-white"><?= e($scholarship['nama_program']) ?></h2>
                <p class="text-white-50 lead fs-6 mb-0">
                    <i class="bi bi-building me-1"></i> Penyelenggara: <strong><?= e($scholarship['penyelenggara']) ?></strong>
                </p>
            </div>
            <div>
                <?php if ($isClosed): ?>
                    <span class="badge bg-secondary fs-6 px-4 py-2 rounded-pill"><i class="bi bi-x-circle me-1"></i> Pendaftaran Ditutup</span>
                <?php else: ?>
                    <span class="badge bg-success fs-6 px-4 py-2 rounded-pill shadow-sm"><i class="bi bi-check-circle me-1"></i> Pendaftaran Masih Buka</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">
    <div class="row g-4">
        <!-- Main Content -->
        <div class="col-lg-8">
            <div class="card card-sebaya p-4 p-md-5 mb-4 border-0 shadow-sm">
                <h5 class="fw-bold text-primary border-bottom pb-3 mb-4 d-flex align-items-center gap-2">
                    <div class="rounded-3 bg-primary-subtle text-primary p-2 d-flex"><i class="bi bi-info-circle-fill"></i></div>
                    Deskripsi Program Beasiswa
                </h5>
                <div class="text-secondary mb-5 lh-lg" style="white-space: pre-line; font-size: 1rem;">
                    <?= e($scholarship['deskripsi']) ?>
                </div>

                <h5 class="fw-bold text-primary border-bottom pb-3 mb-4 d-flex align-items-center gap-2">
                    <div class="rounded-3 bg-primary-subtle text-primary p-2 d-flex"><i class="bi bi-card-checklist"></i></div>
                    Kriteria & Persyaratan Pendaftaran
                </h5>
                <div class="text-secondary mb-5 lh-lg" style="white-space: pre-line; font-size: 1rem;">
                    <?= e($scholarship['persyaratan']) ?>
                </div>

                <h5 class="fw-bold text-primary border-bottom pb-3 mb-4 d-flex align-items-center gap-2">
                    <div class="rounded-3 bg-primary-subtle text-primary p-2 d-flex"><i class="bi bi-file-earmark-arrow-up-fill"></i></div>
                    Dokumen yang Wajib Diunggah
                </h5>
                <div class="text-secondary mb-4 lh-lg" style="white-space: pre-line; font-size: 1rem;">
                    <?= e($scholarship['dokumen_wajib']) ?>
                </div>

                <div class="p-3 bg-primary-subtle rounded-4 text-primary small d-flex align-items-center gap-3 mb-4">
                    <i class="bi bi-shield-check fs-2"></i>
                    <div>
                        <strong>Ketentuan Berkas:</strong> Berkas wajib diunggah dalam format PDF, JPG, atau PNG dengan ukuran maksimal 2.00 MB per berkas.
                    </div>
                </div>

                <!-- Unduh Template Berkas -->
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-download me-2 text-primary"></i>Unduh Template & Panduan Berkas</h6>
                <div class="row g-2 small">
                    <div class="col-md-6">
                        <a href="<?= BASE_URL ?>/uploads/templates/Template_Surat_Pernyataan_Bebas_Beasiswa.docx" download class="btn btn-outline-secondary btn-sm w-100 text-start d-flex justify-content-between align-items-center py-2">
                            <span><i class="bi bi-file-earmark-word text-primary me-1"></i> Surat Pernyataan Bebas Beasiswa</span>
                            <i class="bi bi-download"></i>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="<?= BASE_URL ?>/uploads/templates/Template_Surat_Keterangan_Tidak_Mampu_SKTM.docx" download class="btn btn-outline-secondary btn-sm w-100 text-start d-flex justify-content-between align-items-center py-2">
                            <span><i class="bi bi-file-earmark-word text-primary me-1"></i> Format SKTM / Penghasilan Ortu</span>
                            <i class="bi bi-download"></i>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="<?= BASE_URL ?>/uploads/templates/Template_Proposal_Riset_Tugas_Akhir.docx" download class="btn btn-outline-secondary btn-sm w-100 text-start d-flex justify-content-between align-items-center py-2">
                            <span><i class="bi bi-file-earmark-word text-primary me-1"></i> Template Proposal Riset & RAB</span>
                            <i class="bi bi-download"></i>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="<?= BASE_URL ?>/uploads/templates/Panduan_Scan_Transkrip_dan_KTM.pdf" target="_blank" class="btn btn-outline-secondary btn-sm w-100 text-start d-flex justify-content-between align-items-center py-2">
                            <span><i class="bi bi-file-earmark-pdf text-danger me-1"></i> Panduan Scan Transkrip & KTM</span>
                            <i class="bi bi-eye"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Summary & Action -->
        <div class="col-lg-4">
            <div class="card card-sebaya p-4 mb-4 border-0 shadow-sm sticky-top" style="top: 90px;">
                <h5 class="fw-bold text-primary mb-3">Rincian Beasiswa</h5>
                
                <div class="d-flex flex-column gap-3 mb-4">
                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle bg-success-subtle text-success p-3 d-flex"><i class="bi bi-cash-coin fs-4"></i></div>
                        <div>
                            <small class="text-muted d-block">Nominal / Bantuan</small>
                            <span class="fw-bold text-dark"><?= e($scholarship['nominal_bantuan'] ?: 'Ditentukan Penyelenggara') ?></span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle bg-primary-subtle text-primary p-3 d-flex"><i class="bi bi-people-fill fs-4"></i></div>
                        <div>
                            <small class="text-muted d-block">Alokasi Kuota</small>
                            <span class="fw-bold text-dark"><?= (int)$scholarship['kuota'] ?> Mahasiswa</span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle bg-warning-subtle text-warning p-3 d-flex"><i class="bi bi-calendar-check-fill fs-4"></i></div>
                        <div>
                            <small class="text-muted d-block">Periode Pendaftaran</small>
                            <span class="fw-semibold text-dark small">
                                <?= format_date($scholarship['tanggal_buka']) ?><br>s.d. <strong><?= format_date($scholarship['tanggal_tutup']) ?></strong>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle bg-info-subtle text-info p-3 d-flex"><i class="bi bi-megaphone-fill fs-4"></i></div>
                        <div>
                            <small class="text-muted d-block">Tanggal Pengumuman</small>
                            <span class="fw-bold text-dark">
                                <?= !empty($scholarship['tanggal_pengumuman']) ? format_date($scholarship['tanggal_pengumuman']) : 'Menunggu Konfirmasi' ?>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle bg-secondary-subtle text-secondary p-3 d-flex"><i class="bi bi-clock-history fs-4"></i></div>
                        <div>
                            <small class="text-muted d-block">Lama Ketentuan Beasiswa</small>
                            <span class="fw-bold text-dark"><?= e($scholarship['durasi_beasiswa'] ?? '1 Semester') ?></span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle <?= (int)($scholarship['bisa_double'] ?? 0) === 1 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> p-3 d-flex">
                            <i class="bi <?= (int)($scholarship['bisa_double'] ?? 0) === 1 ? 'bi-layers-fill' : 'bi-shield-lock-fill' ?> fs-4"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Ketentuan Double Funding</small>
                            <?php if ((int)($scholarship['bisa_double'] ?? 0) === 1): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Bisa Double Funding</span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Tidak Bisa Double (Hanya 1 Beasiswa)</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-4">
                        <div class="rounded-circle bg-primary-subtle text-primary p-3 d-flex"><i class="bi bi-bank fs-4"></i></div>
                        <div>
                            <small class="text-muted d-block">Metode Pencairan Dana</small>
                            <?php if (($scholarship['metode_pencairan'] ?? 'potong_bks') === 'potong_bks'): ?>
                                <span class="fw-bold text-dark">Potong Tagihan BKS</span>
                            <?php else: ?>
                                <span class="fw-bold text-dark">Transfer Rekening Pribadi</span>
                                <small class="d-block text-muted">
                                    <?= ($scholarship['jenis_beasiswa'] ?? 'nasional') === 'nasional' ? 'Wajib Bank Nasional (BNI, Mandiri, BRI)' : 'Bank Swasta (BCA, CIMB, Danamon, dll)' ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="d-grid gap-2">
                    <?php if (!is_logged_in()): ?>
                        <div class="alert alert-warning small mb-2 text-center rounded-3">
                            Masuk dengan akun mahasiswa untuk mengajukan beasiswa ini.
                        </div>
                        <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary-sebaya py-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk untuk Mengajukan
                        </a>
                        <a href="<?= BASE_URL ?>/register.php" class="btn btn-outline-secondary btn-sm py-2">
                            Belum punya akun? Daftar Sekarang
                        </a>
                    <?php elseif ($user['role'] === 'admin'): ?>
                        <div class="alert alert-secondary small mb-2 text-center rounded-3">
                            Anda masuk sebagai Admin pengelola.
                        </div>
                        <a href="<?= BASE_URL ?>/admin/scholarship_form.php?id=<?= $scholarship['id'] ?>" class="btn btn-primary-sebaya py-2">
                            <i class="bi bi-pencil me-1"></i> Edit Program Beasiswa
                        </a>
                    <?php elseif ($existingApplication): ?>
                        <div class="alert alert-success small mb-2 rounded-3">
                            <i class="bi bi-check-circle-fill me-1"></i> Anda telah mengajukan beasiswa ini.<br>
                            Status: <?= status_badge($existingApplication['status']) ?>
                        </div>
                        <a href="<?= BASE_URL ?>/application_detail.php?id=<?= $existingApplication['id'] ?>" class="btn btn-primary-sebaya py-2">
                            <i class="bi bi-file-earmark-text me-1"></i> Lihat Status Pengajuan Saya
                        </a>
                    <?php elseif ($isClosed): ?>
                        <button class="btn btn-secondary py-3" disabled>
                            <i class="bi bi-lock-fill me-1"></i> Pendaftaran Telah Berakhir
                        </button>
                    <?php elseif ($blockedByDoubleRule): ?>
                        <div class="alert alert-danger small mb-2 rounded-3">
                            <i class="bi bi-exclamation-octagon-fill me-1"></i> <?= e($blockReason) ?>
                        </div>
                        <button class="btn btn-secondary py-3" disabled>
                            <i class="bi bi-slash-circle me-1"></i> Tidak Dapat Mengajukan (Batas Beasiswa)
                        </button>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/apply.php?id=<?= $scholarship['id'] ?>" class="btn btn-warning py-3 fw-bold shadow">
                            <i class="bi bi-send-fill me-1"></i> Ajukan Beasiswa Sekarang
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
