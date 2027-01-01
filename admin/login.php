<?php
require_once __DIR__ . '/backend/auth.php';

if (isset($_SESSION['admin_id']) && is_int($_SESSION['admin_id'])) {
    header('Location: dashboard.php', true, 302);
    exit;
}

$message = '';
$messageType = 'error';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $message = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $usernameInput = $_POST['username'] ?? null;
        $passwordInput = $_POST['password'] ?? null;
        $username = is_string($usernameInput) ? trim($usernameInput) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';

        try {
            $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            $limit = admin_login_rate_limit($ipAddress);

            if ($limit['blocked']) {
                http_response_code(429);
                $waitMinutes = max(1, (int) ceil($limit['retry_after'] / 60));
                $message = 'Terlalu banyak percobaan login. Coba kembali dalam ' . $waitMinutes . ' menit.';
            } elseif (
                !preg_match('/\A[a-zA-Z0-9._-]{1,50}\z/', $username)
                || $password === ''
                || strlen($password) > 1024
            ) {
                admin_login_rate_limit($ipAddress, true);
                $message = 'Username atau password tidak valid.';
            } else {
                require_once __DIR__ . '/backend/koneksi.php';
                require_once __DIR__ . '/backend/admin_tools.php';

                $stmt = mysqli_prepare(
                    $koneksi,
                    'SELECT `id`, `nama`, `username`, `password`, `role`, `status`
                     FROM `admin`
                     WHERE `username` = ?
                     LIMIT 1'
                );
                mysqli_stmt_bind_param($stmt, 's', $username);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result(
                    $stmt,
                    $adminId,
                    $adminName,
                    $adminUsername,
                    $passwordHash,
                    $adminRole,
                    $adminStatus
                );

                $found = mysqli_stmt_fetch($stmt) === true;
                mysqli_stmt_close($stmt);

                $passwordMatches = $found && password_verify($password, $passwordHash);
                if ($passwordMatches && $adminStatus === 'aktif') {
                    admin_login_rate_limit($ipAddress, false, true);

                    if (!session_regenerate_id(true)) {
                        throw new RuntimeException('Unable to regenerate the administrator session.');
                    }

                    unset($_SESSION['admin_csrf_token']);
                    $_SESSION['admin_id'] = (int) $adminId;
                    $_SESSION['admin_name'] = (string) $adminName;
                    $_SESSION['admin_username'] = (string) $adminUsername;
                    $_SESSION['admin_role'] = (string) $adminRole;

                    $sessionHash = hash('sha256', session_id());
                    $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
                    $sessionStatement = mysqli_prepare(
                        $koneksi,
                        'INSERT INTO `admin_sessions`
                            (`admin_id`, `session_hash`, `ip_address`, `user_agent`)
                         VALUES (?, ?, ?, ?)'
                    );
                    mysqli_stmt_bind_param(
                        $sessionStatement,
                        'isss',
                        $adminId,
                        $sessionHash,
                        $ipAddress,
                        $userAgent
                    );
                    mysqli_stmt_execute($sessionStatement);
                    mysqli_stmt_close($sessionStatement);
                    $loginStatement = mysqli_prepare(
                        $koneksi,
                        'UPDATE `admin` SET `last_login_at` = NOW() WHERE `id` = ?'
                    );
                    mysqli_stmt_bind_param($loginStatement, 'i', $adminId);
                    mysqli_stmt_execute($loginStatement);
                    mysqli_stmt_close($loginStatement);
                    admin_log_activity($koneksi, 'login', 'admin', (int) $adminId, 'Administrator masuk.');

                    header('Location: dashboard.php', true, 302);
                    exit;
                }

                admin_login_rate_limit($ipAddress, true);
                $attemptedAdminId = $found ? (int) $adminId : null;
                admin_log_activity($koneksi, 'login_gagal', 'admin', $attemptedAdminId, 'Percobaan login gagal atau akun nonaktif.');
                $message = 'Username atau password tidak valid.';
            }
        } catch (mysqli_sql_exception $exception) {
            error_log('Administrator login database error: ' . $exception->getMessage());
            http_response_code(503);
            $message = 'Layanan login sedang mengalami kendala. Coba lagi nanti.';
        } catch (RuntimeException $exception) {
            error_log('Administrator login security error: ' . $exception->getMessage());
            http_response_code(503);
            $message = 'Layanan login sedang mengalami kendala. Coba lagi nanti.';
        }
    }
}

$csrfToken = admin_csrf_token();
$safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$safeUsername = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login administrator PAC IPNU-IPPNU Kademangan">
    <title>Login Admin | Pelajar NU Kademangan</title>
    <link rel="icon" type="image/jpeg" href="../IMG/logo_pac.jpeg">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="login-page">
    <main class="login-layout">
        <section class="login-brand-panel" aria-label="PAC IPNU-IPPNU Kademangan">
            <a class="login-brand" href="../frotend/index.html" aria-label="Kembali ke website Pelajar NU Kademangan">
                <img class="login-brand-mark" src="../IMG/logo_pac.jpeg" alt="">
                <span><strong>Pelajar NU</strong><small>Kademangan</small></span>
            </a>
            <div class="login-brand-content">
                <p class="login-eyebrow">Panel Administrator</p>
                <h1>Ruang khidmat digital<br>Pelajar NU Kademangan</h1>
                <p>Kelola informasi dan kegiatan PAC IPNU-IPPNU Kademangan dengan mudah.</p>
            </div>
            <p class="login-brand-footer">PAC IPNU-IPPNU Kademangan</p>
        </section>

        <section class="login-form-panel" aria-labelledby="login-title">
            <div class="login-card">
                <a class="login-mobile-brand" href="../frotend/index.html">
                    <img class="login-brand-mark" src="../IMG/logo_pac.jpeg" alt="">
                    <span><strong>Pelajar NU</strong><small>Kademangan</small></span>
                </a>
                <p class="login-eyebrow">Selamat datang</p>
                <h2 id="login-title">Masuk ke akun admin</h2>
                <p class="login-intro">Gunakan akun administrator yang telah terdaftar.</p>

                <?php if ($message !== ''): ?>
                    <div class="login-alert login-alert--<?= $messageType ?>" role="alert">
                        <?= $safeMessage ?>
                    </div>
                <?php endif; ?>

                <form class="login-form" action="login.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="username">Username</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="<?= $safeUsername ?>"
                        maxlength="50"
                        autocomplete="username"
                        placeholder="Masukkan username"
                        required
                        autofocus
                    >

                    <label for="password">Password</label>
                    <div class="password-field">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            maxlength="1024"
                            autocomplete="current-password"
                            placeholder="Masukkan password"
                            required
                        >
                        <button class="password-toggle" type="button" aria-label="Tampilkan password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/>
                                <circle cx="12" cy="12" r="2.5"/>
                            </svg>
                        </button>
                    </div>

                    <button class="login-submit" type="submit">
                        <span>Login</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </button>
                </form>

                <a class="login-back-link" href="../frotend/index.html">Kembali ke website utama</a>
                <p class="login-security-note">Akses ini khusus administrator resmi PAC.</p>
            </div>
        </section>
    </main>

    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.querySelector('.password-toggle');

        passwordToggle.addEventListener('click', () => {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            passwordToggle.setAttribute('aria-pressed', String(showPassword));
            passwordToggle.setAttribute(
                'aria-label',
                showPassword ? 'Sembunyikan password' : 'Tampilkan password'
            );
        });
    </script>
</body>
</html>