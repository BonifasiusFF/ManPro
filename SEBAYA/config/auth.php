<?php
// config/auth.php - Helper Autentikasi & Otorisasi

require_once __DIR__ . '/app.php';

function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function current_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'           => $_SESSION['user_id'],
        'nama_lengkap' => $_SESSION['user_nama'] ?? '',
        'email'        => $_SESSION['user_email'] ?? '',
        'role'         => $_SESSION['user_role'] ?? '',
        'nim'          => $_SESSION['user_nim'] ?? '',
        'fakultas'     => $_SESSION['user_fakultas'] ?? '',
        'prodi'        => $_SESSION['user_prodi'] ?? '',
    ];
}

function login_user(array $user): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id']       = $user['id'];
    $_SESSION['user_nama']     = $user['nama_lengkap'];
    $_SESSION['user_email']    = $user['email'];
    $_SESSION['user_role']     = $user['role'];
    $_SESSION['user_nim']      = $user['nim'] ?? '';
    $_SESSION['user_fakultas'] = $user['fakultas'] ?? '';
    $_SESSION['user_prodi']    = $user['prodi'] ?? '';
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

function require_login(): void {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function require_role(string $expectedRole): void {
    require_login();
    $user = current_user();
    if ($user['role'] !== $expectedRole) {
        header('Location: ' . BASE_URL . '/error.php?code=403');
        exit;
    }
}

