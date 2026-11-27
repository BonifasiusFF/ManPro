<?php
// includes/header.php - Global Header & Navigation
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

$user = current_user();
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?><?= APP_NAME ?> (<?= APP_FULL_NAME ?>)</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-sebaya sticky-top">
    <div class="container">
        <a class="navbar-brand navbar-brand-sebaya" href="<?= BASE_URL ?>/index.php">
            <span class="brand-badge"><i class="bi bi-mortarboard-fill"></i> SEBAYA</span>
            <span class="d-none d-sm-inline fs-6 text-muted fw-normal ms-1">Universitas</span>
        </a>
        
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/index.php">
                        <i class="bi bi-house me-1"></i> Beranda
                    </a>
                </li>
                <?php if ($user): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'scholarships.php' || $currentPage === 'scholarship_detail.php' ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/scholarships.php">
                            <i class="bi bi-grid me-1"></i> Katalog Beasiswa
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($user && $user['role'] === 'mahasiswa'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'my_applications.php' || $currentPage === 'application_detail.php' ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/my_applications.php">
                            <i class="bi bi-journal-check me-1"></i> Pengajuan Saya
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($user && $user['role'] === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link text-primary fw-semibold" href="<?= BASE_URL ?>/admin/index.php">
                            <i class="bi bi-speedometer2 me-1"></i> Panel Admin
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            
            <div class="d-flex align-items-center gap-2">
                <?php if ($user): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle d-flex align-items-center gap-2 rounded-pill px-3 py-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-5 text-primary"></i>
                            <span class="small fw-semibold"><?= e($user['nama_lengkap']) ?></span>
                            <span class="badge bg-secondary-subtle text-secondary border small text-capitalize"><?= e($user['role']) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                            <li class="dropdown-header small text-muted">Masuk sebagai: <strong><?= e($user['email']) ?></strong></li>
                            <?php if ($user['role'] === 'mahasiswa'): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/profile.php"><i class="bi bi-person me-2"></i> Profil Mahasiswa</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/my_applications.php"><i class="bi bi-file-earmark-text me-2"></i> Status Pengajuan</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/index.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard Admin</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/scholarships.php"><i class="bi bi-award me-2"></i> Kelola Program</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/applications.php"><i class="bi bi-people me-2"></i> Verifikasi Pengajuan</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Keluar</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-sebaya btn-sm px-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                    </a>
                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary-sebaya btn-sm px-3">
                        <i class="bi bi-person-plus me-1"></i> Daftar Akun
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Main Container -->
<main>
    <!-- Flash Messages -->
    <?php if ($flash): ?>
        <div class="container mt-3">
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : ($flash['type'] === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill') ?> me-2"></i>
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>

