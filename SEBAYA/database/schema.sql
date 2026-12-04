-- SEBAYA: Sistem Elektronik Beasiswa & Bantuan Biaya
-- Database Schema Definition

CREATE DATABASE IF NOT EXISTS `db_sebaya` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_sebaya`;

-- 1. Tabel users (Mahasiswa dan Admin)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_lengkap` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('mahasiswa', 'admin') NOT NULL DEFAULT 'mahasiswa',
    `nim` VARCHAR(30) NULL,
    `fakultas` VARCHAR(100) NULL,
    `prodi` VARCHAR(100) NULL,
    `no_hp` VARCHAR(25) NULL,
    `bks_tagihan` INT NOT NULL DEFAULT 5000000,
    `status_akun` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel scholarships (Program Beasiswa)
CREATE TABLE IF NOT EXISTS `scholarships` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_program` VARCHAR(255) NOT NULL,
    `penyelenggara` VARCHAR(200) NOT NULL,
    `kategori` VARCHAR(100) NOT NULL,
    `deskripsi` TEXT NOT NULL,
    `persyaratan` TEXT NOT NULL,
    `dokumen_wajib` TEXT NOT NULL,
    `kuota` INT NULL,
    `nominal_bantuan` VARCHAR(150) NULL,
    `nominal_potongan_bks` INT NOT NULL DEFAULT 0,
    `bisa_double` TINYINT(1) NOT NULL DEFAULT 0,
    `metode_pencairan` ENUM('potong_bks', 'transfer_pribadi') NOT NULL DEFAULT 'potong_bks',
    `jenis_beasiswa` ENUM('kampus', 'nasional', 'swasta') NOT NULL DEFAULT 'kampus',
    `durasi_beasiswa` VARCHAR(100) NOT NULL DEFAULT '1 Semester',
    `durasi_semester` INT NOT NULL DEFAULT 1,
    `tanggal_buka` DATE NOT NULL,
    `tanggal_tutup` DATE NOT NULL,
    `tanggal_pengumuman` DATE NULL,
    `status_publikasi` ENUM('draft', 'dipublikasikan', 'ditutup', 'dinonaktifkan') NOT NULL DEFAULT 'draft',
    `created_by` INT NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_scholarships_status` (`status_publikasi`),
    INDEX `idx_scholarships_kategori` (`kategori`),
    CONSTRAINT `fk_scholarships_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel applications (Pengajuan Beasiswa Mahasiswa)
CREATE TABLE IF NOT EXISTS `applications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `scholarship_id` INT NOT NULL,
    `ipk` DECIMAL(3,2) NULL,
    `semester` INT NULL,
    `penghasilan_ortu` VARCHAR(100) NULL,
    `alasan_pengajuan` TEXT NULL,
    `prestasi_relevan` TEXT NULL,
    `nama_bank` VARCHAR(100) NULL,
    `no_rekening` VARCHAR(50) NULL,
    `atas_nama_rekening` VARCHAR(150) NULL,
    `status` ENUM('Terkirim', 'Sedang Ditinjau', 'Perlu Perbaikan', 'Diterima', 'Ditolak') NOT NULL DEFAULT 'Terkirim',
    `berlaku_sampai` DATE NULL,
    `catatan_admin` TEXT NULL,
    `submitted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_user_scholarship` (`user_id`, `scholarship_id`),
    INDEX `idx_applications_status` (`status`),
    CONSTRAINT `fk_applications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_applications_scholarship` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel application_documents (Berkas yang diunggah)
CREATE TABLE IF NOT EXISTS `application_documents` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL,
    `jenis_dokumen` VARCHAR(150) NOT NULL,
    `nama_file` VARCHAR(255) NOT NULL,
    `lokasi_file` VARCHAR(255) NOT NULL,
    `tipe_file` VARCHAR(100) NOT NULL,
    `ukuran_file` INT NOT NULL,
    `uploaded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_app_docs_app_id` (`application_id`),
    CONSTRAINT `fk_app_docs_app` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel application_status_history (Riwayat Status Pengajuan)
CREATE TABLE IF NOT EXISTS `application_status_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL,
    `status_lama` VARCHAR(50) NULL,
    `status_baru` VARCHAR(50) NOT NULL,
    `catatan` TEXT NULL,
    `admin_id` INT NULL,
    `changed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_history_app_id` (`application_id`),
    CONSTRAINT `fk_history_app` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_history_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel bks_deductions (Pencatatan Otomatis Potongan BKS dari Beasiswa yang Diterima)
CREATE TABLE IF NOT EXISTS `bks_deductions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `application_id` INT NOT NULL,
    `scholarship_id` INT NOT NULL,
    `nominal_potongan` INT NOT NULL DEFAULT 0,
    `status_pencairan` ENUM('Dipotong ke BKS', 'Menunggu Verifikasi Keuangan', 'Selesai') NOT NULL DEFAULT 'Dipotong ke BKS',
    `keterangan` VARCHAR(255) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_deduction_app` (`application_id`),
    INDEX `idx_deduction_user` (`user_id`),
    CONSTRAINT `fk_deduction_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_deduction_app` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_deduction_scholarship` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

