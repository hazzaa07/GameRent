<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__.'/classes/FormToken.php';
// Batas waktu tidak aktif, dalam detik.
const GR_SESSION_TIMEOUT = 1800;

if (session_status() === PHP_SESSION_NONE) {
    // Pisahkan cookie proyek demo dan proyek utama di mesin XAMPP yang sama.
    session_name('GR'.substr(hash('sha256', __DIR__), 0, 16));
    ini_set('session.gc_maxlifetime', (string) GR_SESSION_TIMEOUT);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ini_set('session.cookie_secure', '1');
    session_start();
}

// Mendukung localhost /gamerent dan hosting pada root domain.
function gr_auth_url(string $path): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/login.php');
    $base = dirname($script);
    if (in_array(basename($base), ['admin', 'customer'], true)) {
        $base = dirname($base);
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function gr_end_session() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}

function gr_check_session()
{
    if (!isset($_SESSION['user_id'])) {
        return;
    }

    $now = time();

    // Gunakan kunci khusus GameRent agar tidak bertabrakan dengan modul lain.
    $last = $_SESSION['gr_last_activity'] ?? $now;
    $last = filter_var($last, FILTER_VALIDATE_INT);
    if ($last === false || $last <= 0 || $last > $now) {
        error_log('GameRent session: timestamp tidak valid; sesi dihentikan.');
        gr_end_session();
        header('Location: ' . gr_auth_url('login.php?expired=1'));
        exit;
    }
    $_SESSION['gr_last_activity'] = $last;

    if (($now - $last) >= GR_SESSION_TIMEOUT) {
        error_log('GameRent session: timeout, idle=' . ($now - $last) . ' detik; halaman=' . basename($_SERVER['SCRIPT_NAME'] ?? ''));
        gr_end_session();

        header('Location: ' . gr_auth_url('login.php?expired=1'));
        exit;
    }

    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'ambil_pesan.php') {
        $_SESSION['gr_last_activity'] = $now;
    }
}

gr_check_session();

// Periksa akun setiap permintaan, termasuk tab lama dan polling pesan.
if (isset($_SESSION['user_id'])) {
    require_once __DIR__.'/koneksi.php';
    require_once __DIR__.'/db_safe.php';
    require_once __DIR__.'/classes/AccountSecurity.php';
    try {
        $grAccount = gr_db_result($conn,
            "SELECT u.role,u.password,COALESCE(s.generation,0) generation FROM users u LEFT JOIN gr_account_security s ON s.user_id=u.id WHERE u.id=? AND u.status='aktif'",
            'i', (int)$_SESSION['user_id'])->fetch_assoc();
    } catch (Throwable $e) {
        http_response_code(503);
        exit('Status akun belum dapat diperiksa. Coba lagi nanti.');
    }
    if (!$grAccount || !in_array($grAccount['role'], ['admin','customer'], true)
        || $grAccount['role'] !== ($_SESSION['role'] ?? null)
        || !hash_equals(AccountSecurity::stamp($grAccount),(string)($_SESSION['gr_auth_stamp'] ?? ''))) {
        gr_end_session();
        header('Location: '.gr_auth_url('login.php?expired=1'), true, 303);
        exit;
    }
    unset($grAccount);
}

// Memastikan pengguna sudah login
function require_login()
{
    if (!isset($_SESSION['user_id'])) {
        error_log('GameRent session: login diperlukan; halaman=' . basename($_SERVER['SCRIPT_NAME'] ?? ''));
        header('Location: ' . gr_auth_url('login.php'));
        exit;
    }
}

// Membatasi akses khusus admin

function require_admin()
{
    require_login();

    if (($_SESSION['role'] ?? null) !== 'admin') {
        if (($_SESSION['role'] ?? null) !== 'customer') {
            http_response_code(403);
            exit('Akses ditolak.');
        }
        header('Location: ' . gr_auth_url('customer/dashboard_cs.php'));
        exit;
    }
}

function require_customer()
{
    require_login();

    if (($_SESSION['role'] ?? null) !== 'customer') {
        if (($_SESSION['role'] ?? null) !== 'admin') {
            http_response_code(403);
            exit('Akses ditolak.');
        }
        header('Location: ' . gr_auth_url('admin/dashboard_admin.php'));
        exit;
    }
}


// Mengambil ID pengguna
function current_user_id()
{
    return $_SESSION['user_id'] ?? null;
}

// Mengambil nama pengguna
function current_user_name()
{
    return $_SESSION['nama'] ?? null;
}

// Mengambil role pengguna
function current_user_role()
{
    return $_SESSION['role'] ?? null;
}


