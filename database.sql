-- =====================================================================
-- RaporDigi PAUD - Skema Database MySQL Lengkap (Versi Publik)
-- Import file ini melalui phpMyAdmin atau MySQL CLI
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Tabel Pengguna (Login & Hak Akses)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(150) NOT NULL,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'teacher') NOT NULL DEFAULT 'teacher',
    `kelas_id` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Data Lembaga
CREATE TABLE IF NOT EXISTS `lembaga` (
    `id` INT PRIMARY KEY DEFAULT 1,
    `yayasan` VARCHAR(150) DEFAULT '',
    `nama` VARCHAR(150) DEFAULT 'RaporDigi PAUD',
    `npsn` VARCHAR(50) DEFAULT '',
    `izin_op` VARCHAR(100) DEFAULT '',
    `alamat` TEXT,
    `desa` VARCHAR(100) DEFAULT '',
    `kecamatan` VARCHAR(100) DEFAULT '',
    `kabupaten` VARCHAR(100) DEFAULT '',
    `skl_prefix` VARCHAR(100) DEFAULT '',
    `kepsek` VARCHAR(150) DEFAULT '',
    `nip_kepsek` VARCHAR(50) DEFAULT '',
    `logo` LONGTEXT,
    `active_period_id` VARCHAR(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Periode / Tahun Pelajaran
CREATE TABLE IF NOT EXISTS `periods` (
    `id` VARCHAR(50) PRIMARY KEY,
    `ta` VARCHAR(20) NOT NULL,
    `sem` VARCHAR(5) NOT NULL,
    `label` VARCHAR(100) NOT NULL,
    `tanggal_rapor` VARCHAR(50) DEFAULT '-',
    `tempat` VARCHAR(100) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Rombel / Kelompok Kelas
CREATE TABLE IF NOT EXISTS `classes` (
    `id` VARCHAR(50) PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL,
    `fase` VARCHAR(100) DEFAULT 'Fondasi',
    `wali` VARCHAR(150) DEFAULT '',
    `nip` VARCHAR(50) DEFAULT '',
    `email` VARCHAR(150) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Peserta Didik (Siswa)
CREATE TABLE IF NOT EXISTS `students` (
    `id` VARCHAR(50) PRIMARY KEY,
    `nama` VARCHAR(150) NOT NULL,
    `panggilan` VARCHAR(50) DEFAULT '',
    `nisn` VARCHAR(50) DEFAULT '',
    `nik` VARCHAR(30) DEFAULT '',
    `jk` VARCHAR(5) DEFAULT 'L',
    `anak_ke` INT DEFAULT 1,
    `ttl` VARCHAR(100) DEFAULT '',
    `agama` VARCHAR(30) DEFAULT 'Islam',
    `status_kel` VARCHAR(50) DEFAULT 'Anak Kandung',
    `ayah` VARCHAR(150) DEFAULT '',
    `ibu` VARCHAR(150) DEFAULT '',
    `pekerjaan` VARCHAR(100) DEFAULT '',
    `hp` VARCHAR(30) DEFAULT '',
    `alamat` TEXT,
    `kelas_id` VARCHAR(50) DEFAULT NULL,
    `jenis_daftar` VARCHAR(30) DEFAULT 'Baru',
    `tgl_diterima` VARCHAR(50) DEFAULT '',
    `asal_sekolah` VARCHAR(150) DEFAULT '',
    `status` VARCHAR(20) DEFAULT 'aktif',
    `foto` LONGTEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Data Tambahan / Penilaian & Dokumentasi (JSON)
CREATE TABLE IF NOT EXISTS `raw_backup_extra` (
    `key` VARCHAR(100) PRIMARY KEY,
    `data` LONGTEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATA AWAL (DEFAULT)
-- =====================================================================

-- Akun Admin Awal: username = admin | password = password
-- (Hash bcrypt standar di bawah ini adalah untuk password: password)
-- SEGERA ganti password setelah login pertama melalui menu Pengaturan!
INSERT IGNORE INTO `users` (`nama`, `username`, `password_hash`, `role`, `kelas_id`)
VALUES (
    'Administrator / Kepsek',
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin',
    NULL
);

-- Data Lembaga Awal (Placeholder)
INSERT IGNORE INTO `lembaga` (`id`, `yayasan`, `nama`, `npsn`, `izin_op`, `alamat`, `desa`, `kecamatan`, `kabupaten`, `skl_prefix`, `kepsek`, `nip_kepsek`, `logo`, `active_period_id`)
VALUES (
    1,
    'Nama Yayasan / Penyelenggara',
    'PAUD Contoh Nusantara',
    '',
    '',
    'Jl. Pendidikan No. 1',
    '',
    '',
    '',
    '421.1/PAUD/VI/',
    'Nama Kepala Sekolah',
    '-',
    '',
    '2026-2027_1'
);

-- Periode Awal
INSERT IGNORE INTO `periods` (`id`, `ta`, `sem`, `label`, `tanggal_rapor`, `tempat`)
VALUES (
    '2026-2027_1',
    '2026/2027',
    '1',
    'TP 2026/2027 • Ganjil',
    '19 Desember 2026',
    ''
);

SET FOREIGN_KEY_CHECKS = 1;
