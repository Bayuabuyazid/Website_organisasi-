-- Skema database website PAC IPNU-IPPNU Kademangan.
-- Tidak menyertakan akun admin maupun kredensial database.
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `website_pac`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `website_pac`;

-- Menyimpan akun administrator dan hash password untuk autentikasi panel admin.
CREATE TABLE IF NOT EXISTS `admin` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `password` VARCHAR(255) NOT NULL COMMENT 'Hash dari password, misalnya hasil PHP password_hash().',
    `role` ENUM('admin', 'editor') NOT NULL DEFAULT 'admin',
    `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    `last_login_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admin_username` (`username`),
    KEY `idx_admin_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Akun administrator; kolom password wajib berisi hash, bukan plaintext.';

-- Menyimpan artikel berita, status publikasi, dan administrator pengelolanya.
CREATE TABLE IF NOT EXISTS `berita` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` BIGINT UNSIGNED NULL,
    `judul` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(220) NOT NULL,
    `kategori` VARCHAR(100) NULL,
    `ringkasan` TEXT NULL,
    `konten` LONGTEXT NOT NULL,
    `gambar` VARCHAR(500) NULL,
    `status` ENUM('draft', 'publikasi', 'arsip') NOT NULL DEFAULT 'draft',
    `published_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_berita_slug` (`slug`),
    KEY `idx_berita_status_published` (`status`, `published_at`),
    KEY `idx_berita_admin` (`admin_id`),
    CONSTRAINT `fk_berita_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Artikel berita organisasi beserta status dan waktu publikasinya.';

-- Menyimpan jadwal kegiatan, informasi lokasi, dan status agenda.
CREATE TABLE IF NOT EXISTS `agenda` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` BIGINT UNSIGNED NULL,
    `judul` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(220) NOT NULL,
    `deskripsi` TEXT NULL,
    `lokasi` VARCHAR(255) NULL,
    `mulai_pada` DATETIME NOT NULL,
    `selesai_pada` DATETIME NULL,
    `status` ENUM('terjadwal', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'terjadwal',
    `gambar` VARCHAR(500) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_agenda_slug` (`slug`),
    KEY `idx_agenda_mulai_status` (`mulai_pada`, `status`),
    KEY `idx_agenda_admin` (`admin_id`),
    CONSTRAINT `fk_agenda_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Agenda kegiatan PAC beserta jadwal, lokasi, dan statusnya.';

-- Menyimpan dokumentasi foto/video dan dapat mengaitkannya dengan agenda.
CREATE TABLE IF NOT EXISTS `galeri` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` BIGINT UNSIGNED NULL,
    `agenda_id` BIGINT UNSIGNED NULL,
    `judul` VARCHAR(200) NOT NULL,
    `keterangan` TEXT NULL,
    `file_media` VARCHAR(500) NOT NULL,
    `jenis_media` ENUM('gambar', 'video') NOT NULL DEFAULT 'gambar',
    `tanggal_diambil` DATE NULL,
    `ditampilkan` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_galeri_agenda` (`agenda_id`),
    KEY `idx_galeri_tampil_created` (`ditampilkan`, `created_at`),
    KEY `idx_galeri_admin` (`admin_id`),
    CONSTRAINT `fk_galeri_agenda`
        FOREIGN KEY (`agenda_id`) REFERENCES `agenda` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_galeri_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Dokumentasi media galeri, opsional terhubung ke agenda kegiatan.';

-- Menyimpan rencana program kerja beserta periode dan progres pelaksanaannya.
CREATE TABLE IF NOT EXISTS `program_kerja` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` BIGINT UNSIGNED NULL,
    `nama_program` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(220) NOT NULL,
    `bidang` VARCHAR(100) NULL,
    `deskripsi` TEXT NULL,
    `tanggal_mulai` DATE NULL,
    `tanggal_selesai` DATE NULL,
    `status` ENUM('rencana', 'berjalan', 'selesai', 'ditunda') NOT NULL DEFAULT 'rencana',
    `urutan` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_program_kerja_slug` (`slug`),
    KEY `idx_program_kerja_status_urutan` (`status`, `urutan`),
    KEY `idx_program_kerja_admin` (`admin_id`),
    CONSTRAINT `fk_program_kerja_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Daftar program kerja organisasi, periode, bidang, dan status pelaksanaan.';

-- Menyimpan data pengurus dan jabatan dalam periode kepengurusan tertentu.
CREATE TABLE IF NOT EXISTS `struktur_pengurus` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` BIGINT UNSIGNED NULL,
    `nama` VARCHAR(150) NOT NULL,
    `jabatan` VARCHAR(150) NOT NULL,
    `bidang` VARCHAR(100) NULL,
    `periode_mulai` YEAR NULL,
    `periode_selesai` YEAR NULL,
    `foto` VARCHAR(500) NULL,
    `urutan` INT UNSIGNED NOT NULL DEFAULT 0,
    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_struktur_periode_aktif` (`periode_mulai`, `periode_selesai`, `aktif`),
    KEY `idx_struktur_urutan` (`urutan`),
    KEY `idx_struktur_admin` (`admin_id`),
    CONSTRAINT `fk_struktur_pengurus_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Susunan pengurus organisasi, jabatan, periode, dan foto.';

-- Menyimpan pesan dari formulir kontak serta status tindak lanjutnya.
CREATE TABLE IF NOT EXISTS `pesan_masuk` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_pengirim` VARCHAR(150) NOT NULL,
    `email` VARCHAR(254) NOT NULL,
    `nomor_telepon` VARCHAR(30) NULL,
    `subjek` VARCHAR(200) NULL,
    `pesan` TEXT NOT NULL,
    `status` ENUM('baru', 'dibaca', 'ditindaklanjuti', 'diarsipkan') NOT NULL DEFAULT 'baru',
    `dibaca_oleh` BIGINT UNSIGNED NULL,
    `dibaca_pada` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pesan_status_created` (`status`, `created_at`),
    KEY `idx_pesan_dibaca_oleh` (`dibaca_oleh`),
    CONSTRAINT `fk_pesan_masuk_admin`
        FOREIGN KEY (`dibaca_oleh`) REFERENCES `admin` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Pesan yang dikirim melalui formulir kontak website.';

-- Menyimpan konfigurasi tampilan dan informasi umum website berbentuk pasangan kunci-nilai.
CREATE TABLE IF NOT EXISTS `pengaturan_website` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` BIGINT UNSIGNED NULL,
    `kunci` VARCHAR(100) NOT NULL,
    `nilai` TEXT NULL,
    `tipe` ENUM('teks', 'textarea', 'email', 'telepon', 'url', 'gambar') NOT NULL DEFAULT 'teks',
    `keterangan` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pengaturan_website_kunci` (`kunci`),
    KEY `idx_pengaturan_website_admin` (`admin_id`),
    CONSTRAINT `fk_pengaturan_website_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Pengaturan website yang dapat diubah administrator, disimpan sebagai kunci-nilai.';

-- Mencatat aktivitas administrator untuk audit perubahan dan penggunaan panel.
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` BIGINT UNSIGNED NULL,
    `aksi` VARCHAR(100) NOT NULL,
    `entitas` VARCHAR(100) NULL,
    `entitas_id` BIGINT UNSIGNED NULL,
    `deskripsi` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(500) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_activity_logs_admin_created` (`admin_id`, `created_at`),
    KEY `idx_activity_logs_entitas` (`entitas`, `entitas_id`),
    KEY `idx_activity_logs_created` (`created_at`),
    CONSTRAINT `fk_activity_logs_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Catatan audit aktivitas administrator; tetap tersimpan jika akun admin dihapus.';
