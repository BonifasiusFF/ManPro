<?php
// includes/admin_sidebar.php - Admin Navigation Sidebar
$currentAdminPage = basename($_SERVER['SCRIPT_NAME']);
?>
<div class="col-lg-3 col-md-4 mb-4">
    <div class="card card-sebaya overflow-hidden border-0 shadow-sm">
        <div class="p-3 bg-primary text-white">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <i class="bi bi-shield-lock-fill fs-4"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Admin SEBAYA</h6>
                    <small class="text-white-50"><?= e($user['nama_lengkap']) ?></small>
                </div>
            </div>
        </div>
        
        <div class="list-group list-group-flush small">
            <div class="list-group-item bg-light text-muted fw-bold text-uppercase py-2" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                Menu Utama
            </div>
            
            <a href="<?= BASE_URL ?>/admin/index.php" class="list-group-item list-group-item-action py-3 d-flex align-items-center justify-content-between <?= $currentAdminPage === 'index.php' ? 'active bg-primary border-primary' : '' ?>">
                <span><i class="bi bi-speedometer2 me-2"></i> Dashboard Admin</span>
                <i class="bi bi-chevron-right small"></i>
            </a>
            
            <a href="<?= BASE_URL ?>/admin/scholarships.php" class="list-group-item list-group-item-action py-3 d-flex align-items-center justify-content-between <?= $currentAdminPage === 'scholarships.php' || $currentAdminPage === 'scholarship_form.php' ? 'active bg-primary border-primary' : '' ?>">
                <span><i class="bi bi-award me-2"></i> Kelola Program Beasiswa</span>
                <i class="bi bi-chevron-right small"></i>
            </a>
            
            <a href="<?= BASE_URL ?>/admin/applications.php" class="list-group-item list-group-item-action py-3 d-flex align-items-center justify-content-between <?= $currentAdminPage === 'applications.php' || $currentAdminPage === 'application_review.php' ? 'active bg-primary border-primary' : '' ?>">
                <span><i class="bi bi-file-earmark-check me-2"></i> Verifikasi Pengajuan</span>
                <i class="bi bi-chevron-right small"></i>
            </a>

            <div class="list-group-item bg-light text-muted fw-bold text-uppercase py-2" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                Navigasi Cepat
            </div>
            
            <a href="<?= BASE_URL ?>/scholarships.php" target="_blank" class="list-group-item list-group-item-action py-2 d-flex align-items-center justify-content-between text-muted">
                <span><i class="bi bi-box-arrow-up-right me-2"></i> Lihat Katalog Publik</span>
            </a>
            
            <a href="<?= BASE_URL ?>/logout.php" class="list-group-item list-group-item-action py-2 text-danger">
                <i class="bi bi-box-arrow-right me-2"></i> Keluar Sesi Admin
            </a>
        </div>
    </div>
</div>

