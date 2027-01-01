<?php

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('PACADMINSESSID');

$sessionCookieParams = session_get_cookie_params();
$isSecureRequest = isset($_SERVER['HTTPS'])
    && $_SERVER['HTTPS'] !== ''
    && strtolower((string) $_SERVER['HTTPS']) !== 'off';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => $sessionCookieParams['path'],
    'domain' => $sessionCookieParams['domain'],
    'secure' => $isSecureRequest,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
    throw new RuntimeException('Unable to start the administrator session.');
}

function admin_csrf_token(): string
{
    if (!isset($_SESSION['admin_csrf_token']) || !is_string($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['admin_csrf_token'];
}

function admin_verify_csrf_token($token): bool
{
    return is_string($token)
        && isset($_SESSION['admin_csrf_token'])
        && is_string($_SESSION['admin_csrf_token'])
        && hash_equals($_SESSION['admin_csrf_token'], $token);
}

function admin_login_rate_limit(string $ipAddress, bool $recordFailure = false, bool $reset = false): array
{
    $rateLimitPath = sys_get_temp_dir()
        . DIRECTORY_SEPARATOR
        . 'website_pac_admin_login_'
        . hash('sha256', __DIR__)
        . '.json';
    $handle = @fopen($rateLimitPath, 'c+');

    if ($handle === false) {
        error_log('Unable to open administrator login rate-limit storage.');
        throw new RuntimeException('Login rate-limit storage is unavailable.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            error_log('Unable to lock administrator login rate-limit storage.');
            throw new RuntimeException('Login rate-limit storage is unavailable.');
        }

        rewind($handle);
        $contents = stream_get_contents($handle);
        if ($contents === false) {
            throw new RuntimeException('Unable to read login rate-limit storage.');
        }

        $attemptsByIp = $contents === '' ? [] : json_decode($contents, true);
        if (!is_array($attemptsByIp)) {
            throw new RuntimeException('Login rate-limit storage is invalid.');
        }

        $now = time();
        foreach ($attemptsByIp as $key => $attempt) {
            if (
                !is_array($attempt)
                || !isset($attempt['started_at'], $attempt['locked_until'])
                || (int) $attempt['locked_until'] <= $now
                    && $now - (int) $attempt['started_at'] >= 900
            ) {
                unset($attemptsByIp[$key]);
            }
        }

        $key = hash('sha256', $ipAddress);
        if ($reset) {
            unset($attemptsByIp[$key]);
            $result = ['blocked' => false, 'retry_after' => 0];
        } else {
            $attempt = $attemptsByIp[$key] ?? [
                'started_at' => $now,
                'attempts' => 0,
                'locked_until' => 0,
            ];

            if ((int) $attempt['locked_until'] > $now) {
                $result = [
                    'blocked' => true,
                    'retry_after' => (int) $attempt['locked_until'] - $now,
                ];
            } else {
                if ($now - (int) $attempt['started_at'] >= 900) {
                    $attempt = ['started_at' => $now, 'attempts' => 0, 'locked_until' => 0];
                }

                if ($recordFailure) {
                    $attempt['attempts'] = (int) $attempt['attempts'] + 1;
                    if ($attempt['attempts'] >= 5) {
                        $attempt['locked_until'] = $now + 900;
                    }
                }

                $attemptsByIp[$key] = $attempt;
                $result = [
                    'blocked' => (int) $attempt['locked_until'] > $now,
                    'retry_after' => max(0, (int) $attempt['locked_until'] - $now),
                ];
            }
        }

        $encoded = json_encode($attemptsByIp, JSON_THROW_ON_ERROR);
        rewind($handle);
        if (!ftruncate($handle, 0) || fwrite($handle, $encoded) !== strlen($encoded) || !fflush($handle)) {
            throw new RuntimeException('Unable to update login rate-limit storage.');
        }

        flock($handle, LOCK_UN);

        return $result;
    } finally {
        fclose($handle);
    }
}

function require_admin_login(): void
{
    if (!isset($_SESSION['admin_id']) || !is_int($_SESSION['admin_id'])) {
        header('Location: login.php', true, 302);
        exit;
    }

    try {
        global $koneksi;
        require_once __DIR__ . '/koneksi.php';
        $sessionHash = hash('sha256', session_id());
        $statement = mysqli_prepare(
            $koneksi,
            'SELECT admin.`nama`, admin.`role`, admin.`status`
             FROM `admin_sessions` AS sessions
             INNER JOIN `admin` AS admin ON admin.`id` = sessions.`admin_id`
             WHERE sessions.`session_hash` = ? AND sessions.`admin_id` = ?
               AND sessions.`revoked_at` IS NULL
               AND sessions.`last_activity_at` >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
             LIMIT 1'
        );
        mysqli_stmt_bind_param($statement, 'si', $sessionHash, $_SESSION['admin_id']);
        mysqli_stmt_execute($statement);
        mysqli_stmt_bind_result($statement, $adminName, $adminRole, $adminStatus);
        $valid = mysqli_stmt_fetch($statement) === true && $adminStatus === 'aktif';
        mysqli_stmt_close($statement);

        if (!$valid) {
            $_SESSION = [];
            session_regenerate_id(true);
            header('Location: login.php', true, 302);
            exit;
        }

        $_SESSION['admin_name'] = (string) $adminName;
        $_SESSION['admin_role'] = (string) $adminRole;
        $statement = mysqli_prepare(
            $koneksi,
            'UPDATE `admin_sessions` SET `last_activity_at` = NOW() WHERE `session_hash` = ?'
        );
        mysqli_stmt_bind_param($statement, 's', $sessionHash);
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);
    } catch (mysqli_sql_exception $exception) {
        error_log('Administrator session database error: ' . $exception->getMessage());
        http_response_code(503);
        exit('Sesi administrator tidak dapat diverifikasi. Periksa konfigurasi dan skema database.');
    } catch (RuntimeException $exception) {
        error_log('Administrator session validation error: ' . $exception->getMessage());
        http_response_code(503);
        exit('Sesi administrator tidak dapat diverifikasi. Periksa konfigurasi dan skema database.');
    }
}
