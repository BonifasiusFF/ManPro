<?php
// download.php - Endpoint Pengunduhan & Pratinjau Dokumen Aman (BR-04 & BR-10)
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

require_login();
$user = current_user();

$docId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$docId) {
    die("Parameter ID dokumen tidak valid.");
}

$db = get_db();
$stmt = $db->prepare("
    SELECT d.*, a.user_id as applicant_id 
    FROM application_documents d
    JOIN applications a ON d.application_id = a.id
    WHERE d.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $docId]);
$doc = $stmt->fetch();

if (!$doc) {
    header("HTTP/1.0 404 Not Found");
    die("Dokumen tidak ditemukan dalam database.");
}

// Otorisasi: Hanya Admin atau Mahasiswa pemilik pengajuan yang boleh membuka file
if ($user['role'] !== 'admin' && (int)$user['id'] !== (int)$doc['applicant_id']) {
    header("Location: " . BASE_URL . "/error.php?code=403");
    exit;
}

$filePath = __DIR__ . '/uploads/documents/' . basename($doc['lokasi_file']);

if (!file_exists($filePath)) {
    header("HTTP/1.0 404 Not Found");
    die("File fisik tidak ditemukan pada server penyimpanan.");
}

// Bersihkan output buffer
if (ob_get_level()) {
    ob_end_clean();
}

$mode = $_GET['mode'] ?? 'inline'; // inline (preview) atau download
$disposition = ($mode === 'download') ? 'attachment' : 'inline';

header('Content-Description: File Transfer');
header('Content-Type: ' . ($doc['tipe_file'] ?: 'application/octet-stream'));
header('Content-Disposition: ' . $disposition . '; filename="' . basename($doc['nama_file']) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

readfile($filePath);
exit;

