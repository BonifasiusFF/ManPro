<?php
// admin/scholarship_toggle.php - Toggle Status Publikasi Program
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$token = $_GET['token'] ?? '';

if (!$id || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    set_flash('danger', 'Permintaan tidak sah.');
    header('Location: ' . BASE_URL . '/admin/scholarships.php');
    exit;
}

$db = get_db();
$stmt = $db->prepare("SELECT id, status_publikasi, nama_program FROM scholarships WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$item = $stmt->fetch();

if ($item) {
    $newStatus = ($item['status_publikasi'] === 'dipublikasikan') ? 'draft' : 'dipublikasikan';
    $updateStmt = $db->prepare("UPDATE scholarships SET status_publikasi = :status WHERE id = :id");
    $updateStmt->execute([':status' => $newStatus, ':id' => $id]);

    $statusLabel = ($newStatus === 'dipublikasikan') ? 'Dipublikasikan (Aktif Publik)' : 'Draft (Nonaktif dari Publik)';
    set_flash('success', "Status program \"{$item['nama_program']}\" berhasil diubah menjadi: {$statusLabel}.");
}

header('Location: ' . BASE_URL . '/admin/scholarships.php');
exit;

