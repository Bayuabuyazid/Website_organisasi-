<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('PACPUBLICSESSID');
$isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isSecure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) {
    http_response_code(500);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function public_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit;
}

function public_rows(mysqli $connection, string $sql, string $types = '', array $values = []): array
{
    $statement = mysqli_prepare($connection, $sql);
    if ($values !== []) {
        $references = [];
        foreach ($values as $index => &$value) {
            $references[$index] = &$value;
        }
        call_user_func_array('mysqli_stmt_bind_param', array_merge([$statement, $types], $references));
    }
    mysqli_stmt_execute($statement);
    $result = mysqli_stmt_get_result($statement);
    if ($result === false) {
        mysqli_stmt_close($statement);
        throw new RuntimeException('Hasil data publik tidak dapat dibaca.');
    }
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_free_result($result);
    mysqli_stmt_close($statement);
    return $rows;
}

function public_media_path($value): ?string
{
    if (!is_string($value) || $value === '') {
        return null;
    }
    if (preg_match('/\Auploads\/[a-f0-9]{48}\.(?:jpg|png|webp)\z/', $value)) {
        return '../admin/' . $value;
    }
    if (filter_var($value, FILTER_VALIDATE_URL) !== false
        && strtolower((string) parse_url($value, PHP_URL_SCHEME)) === 'https') {
        return $value;
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !isset($_SESSION['public_csrf_token'])
        || !is_string($_SESSION['public_csrf_token'])
        || !hash_equals($_SESSION['public_csrf_token'], $token)) {
        public_json(['error' => 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.'], 400);
    }
    if (($_GET['resource'] ?? '') !== 'message') {
        public_json(['error' => 'Aksi tidak tersedia.'], 405);
    }
    $name = $_POST['name'] ?? null;
    $email = $_POST['email'] ?? null;
    $phone = $_POST['phone'] ?? '';
    $message = $_POST['message'] ?? null;
    if (!is_string($name) || !is_string($email) || !is_string($phone) || !is_string($message)) {
        public_json(['error' => 'Lengkapi nama, email, dan pesan.'], 422);
    }
    $name = trim($name);
    $email = trim($email);
    $phone = trim($phone);
    $message = trim($message);
    if ($name === '' || strlen($name) > 150 || strlen($phone) > 30
        || $phone !== '' && !preg_match('/\A[+0-9(). -]{5,30}\z/', $phone)
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 254 || $message === '' || strlen($message) > 10000) {
        public_json(['error' => 'Nama, email, atau isi pesan tidak valid.'], 422);
    }
    if (isset($_SESSION['contact_sent_at']) && time() - (int) $_SESSION['contact_sent_at'] < 60) {
        public_json(['error' => 'Tunggu satu menit sebelum mengirim pesan berikutnya.'], 429);
    }
    try {
        require_once __DIR__ . '/../admin/backend/koneksi.php';
        $subject = null;
        $phone = $phone === '' ? null : $phone;
        $statement = mysqli_prepare(
            $koneksi,
            'INSERT INTO `pesan_masuk` (`nama_pengirim`, `email`, `nomor_telepon`, `subjek`, `pesan`)
             VALUES (?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($statement, 'sssss', $name, $email, $phone, $subject, $message);
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);
        $_SESSION['contact_sent_at'] = time();
        public_json(['message' => 'Pesan berhasil dikirim. Terima kasih telah menghubungi PAC IPNU-IPPNU Kademangan.']);
    } catch (mysqli_sql_exception $exception) {
        error_log('Public contact database error: ' . $exception->getMessage());
        public_json(['error' => 'Pesan belum dapat disimpan. Silakan coba kembali nanti.'], 503);
    } catch (RuntimeException $exception) {
        error_log('Public contact form error: ' . $exception->getMessage());
        public_json(['error' => 'Pesan belum dapat disimpan. Silakan coba kembali nanti.'], 503);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET, POST');
    public_json(['error' => 'Metode permintaan tidak diizinkan.'], 405);
}

$resource = isset($_GET['resource']) && is_string($_GET['resource']) ? $_GET['resource'] : '';
$resources = ['home', 'berita', 'berita_detail', 'agenda', 'galeri', 'program', 'struktur', 'kontak'];
if (!in_array($resource, $resources, true)) {
    public_json(['error' => 'Jenis data tidak ditemukan.'], 404);
}
if (!isset($_SESSION['public_csrf_token']) || !is_string($_SESSION['public_csrf_token'])) {
    $_SESSION['public_csrf_token'] = bin2hex(random_bytes(32));
}

try {
    require_once __DIR__ . '/../admin/backend/koneksi.php';
    $page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : $resource;
    if (in_array($page, ['index', 'berita', 'berita-detail', 'agenda', 'galeri', 'program', 'struktur', 'kontak'], true)) {
        $statement = mysqli_prepare($koneksi, 'INSERT INTO `website_page_views` (`halaman`) VALUES (?)');
        mysqli_stmt_bind_param($statement, 's', $page);
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);
    }

    $data = [];
    if ($resource === 'home') {
        $data['berita'] = public_rows(
            $koneksi,
            "SELECT `judul`, `slug`, `kategori`, `ringkasan`, `gambar`, `published_at`
             FROM `berita` WHERE `status` = 'publikasi'
               AND (`published_at` IS NULL OR `published_at` <= NOW())
             ORDER BY COALESCE(`published_at`, `created_at`) DESC LIMIT 4"
        );
        $data['agenda'] = public_rows(
            $koneksi,
            "SELECT `judul`, `deskripsi`, `lokasi`, `mulai_pada`, `status`
             FROM `agenda` WHERE `status` <> 'dibatalkan'
             ORDER BY `mulai_pada` DESC LIMIT 4"
        );
        $data['program'] = public_rows(
            $koneksi,
            "SELECT `nama_program`, `bidang`, `deskripsi`, `tanggal_mulai`, `status`
             FROM `program_kerja`
             ORDER BY `urutan` ASC, `tanggal_mulai` DESC LIMIT 4"
        );
        $data['galeri'] = public_rows(
            $koneksi,
            'SELECT `judul`, `kategori`, `keterangan`, `file_media`, `jenis_media`
             FROM `galeri` WHERE `ditampilkan` = 1 ORDER BY `created_at` DESC LIMIT 1'
        );
    } elseif ($resource === 'berita') {
        $data['items'] = public_rows(
            $koneksi,
            "SELECT `judul`, `slug`, `kategori`, `ringkasan`, `gambar`, `published_at`
             FROM `berita` WHERE `status` = 'publikasi'
               AND (`published_at` IS NULL OR `published_at` <= NOW())
             ORDER BY COALESCE(`published_at`, `created_at`) DESC LIMIT 50"
        );
    } elseif ($resource === 'berita_detail') {
        $slug = $_GET['slug'] ?? null;
        if (!is_string($slug) || !preg_match('/\A[a-z0-9-]{1,220}\z/', $slug)) {
            public_json(['error' => 'Artikel tidak ditemukan.'], 404);
        }
        $items = public_rows(
            $koneksi,
            "SELECT `judul`, `slug`, `kategori`, `ringkasan`, `konten`, `gambar`, `published_at`
             FROM `berita` WHERE `slug` = ? AND `status` = 'publikasi'
               AND (`published_at` IS NULL OR `published_at` <= NOW()) LIMIT 1",
            's',
            [$slug]
        );
        if ($items === []) {
            public_json(['error' => 'Artikel tidak ditemukan.'], 404);
        }
        $data['item'] = $items[0];
    } elseif ($resource === 'agenda') {
        $data['items'] = public_rows(
            $koneksi,
            "SELECT `judul`, `deskripsi`, `lokasi`, `mulai_pada`, `selesai_pada`, `status`, `gambar`
             FROM `agenda` WHERE `status` <> 'dibatalkan'
             ORDER BY `mulai_pada` DESC LIMIT 100"
        );
    } elseif ($resource === 'galeri') {
        $data['items'] = public_rows(
            $koneksi,
            'SELECT `judul`, `kategori`, `keterangan`, `file_media`, `jenis_media`, `tanggal_diambil`
             FROM `galeri` WHERE `ditampilkan` = 1 ORDER BY `created_at` DESC LIMIT 100'
        );
    } elseif ($resource === 'program') {
        $data['items'] = public_rows(
            $koneksi,
            "SELECT `nama_program`, `bidang`, `deskripsi`, `tanggal_mulai`, `tanggal_selesai`, `status`
             FROM `program_kerja`
             ORDER BY `urutan` ASC, `tanggal_mulai` DESC LIMIT 100"
        );
    } elseif ($resource === 'struktur') {
        $data['items'] = public_rows(
            $koneksi,
            'SELECT `nama`, `organisasi`, `jabatan`, `bidang`, `periode_mulai`, `periode_selesai`, `foto`
             FROM `struktur_pengurus` WHERE `aktif` = 1
             ORDER BY `organisasi` ASC, `urutan` ASC, `id` ASC LIMIT 200'
        );
    }

    $allowedKeys = ['nama_organisasi', 'logo', 'deskripsi', 'alamat', 'email', 'whatsapp', 'instagram', 'facebook', 'footer'];
    $placeholders = implode(', ', array_fill(0, count($allowedKeys), '?'));
    $settings = public_rows(
        $koneksi,
        'SELECT `kunci`, `nilai` FROM `pengaturan_website` WHERE `kunci` IN (' . $placeholders . ')',
        str_repeat('s', count($allowedKeys)),
        $allowedKeys
    );
    $data['settings'] = [];
    foreach ($settings as $setting) {
        $data['settings'][$setting['kunci']] = $setting['nilai'];
    }
    if (isset($data['settings']['logo'])) {
        $data['settings']['logo'] = public_media_path($data['settings']['logo']);
    }

    foreach (['berita', 'galeri', 'items', 'item'] as $collection) {
        if (!isset($data[$collection])) {
            continue;
        }
        if ($collection === 'item') {
            $data[$collection]['gambar'] = public_media_path($data[$collection]['gambar'] ?? null);
            continue;
        }
        foreach ($data[$collection] as &$item) {
            foreach (['gambar', 'foto', 'file_media'] as $field) {
                if (array_key_exists($field, $item)) {
                    $item[$field] = public_media_path($item[$field]);
                }
            }
        }
        unset($item);
    }

    $data['csrf_token'] = $_SESSION['public_csrf_token'];
    public_json($data);
} catch (mysqli_sql_exception $exception) {
    error_log('Public content database error: ' . $exception->getMessage());
    public_json(['error' => 'Konten belum dapat dimuat. Periksa konfigurasi dan skema database.'], 503);
} catch (RuntimeException $exception) {
    error_log('Public content API error: ' . $exception->getMessage());
    public_json(['error' => 'Konten belum dapat dimuat. Periksa konfigurasi dan skema database.'], 503);
}
