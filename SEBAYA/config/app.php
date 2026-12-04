<?php
// config/app.php - Konfigurasi Aplikasi & Helper Functions

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

// Detect base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

// If in admin/ subdirectory, adjust base url
if (substr($scriptDir, -6) === '/admin') {
    $basePath = substr($scriptDir, 0, -6);
} else {
    $basePath = $scriptDir;
}
$basePath = rtrim($basePath, '/');
define('BASE_URL', $protocol . $host . $basePath);
define('APP_NAME', 'SEBAYA');
define('APP_FULL_NAME', 'Sistem Elektronik Beasiswa & Bantuan Biaya');

// CSRF Helpers
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function verify_csrf(): bool {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            return false;
        }
    }
    return true;
}

// Flash Message Helpers
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Sanitization & Output Escaping
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Validasi email resmi domain @sebaya.ac.id
function is_sebaya_email(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        && preg_match('/@sebaya\.ac\.id$/i', $email) === 1;
}

// Format Date to Indonesian format
function format_date(?string $dateStr, bool $withTime = false): string {
    if (!$dateStr) return '-';
    $time = strtotime($dateStr);
    if (!$time) return '-';

    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $d = date('d', $time);
    $m = $months[(int)date('m', $time)];
    $y = date('Y', $time);

    if ($withTime) {
        $his = date('H:i', $time);
        return "$d $m $y, $his WIB";
    }
    return "$d $m $y";
}

// Status Badges according to Proposal Specifications
function status_badge(string $status): string {
    switch ($status) {
        case 'Terkirim':
            return '<span class="badge bg-primary px-3 py-2"><i class="bi bi-send-check me-1"></i> Terkirim</span>';
        case 'Sedang Ditinjau':
            return '<span class="badge bg-warning text-dark px-3 py-2"><i class="bi bi-hourglass-split me-1"></i> Sedang Ditinjau</span>';
        case 'Diterima':
            return '<span class="badge bg-success px-3 py-2"><i class="bi bi-check-circle me-1"></i> Diterima</span>';
        case 'Ditolak':
            return '<span class="badge bg-secondary px-3 py-2"><i class="bi bi-x-circle me-1"></i> Ditolak</span>';
        default:
            return '<span class="badge bg-secondary px-3 py-2">' . e($status) . '</span>';
    }
}

// Format Rupiah
function format_rupiah($nominal): string {
    if (is_numeric($nominal)) {
        return 'Rp ' . number_format($nominal, 0, ',', '.');
    }
    return e($nominal);
}

