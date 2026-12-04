<?php
// logout.php - Keluar dari Sesi
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

logout_user();
set_flash('info', 'Anda telah berhasil keluar dari sistem SEBAYA.');
header('Location: ' . BASE_URL . '/index.php');
exit;

