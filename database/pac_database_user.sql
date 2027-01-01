-- Jalankan dengan akun pengelola database; jangan gunakan akun ini sebagai root aplikasi.
-- Ganti placeholder di bawah dengan password kuat sebelum menjalankan.
CREATE USER IF NOT EXISTS 'pac_users'@'localhost'
    IDENTIFIED BY 'REPLACE_WITH_A_LONG_RANDOM_PASSWORD';
ALTER USER 'pac_users'@'localhost'
    IDENTIFIED BY 'REPLACE_WITH_A_LONG_RANDOM_PASSWORD';

-- Aplikasi hanya perlu membaca dan mengelola baris; migrasi skema dijalankan terpisah.
GRANT SELECT, INSERT, UPDATE, DELETE
    ON `website_pac`.*
    TO 'pac_users'@'localhost';

FLUSH PRIVILEGES;
