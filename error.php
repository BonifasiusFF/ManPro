<?php
// error.php - U-01: Halaman Kesalahan & Akses Ditolak
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

$code = $_GET['code'] ?? '404';
if ($code === '403') {
    http_response_code(403);
    $pageTitle = '403 - Akses Ditolak';
    $icon = 'bi-shield-slash-fill text-danger';
    $title = '403 Akses Ditolak';
    $message = 'Maaf, Anda tidak memiliki izin atau hak akses untuk membuka halaman atau dokumen ini. Pastikan Anda masuk dengan akun dan peran yang sesuai.';
} else {
    http_response_code(404);
    $pageTitle = '404 - Halaman Tidak Ditemukan';
    $icon = 'bi-exclamation-octagon-fill text-warning';
    $title = '404 Halaman Tidak Ditemukan';
    $message = 'Halaman atau berkas yang Anda tuju tidak ditemukan atau mungkin telah dipindahkan.';
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5 my-5">
    <div class="row justify-content-center text-center">
        <div class="col-md-7 col-lg-5">
            <div class="card card-sebaya p-5 shadow-sm border-0">
                <div class="mb-4">
                    <i class="bi <?= $icon ?> display-1"></i>
                </div>
                <h2 class="fw-bold mb-3"><?= e($title) ?></h2>
                <p class="text-muted mb-4 lead fs-6">
                    <?= e($message) ?>
                </p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary-sebaya px-4">
                        <i class="bi bi-house-door me-2"></i> Kembali ke Beranda
                    </a>
                    <?php if (is_logged_in()): ?>
                        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-danger">
                            <i class="bi bi-box-arrow-right me-1"></i> Ganti Akun
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-sebaya">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Akun
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

