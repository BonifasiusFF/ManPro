<?php
// snapshot_helper.php - Helper untuk mengambil tangkapan layar otomatis halaman terautentikasi
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

$userType = $_GET['user'] ?? 'mahasiswa';
$page = $_GET['page'] ?? 'my_applications.php';

$db = get_db();

if ($userType === 'admin') {
    $stmt = $db->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
    $u = $stmt->fetch();
    login_user($u);
} elseif ($userType === 'siti') {
    $stmt = $db->query("SELECT * FROM users WHERE email = 'siti@sebaya.ac.id' LIMIT 1");
    $u = $stmt->fetch();
    login_user($u);
} else {
    $stmt = $db->query("SELECT * FROM users WHERE role = 'mahasiswa' LIMIT 1");
    $u = $stmt->fetch();
    login_user($u);
}

// Redirect or forward
$target = BASE_URL . '/' . ltrim($page, '/');
if (!empty($_GET['id'])) {
    $target .= (strpos($target, '?') !== false ? '&' : '?') . 'id=' . (int)$_GET['id'];
}
header('Location: ' . $target);
exit;
