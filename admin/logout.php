<?php
require_once __DIR__ . '/backend/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php', true, 302);
    exit;
}

if (!admin_verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Permintaan tidak valid.');
}

try {
    require_once __DIR__ . '/backend/koneksi.php';
    require_once __DIR__ . '/backend/admin_tools.php';
    $sessionHash = hash('sha256', session_id());
    $statement = mysqli_prepare(
        $koneksi,
        'UPDATE `admin_sessions` SET `revoked_at` = NOW() WHERE `session_hash` = ?'
    );
    mysqli_stmt_bind_param($statement, 's', $sessionHash);
    mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);
    admin_log_activity($koneksi, 'logout', 'admin', (int) $_SESSION['admin_id'], 'Administrator keluar.');
} catch (mysqli_sql_exception $exception) {
    error_log('Administrator logout database error: ' . $exception->getMessage());
    http_response_code(503);
    exit('Logout belum dapat dicatat karena layanan database bermasalah. Coba kembali.');
} catch (RuntimeException $exception) {
    error_log('Administrator logout audit error: ' . $exception->getMessage());
    http_response_code(503);
    exit('Logout belum dapat dicatat karena layanan database bermasalah. Coba kembali.');
}

session_unset();

if (!session_regenerate_id(true)) {
    error_log('Unable to regenerate the administrator session during logout.');
    http_response_code(500);
    exit('Sesi tidak dapat diakhiri dengan aman. Coba lagi.');
}

if (!session_destroy()) {
    error_log('Unable to destroy the administrator session.');
    http_response_code(500);
    exit('Sesi tidak dapat diakhiri dengan aman. Coba lagi.');
}

$cookieParams = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => $cookieParams['path'],
    'domain' => $cookieParams['domain'],
    'secure' => $cookieParams['secure'],
    'httponly' => $cookieParams['httponly'],
    'samesite' => $cookieParams['samesite'] ?? 'Lax',
]);

header('Location: login.php', true, 302);
exit;
