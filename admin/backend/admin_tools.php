<?php

function admin_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_require_role(array $roles): void
{
    $role = isset($_SESSION['admin_role']) && is_string($_SESSION['admin_role'])
        ? $_SESSION['admin_role']
        : '';

    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
}

function admin_log_activity(
    mysqli $connection,
    string $action,
    ?string $entity = null,
    ?int $entityId = null,
    ?string $description = null
): void {
    $adminId = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
    $ipAddress = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
    $statement = mysqli_prepare(
        $connection,
        'INSERT INTO `activity_logs`
            (`admin_id`, `aksi`, `entitas`, `entitas_id`, `deskripsi`, `ip_address`, `user_agent`)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param(
        $statement,
        'ississs',
        $adminId,
        $action,
        $entity,
        $entityId,
        $description,
        $ipAddress,
        $userAgent
    );
    mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);
}

function admin_upload_file(array $file, array $allowedTypes, int $maxBytes = 5242880): string
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Data file yang diunggah tidak valid.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Upload gagal. Periksa file dan coba kembali.');
    }
    if ((int) $file['size'] < 1 || (int) $file['size'] > $maxBytes) {
        throw new RuntimeException('Ukuran file maksimal 5 MB.');
    }

    $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $mimeMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $extensionMatches = $mime === 'image/jpeg' ? in_array($extension, ['jpg', 'jpeg'], true) : $extension === ($mimeMap[$mime] ?? '');
    if (!is_string($mime) || !isset($mimeMap[$mime]) || !$extensionMatches
        || !in_array($mime, $allowedTypes, true)) {
        throw new RuntimeException('Jenis file tidak diizinkan. Gunakan JPG, PNG, atau WebP.');
    }

    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }
    $filename = bin2hex(random_bytes(24)) . '.' . $mimeMap[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('File gagal disimpan.');
    }

    return 'uploads/' . $filename;
}

function admin_delete_upload(?string $path): void
{
    if ($path === null || !preg_match('/\Auploads\/[a-f0-9]{48}\.(?:jpg|png|webp)\z/', $path)) {
        return;
    }
    $filePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (is_file($filePath) && !unlink($filePath)) {
        error_log('Unable to remove administrator upload: ' . $filePath);
    }
}

function admin_database_error(Throwable $exception): string
{
    error_log('Administrator management database error: ' . $exception->getMessage());
    return 'Perubahan tidak dapat disimpan. Periksa skema database dan hak akses akun PAC.';
}
