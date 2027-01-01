<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$name = getenv('PAC_ADMIN_NAME');
$username = getenv('PAC_ADMIN_USER');
$password = getenv('PAC_ADMIN_PASSWORD');
$nameLength = is_string($name) ? preg_match_all('/./us', trim($name)) : false;
if (
    !is_string($name)
    || trim($name) === ''
    || $nameLength === false
    || $nameLength > 100
    || preg_match('/[\x00-\x1F\x7F]/', $name)
    || !is_string($username)
    || !preg_match('/\A[a-zA-Z0-9._-]{1,50}\z/', $username)
    || !is_string($password)
    || strlen($password) < 12
    || strlen($password) > 1024
) {
    fwrite(STDERR, "Set valid PAC_ADMIN_NAME, PAC_ADMIN_USER, and PAC_ADMIN_PASSWORD values. The password must be 12-1024 bytes.\n");
    exit(1);
}

$name = trim($name);
$lockName = 'website_pac_initial_admin_bootstrap';
$lockAcquired = false;
$exitCode = 0;
$outputMessage = '';
$koneksi = null;

try {
    require_once __DIR__ . '/../admin/backend/koneksi.php';

    $lockStatement = mysqli_prepare($koneksi, 'SELECT GET_LOCK(?, 10)');
    mysqli_stmt_bind_param($lockStatement, 's', $lockName);
    mysqli_stmt_execute($lockStatement);
    mysqli_stmt_bind_result($lockStatement, $lockGranted);
    mysqli_stmt_fetch($lockStatement);
    mysqli_stmt_close($lockStatement);

    if ((int) $lockGranted !== 1) {
        throw new RuntimeException('Unable to acquire the administrator bootstrap lock.');
    }
    $lockAcquired = true;

    $checkStatement = mysqli_prepare($koneksi, 'SELECT `id` FROM `admin` LIMIT 1');
    mysqli_stmt_execute($checkStatement);
    mysqli_stmt_bind_result($checkStatement, $existingAdminId);
    $adminExists = mysqli_stmt_fetch($checkStatement) === true;
    mysqli_stmt_close($checkStatement);

    if ($adminExists) {
        $exitCode = 1;
        $outputMessage = "An administrator already exists; bootstrap was not performed.\n";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'admin';
        $status = 'aktif';
        $statement = mysqli_prepare(
            $koneksi,
            'INSERT INTO `admin` (`nama`, `username`, `password`, `role`, `status`) VALUES (?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($statement, 'sssss', $name, $username, $hash, $role, $status);
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);
        $outputMessage = "Initial administrator created.\n";
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Initial administrator bootstrap database error (code ' . (int) $exception->getCode() . ').');
    $exitCode = 1;
    $outputMessage = "Administrator initialization failed. Verify database connectivity, schema, and permissions.\n";
} catch (RuntimeException $exception) {
    error_log('Initial administrator bootstrap error: ' . $exception->getMessage());
    $exitCode = 1;
    $outputMessage = "Administrator initialization failed. Verify database connectivity, schema, and permissions.\n";
} catch (ValueError $exception) {
    error_log('Initial administrator bootstrap could not hash the configured password.');
    $exitCode = 1;
    $outputMessage = "Administrator initialization failed. Verify database connectivity, schema, and permissions.\n";
} finally {
    if ($lockAcquired && $koneksi instanceof mysqli) {
        try {
            $releaseStatement = mysqli_prepare($koneksi, 'SELECT RELEASE_LOCK(?)');
            mysqli_stmt_bind_param($releaseStatement, 's', $lockName);
            mysqli_stmt_execute($releaseStatement);
            mysqli_stmt_close($releaseStatement);
        } catch (mysqli_sql_exception $exception) {
            error_log('Unable to release administrator bootstrap lock (database error code ' . (int) $exception->getCode() . ').');
            $exitCode = 1;
            $outputMessage = "Administrator initialization failed. Verify database connectivity, schema, and permissions.\n";
        }
    }
    if ($koneksi instanceof mysqli) {
        mysqli_close($koneksi);
    }
    unset($password, $hash);
}

fwrite($exitCode === 0 ? STDOUT : STDERR, $outputMessage);
exit($exitCode);
