-- Jalankan satu kali setelah database/website_pac.sql.
-- Berisi hanya perubahan yang belum tercakup dalam skema awal.
USE `website_pac`;

ALTER TABLE `galeri`
    ADD COLUMN `kategori` VARCHAR(100) NULL AFTER `judul`;

ALTER TABLE `struktur_pengurus`
    ADD COLUMN `organisasi` ENUM('IPNU', 'IPPNU') NULL AFTER `nama`;

CREATE TABLE IF NOT EXISTS `admin_sessions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` BIGINT UNSIGNED NOT NULL,
    `session_hash` CHAR(64) NOT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_activity_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `revoked_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admin_sessions_hash` (`session_hash`),
    KEY `idx_admin_sessions_admin_activity` (`admin_id`, `last_activity_at`),
    CONSTRAINT `fk_admin_sessions_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Sesi administrator aktif dan sesi yang telah dicabut.';

CREATE TABLE IF NOT EXISTS `website_page_views` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `halaman` VARCHAR(120) NOT NULL,
    `viewed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_page_views_viewed_at` (`viewed_at`),
    KEY `idx_page_views_page_viewed` (`halaman`, `viewed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Hitungan kunjungan halaman publik untuk statistik ringkas dashboard.';
