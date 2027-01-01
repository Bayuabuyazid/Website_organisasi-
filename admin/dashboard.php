<?php
require_once __DIR__ . '/backend/auth.php';
require_admin_login();

$dashboardError = '';
$stats = [];
$recentMessages = [];
$recentActivities = [];
$databaseReady = false;
$messagesAvailable = true;

function dashboard_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dashboard_count(mysqli $connection, string $query): int
{
    $statement = mysqli_prepare($connection, $query);
    mysqli_stmt_execute($statement);
    mysqli_stmt_bind_result($statement, $count);
    $found = mysqli_stmt_fetch($statement);
    mysqli_stmt_close($statement);

    if ($found !== true) {
        throw new RuntimeException('Dashboard count query returned no result.');
    }

    return (int) $count;
}

function dashboard_schema_exists(mysqli $connection, string $table, ?string $column = null): bool
{
    $metadataTable = $column === null ? 'TABLES' : 'COLUMNS';
    $query = 'SELECT COUNT(*) FROM information_schema.' . $metadataTable
        . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?';
    if ($column !== null) {
        $query .= ' AND COLUMN_NAME = ?';
    }

    $statement = mysqli_prepare($connection, $query);
    if ($column === null) {
        mysqli_stmt_bind_param($statement, 's', $table);
    } else {
        mysqli_stmt_bind_param($statement, 'ss', $table, $column);
    }
    mysqli_stmt_execute($statement);
    mysqli_stmt_bind_result($statement, $count);
    $found = mysqli_stmt_fetch($statement);
    mysqli_stmt_close($statement);

    if ($found !== true) {
        throw new RuntimeException('Dashboard schema check returned no result.');
    }

    return (int) $count > 0;
}

function dashboard_format_date(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }

    $timestamp = strtotime($value);
    return $timestamp === false ? '—' : date('d M Y, H:i', $timestamp);
}

function dashboard_excerpt(string $value): string
{
    return function_exists('mb_strimwidth')
        ? mb_strimwidth($value, 0, 72, '…', 'UTF-8')
        : (strlen($value) > 72 ? substr($value, 0, 69) . '...' : $value);
}

$stats = [
    ['label' => 'Total berita', 'icon' => 'news-icon', 'value' => 0, 'detail' => 'Semua status artikel'],
    ['label' => 'Total agenda', 'icon' => 'agenda-icon', 'value' => 0, 'detail' => 'Semua jadwal kegiatan'],
    ['label' => 'Dokumentasi galeri', 'icon' => 'gallery-icon', 'value' => 0, 'detail' => 'Foto dan video tersimpan'],
    ['label' => 'Program kerja', 'icon' => 'program-icon', 'value' => 0, 'detail' => 'Program yang tercatat'],
    ['label' => 'Pengurus aktif', 'icon' => 'organizer-icon', 'value' => 0, 'detail' => 'Pengurus yang ditampilkan'],
    ['label' => 'Pesan belum dibaca', 'icon' => 'message-icon', 'value' => 0, 'detail' => 'Pesan baru dari pengunjung'],
    ['label' => 'Kunjungan 30 hari', 'icon' => 'activity-icon', 'value' => 0, 'detail' => 'Permintaan konten halaman publik'],
];

try {
    require_once __DIR__ . '/backend/koneksi.php';

    if (dashboard_schema_exists($koneksi, 'struktur_pengurus', 'aktif')) {
        $activeOrganizerQuery = 'SELECT COUNT(*) FROM `struktur_pengurus` WHERE `aktif` = 1';
    } elseif (dashboard_schema_exists($koneksi, 'struktur_pengurus', 'status')) {
        $activeOrganizerQuery = "SELECT COUNT(*) FROM `struktur_pengurus` WHERE `status` = 'aktif'";
    } else {
        throw new RuntimeException('The struktur_pengurus table has no supported active-status column.');
    }

    $messagesAvailable = dashboard_schema_exists($koneksi, 'pesan_masuk');
    if (!$messagesAvailable) {
        error_log('Administrator dashboard schema error: required table pesan_masuk is missing.');
        $dashboardError = 'Data pesan tidak tersedia karena tabel pesan_masuk belum ada. Statistik lainnya tetap ditampilkan.';
        $stats[5]['value'] = null;
    }

    $countQueries = [
        'berita' => 'SELECT COUNT(*) FROM `berita`',
        'agenda' => 'SELECT COUNT(*) FROM `agenda`',
        'galeri' => 'SELECT COUNT(*) FROM `galeri`',
        'program_kerja' => 'SELECT COUNT(*) FROM `program_kerja`',
        'struktur_pengurus' => $activeOrganizerQuery,
        'kunjungan' => "SELECT COUNT(*) FROM `website_page_views` WHERE `viewed_at` >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
    ];
    if ($messagesAvailable) {
        $countQueries['pesan_masuk'] = "SELECT COUNT(*) FROM `pesan_masuk` WHERE `status` = 'baru'";
    }
    $statIndexes = [
        'berita' => 0,
        'agenda' => 1,
        'galeri' => 2,
        'program_kerja' => 3,
        'struktur_pengurus' => 4,
        'pesan_masuk' => 5,
        'kunjungan' => 6,
    ];

    foreach ($countQueries as $table => $query) {
        $stats[$statIndexes[$table]]['value'] = dashboard_count($koneksi, $query);
    }

    if ($messagesAvailable) {
        $messageStatement = mysqli_prepare(
            $koneksi,
            'SELECT `nama_pengirim`, `email`, `subjek`, `pesan`, `status`, `created_at`
             FROM `pesan_masuk`
             ORDER BY `created_at` DESC
             LIMIT 5'
        );
        mysqli_stmt_execute($messageStatement);
        mysqli_stmt_bind_result($messageStatement, $messageName, $messageEmail, $messageSubject, $messageBody, $messageStatus, $messageCreatedAt);
        while (mysqli_stmt_fetch($messageStatement)) {
            $recentMessages[] = [
                'nama' => (string) $messageName,
                'email' => (string) $messageEmail,
                'subjek' => (string) ($messageSubject ?? ''),
                'pesan' => (string) $messageBody,
                'status' => (string) $messageStatus,
                'created_at' => (string) $messageCreatedAt,
            ];
        }
        mysqli_stmt_close($messageStatement);
    }

    $activityStatement = mysqli_prepare(
        $koneksi,
        'SELECT logs.`aksi`, logs.`entitas`, logs.`deskripsi`, logs.`created_at`, admin.`nama`
         FROM `activity_logs` AS logs
         LEFT JOIN `admin` AS admin ON admin.`id` = logs.`admin_id`
         ORDER BY logs.`created_at` DESC
         LIMIT 8'
    );
    mysqli_stmt_execute($activityStatement);
    mysqli_stmt_bind_result($activityStatement, $activityAction, $activityEntity, $activityDescription, $activityCreatedAt, $activityAdminName);
    while (mysqli_stmt_fetch($activityStatement)) {
        $recentActivities[] = [
            'aksi' => (string) $activityAction,
            'entitas' => (string) ($activityEntity ?? ''),
            'deskripsi' => (string) ($activityDescription ?? ''),
            'created_at' => (string) $activityCreatedAt,
            'admin' => (string) ($activityAdminName ?? 'Akun admin dihapus'),
        ];
    }
    mysqli_stmt_close($activityStatement);
    $databaseReady = true;
} catch (mysqli_sql_exception $exception) {
    error_log('Administrator dashboard database error: ' . $exception->getMessage());
    $dashboardError = 'Data dashboard tidak dapat dimuat. Periksa koneksi, hak akses akun database, dan pastikan skema sudah diimpor.';
    $stats = [];
    $recentMessages = [];
    $recentActivities = [];
} catch (RuntimeException $exception) {
    error_log('Administrator dashboard query error: ' . $exception->getMessage());
    $dashboardError = 'Data dashboard tidak dapat dimuat. Silakan coba lagi atau hubungi administrator.';
    $stats = [];
    $recentMessages = [];
    $recentActivities = [];
}

$adminNameRaw = isset($_SESSION['admin_name']) && is_string($_SESSION['admin_name'])
    ? $_SESSION['admin_name']
    : 'Administrator';
$adminName = dashboard_escape($adminNameRaw);
$adminRoleRaw = isset($_SESSION['admin_role']) && is_string($_SESSION['admin_role'])
    ? ucfirst($_SESSION['admin_role'])
    : 'Administrator';
$adminRole = dashboard_escape($adminRoleRaw);
$adminInitialRaw = function_exists('mb_substr')
    ? mb_substr($adminNameRaw, 0, 1, 'UTF-8')
    : substr($adminNameRaw, 0, 1);
$adminInitial = dashboard_escape($adminInitialRaw);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Dashboard administrator PAC IPNU-IPPNU Kademangan">
    <title>Dashboard Admin | Pelajar NU Kademangan</title>
    <link rel="icon" type="image/jpeg" href="../IMG/logo_pac.jpeg">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>
    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigasi administrator">
            <div class="sidebar-brand">
                <a href="../frotend/index.html" class="brand-link" aria-label="Buka website PAC IPNU-IPPNU Kademangan">
                    <img class="brand-mark" src="../IMG/logo_pac.jpeg" alt="">
                    <span class="brand-copy">
                        <strong>Pelajar NU</strong>
                        <span>Kademangan</span>
                    </span>
                </a>
                <button class="sidebar-close" type="button" aria-label="Tutup menu" aria-controls="admin-sidebar">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <nav class="sidebar-nav" aria-label="Menu dashboard">
                <p class="nav-label">Menu utama</p>
                <a class="sidebar-link active" href="dashboard.php" aria-current="page">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13h6V4H4v9Zm0 7h6v-4H4v4Zm10 0h6v-9h-6v9Zm0-16v4h6V4h-6Z"/></svg>
                    <span>Dashboard</span>
                </a>
                <p class="nav-label">Konten website</p>
                <a class="sidebar-link" href="manage.php?section=berita">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14a2 2 0 0 1 2 2v14H3V5a2 2 0 0 1 2-2Zm2 4v10h10V7H7Zm2 2h6v2H9V9Zm0 4h6v2H9v-2Z"/></svg>
                    <span>Berita</span>
                </a>
                <a class="sidebar-link" href="manage.php?section=agenda">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v3M17 2v3M3 9h18M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2Zm2 9h3v3H7v-3Z"/></svg>
                    <span>Agenda</span>
                </a>
                <a class="sidebar-link" href="manage.php?section=galeri">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4V5Zm2 12h12l-3.5-4-2.5 3-2-2L6 17Zm3-7.5A1.5 1.5 0 1 0 9 9.5Z"/></svg>
                    <span>Galeri</span>
                </a>
                <a class="sidebar-link" href="manage.php?section=program-kerja">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11H5a3 3 0 0 0-3 3v6h7v-9Zm10 0h-4a3 3 0 0 1 3 3v6h7v-6a3 3 0 0 0-3-3h-3ZM12 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM7 4a3 3 0 1 0 0 6M17 4a3 3 0 1 1 0 6"/></svg>
                    <span>Program Kerja</span>
                </a>
                <p class="nav-label">Organisasi</p>
                <a class="sidebar-link" href="manage.php?section=struktur">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0ZM4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2H4Z"/></svg>
                    <span>Struktur Pengurus</span>
                </a>
                <a class="sidebar-link" href="manage.php?section=pesan">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18v14H3zM3 6l9 7 9-7"/></svg>
                    <span>Pesan Masuk</span>
                </a>
                <?php if (($_SESSION['admin_role'] ?? '') === 'admin'): ?>
                <p class="nav-label">Pengelolaan</p>
                <a class="sidebar-link" href="manage.php?section=admin">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-3v6m3-3h-6"/></svg>
                    <span>Manajemen Admin</span>
                </a>
                <a class="sidebar-link" href="manage.php?section=log-aktivitas">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    <span>Log Aktivitas</span>
                </a>
                <p class="nav-label">Pengaturan</p>
                <a class="sidebar-link" href="manage.php?section=pengaturan">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v2m0 14v2M3 12h2m14 0h2M5.6 5.6 7 7m10 10 1.4 1.4m0-12.8L17 7M7 17l-1.4 1.4M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/></svg>
                    <span>Pengaturan Website</span>
                </a>
                <a class="sidebar-link" href="manage.php?section=keamanan">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.4 8.2 8 10 4.6-1.8 8-5 8-10V6l-8-3Zm-3 9 2 2 4-4"/></svg>
                    <span>Keamanan</span>
                </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-account">
                <p class="nav-label">Akun</p>
                <form action="logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="sidebar-link sidebar-logout" type="submit">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H4v16h6M14 8l4 4-4 4M8 12h10"/></svg>
                        Logout
                    </button>
                </form>
            </div>
            <div class="sidebar-footer">
                <img class="sidebar-footer-mark" src="../IMG/logo_pac.jpeg" alt="">
                <p>PAC IPNU-IPPNU<br><strong>Kademangan</strong></p>
            </div>
        </aside>

        <button class="sidebar-overlay" type="button" aria-label="Tutup menu" tabindex="-1"></button>

        <div class="admin-workspace">
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button class="menu-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="admin-sidebar">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <p class="topbar-eyebrow">Panel Administrator</p>
                        <h1>Dashboard</h1>
                    </div>
                </div>

                <a class="notification-link" href="manage.php?section=pesan" aria-label="Lihat pesan masuk">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18v14H3zM3 6l9 7 9-7"/></svg>
                    <?php if ($messagesAvailable && !empty($stats[5]['value'])): ?><span><?= number_format($stats[5]['value'], 0, ',', '.') ?></span><?php endif; ?>
                </a>
                <div class="admin-profile" data-profile>
                    <button class="profile-toggle" type="button" aria-expanded="false" aria-controls="profile-menu">
                        <span class="profile-avatar" aria-hidden="true"><?= $adminInitial ?></span>
                        <span class="profile-copy">
                            <strong><?= $adminName ?></strong>
                            <small><?= $adminRole ?></small>
                        </span>
                        <svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
                    </button>
                    <div class="profile-menu" id="profile-menu" hidden>
                        <div class="profile-menu-header">
                            <strong><?= $adminName ?></strong>
                            <span><?= $adminRole ?></span>
                        </div>
                        <?php if (($_SESSION['admin_role'] ?? '') === 'admin'): ?><a class="logout-link" href="manage.php?section=keamanan">Keamanan akun</a><?php endif; ?>
                        <form class="logout-form" action="logout.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <button class="logout-link" type="submit">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H4v16h6M14 8l4 4-4 4M8 12h10"/></svg>
                            Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="admin-main">
                <section class="welcome-panel" aria-labelledby="welcome-title">
                    <div>
                        <p class="welcome-eyebrow">Selamat datang kembali</p>
                        <h2 id="welcome-title">Kelola informasi organisasi</h2>
                        <p>Pantau berita, agenda, galeri, dan kepengurusan PAC IPNU-IPPNU Kademangan.</p>
                    </div>
                    <a class="public-site-link" href="../frotend/index.html">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3h7v7M10 14 21 3M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/></svg>
                        Lihat Website
                    </a>
                </section>

                <?php if ($dashboardError !== ''): ?>
                    <div class="dashboard-alert" role="alert"><?= dashboard_escape($dashboardError) ?></div>
                <?php endif; ?>

                <?php if ($databaseReady): ?>
                    <section class="stats-grid" aria-label="Ringkasan data">
                        <?php foreach ($stats as $stat): ?>
                            <article class="stat-card">
                                <div class="stat-icon <?= dashboard_escape($stat['icon']) ?>" aria-hidden="true">
                                    <span><?= dashboard_escape(substr($stat['label'], 0, 1)) ?></span>
                                </div>
                                <div class="stat-content">
                                    <span><?= dashboard_escape($stat['label']) ?></span>
                                    <strong><?= is_int($stat['value']) ? number_format($stat['value'], 0, ',', '.') : '—' ?></strong>
                                    <small><?= dashboard_escape($stat['detail']) ?></small>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </section>

                    <div class="dashboard-columns">
                        <section class="activity-card" aria-labelledby="messages-title">
                            <div class="section-header">
                                <div>
                                    <p class="section-eyebrow">Kontak pengunjung</p>
                                    <h2 id="messages-title">Pesan Masuk Terbaru</h2>
                                </div>
                                <a class="refresh-button" href="dashboard.php">Perbarui</a>
                            </div>
                            <?php if (!$messagesAvailable): ?>
                                <div class="activity-empty activity-empty-compact">
                                    <div class="empty-icon" aria-hidden="true">✉</div>
                                    <h3>Data pesan belum tersedia</h3>
                                    <p>Tabel pesan_masuk belum ada pada database ini.</p>
                                </div>
                            <?php elseif ($recentMessages === []): ?>
                                <div class="activity-empty activity-empty-compact">
                                    <div class="empty-icon" aria-hidden="true">✉</div>
                                    <h3>Belum ada pesan masuk</h3>
                                    <p>Pesan dari formulir kontak akan muncul di sini.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-scroll">
                                    <table class="dashboard-table">
                                        <thead>
                                            <tr>
                                                <th scope="col">Pengirim</th>
                                                <th scope="col">Pesan</th>
                                                <th scope="col">Tanggal</th>
                                                <th scope="col">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentMessages as $message): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?= dashboard_escape($message['nama']) ?></strong>
                                                        <small><?= dashboard_escape($message['email']) ?></small>
                                                    </td>
                                                    <td>
                                                        <strong><?= dashboard_escape($message['subjek'] !== '' ? $message['subjek'] : 'Tanpa subjek') ?></strong>
                                                        <small><?= dashboard_escape(dashboard_excerpt($message['pesan'])) ?></small>
                                                    </td>
                                                    <td><?= dashboard_escape(dashboard_format_date($message['created_at'])) ?></td>
                                                    <td><span class="status-badge status-<?= dashboard_escape($message['status']) ?>"><?= dashboard_escape(ucfirst($message['status'])) ?></span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </section>

                        <section class="activity-card" aria-labelledby="activity-title">
                            <div class="section-header">
                                <div>
                                    <p class="section-eyebrow">Riwayat penggunaan</p>
                                    <h2 id="activity-title">Aktivitas Admin</h2>
                                </div>
                                <a class="refresh-button" href="dashboard.php">Perbarui</a>
                            </div>
                            <?php if ($recentActivities === []): ?>
                                <div class="activity-empty activity-empty-compact">
                                    <div class="empty-icon" aria-hidden="true">◷</div>
                                    <h3>Belum ada aktivitas</h3>
                                    <p>Riwayat aktivitas akan muncul setelah tercatat di database.</p>
                                </div>
                            <?php else: ?>
                                <div class="activity-list">
                                    <?php foreach ($recentActivities as $activity): ?>
                                        <article class="activity-item">
                                            <span class="activity-marker" aria-hidden="true"></span>
                                            <div>
                                                <strong><?= dashboard_escape($activity['aksi']) ?><?= $activity['entitas'] !== '' ? ' · ' . dashboard_escape($activity['entitas']) : '' ?></strong>
                                                <?php if ($activity['deskripsi'] !== ''): ?>
                                                    <p><?= dashboard_escape($activity['deskripsi']) ?></p>
                                                <?php endif; ?>
                                                <small><?= dashboard_escape($activity['admin']) ?> · <?= dashboard_escape(dashboard_format_date($activity['created_at'])) ?></small>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script>
        const sidebar = document.querySelector('.admin-sidebar');
        const menuToggle = document.querySelector('.menu-toggle');
        const sidebarClose = document.querySelector('.sidebar-close');
        const sidebarOverlay = document.querySelector('.sidebar-overlay');
        const profile = document.querySelector('[data-profile]');
        const profileToggle = document.querySelector('.profile-toggle');
        const profileMenu = document.querySelector('.profile-menu');

        function setSidebar(open) {
            document.body.classList.toggle('sidebar-open', open);
            menuToggle.setAttribute('aria-expanded', String(open));
        }

        menuToggle.addEventListener('click', () => setSidebar(!document.body.classList.contains('sidebar-open')));
        sidebarClose.addEventListener('click', () => setSidebar(false));
        sidebarOverlay.addEventListener('click', () => setSidebar(false));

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

        window.addEventListener('resize', () => {
            if (window.innerWidth > 900) setSidebar(false);
        });
    </script>
</body>
</html>