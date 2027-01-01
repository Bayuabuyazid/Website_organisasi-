# Menyiapkan panel admin PAC

1. Impor `website_pac.sql` ke MySQL jika skema dasar belum tersedia.
2. Cadangkan database, lalu jalankan `admin_dashboard_additions.sql` satu kali. Migrasi ini menambah kategori galeri, identitas IPNU/IPPNU, sesi admin, dan statistik kunjungan tanpa menghapus tabel atau baris.
3. Jalankan `pac_database_user.sql` dengan akun pengelola database setelah mengganti placeholder password. Pastikan akun `pac_users@localhost` khusus untuk PAC dan tidak memiliki hak global tambahan.
4. Atur environment variable untuk proses PHP/Apache Laragon: `PAC_DB_HOST=localhost`, `PAC_DB_NAME=website_pac`, `PAC_DB_USER=pac_users`, dan `PAC_DB_PASSWORD=<password akun PAC>`. Aplikasi tidak membaca file `.env`.
5. Untuk database tanpa administrator, atur environment variable Windows `PAC_ADMIN_NAME`, `PAC_ADMIN_USER`, dan `PAC_ADMIN_PASSWORD` (minimal 12 karakter) untuk proses terminal yang akan menjalankan inisialisasi. Dari direktori proyek, jalankan `php database\bootstrap_admin.php` melalui PowerShell. Script hanya berjalan melalui CLI, menggunakan `password_hash()`, mengunci proses inisialisasi agar tidak berjalan bersamaan, dan menolak membuat akun jika tabel `admin` sudah berisi akun. Script tidak dijalankan saat halaman website dibuka.
6. Setelah inisialisasi berhasil, buka halaman `/admin/login.php` dan masuk menggunakan `PAC_ADMIN_USER` serta nilai `PAC_ADMIN_PASSWORD` yang telah diatur. Jangan membagikan atau mencatat password; hapus variabel password dari sesi terminal setelah selesai.
7. Jalankan website melalui server PHP/Apache; file HTML yang dibuka langsung dari `file://` tidak dapat mengakses API PHP.

Panel memerlukan PHP 8+, ekstensi `mysqli` dan `fileinfo`, serta MySQL/MariaDB dengan InnoDB. Direktori `admin/uploads` harus dapat ditulis oleh PHP. Sesi admin tidak aktif kembali setelah 30 menit tanpa aktivitas. Untuk deployment, aktifkan HTTPS agar cookie sesi memakai atribut `Secure`.

Hak runtime akun PAC dibatasi ke `SELECT`, `INSERT`, `UPDATE`, dan `DELETE`. Impor skema dan migrasi dilakukan terpisah oleh pengelola database.
