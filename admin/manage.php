<?php
require_once __DIR__ . '/backend/auth.php';
require_admin_login();
require_once __DIR__ . '/backend/koneksi.php';
require_once __DIR__ . '/backend/admin_tools.php';

$sections = [
    'berita' => [
        'title' => 'Berita', 'table' => 'berita', 'admin_only' => false,
        'columns' => ['judul' => 'Judul', 'kategori' => 'Kategori', 'status' => 'Status', 'published_at' => 'Publikasi'],
        'fields' => [
            'judul' => ['label' => 'Judul berita', 'type' => 'text', 'required' => true, 'max' => 200],
            'slug' => ['label' => 'Slug (kosongkan untuk dibuat otomatis)', 'type' => 'text', 'max' => 220],
            'kategori' => ['label' => 'Kategori', 'type' => 'text', 'max' => 100],
            'ringkasan' => ['label' => 'Ringkasan', 'type' => 'textarea'],
            'konten' => ['label' => 'Isi berita', 'type' => 'textarea', 'required' => true],
            'gambar' => ['label' => 'Gambar utama', 'type' => 'image'],
            'status' => ['label' => 'Status', 'type' => 'select', 'required' => true, 'options' => ['draft' => 'Draft', 'publikasi' => 'Publikasi', 'arsip' => 'Arsip']],
            'published_at' => ['label' => 'Tanggal publikasi', 'type' => 'datetime'],
        ],
    ],
    'agenda' => [
        'title' => 'Agenda', 'table' => 'agenda', 'admin_only' => false,
        'columns' => ['judul' => 'Nama kegiatan', 'lokasi' => 'Lokasi', 'mulai_pada' => 'Tanggal', 'status' => 'Status'],
        'fields' => [
            'judul' => ['label' => 'Nama kegiatan', 'type' => 'text', 'required' => true, 'max' => 200],
            'slug' => ['label' => 'Slug (kosongkan untuk dibuat otomatis)', 'type' => 'text', 'max' => 220],
            'deskripsi' => ['label' => 'Deskripsi', 'type' => 'textarea'],
            'lokasi' => ['label' => 'Lokasi', 'type' => 'text', 'max' => 255],
            'mulai_pada' => ['label' => 'Tanggal dan waktu mulai', 'type' => 'datetime', 'required' => true],
            'selesai_pada' => ['label' => 'Tanggal dan waktu selesai', 'type' => 'datetime'],
            'status' => ['label' => 'Status kegiatan', 'type' => 'select', 'required' => true, 'options' => ['terjadwal' => 'Terjadwal', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan']],
            'gambar' => ['label' => 'Gambar kegiatan', 'type' => 'image'],
        ],
    ],
    'galeri' => [
        'title' => 'Galeri', 'table' => 'galeri', 'admin_only' => false, 'custom' => 'gallery',
        'columns' => ['judul' => 'Judul dokumentasi', 'kategori' => 'Kategori', 'jenis_media' => 'Jenis', 'tanggal_diambil' => 'Tanggal'],
        'fields' => [
            'judul' => ['label' => 'Judul dokumentasi', 'type' => 'text', 'required' => true, 'max' => 200],
            'kategori' => ['label' => 'Kategori', 'type' => 'text', 'max' => 100],
            'keterangan' => ['label' => 'Keterangan', 'type' => 'textarea'],
            'jenis_media' => ['label' => 'Jenis dokumentasi', 'type' => 'select', 'required' => true, 'options' => ['gambar' => 'Foto', 'video' => 'Video / tautan']],
            'tanggal_diambil' => ['label' => 'Tanggal kegiatan', 'type' => 'date'],
            'ditampilkan' => ['label' => 'Tampilkan di website', 'type' => 'checkbox'],
        ],
    ],
    'program-kerja' => [
        'title' => 'Program Kerja', 'table' => 'program_kerja', 'admin_only' => false,
        'columns' => ['nama_program' => 'Nama program', 'bidang' => 'Bidang', 'status' => 'Status', 'tanggal_mulai' => 'Pelaksanaan'],
        'fields' => [
            'nama_program' => ['label' => 'Nama program', 'type' => 'text', 'required' => true, 'max' => 200],
            'slug' => ['label' => 'Slug (kosongkan untuk dibuat otomatis)', 'type' => 'text', 'max' => 220],
            'bidang' => ['label' => 'Bidang', 'type' => 'text', 'max' => 100],
            'deskripsi' => ['label' => 'Deskripsi', 'type' => 'textarea'],
            'tanggal_mulai' => ['label' => 'Tanggal mulai', 'type' => 'date'],
            'tanggal_selesai' => ['label' => 'Tanggal selesai', 'type' => 'date'],
            'status' => ['label' => 'Status program', 'type' => 'select', 'required' => true, 'options' => ['rencana' => 'Rencana', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'ditunda' => 'Ditunda']],
            'urutan' => ['label' => 'Urutan tampil', 'type' => 'number'],
        ],
    ],
    'struktur' => [
        'title' => 'Struktur Pengurus', 'table' => 'struktur_pengurus', 'admin_only' => false,
        'columns' => ['nama' => 'Nama', 'organisasi' => 'Organisasi', 'jabatan' => 'Jabatan', 'bidang' => 'Bidang'],
        'fields' => [
            'nama' => ['label' => 'Nama lengkap', 'type' => 'text', 'required' => true, 'max' => 150],
            'organisasi' => ['label' => 'Organisasi', 'type' => 'select', 'required' => true, 'options' => ['IPNU' => 'IPNU', 'IPPNU' => 'IPPNU']],
            'jabatan' => ['label' => 'Jabatan', 'type' => 'text', 'required' => true, 'max' => 150],
            'bidang' => ['label' => 'Bidang', 'type' => 'text', 'max' => 100],
            'periode_mulai' => ['label' => 'Periode mulai', 'type' => 'number'],
            'periode_selesai' => ['label' => 'Periode selesai', 'type' => 'number'],
            'foto' => ['label' => 'Foto pengurus', 'type' => 'image'],
            'urutan' => ['label' => 'Urutan tampil', 'type' => 'number'],
            'aktif' => ['label' => 'Tampilkan sebagai pengurus aktif', 'type' => 'checkbox'],
        ],
    ],
    'pesan' => [
        'title' => 'Pesan Masuk', 'table' => 'pesan_masuk', 'admin_only' => false, 'custom' => 'messages',
        'columns' => ['nama_pengirim' => 'Pengirim', 'email' => 'Email', 'nomor_telepon' => 'WhatsApp', 'subjek' => 'Subjek', 'status' => 'Status', 'created_at' => 'Tanggal'],
        'fields' => [],
    ],
    'pengaturan' => [
        'title' => 'Pengaturan Website', 'table' => 'pengaturan_website', 'admin_only' => true,
        'columns' => ['kunci' => 'Nama pengaturan', 'nilai' => 'Nilai', 'tipe' => 'Jenis'],
        'fields' => [
            'kunci' => ['label' => 'Kunci unik (contoh: nama_organisasi, logo, alamat, whatsapp)', 'type' => 'text', 'required' => true, 'max' => 100],
            'nilai' => ['label' => 'Nilai', 'type' => 'textarea'],
            'tipe' => ['label' => 'Jenis nilai', 'type' => 'select', 'required' => true, 'options' => ['teks' => 'Teks', 'textarea' => 'Paragraf', 'email' => 'Email', 'telepon' => 'Telepon', 'url' => 'Tautan', 'gambar' => 'Gambar']],
            'keterangan' => ['label' => 'Keterangan', 'type' => 'text', 'max' => 255],
            'logo_upload' => ['label' => 'Unggah logo / gambar', 'type' => 'image'],
        ],
    ],
    'admin' => [
        'title' => 'Manajemen Admin', 'table' => 'admin', 'admin_only' => true,
        'columns' => ['nama' => 'Nama', 'username' => 'Username', 'role' => 'Peran', 'status' => 'Status'],
        'fields' => [
            'nama' => ['label' => 'Nama administrator', 'type' => 'text', 'required' => true, 'max' => 100],
            'username' => ['label' => 'Username', 'type' => 'text', 'required' => true, 'max' => 50],
            'password' => ['label' => 'Password (wajib saat menambah; isi hanya jika ingin mengganti)', 'type' => 'password'],
            'role' => ['label' => 'Peran', 'type' => 'select', 'required' => true, 'options' => ['admin' => 'Administrator', 'editor' => 'Editor']],
            'status' => ['label' => 'Status akun', 'type' => 'select', 'required' => true, 'options' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']],
        ],
    ],
    'log-aktivitas' => [
        'title' => 'Log Aktivitas', 'table' => 'activity_logs', 'admin_only' => true, 'readonly' => true,
        'columns' => ['admin_nama' => 'Administrator', 'aksi' => 'Aktivitas', 'entitas' => 'Modul', 'deskripsi' => 'Keterangan', 'created_at' => 'Waktu'],
        'fields' => [],
    ],
];

$sectionKey = isset($_GET['section']) && is_string($_GET['section']) ? $_GET['section'] : 'berita';
if (!isset($sections[$sectionKey]) && $sectionKey !== 'keamanan') {
    http_response_code(404);
    exit('Halaman pengelolaan tidak ditemukan.');
}
$section = $sectionKey === 'keamanan'
    ? ['title' => 'Keamanan', 'table' => 'admin_sessions', 'admin_only' => true, 'custom' => 'security', 'columns' => [], 'fields' => []]
    : $sections[$sectionKey];
if ($section['admin_only']) {
    admin_require_role(['admin']);
}

$errorMessage = '';
$successMessage = '';
$currentAdminId = (int) $_SESSION['admin_id'];
$csrfToken = admin_csrf_token();
$newUploads = [];
$obsoleteUploads = [];
$transactionStarted = false;

function manage_redirect(string $section, string $message = ''): void
{
    if ($message !== '') {
        $_SESSION['manage_flash'] = $message;
    }
    header('Location: manage.php?section=' . rawurlencode($section), true, 303);
    exit;
}

function manage_execute(mysqli $connection, string $sql, string $types, array $values): mysqli_stmt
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
    return $statement;
}

function manage_rows(mysqli_stmt $statement): array
{
    $result = mysqli_stmt_get_result($statement);
    if ($result === false) {
        throw new RuntimeException('Hasil query tidak dapat dibaca.');
    }
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_free_result($result);
    mysqli_stmt_close($statement);
    return $rows;
}

function manage_rollback_uploads(mysqli $connection, bool $transactionStarted, array $newUploads): void
{
    if ($transactionStarted) {
        mysqli_rollback($connection);
    }
    foreach ($newUploads as $path) {
        admin_delete_upload($path);
    }
}

function manage_datetime_value(string $value, string $field): ?string
{
    if ($value === '') {
        return null;
    }
    $date = DateTime::createFromFormat(strlen($value) === 16 ? 'Y-m-d\TH:i' : 'Y-m-d', $value);
    $errors = DateTime::getLastErrors();
    if ($date === false || is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
        throw new RuntimeException($field . ' tidak memiliki format tanggal yang valid.');
    }
    return strlen($value) === 16 ? $date->format('Y-m-d H:i:s') : $date->format('Y-m-d');
}

function manage_slug(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    return trim(is_string($value) ? $value : '', '-');
}

function manage_validate_field(string $key, array $field, $raw): array
{
    if ($field['type'] === 'checkbox') {
        return [isset($_POST[$key]) ? 1 : 0, 'i'];
    }
    if (!is_string($raw)) {
        throw new RuntimeException('Nilai formulir tidak valid.');
    }
    $value = trim($raw);
    if (($field['required'] ?? false) && $value === '') {
        throw new RuntimeException($field['label'] . ' wajib diisi.');
    }
    if (isset($field['max']) && strlen($value) > $field['max']) {
        throw new RuntimeException($field['label'] . ' melebihi batas karakter.');
    }
    if ($value === '') {
        return [null, 's'];
    }
    if ($field['type'] === 'select' && !array_key_exists($value, $field['options'])) {
        throw new RuntimeException('Pilihan ' . $field['label'] . ' tidak valid.');
    }
    if ($field['type'] === 'number') {
        if (!preg_match('/\A\d{1,4}\z/', $value)) {
            throw new RuntimeException($field['label'] . ' harus berupa angka yang valid.');
        }
        return [(int) $value, 'i'];
    }
    if ($field['type'] === 'datetime' || $field['type'] === 'date') {
        return [manage_datetime_value($value, $field['label']), 's'];
    }
    if ($key === 'username' && !preg_match('/\A[a-zA-Z0-9._-]{1,50}\z/', $value)) {
        throw new RuntimeException('Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.');
    }
    return [$value, 's'];
}

function manage_load_record(mysqli $connection, string $table, int $id): ?array
{
    $select = $table === 'admin'
        ? 'SELECT `id`, `nama`, `username`, `role`, `status` FROM `admin`'
        : 'SELECT * FROM `' . $table . '`';
    $statement = manage_execute($connection, $select . ' WHERE `id` = ? LIMIT 1', 'i', [$id]);
    $rows = manage_rows($statement);
    return $rows[0] ?? null;
}

function manage_active_admin_count(mysqli $connection): int
{
    $rows = manage_rows(manage_execute(
        $connection,
        "SELECT `id` FROM `admin` WHERE `role` = 'admin' AND `status` = 'aktif' FOR UPDATE",
        '',
        []
    ));
    return count($rows);
}

function manage_render_field(string $key, array $field, $value, bool $isEdit): void
{
    $id = 'field-' . $key;
    $required = ($field['required'] ?? false) ? ' required' : '';
    echo '<div class="manage-field"><label for="' . admin_escape($id) . '">' . admin_escape($field['label']) . '</label>';
    if ($field['type'] === 'textarea') {
        echo '<textarea id="' . admin_escape($id) . '" name="' . admin_escape($key) . '" rows="4"' . $required . '>' . admin_escape($value ?? '') . '</textarea>';
    } elseif ($field['type'] === 'select') {
        echo '<select id="' . admin_escape($id) . '" name="' . admin_escape($key) . '"' . $required . '>';
        foreach ($field['options'] as $option => $label) {
            echo '<option value="' . admin_escape($option) . '"' . ((string) $value === (string) $option ? ' selected' : '') . '>' . admin_escape($label) . '</option>';
        }
        echo '</select>';
    } elseif ($field['type'] === 'checkbox') {
        echo '<label class="manage-checkbox"><input type="checkbox" id="' . admin_escape($id) . '" name="' . admin_escape($key) . '" value="1"' . ((int) $value === 1 ? ' checked' : '') . '> Aktif</label>';
    } elseif ($field['type'] === 'image') {
        echo '<input id="' . admin_escape($id) . '" name="' . admin_escape($key) . '" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">';
        echo '<small>JPG, PNG, atau WebP, maksimal 5 MB.' . ($isEdit && $value ? ' File saat ini: ' . admin_escape($value) : '') . '</small>';
    } else {
        $type = $field['type'] === 'datetime' ? 'datetime-local' : (in_array($field['type'], ['number', 'password', 'date', 'datetime-local'], true) ? $field['type'] : 'text');
        $displayValue = $value ?? '';
        if ($field['type'] === 'datetime' && $displayValue !== '') {
            $displayValue = str_replace(' ', 'T', substr((string) $displayValue, 0, 16));
            $type = 'datetime-local';
        }
        echo '<input id="' . admin_escape($id) . '" name="' . admin_escape($key) . '" type="' . admin_escape($type) . '" value="' . ($type === 'password' ? '' : admin_escape($displayValue)) . '"' . $required . '>';
    }
    echo '</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    } else {
        $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
        try {
            mysqli_begin_transaction($koneksi);
            $transactionStarted = true;
            if ($sectionKey === 'keamanan' && $action === 'change_password') {
                $currentPassword = $_POST['current_password'] ?? null;
                $newPassword = $_POST['new_password'] ?? null;
                $confirmPassword = $_POST['confirm_password'] ?? null;
                if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmPassword)
                    || strlen($newPassword) < 12 || strlen($newPassword) > 1024
                    || !hash_equals($newPassword, $confirmPassword)) {
                    throw new RuntimeException('Password baru minimal 12 karakter dan harus dikonfirmasi dengan benar.');
                }
                $statement = manage_execute($koneksi, 'SELECT `password` FROM `admin` WHERE `id` = ?', 'i', [$currentAdminId]);
                mysqli_stmt_bind_result($statement, $currentHash);
                $found = mysqli_stmt_fetch($statement) === true;
                mysqli_stmt_close($statement);
                if (!$found || !password_verify($currentPassword, (string) $currentHash)) {
                    throw new RuntimeException('Password saat ini tidak sesuai.');
                }
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $statement = manage_execute($koneksi, 'UPDATE `admin` SET `password` = ? WHERE `id` = ?', 'si', [$newHash, $currentAdminId]);
                mysqli_stmt_close($statement);
                $currentHash = hash('sha256', session_id());
                $statement = manage_execute(
                    $koneksi,
                    'UPDATE `admin_sessions` SET `revoked_at` = NOW() WHERE `admin_id` = ? AND `session_hash` <> ? AND `revoked_at` IS NULL',
                    'is',
                    [$currentAdminId, $currentHash]
                );
                mysqli_stmt_close($statement);
                admin_log_activity($koneksi, 'ubah_password', 'admin', $currentAdminId, 'Password administrator diperbarui.');
                $successMessage = 'Password berhasil diperbarui. Sesi lain telah dicabut.';
            } elseif ($sectionKey === 'keamanan' && $action === 'revoke_session') {
                $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
                if ($sessionId === false || $sessionId === null) {
                    throw new RuntimeException('Sesi yang dipilih tidak valid.');
                }
                $currentHash = hash('sha256', session_id());
                $statement = manage_execute(
                    $koneksi,
                    'UPDATE `admin_sessions` SET `revoked_at` = NOW()
                     WHERE `id` = ? AND `admin_id` = ? AND `session_hash` <> ? AND `revoked_at` IS NULL',
                    'iis',
                    [(int) $sessionId, $currentAdminId, $currentHash]
                );
                $changed = mysqli_stmt_affected_rows($statement);
                mysqli_stmt_close($statement);
                if ($changed !== 1) {
                    throw new RuntimeException('Sesi tidak ditemukan atau merupakan sesi yang sedang digunakan.');
                }
                admin_log_activity($koneksi, 'cabut_sesi', 'admin_sessions', (int) $sessionId, 'Sesi administrator dicabut.');
                $successMessage = 'Sesi berhasil dicabut.';
            } elseif ($sectionKey === 'pesan' && $action === 'mark_message') {
                $messageId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
                $status = $_POST['status'] ?? null;
                if ($messageId === false || $messageId === null || (int) $messageId < 1
                    || !in_array($status, ['baru', 'dibaca', 'ditindaklanjuti', 'diarsipkan'], true)) {
                    throw new RuntimeException('Status pesan tidak valid.');
                }
                $messageRecord = manage_load_record($koneksi, 'pesan_masuk', (int) $messageId);
                if ($messageRecord === null) {
                    throw new RuntimeException('Pesan tidak ditemukan.');
                }
                $statement = manage_execute(
                    $koneksi,
                    'UPDATE `pesan_masuk` SET `status` = ?, `dibaca_oleh` = ?, `dibaca_pada` = IF(? = "baru", NULL, NOW()) WHERE `id` = ?',
                    'sisi',
                    [$status, $currentAdminId, $status, (int) $messageId]
                );
                mysqli_stmt_close($statement);
                admin_log_activity($koneksi, 'ubah_status', 'pesan_masuk', (int) $messageId, 'Status pesan diperbarui.');
                $successMessage = 'Status pesan diperbarui.';
            } elseif ($action === 'delete' && empty($section['readonly'])) {
                $recordId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
                if ($recordId === false || $recordId === null || (int) $recordId < 1) {
                    throw new RuntimeException('Data yang akan dihapus tidak valid.');
                }
                if ($sectionKey === 'admin' && (int) $recordId === $currentAdminId) {
                    throw new RuntimeException('Akun yang sedang digunakan tidak dapat dihapus.');
                }
                $oldRecord = manage_load_record($koneksi, $section['table'], (int) $recordId);
                if ($oldRecord === null) {
                    throw new RuntimeException('Data tidak ditemukan.');
                }
                if ($sectionKey === 'admin' && $oldRecord['role'] === 'admin' && $oldRecord['status'] === 'aktif'
                    && manage_active_admin_count($koneksi) <= 1) {
                    throw new RuntimeException('Administrator aktif terakhir tidak dapat dihapus.');
                }
                $statement = manage_execute($koneksi, 'DELETE FROM `' . $section['table'] . '` WHERE `id` = ?', 'i', [(int) $recordId]);
                mysqli_stmt_close($statement);
                foreach (['gambar', 'foto', 'file_media', 'nilai'] as $fileField) {
                    if (isset($oldRecord[$fileField]) && is_string($oldRecord[$fileField])) {
                        $obsoleteUploads[] = $oldRecord[$fileField];
                    }
                }
                admin_log_activity($koneksi, 'hapus', $section['table'], (int) $recordId, 'Data ' . $section['title'] . ' dihapus.');
                $successMessage = 'Data berhasil dihapus.';
            } elseif (in_array($action, ['create', 'update'], true) && empty($section['readonly']) && ($section['custom'] ?? '') !== 'messages' && ($section['custom'] ?? '') !== 'security') {
                if ($sectionKey === 'galeri' && $action === 'update') {
                    throw new RuntimeException('Dokumentasi galeri dapat ditambah dan dihapus; untuk mengganti foto, hapus entri lama lalu unggah kembali.');
                }
                $recordId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
                if ($action === 'update' && ($recordId === false || $recordId === null || (int) $recordId < 1)) {
                    throw new RuntimeException('Data yang akan diperbarui tidak valid.');
                }
                $oldRecord = $action === 'update' ? manage_load_record($koneksi, $section['table'], (int) $recordId) : null;
                if ($action === 'update' && $oldRecord === null) {
                    throw new RuntimeException('Data tidak ditemukan.');
                }
                if ($sectionKey === 'admin') {
                    if ($action === 'update' && (int) $recordId === $currentAdminId && ($_POST['status'] ?? '') !== 'aktif') {
                        throw new RuntimeException('Akun yang sedang digunakan tidak dapat dinonaktifkan.');
                    }
                    if ($action === 'update' && $oldRecord['role'] === 'admin' && $oldRecord['status'] === 'aktif'
                        && (($_POST['role'] ?? '') !== 'admin' || ($_POST['status'] ?? '') !== 'aktif')
                        && manage_active_admin_count($koneksi) <= 1) {
                        throw new RuntimeException('Administrator aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya.');
                    }
                    $username = $_POST['username'] ?? null;
                    if (!is_string($username) || !preg_match('/\A[a-zA-Z0-9._-]{1,50}\z/', $username)) {
                        throw new RuntimeException('Username tidak valid.');
                    }
                }

                $values = [];
                $types = '';
                foreach ($section['fields'] as $key => $field) {
                    if ($field['type'] === 'image' || $key === 'logo_upload' || $field['type'] === 'password') {
                        continue;
                    }
                    [$value, $type] = manage_validate_field($key, $field, $_POST[$key] ?? null);
                    $values[$key] = $value;
                    $types .= $type;
                }

                if ($sectionKey === 'pengaturan') {
                    if (!preg_match('/\A[a-z0-9_]{1,100}\z/', (string) ($values['kunci'] ?? ''))) {
                        throw new RuntimeException('Kunci pengaturan hanya boleh berisi huruf kecil, angka, dan garis bawah.');
                    }
                    $settingValue = $values['nilai'] ?? '';
                    $settingType = $values['tipe'] ?? 'teks';
                    if ($settingValue !== null && $settingValue !== '') {
                        if ($settingType === 'email' && filter_var($settingValue, FILTER_VALIDATE_EMAIL) === false) {
                            throw new RuntimeException('Alamat email pengaturan tidak valid.');
                        }
                        if ($settingType === 'url' && (filter_var($settingValue, FILTER_VALIDATE_URL) === false
                            || strtolower((string) parse_url($settingValue, PHP_URL_SCHEME)) !== 'https')) {
                            throw new RuntimeException('Tautan pengaturan harus berupa URL HTTPS yang valid.');
                        }
                        if ($settingType === 'telepon' && !preg_match('/\A[+0-9(). -]{5,30}\z/', (string) $settingValue)) {
                            throw new RuntimeException('Nomor telepon pengaturan tidak valid.');
                        }
                    }
                }

                if ($sectionKey === 'admin') {
                    $passwordValue = $_POST['password'] ?? null;
                    if (!is_string($passwordValue) || ($action === 'create' && strlen($passwordValue) < 12)
                        || $passwordValue !== '' && strlen($passwordValue) > 1024) {
                        throw new RuntimeException('Password administrator baru minimal 12 karakter.');
                    }
                    if ($passwordValue !== '') {
                        $values['password'] = password_hash($passwordValue, PASSWORD_DEFAULT);
                        $types .= 's';
                    }
                }

                if (isset($values['slug'])) {
                    $titleKey = $sectionKey === 'program-kerja' ? 'nama_program' : 'judul';
                    if ($values['slug'] === null) {
                        $values['slug'] = manage_slug((string) ($values[$titleKey] ?? ''));
                    } else {
                        $values['slug'] = manage_slug((string) $values['slug']);
                    }
                    if ($values['slug'] === '') {
                        throw new RuntimeException('Slug tidak dapat dibuat dari judul tersebut.');
                    }
                }

                $galleryImagesHandled = false;
                if ($sectionKey === 'galeri') {
                    $kind = (string) ($values['jenis_media'] ?? '');
                    if ($kind === 'video') {
                        $url = $_POST['video_url'] ?? null;
                        if (!is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false
                            || strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
                            throw new RuntimeException('Masukkan tautan video HTTPS yang valid.');
                        }
                        $values['file_media'] = $url;
                        $types .= 's';
                    } else {
                        $files = $_FILES['media_files'] ?? null;
                        if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
                            throw new RuntimeException('Pilih setidaknya satu foto galeri.');
                        }
                        $uploadCount = count(array_filter($files['name'], static function ($name) {
                            return is_string($name) && $name !== '';
                        }));
                        if ($uploadCount < 1 || $uploadCount > 10) {
                            throw new RuntimeException('Pilih 1 sampai 10 foto dalam satu kali unggah.');
                        }
                        $storedFiles = [];
                        for ($fileIndex = 0; $fileIndex < count($files['name']); $fileIndex++) {
                            if (($files['name'][$fileIndex] ?? '') === '') {
                                continue;
                            }
                            $singleFile = [];
                            foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $part) {
                                $singleFile[$part] = $files[$part][$fileIndex] ?? null;
                            }
                            $storedFiles[] = admin_upload_file($singleFile, ['image/jpeg', 'image/png', 'image/webp']);
                            $newUploads[] = end($storedFiles);
                        }
                        $baseValues = $values;
                        $baseTypes = $types;
                        foreach ($storedFiles as $storedFile) {
                            $rowValues = $baseValues;
                            $rowTypes = $baseTypes . 's';
                            $rowValues['file_media'] = $storedFile;
                            $rowValues['admin_id'] = $currentAdminId;
                            $rowTypes .= 'i';
                            $columns = array_keys($rowValues);
                            $sql = 'INSERT INTO `galeri` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';
                            $statement = manage_execute($koneksi, $sql, $rowTypes, array_values($rowValues));
                            $newId = mysqli_stmt_insert_id($statement);
                            mysqli_stmt_close($statement);
                            admin_log_activity($koneksi, 'tambah', 'galeri', (int) $newId, 'Dokumentasi galeri ditambahkan.');
                        }
                        $successMessage = $uploadCount . ' foto galeri berhasil ditambahkan.';
                        $galleryImagesHandled = true;
                    }
                }

                foreach ($section['fields'] as $key => $field) {
                    if ($field['type'] !== 'image' && $key !== 'logo_upload') {
                        continue;
                    }
                    $uploadKey = $key === 'logo_upload' ? 'logo_upload' : $key;
                    if (isset($_FILES[$uploadKey]) && $_FILES[$uploadKey]['error'] !== UPLOAD_ERR_NO_FILE) {
                        if ($sectionKey === 'pengaturan' && $key === 'logo_upload' && ($values['tipe'] ?? '') !== 'gambar') {
                            throw new RuntimeException('Pilih jenis nilai Gambar untuk menyimpan logo.');
                        }
                        $uploadedPath = admin_upload_file($_FILES[$uploadKey], ['image/jpeg', 'image/png', 'image/webp']);
                        $newUploads[] = $uploadedPath;
                        $column = $key === 'logo_upload' ? 'nilai' : $key;
                        $hasColumnValue = array_key_exists($column, $values);
                        $values[$column] = $uploadedPath;
                        if (!$hasColumnValue) {
                            $types .= 's';
                        }
                    } elseif (isset($oldRecord[$key]) && in_array($key, ['gambar', 'foto', 'nilai'], true)) {
                        $values[$key] = $oldRecord[$key];
                        $types .= 's';
                    }
                }

                if (in_array($sectionKey, ['berita', 'agenda', 'galeri', 'program-kerja', 'struktur', 'pengaturan'], true)) {
                    $values['admin_id'] = $currentAdminId;
                    $types .= 'i';
                }
                if (!$galleryImagesHandled) {
                    if ($action === 'create') {
                        $columns = array_keys($values);
                        $sql = 'INSERT INTO `' . $section['table'] . '` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';
                        $statement = manage_execute($koneksi, $sql, $types, array_values($values));
                        $newId = mysqli_stmt_insert_id($statement);
                        mysqli_stmt_close($statement);
                        admin_log_activity($koneksi, 'tambah', $section['table'], (int) $newId, 'Data ' . $section['title'] . ' ditambahkan.');
                    } else {
                        $assignments = [];
                        foreach (array_keys($values) as $column) {
                            $assignments[] = '`' . $column . '` = ?';
                        }
                        $values[] = (int) $recordId;
                        $types .= 'i';
                        $statement = manage_execute(
                            $koneksi,
                            'UPDATE `' . $section['table'] . '` SET ' . implode(', ', $assignments) . ' WHERE `id` = ?',
                            $types,
                            array_values($values)
                        );
                        mysqli_stmt_close($statement);
                        foreach (['gambar', 'foto', 'nilai'] as $fileField) {
                            if (isset($oldRecord[$fileField], $values[$fileField])
                                && is_string($oldRecord[$fileField]) && $oldRecord[$fileField] !== $values[$fileField]) {
                                $obsoleteUploads[] = $oldRecord[$fileField];
                            }
                        }
                        admin_log_activity($koneksi, 'ubah', $section['table'], (int) $recordId, 'Data ' . $section['title'] . ' diperbarui.');
                    }
                }
                if ($successMessage === '') {
                    $successMessage = 'Data berhasil disimpan.';
                }
            } else {
                throw new RuntimeException('Aksi tidak tersedia untuk halaman ini.');
            }
            mysqli_commit($koneksi);
            $transactionStarted = false;
            foreach ($obsoleteUploads as $path) {
                admin_delete_upload($path);
            }
        } catch (mysqli_sql_exception $exception) {
            manage_rollback_uploads($koneksi, $transactionStarted, $newUploads);
            $errorMessage = admin_database_error($exception);
        } catch (RuntimeException $exception) {
            manage_rollback_uploads($koneksi, $transactionStarted, $newUploads);
            $errorMessage = $exception->getMessage();
        }
    }
}

$flashMessage = isset($_SESSION['manage_flash']) && is_string($_SESSION['manage_flash']) ? $_SESSION['manage_flash'] : '';
unset($_SESSION['manage_flash']);
if ($successMessage !== '') {
    manage_redirect($sectionKey, $successMessage);
}
if ($flashMessage !== '') {
    $successMessage = $flashMessage;
}

$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
$editRecord = $editId && empty($section['readonly']) ? manage_load_record($koneksi, $section['table'], (int) $editId) : null;
$rows = [];
if ($sectionKey === 'log-aktivitas') {
    $rows = manage_rows(manage_execute(
        $koneksi,
        'SELECT logs.`id`, admin.`nama` AS `admin_nama`, logs.`aksi`, logs.`entitas`, logs.`deskripsi`, logs.`created_at`
         FROM `activity_logs` AS logs LEFT JOIN `admin` AS admin ON admin.`id` = logs.`admin_id`
         ORDER BY logs.`created_at` DESC LIMIT 100',
        '',
        []
    ));
} elseif ($sectionKey === 'keamanan') {
    $rows = manage_rows(manage_execute(
        $koneksi,
        'SELECT sessions.`id`, sessions.`admin_id`, sessions.`session_hash`, sessions.`ip_address`, sessions.`user_agent`,
                sessions.`created_at`, sessions.`last_activity_at`, sessions.`revoked_at`, admin.`nama`
         FROM `admin_sessions` AS sessions INNER JOIN `admin` AS admin ON admin.`id` = sessions.`admin_id`
         ORDER BY sessions.`last_activity_at` DESC LIMIT 100',
        '',
        []
    ));
    $loginRows = manage_rows(manage_execute(
        $koneksi,
        'SELECT logs.`aksi`, logs.`ip_address`, logs.`created_at`, admin.`nama`
         FROM `activity_logs` AS logs LEFT JOIN `admin` AS admin ON admin.`id` = logs.`admin_id`
         WHERE logs.`aksi` IN ("login", "logout", "login_gagal") ORDER BY logs.`created_at` DESC LIMIT 30',
        '',
        []
    ));
} else {
    $query = $sectionKey === 'admin'
        ? 'SELECT `id`, `nama`, `username`, `role`, `status` FROM `admin` ORDER BY `id` DESC LIMIT 100'
        : 'SELECT * FROM `' . $section['table'] . '` ORDER BY `id` DESC LIMIT 100';
    $rows = manage_rows(manage_execute($koneksi, $query, '', []));
}
$unreadCount = (int) (manage_rows(manage_execute($koneksi, 'SELECT COUNT(*) AS `total` FROM `pesan_masuk` WHERE `status` = "baru"', '', []))[0]['total'] ?? 0);
$adminName = admin_escape($_SESSION['admin_name'] ?? 'Administrator');
$adminRole = admin_escape(ucfirst((string) ($_SESSION['admin_role'] ?? 'admin')));
$pageTitle = $section['title'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= admin_escape($pageTitle) ?> | Admin PAC Kademangan</title>
    <link rel="icon" type="image/jpeg" href="../IMG/logo_pac.jpeg">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigasi administrator">
        <div class="sidebar-brand">
            <a href="../frotend/index.html" class="brand-link"><img class="brand-mark" src="../IMG/logo_pac.jpeg" alt=""><span class="brand-copy"><strong>Pelajar NU</strong><span>Kademangan</span></span></a>
            <button class="sidebar-close" type="button" aria-label="Tutup menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <nav class="sidebar-nav" aria-label="Menu dashboard">
            <p class="nav-label">Menu utama</p><a class="sidebar-link" href="dashboard.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13h6V4H4v9Zm0 7h6v-4H4v4Zm10 0h6v-9h-6v9Zm0-16v4h6V4h-6Z"/></svg>Dashboard</a>
            <p class="nav-label">Konten website</p>
            <a class="sidebar-link<?= $sectionKey === 'berita' ? ' active' : '' ?>" href="manage.php?section=berita"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14a2 2 0 0 1 2 2v14H3V5a2 2 0 0 1 2-2Zm2 4v10h10V7H7Zm2 2h6v2H9V9Zm0 4h6v2H9v-2Z"/></svg>Berita</a>
            <a class="sidebar-link<?= $sectionKey === 'agenda' ? ' active' : '' ?>" href="manage.php?section=agenda"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v3M17 2v3M3 9h18M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2Zm2 9h3v3H7v-3Z"/></svg>Agenda</a>
            <a class="sidebar-link<?= $sectionKey === 'galeri' ? ' active' : '' ?>" href="manage.php?section=galeri"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4V5Zm2 12h12l-3.5-4-2.5 3-2-2L6 17Zm3-7.5A1.5 1.5 0 1 0 9 9.5Z"/></svg>Galeri</a>
            <a class="sidebar-link<?= $sectionKey === 'program-kerja' ? ' active' : '' ?>" href="manage.php?section=program-kerja"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm-7 12a3 3 0 0 0-3 3v5h9v-5a3 3 0 0 0-3-3H5Zm11 0a3 3 0 0 0-3 3v5h9v-5a3 3 0 0 0-3-3h-3Z"/></svg>Program Kerja</a>
            <p class="nav-label">Organisasi</p>
            <a class="sidebar-link<?= $sectionKey === 'struktur' ? ' active' : '' ?>" href="manage.php?section=struktur"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0ZM4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2H4Z"/></svg>Struktur Pengurus</a>
            <a class="sidebar-link<?= $sectionKey === 'pesan' ? ' active' : '' ?>" href="manage.php?section=pesan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18v14H3zM3 6l9 7 9-7"/></svg>Pesan Masuk<?= $unreadCount > 0 ? '<small class="nav-status">' . number_format($unreadCount, 0, ',', '.') . '</small>' : '' ?></a>
            <p class="nav-label">Pengelolaan</p>
            <?php if (($_SESSION['admin_role'] ?? '') === 'admin'): ?>
                <a class="sidebar-link<?= $sectionKey === 'admin' ? ' active' : '' ?>" href="manage.php?section=admin"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0Zm-12 10v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2H4Zm16-14v6m3-3h-6"/></svg>Manajemen Admin</a>
                <a class="sidebar-link<?= $sectionKey === 'log-aktivitas' ? ' active' : '' ?>" href="manage.php?section=log-aktivitas"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>Log Aktivitas</a>
                <p class="nav-label">Pengaturan</p>
                <a class="sidebar-link<?= $sectionKey === 'pengaturan' ? ' active' : '' ?>" href="manage.php?section=pengaturan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v2m0 14v2M3 12h2m14 0h2M5.6 5.6 7 7m10 10 1.4 1.4m0-12.8L17 7M7 17l-1.4 1.4M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/></svg>Pengaturan Website</a>
                <a class="sidebar-link<?= $sectionKey === 'keamanan' ? ' active' : '' ?>" href="manage.php?section=keamanan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.4 8.2 8 10 4.6-1.8 8-5 8-10V6l-8-3Zm-3 9 2 2 4-4"/></svg>Keamanan</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-account">
            <p class="nav-label">Akun</p>
            <form action="logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>">
                <button class="sidebar-link sidebar-logout" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H4v16h6M14 8l4 4-4 4M8 12h10"/></svg>Logout</button>
            </form>
        </div>
        <div class="sidebar-footer"><img class="sidebar-footer-mark" src="../IMG/logo_pac.jpeg" alt=""><p>PAC IPNU-IPPNU<br><strong>Kademangan</strong></p></div>
    </aside>
    <button class="sidebar-overlay" type="button" aria-label="Tutup menu" tabindex="-1"></button>
    <div class="admin-workspace">
        <header class="admin-topbar">
            <div class="topbar-left"><button class="menu-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><div><p class="topbar-eyebrow">Panel Administrator</p><h1><?= admin_escape($pageTitle) ?></h1></div></div>
            <div class="topbar-actions">
                <a class="notification-link" href="manage.php?section=pesan" aria-label="<?= $unreadCount ?> pesan belum dibaca"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18v14H3zM3 6l9 7 9-7"/></svg><?= $unreadCount > 0 ? '<span>' . number_format($unreadCount, 0, ',', '.') . '</span>' : '' ?></a>
                <div class="admin-profile" data-profile>
                    <button class="profile-toggle" type="button" aria-expanded="false" aria-controls="profile-menu">
                        <span class="profile-avatar" aria-hidden="true"><?= admin_escape(mb_substr($adminName, 0, 1, 'UTF-8')) ?></span>
                        <span class="profile-copy"><strong><?= $adminName ?></strong><small><?= $adminRole ?></small></span>
                        <svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
                    </button>
                    <div class="profile-menu" id="profile-menu" hidden>
                        <div class="profile-menu-header"><strong><?= $adminName ?></strong><span><?= $adminRole ?></span></div>
                        <?php if (($_SESSION['admin_role'] ?? '') === 'admin'): ?><a href="manage.php?section=keamanan">Keamanan akun</a><?php endif; ?>
                        <form class="logout-form" action="logout.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>">
                            <button class="logout-link" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H4v16h6M14 8l4 4-4 4M8 12h10"/></svg>Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        <main class="admin-main">
            <?php if ($errorMessage !== ''): ?><div class="dashboard-alert" role="alert"><?= admin_escape($errorMessage) ?></div><?php endif; ?>
            <?php if ($successMessage !== ''): ?><div class="manage-success" role="status"><?= admin_escape($successMessage) ?></div><?php endif; ?>
            <?php if ($sectionKey === 'keamanan'): ?>
                <section class="manage-panel">
                    <div class="section-header"><div><p class="section-eyebrow">Keamanan akun</p><h2>Ubah password</h2></div></div>
                    <form method="post" class="manage-form">
                        <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="change_password">
                        <div class="manage-grid">
                            <div class="manage-field"><label for="current-password">Password saat ini</label><input id="current-password" name="current_password" type="password" autocomplete="current-password" required></div>
                            <div class="manage-field"><label for="new-password">Password baru</label><input id="new-password" name="new_password" type="password" minlength="12" autocomplete="new-password" required></div>
                            <div class="manage-field"><label for="confirm-password">Konfirmasi password baru</label><input id="confirm-password" name="confirm_password" type="password" minlength="12" autocomplete="new-password" required></div>
                        </div><button class="button button-primary" type="submit">Simpan password</button>
                    </form>
                </section>
                <section class="manage-panel">
                    <div class="section-header"><div><p class="section-eyebrow">Sesi dan perangkat</p><h2>Pengelolaan sesi</h2></div></div>
                    <div class="table-scroll"><table class="dashboard-table"><thead><tr><th>Admin</th><th>Alamat IP</th><th>Perangkat</th><th>Aktivitas terakhir</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                    <?php foreach ($rows as $row): $isExpired = strtotime((string) $row['last_activity_at']) < time() - 1800; ?><tr><td><?= admin_escape($row['nama']) ?></td><td><?= admin_escape($row['ip_address'] ?? '—') ?></td><td><?= admin_escape($row['user_agent'] ?? '—') ?></td><td><?= admin_escape($row['last_activity_at']) ?></td><td><?= $row['revoked_at'] ? 'Dicabut' : ($isExpired ? 'Kedaluwarsa' : 'Aktif') ?></td><td><?php if (!$row['revoked_at'] && !$isExpired && !hash_equals(hash('sha256', session_id()), (string) $row['session_hash'])): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="revoke_session"><input type="hidden" name="session_id" value="<?= (int) $row['id'] ?>"><button class="button button-danger" type="submit">Cabut sesi</button></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
                    </tbody></table></div>
                </section>
                <section class="manage-panel">
                    <div class="section-header"><div><p class="section-eyebrow">Audit akses</p><h2>Riwayat login</h2><p class="section-lead">Lima kegagalan login dalam jendela 15 menit memicu jeda akses selama 15 menit.</p></div></div>
                    <div class="table-scroll"><table class="dashboard-table"><thead><tr><th>Administrator</th><th>Aktivitas</th><th>Alamat IP</th><th>Waktu</th></tr></thead><tbody><?php foreach ($loginRows as $row): ?><tr><td><?= admin_escape($row['nama'] ?? 'Akun dihapus') ?></td><td><?= admin_escape($row['aksi']) ?></td><td><?= admin_escape($row['ip_address'] ?? '—') ?></td><td><?= admin_escape($row['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div>
                </section>
            <?php elseif ($sectionKey === 'pesan'): ?>
                <section class="manage-panel"><div class="section-header"><div><p class="section-eyebrow">Kontak pengunjung</p><h2>Daftar pesan</h2></div></div>
                    <div class="table-scroll"><table class="dashboard-table"><thead><tr><?php foreach ($section['columns'] as $label): ?><th><?= admin_escape($label) ?></th><?php endforeach; ?><th>Isi pesan</th><th>Aksi</th></tr></thead><tbody>
                    <?php foreach ($rows as $row): ?><tr><?php foreach ($section['columns'] as $column => $label): ?><td><?= admin_escape($row[$column] ?? '—') ?></td><?php endforeach; ?><td><?= nl2br(admin_escape($row['pesan'])) ?></td><td><div class="inline-actions"><form method="post"><input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="mark_message"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><select name="status" aria-label="Status pesan"><?php foreach (['baru', 'dibaca', 'ditindaklanjuti', 'diarsipkan'] as $status): ?><option value="<?= $status ?>"<?= $row['status'] === $status ? ' selected' : '' ?>><?= admin_escape(ucfirst($status)) ?></option><?php endforeach; ?></select><button class="button button-quiet" type="submit">Simpan</button></form><form method="post" onsubmit="return confirm('Hapus pesan ini?')"><input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="button button-danger" type="submit">Hapus</button></form></div></td></tr><?php endforeach; ?>
                    <?php if ($rows === []): ?><tr><td colspan="<?= count($section['columns']) + 2 ?>">Belum ada pesan masuk.</td></tr><?php endif; ?></tbody></table></div>
                </section>
            <?php else: ?>
                <?php if (empty($section['readonly'])): ?>
                <section class="manage-panel">
                    <div class="section-header"><div><p class="section-eyebrow"><?= $editRecord ? 'Perbarui data' : 'Kelola data' ?></p><h2><?= $editRecord ? 'Edit ' . admin_escape($pageTitle) : 'Tambah ' . admin_escape($pageTitle) ?></h2></div><?php if ($editRecord): ?><a class="button button-quiet" href="manage.php?section=<?= admin_escape($sectionKey) ?>">Batal edit</a><?php endif; ?></div>
                    <form method="post" enctype="multipart/form-data" class="manage-form">
                        <input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="<?= $editRecord ? 'update' : 'create' ?>">
                        <?php if ($editRecord): ?><input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>"><?php endif; ?>
                        <?php if ($sectionKey === 'galeri'): ?><div class="manage-field"><label for="video-url">Tautan video (pilih Video / tautan)</label><input id="video-url" type="url" name="video_url" placeholder="https://"><small>Untuk foto, gunakan unggah banyak foto di bawah.</small></div><div class="manage-field"><label for="media-files">Foto galeri</label><input id="media-files" type="file" name="media_files[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple></div><?php endif; ?>
                        <div class="manage-grid">
                            <?php foreach ($section['fields'] as $key => $field): if ($sectionKey === 'galeri' && $key === 'jenis_media') { $field['options'] = ['gambar' => 'Foto', 'video' => 'Video / tautan']; } manage_render_field($key, $field, $editRecord[$key] ?? ($field['type'] === 'checkbox' ? 1 : ''), (bool) $editRecord); endforeach; ?>
                        </div><button class="button button-primary" type="submit"><?= $editRecord ? 'Simpan perubahan' : 'Tambah data' ?></button>
                    </form>
                </section>
                <?php endif; ?>
                <section class="manage-panel">
                    <div class="section-header"><div><p class="section-eyebrow">Data tersimpan</p><h2><?= admin_escape($pageTitle) ?></h2></div></div>
                    <div class="table-scroll"><table class="dashboard-table"><thead><tr><?php foreach ($section['columns'] as $label): ?><th><?= admin_escape($label) ?></th><?php endforeach; ?><th>Aksi</th></tr></thead><tbody>
                    <?php foreach ($rows as $row): ?><tr><?php foreach ($section['columns'] as $column => $label): ?><td><?= admin_escape($row[$column] ?? '—') ?></td><?php endforeach; ?><td class="inline-actions"><?php if (empty($section['readonly'])): ?><?php if ($sectionKey !== 'galeri'): ?><a class="button button-quiet" href="manage.php?section=<?= admin_escape($sectionKey) ?>&amp;edit=<?= (int) $row['id'] ?>">Edit</a><?php endif; ?><form method="post" onsubmit="return confirm('Hapus data ini?')"><input type="hidden" name="csrf_token" value="<?= admin_escape($csrfToken) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="button button-danger" type="submit">Hapus</button></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
                    <?php if ($rows === []): ?><tr><td colspan="<?= count($section['columns']) + 1 ?>">Belum ada data tersimpan.</td></tr><?php endif; ?></tbody></table></div>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
<script>
const toggle = document.querySelector('.menu-toggle');
const close = document.querySelector('.sidebar-close');
const overlay = document.querySelector('.sidebar-overlay');
const profile = document.querySelector('[data-profile]');
const profileToggle = document.querySelector('.profile-toggle');
const profileMenu = document.querySelector('.profile-menu');
function setSidebar(open) {
    document.body.classList.toggle('sidebar-open', open);
    toggle.setAttribute('aria-expanded', String(open));
}
toggle.addEventListener('click', () => setSidebar(!document.body.classList.contains('sidebar-open')));
close.addEventListener('click', () => setSidebar(false));
overlay.addEventListener('click', () => setSidebar(false));
profileToggle.addEventListener('click', () => {
    const open = profileToggle.getAttribute('aria-expanded') === 'true';
    profileToggle.setAttribute('aria-expanded', String(!open));
    profileMenu.hidden = open;
});
document.addEventListener('click', (event) => {
    if (!profile.contains(event.target)) {
        profileToggle.setAttribute('aria-expanded', 'false');
        profileMenu.hidden = true;
    }
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setSidebar(false);
        profileToggle.setAttribute('aria-expanded', 'false');
        profileMenu.hidden = true;
    }
});
</script>
</body>
</html>
