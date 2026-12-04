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

-- SEBAYA: Seed Data untuk Demo dan Pengujian
-- Berisi: 1 Admin, 20 Akun Mahasiswa, 10 Program Beasiswa (2 sudah Pengumuman), Pengajuan & Potongan BKS

USE `db_sebaya`;

-- 1. Insert Users (1 Admin & 20 Mahasiswa)
-- Password untuk admin: 'admin123'
-- Password untuk semua mahasiswa: 'mhs123'
INSERT INTO `users` (`id`, `nama_lengkap`, `email`, `password_hash`, `role`, `nim`, `fakultas`, `prodi`, `no_hp`, `bks_tagihan`, `status_akun`) VALUES
(1, 'Administrator Beasiswa SEBAYA', 'admin@sebaya.ac.id', '$2y$10$PpmG6gY2TWU038XJYeqHbeCT91AK3aKaKb8COXyHJgL.d9GNEER7C', 'admin', 'ADM-001', 'Biro Kemahasiswaan & Alumni', 'Layanan Beasiswa', '081234567890', 0, 'aktif'),
(2, 'Budi Pratama Wijaya', 'mahasiswa@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '230101001', 'Fakultas Ilmu Komputer', 'Teknik Informatika', '081298765431', 5500000, 'aktif'),
(3, 'Siti Nurhaliza', 'siti@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '230101002', 'Fakultas Ekonomi dan Bisnis', 'Manajemen', '081398765432', 5000000, 'aktif'),
(4, 'Rian Kusuma Dewa', 'rian@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '220101015', 'Fakultas Teknik', 'Teknik Elektro', '081498765433', 6000000, 'aktif'),
(5, 'Amanda Putri Maharani', 'amanda@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '210101008', 'Fakultas Ilmu Budaya', 'Sastra Inggris', '081598765434', 4500000, 'aktif'),
(6, 'Dimas Aditya Saputra', 'dimas@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '230101003', 'Fakultas Ilmu Komputer', 'Sistem Informasi', '081211112201', 5500000, 'aktif'),
(7, 'Nadia Rahmawati', 'nadia@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '230101004', 'Fakultas Kedokteran', 'Ilmu Keperawatan', '081211112202', 7500000, 'aktif'),
(8, 'Fajar Nugroho', 'fajar@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '220101016', 'Fakultas Teknik', 'Teknik Sipil', '081211112203', 6000000, 'aktif'),
(9, 'Larasati Dewi', 'larasati@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '220101017', 'Fakultas Hukum', 'Ilmu Hukum', '081211112204', 5000000, 'aktif'),
(10, 'Hendra Wijaya', 'hendra@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '240101001', 'Fakultas Ekonomi dan Bisnis', 'Akuntansi', '081211112205', 5000000, 'aktif'),
(11, 'Kartika Sari', 'kartika@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '240101002', 'Fakultas Ilmu Sosial & Politik', 'Ilmu Komunikasi', '081211112206', 4800000, 'aktif'),
(12, 'Bagus Setiawan', 'bagus@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '230101005', 'Fakultas Matematika & IPA', 'Statistika', '081211112207', 5200000, 'aktif'),
(13, 'Citra Lestari', 'citra@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '210101009', 'Fakultas Pertanian', 'Agroteknologi', '081211112208', 4500000, 'aktif'),
(14, 'Eko Prasetyo', 'eko@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '220101018', 'Fakultas Teknik', 'Teknik Mesin', '081211112209', 6000000, 'aktif'),
(15, 'Fitriani Hasanah', 'fitriani@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '230101006', 'Fakultas Psikologi', 'Psikologi', '081211112210', 5300000, 'aktif'),
(16, 'Gilang Ramadhan', 'gilang@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '240101003', 'Fakultas Ilmu Komputer', 'Teknik Informatika', '081211112211', 5500000, 'aktif'),
(17, 'Intan Permata', 'intan@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '210101010', 'Fakultas Ekonomi dan Bisnis', 'Ekonomi Pembangunan', '081211112212', 5000000, 'aktif'),
(18, 'Joko Susilo', 'joko@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '220101019', 'Fakultas Teknik', 'Arsitektur', '081211112213', 6200000, 'aktif'),
(19, 'Maya Anggraini', 'maya@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '230101007', 'Fakultas Matematika & IPA', 'Biologi', '081211112214', 5200000, 'aktif'),
(20, 'Reza Pahlevi', 'reza@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '240101004', 'Fakultas Ilmu Sosial & Politik', 'Hubungan Internasional', '081211112215', 4800000, 'aktif'),
(21, 'Tari Wulandari', 'tari@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '210101011', 'Fakultas Ilmu Budaya', 'Sastra Indonesia', '081211112216', 4500000, 'aktif')
ON DUPLICATE KEY UPDATE `email`=`email`;

-- 2. Insert 10 Scholarships (Beasiswa 1 & 2 sudah masuk tahap PENGUMUMAN & memotong BKS)
INSERT INTO `scholarships` (`id`, `nama_program`, `penyelenggara`, `kategori`, `deskripsi`, `persyaratan`, `dokumen_wajib`, `kuota`, `nominal_bantuan`, `nominal_potongan_bks`, `tanggal_buka`, `tanggal_tutup`, `tanggal_pengumuman`, `status_publikasi`, `created_by`) VALUES
(1, 'Beasiswa Prestasi Akademik Unggulan 2026/2027', 'Biro Kemahasiswaan Universitas', 'Prestasi', 
'Program beasiswa prestasi akademik ditujukan bagi mahasiswa aktif berprestasi tinggi yang memiliki integritas dan kontribusi akademik istimewa. Pengumuman penerima telah dirilis dan dana langsung memotong tagihan BKS semester berjalan.',
'1. Mahasiswa aktif jenjang S1/D4 minimal semester 3 dan maksimal semester 7.\n2. Indeks Prestasi Kumulatif (IPK) minimal 3.50 skala 4.00.\n3. Tidak sedang menerima beasiswa lain.\n4. Aktif dalam organisasi kampus atau memiliki prestasi kejuaraan.',
'Transkrip Nilai Terakhir (disahkan fakultas)\nKartu Tanda Mahasiswa (KTM) & KTP\nSertifikat Prestasi/Penghargaan Akademik\nSurat Pernyataan Tidak Sedang Menerima Beasiswa Lain',
50, 'Rp 4.000.000 / Semester (Potong BKS)', 4000000, '2026-10-01', '2026-11-15', '2026-11-25', 'ditutup', 1),

(2, 'Beasiswa Bantuan UKT & Afirmasi Biaya Hidup', 'Kementerian Pendidikan & Universitas SEBAYA', 'Bantuan Biaya', 
'Beasiswa bantuan biaya pendidikan khusus bagi mahasiswa aktif dari keluarga dengan keterbatasan ekonomi namun memiliki potensi akademik baik. Hasil seleksi telah diumumkan dan langsung memotong BKS 100%.',
'1. Mahasiswa aktif jenjang Sarjana (S1) atau Diploma (D3/D4).\n2. IPK minimal 3.00.\n3. Pendapatan gabungan orang tua/wali tidak melebihi Rp 4.000.000.\n4. Memiliki SKTM atau KIP/PKH.',
'Scan Kartu Tanda Mahasiswa (KTM)\nSurat Keterangan Tidak Mampu (SKTM) / KIP / PKH\nSlip Gaji Orang Tua\nKartu Keluarga (KK)',
100, 'Pembebasan BKS/UKT 100% (Maks Rp 5.000.000)', 5000000, '2026-10-05', '2026-11-20', '2026-12-01', 'ditutup', 1),

(3, 'Beasiswa Riset Tugas Akhir & Inovasi Sains', 'Lembaga Penelitian dan Pengabdian Masyarakat (LPPM)', 'Riset', 
'Bantuan dana hibah riset dan penulisan skripsi/tugas akhir bagi mahasiswa tingkat akhir yang mengembangkan riset aplikatif, inovasi teknologi, atau publikasi bereputasi.',
'1. Mahasiswa semester 7 atau 8 yang telah lulus seminar proposal skripsi/tugas akhir.\n2. IPK minimal 3.25.\n3. Topik riset selaras dengan prioritas penelitian universitas.\n4. Disetujui oleh Dosen Pembimbing Utama.',
'Proposal Skripsi/Tugas Akhir yang telah disetujui\nSurat Rekomendasi Dosen Pembimbing\nTranskrip Nilai Sementara\nRencana Anggaran Biaya (RAB) Penelitian',
30, 'Dana Riset Rp 5.000.000 / Proyek', 2500000, '2026-11-10', '2027-01-20', '2027-02-11', 'dipublikasikan', 1),

(4, 'Beasiswa Bakat Seni, Olahraga & Keagamaan', 'Yayasan Bakti Kampus Nusantara', 'Bakat Minat', 
'Apresiasi dan dukungan pendidikan bagi mahasiswa bertalenta luar biasa yang telah mengharumkan nama almamater di cabang olahraga, seni tari/musik, karya sastra, atau hafalan kitab suci.',
'1. Mahasiswa aktif maksimal semester 6.\n2. IPK minimal 2.75.\n3. Pernah menjuarai kejuaraan resmi minimal tingkat Kota/Provinsi/Nasional dalam 2 tahun terakhir.',
'KTM & KTP\nSertifikat Juara / Piagam Penghargaan\nTranskrip Nilai\nPortofolio Karya / Rekomendasi Pembina UKM',
25, 'Rp 3.500.000 / Semester', 3500000, '2026-11-01', '2026-12-20', '2027-01-15', 'dipublikasikan', 1),

(5, 'Beasiswa Ikatan Dinas BUMN Industri Digital', 'PT Industri Mandiri Global', 'Ikatan Dinas', 
'Program persiapan beasiswa kepemimpinan, potongan BKS, dan pelatihan karir langsung dari mitra industri BUMN sektor teknologi.',
'1. Mahasiswa jurusan IT, SI, Elektro, atau Manajemen Informatika semester 5.\n2. IPK minimal 3.50.',
'Curriculum Vitae (CV)\nTranskrip Nilai\nEssay Motivasi 500 Kata',
15, 'Potongan BKS Rp 4.500.000 + Pelatihan Industri', 4500000, '2026-11-15', '2027-02-28', '2027-03-15', 'dipublikasikan', 1),

(6, 'Beasiswa KIP-Kuliah Aspirasi Kampus Merdeka', 'Kemendikbudristek & Yayasan Pendidikan', 'Bantuan Biaya', 
'Program dukungan biaya pendidikan penuh dan biaya hidup bagi mahasiswa baru maupun mahasiswa berjalan yang berprestasi namun terkendala ekonomi.',
'1. Mahasiswa aktif S1 semester 1-5.\n2. IPK minimal 3.00.\n3. Terdaftar dalam DTKS atau memiliki SKTM.',
'KTM & KTP\nKartu Keluarga (KK)\nSKTM / Bukti DTKS\nTranskrip Nilai',
80, 'Potongan BKS Rp 5.000.000 / Semester', 5000000, '2026-11-20', '2027-01-30', '2027-02-20', 'dipublikasikan', 1),

(7, 'Beasiswa Talenta Digital & Cloud Computing', 'Asosiasi Teknologi Informasi Indonesia', 'Prestasi', 
'Beasiswa khusus mahasiswa bidang komputasi dan rekayasa perangkat lunak yang memiliki proyek open-source atau sertifikasi teknologi.',
'1. Mahasiswa Fakultas Ilmu Komputer atau Teknik.\n2. IPK minimal 3.30.\n3. Memiliki portofolio GitHub atau proyek aplikasi.',
'KTM\nTranskrip Nilai\nPortofolio Proyek / Link GitHub\nSertifikat Kompetensi (jika ada)',
20, 'Rp 3.000.000 / Semester', 3000000, '2026-11-25', '2027-02-10', '2027-02-25', 'dipublikasikan', 1),

(8, 'Beasiswa Aktivis Organisasi & Kepemimpinan', 'Dewan Alumni Universitas SEBAYA', 'Kepemimpinan', 
'Dukungan dana pendidikan bagi pengurus aktif BEM, Himpunan Mahasiswa, atau UKM yang mampu menjaga keseimbangan antara organisasi dan akademik.',
'1. Pengurus inti organisasi kemahasiswaan aktif.\n2. IPK minimal 3.15.\n3. Surat rekomendasi dari Pembina Kemahasiswaan.',
'SK Pengurus Organisasi\nTranskrip Nilai\nSurat Rekomendasi Pembina\nEssay Kepemimpinan',
35, 'Rp 2.500.000 / Semester', 2500000, '2026-11-18', '2027-01-25', '2027-02-12', 'dipublikasikan', 1),

(9, 'Beasiswa Pertukaran Mahasiswa & Mobilitas Global', 'Kantor Urusan Internasional (KUI)', 'Internasional', 
'Bantuan biaya persiapan dan subsidi BKS bagi mahasiswa yang lolos seleksi program pertukaran pelajar internasional selama 1 semester.',
'1. Mahasiswa aktif semester 4-6.\n2. IPK minimal 3.60.\n3. Skor TOEFL ITP >= 525 atau IELTS >= 6.0.',
'Sertifikat TOEFL/IELTS\nTranskrip Nilai Bahasa Inggris\nLetter of Acceptance (LoA) Kampus Tujuan\nPaspor Aktif',
10, 'Rp 6.000.000 / Semester', 5000000, '2026-12-01', '2027-03-01', '2027-03-20', 'dipublikasikan', 1),

(10, 'Beasiswa Wirausaha Muda & Inkubasi Bisnis', 'Pusat Inkubator Bisnis Kampus', 'Kewirausahaan', 
'Pendanaan modal awal usaha dan keringanan BKS bagi mahasiswa yang memiliki rintisan bisnis (startup/UMKM) aktif minimal 6 bulan.',
'1. Memiliki usaha aktif yang dibuktikan dengan profil bisnis.\n2. IPK minimal 2.85.\n3. Proposal pengembangan bisnis.',
'Proposal Bisnis (Business Model Canvas)\nLaporan Keuangan Sederhana Usaha\nKTM & Transkrip Nilai',
20, 'Modal Usaha + Potong BKS Rp 2.000.000', 2000000, '2026-12-01', '2027-02-15', '2027-03-05', 'dipublikasikan', 1),

(11, 'Beasiswa Inovasi Energi Terbarukan & Lingkungan', 'PT Energi Hijau Nusantara', 'Riset',
'Beasiswa bagi mahasiswa teknik dan sains yang meneliti solusi energi bersih, pengelolaan limbah, atau teknologi ramah lingkungan.',
'1. Mahasiswa aktif semester 5-7.\n2. IPK minimal 3.25.\n3. Memiliki ringkasan ide proyek lingkungan.',
'KTM & KTP\nTranskrip Nilai\nRingkasan Proyek Lingkungan (2 halaman)',
25, 'Rp 4.000.000 / Semester', 4000000, '2026-11-20', '2027-02-05', '2027-02-22', 'dipublikasikan', 1),

(12, 'Beasiswa Putra-Putri Daerah Tertinggal & 3T', 'Kementerian Desa & Pemda Mitra', 'Bantuan Biaya',
'Bantuan biaya kuliah penuh bagi mahasiswa yang berasal dari daerah 3T (Terdepan, Terluar, Tertinggal) dengan komitmen membangun daerah asal.',
'1. Berasal dari wilayah 3T dibuktikan dengan KTP/KK.\n2. IPK minimal 2.90.\n3. Bersedia menandatangani pakta integritas.',
'KTP & Kartu Keluarga\nTranskrip Nilai\nSurat Keterangan Domisili Daerah 3T',
40, 'Pembebasan BKS Rp 5.000.000 / Semester', 5000000, '2026-11-15', '2027-01-28', '2027-02-15', 'dipublikasikan', 1),

(13, 'Beasiswa Tahfidz & Prestasi Keagamaan', 'Lembaga Amil Zakat Kampus', 'Bakat Minat',
'Penghargaan dan bantuan biaya pendidikan bagi mahasiswa penghafal kitab suci atau aktif dalam kegiatan pembinaan kerohanian kampus.',
'1. Mahasiswa aktif semua jurusan.\n2. IPK minimal 3.00.\n3. Hafal minimal 5 juz atau aktif sebagai pengurus kerohanian.',
'KTM\nSertifikat / Syahadah Tahfidz\nTranskrip Nilai',
30, 'Rp 3.000.000 / Semester', 3000000, '2026-11-12', '2027-01-18', '2027-02-05', 'dipublikasikan', 1),

(14, 'Beasiswa Akselerasi Karir Perbankan & FinTech', 'Bank Pembangunan Daerah & Mitra FinTech', 'Ikatan Dinas',
'Program beasiswa dan magang bersertifikat bagi mahasiswa ekonomi, akuntansi, dan teknologi informasi.',
'1. Mahasiswa semester 5-7 jurusan Ekonomi/Akuntansi/IT.\n2. IPK minimal 3.40.',
'CV Terbaru\nTranskrip Nilai\nSertifikat Bahasa Inggris (jika ada)',
20, 'Potongan BKS Rp 4.000.000 + Magang', 4000000, '2026-12-01', '2027-02-20', '2027-03-10', 'dipublikasikan', 1),

(15, 'Beasiswa Kesehatan & Pengabdian Masyarakat', 'Ikatan Alumni Fakultas Kesehatan', 'Kepemimpinan',
'Dukungan dana pendidikan bagi mahasiswa rumpun kesehatan yang aktif dalam program pengabdian masyarakat dan posyandu kampus.',
'1. Mahasiswa Fakultas Kedokteran/Keperawatan/Psikologi.\n2. IPK minimal 3.15.\n3. Aktif kegiatan sosial kesehatan.',
'KTM\nTranskrip Nilai\nSurat Keterangan Aktif Kegiatan Sosial',
15, 'Rp 3.500.000 / Semester', 3500000, '2026-11-22', '2027-02-01', '2027-02-18', 'draft', 1)
ON DUPLICATE KEY UPDATE `nama_program`=`nama_program`;

-- Update ketentuan double funding, metode pencairan, jenis, dan durasi beasiswa
UPDATE `scholarships` SET `bisa_double`=0, `metode_pencairan`='potong_bks', `jenis_beasiswa`='kampus', `durasi_beasiswa`='2 Semester (1 Tahun)', `durasi_semester`=2 WHERE `id`=1;
UPDATE `scholarships` SET `bisa_double`=0, `metode_pencairan`='potong_bks', `jenis_beasiswa`='nasional', `durasi_beasiswa`='2 Semester (1 Tahun)', `durasi_semester`=2 WHERE `id`=2;
UPDATE `scholarships` SET `bisa_double`=1, `metode_pencairan`='transfer_pribadi', `jenis_beasiswa`='nasional', `durasi_beasiswa`='1 Kali Pencairan (Proyek Riset)', `durasi_semester`=1 WHERE `id`=3;
UPDATE `scholarships` SET `bisa_double`=1, `metode_pencairan`='transfer_pribadi', `jenis_beasiswa`='swasta', `durasi_beasiswa`='2 Semester (1 Tahun)', `durasi_semester`=2 WHERE `id`=4;
UPDATE `scholarships` SET `bisa_double`=0, `metode_pencairan`='transfer_pribadi', `jenis_beasiswa`='nasional', `durasi_beasiswa`='4 Semester (2 Tahun)', `durasi_semester`=4 WHERE `id`=5;
UPDATE `scholarships` SET `bisa_double`=0, `metode_pencairan`='potong_bks', `jenis_beasiswa`='nasional', `durasi_beasiswa`='8 Semester (Sampai Lulus)', `durasi_semester`=8 WHERE `id`=6;
UPDATE `scholarships` SET `bisa_double`=1, `metode_pencairan`='transfer_pribadi', `jenis_beasiswa`='swasta', `durasi_beasiswa`='1 Semester', `durasi_semester`=1 WHERE `id`=7;
UPDATE `scholarships` SET `bisa_double`=1, `metode_pencairan`='potong_bks', `jenis_beasiswa`='kampus', `durasi_beasiswa`='2 Semester (1 Tahun)', `durasi_semester`=2 WHERE `id`=8;
UPDATE `scholarships` SET `bisa_double`=0, `metode_pencairan`='transfer_pribadi', `jenis_beasiswa`='nasional', `durasi_beasiswa`='1 Semester (Exchange)', `durasi_semester`=1 WHERE `id`=9;
UPDATE `scholarships` SET `bisa_double`=1, `metode_pencairan`='transfer_pribadi', `jenis_beasiswa`='swasta', `durasi_beasiswa`='1 Kali Pencairan (Modal Usaha)', `durasi_semester`=1 WHERE `id`=10;
UPDATE `scholarships` SET `bisa_double`=1, `metode_pencairan`='transfer_pribadi', `jenis_beasiswa`='swasta', `durasi_beasiswa`='2 Semester (1 Tahun)', `durasi_semester`=2 WHERE `id`=11;
UPDATE `scholarships` SET `bisa_double`=0, `metode_pencairan`='potong_bks', `jenis_beasiswa`='nasional', `durasi_beasiswa`='4 Semester (2 Tahun)', `durasi_semester`=4 WHERE `id`=12;
UPDATE `scholarships` SET `bisa_double`=1, `metode_pencairan`='potong_bks', `jenis_beasiswa`='kampus', `durasi_beasiswa`='2 Semester (1 Tahun)', `durasi_semester`=2 WHERE `id`=13;
UPDATE `scholarships` SET `bisa_double`=0, `metode_pencairan`='transfer_pribadi', `jenis_beasiswa`='swasta', `durasi_beasiswa`='2 Semester (1 Tahun)', `durasi_semester`=2 WHERE `id`=14;
UPDATE `scholarships` SET `bisa_double`=1, `metode_pencairan`='potong_bks', `jenis_beasiswa`='kampus', `durasi_beasiswa`='1 Semester', `durasi_semester`=1 WHERE `id`=15;

UPDATE `applications` SET `berlaku_sampai`='2027-11-25' WHERE `id` IN (1, 3, 8);
UPDATE `applications` SET `berlaku_sampai`='2027-12-01' WHERE `id` IN (2, 5, 9);

-- 3. Insert Applications (Termasuk mahasiswa yang DITERIMA di beasiswa yang sudah pengumuman)
INSERT INTO `applications` (`id`, `user_id`, `scholarship_id`, `ipk`, `semester`, `penghasilan_ortu`, `alasan_pengajuan`, `prestasi_relevan`, `status`, `catatan_admin`, `submitted_at`) VALUES
(1, 2, 1, 3.82, 5, 'Rp 3.500.000 - Rp 5.000.000', 
'Saya bertekad mempertahankan prestasi akademik dan aktif dalam kegiatan pengembangan perangkat lunak kampus.',
'Juara 2 Lomba Competitive Programming Tingkat Nasional 2025; Finalis Gemastik 2024.',
'Diterima', 'Selamat! Anda lolos pengumuman Beasiswa Prestasi Akademik. Potongan BKS Rp 4.000.000 otomatis diterapkan.', '2026-10-15 10:15:00'),

(2, 3, 2, 3.45, 3, '< Rp 2.000.000', 
'Keluarga saya mengalami penurunan pendapatan setelah ayah saya pensiun dini. Bantuan UKT ini sangat krusial bagi saya.',
'Juara Harapan Business Case Competition 2025.',
'Diterima', 'Selamat! Anda lolos pengumuman Beasiswa Bantuan UKT. Tagihan BKS Anda dipotong Rp 5.000.000.', '2026-10-18 11:30:00'),

(3, 4, 1, 3.90, 7, 'Rp 5.000.000 - Rp 7.500.000', 
'Mengajukan beasiswa untuk pendanaan riset smart energy dan IoT sebelum tugas akhir.',
'Ketua Divisi Robotika Himpunan Mahasiswa Elektro; Publikasi Paper Nasional Sinta 3.',
'Diterima', 'Selamat! Pengajuan Anda telah lolos seleksi dan diumumkan resmi. Potongan BKS Rp 4.000.000 diterapkan.', '2026-10-20 09:00:00'),

(4, 5, 4, 3.10, 5, 'Rp 2.000.000 - Rp 3.500.000', 
'Saya aktif sebagai atlet pencak silat universitas dan telah mewakili kampus di POMDA serta Pekan Olahraga Nasional.',
'Medali Emas POMDA Cabang Pencak Silat Tunggal Putra/Putri 2025.',
'Sedang Ditinjau', 'Berkas sertifikat kejuaraan sedang diverifikasi oleh pembina UKM.', '2026-11-06 14:20:00'),

(5, 6, 2, 3.35, 5, '< Rp 2.000.000',
'Membutuhkan bantuan biaya UKT semester ini karena orang tua terdampak PHK.',
'Asisten Laboratorium Basis Data.',
'Diterima', 'Selamat! Anda dinyatakan lolos pada pengumuman Beasiswa Bantuan UKT. Potongan BKS Rp 5.000.000 diterapkan.', '2026-10-22 08:45:00'),

(6, 7, 3, 3.65, 7, 'Rp 3.500.000 - Rp 5.000.000',
'Mengajukan dana riset untuk penelitian keperawatan komunitas di wilayah pedesaan.',
'Juara 1 LKTI Kesehatan Tingkat Regional 2025.',
'Terkirim', NULL, '2026-11-28 09:10:00'),

(7, 8, 7, 3.55, 5, 'Rp 2.000.000 - Rp 3.500.000',
'Aktif mengembangkan aplikasi manajemen proyek konstruksi berbasis web.',
'Kontributor aktif proyek open-source kampus.',
'Perlu Perbaikan', 'Mohon lengkapi tautan repositori GitHub pada berkas portofolio Anda.', '2026-11-29 13:20:00'),

(8, 9, 1, 3.75, 5, 'Rp 3.500.000 - Rp 5.000.000',
'Aktif dalam peradilan semu dan kompetisi debat hukum nasional.',
'Best Speaker Lomba Debat Hukum Nasional 2025.',
'Diterima', 'Selamat! Anda lolos pengumuman Beasiswa Prestasi Akademik. Potongan BKS Rp 4.000.000 otomatis diterapkan.', '2026-10-16 10:00:00'),

(9, 10, 2, 3.20, 3, '< Rp 2.000.000',
'Membutuhkan bantuan UKT untuk meringankan beban keluarga di kampung.',
'Juara 3 Olimpiade Akuntansi Mahasiswa.',
'Diterima', 'Selamat! Anda lolos pengumuman Beasiswa Bantuan UKT. Potongan BKS Rp 5.000.000 diterapkan.', '2026-10-19 14:00:00'),

(10, 11, 8, 3.40, 3, 'Rp 2.000.000 - Rp 3.500.000',
'Menjabat sebagai Sekretaris Umum BEM Fakultas Ilmu Sosial & Politik.',
'Ketua Panitia Seminar Nasional Komunikasi 2025.',
'Sedang Ditinjau', 'SK Pengurus BEM sedang diverifikasi.', '2026-11-21 09:30:00'),

(11, 12, 7, 3.68, 5, 'Rp 3.500.000 - Rp 5.000.000',
'Mengembangkan model prediksi cuaca berbasis machine learning di Python.',
'Finalis Satria Data Kemendikbud 2025.',
'Terkirim', NULL, '2026-11-27 11:00:00'),

(12, 13, 12, 3.15, 7, '< Rp 2.000.000',
'Berasal dari Kabupaten Kupang dan berencana mengembangkan pertanian hidroponik daerah.',
'Penggerak Komunitas Tani Muda.',
'Sedang Ditinjau', 'Berkas domisili daerah 3T sedang diperiksa.', '2026-11-23 15:10:00'),

(13, 14, 11, 3.42, 5, 'Rp 2.000.000 - Rp 3.500.000',
'Meneliti efisiensi panel surya untuk atap gedung perkuliahan.',
'Juara 2 Lomba Inovasi Energi Terbarukan.',
'Terkirim', NULL, '2026-11-26 10:45:00'),

(14, 15, 13, 3.50, 5, 'Rp 2.000.000 - Rp 3.500.000',
'Aktif sebagai pembina kegiatan kerohanian mahasiswa dan hafalan 10 juz.',
'Juara 1 MTQ Mahasiswa Tingkat Universitas.',
'Sedang Ditinjau', 'Syahadah tahfidz sedang diverifikasi.', '2026-11-24 08:20:00'),

(15, 16, 5, 3.72, 5, 'Rp 3.500.000 - Rp 5.000.000',
'Tertarik berkarier di industri BUMN digital dan telah membangun beberapa aplikasi web.',
'Juara 1 Hackathon Kampus 2025.',
'Terkirim', NULL, '2026-11-30 16:00:00'),

(16, 17, 14, 3.60, 7, 'Rp 3.500.000 - Rp 5.000.000',
'Ingin mendalami sektor FinTech dan perbankan syariah melalui program magang.',
'Asisten Dosen Ekonomi Makro.',
'Terkirim', NULL, '2026-12-02 09:15:00'),

(17, 18, 3, 3.30, 7, 'Rp 2.000.000 - Rp 3.500.000',
'Mengajukan dana riset untuk desain arsitektur bambu tahan gempa.',
'Pemenang Sayembara Desain Arsitektur Nusantara.',
'Sedang Ditinjau', 'Proposal dan RAB sedang ditinjau LPPM.', '2026-11-25 13:40:00'),

(18, 19, 11, 3.48, 5, 'Rp 2.000.000 - Rp 3.500.000',
'Meneliti bioremediasi limbah cair industri menggunakan mikroalga.',
'Publikasi Prosiding Seminar Nasional Biologi.',
'Terkirim', NULL, '2026-11-28 14:50:00'),

(19, 20, 9, 3.78, 5, 'Rp 5.000.000 - Rp 7.500.000',
'Telah diterima pada program student exchange ke Universiti Malaya semester depan.',
'Delegasi Model United Nations (MUN) 2025.',
'Sedang Ditinjau', 'LoA dari kampus tujuan sedang diverifikasi KUI.', '2026-12-01 10:20:00'),

(20, 21, 1, 2.80, 7, 'Rp 2.000.000 - Rp 3.500.000',
'Ingin mengajukan beasiswa prestasi untuk semester akhir.',
'Aktif di UKM Teater Kampus.',
'Ditolak', 'Mohon maaf, IPK belum memenuhi syarat minimal 3.50 untuk Beasiswa Prestasi Akademik.', '2026-10-21 11:00:00')
ON DUPLICATE KEY UPDATE `status`=`status`;

-- 4. Insert Application Documents
INSERT INTO `application_documents` (`id`, `application_id`, `jenis_dokumen`, `nama_file`, `lokasi_file`, `tipe_file`, `ukuran_file`, `uploaded_at`) VALUES
(1, 1, 'Transkrip Nilai Terakhir', 'transkrip_budi_sem4.pdf', 'transkrip_budi_sem4.pdf', 'application/pdf', 412500, '2026-10-15 10:15:00'),
(2, 1, 'KTM & KTP', 'ktm_ktp_budi.pdf', 'ktm_ktp_budi.pdf', 'application/pdf', 285400, '2026-10-15 10:15:00'),
(3, 1, 'Sertifikat Prestasi', 'sertifikat_gemastik.pdf', 'sertifikat_gemastik.pdf', 'application/pdf', 540100, '2026-10-15 10:15:00'),
(4, 2, 'KTM & KTP', 'ktm_siti.pdf', 'ktm_siti.pdf', 'application/pdf', 312000, '2026-10-18 11:30:00'),
(5, 2, 'Surat Keterangan Tidak Mampu (SKTM)', 'sktm_siti_2026.pdf', 'sktm_siti_2026.pdf', 'application/pdf', 189000, '2026-10-18 11:30:00'),
(6, 3, 'Transkrip Nilai Terakhir', 'transkrip_rian.pdf', 'transkrip_rian.pdf', 'application/pdf', 450000, '2026-10-20 09:00:00'),
(7, 4, 'Sertifikat Kejuaraan', 'piagam_pomda_amanda.pdf', 'piagam_pomda_amanda.pdf', 'application/pdf', 620000, '2026-11-06 14:20:00')
ON DUPLICATE KEY UPDATE `nama_file`=`nama_file`;

-- 5. Insert Application Status History
INSERT INTO `application_status_history` (`id`, `application_id`, `status_lama`, `status_baru`, `catatan`, `admin_id`, `changed_at`) VALUES
(1, 1, NULL, 'Terkirim', 'Pengajuan berhasil dikirim oleh mahasiswa.', NULL, '2026-10-15 10:15:00'),
(2, 1, 'Terkirim', 'Diterima', 'Lolos pengumuman Beasiswa Prestasi Akademik. Potongan BKS Rp 4.000.000 otomatis diterapkan.', 1, '2026-11-25 09:00:00'),
(3, 2, NULL, 'Terkirim', 'Pengajuan berhasil dikirim oleh mahasiswa.', NULL, '2026-10-18 11:30:00'),
(4, 2, 'Terkirim', 'Diterima', 'Lolos pengumuman Beasiswa Bantuan UKT. Potongan BKS Rp 5.000.000 otomatis diterapkan.', 1, '2026-12-01 09:00:00'),
(5, 3, NULL, 'Terkirim', 'Pengajuan berhasil dikirim oleh mahasiswa.', NULL, '2026-10-20 09:00:00'),
(6, 3, 'Terkirim', 'Diterima', 'Lolos pengumuman Beasiswa Prestasi Akademik. Potongan BKS Rp 4.000.000 otomatis diterapkan.', 1, '2026-11-25 09:00:00'),
(7, 4, NULL, 'Terkirim', 'Pengajuan berhasil dikirim oleh mahasiswa.', NULL, '2026-11-06 14:20:00'),
(8, 4, 'Terkirim', 'Sedang Ditinjau', 'Berkas sertifikat kejuaraan sedang diverifikasi oleh pembina UKM.', 1, '2026-11-10 10:00:00'),
(9, 5, NULL, 'Terkirim', 'Pengajuan berhasil dikirim oleh mahasiswa.', NULL, '2026-10-22 08:45:00'),
(10, 5, 'Terkirim', 'Diterima', 'Lolos pengumuman Beasiswa Bantuan UKT. Potongan BKS Rp 5.000.000 otomatis diterapkan.', 1, '2026-12-01 09:00:00')
ON DUPLICATE KEY UPDATE `status_baru`=`status_baru`;

-- 6. Insert BKS Deductions (Potongan BKS otomatis untuk mahasiswa yang Diterima)
INSERT INTO `bks_deductions` (`id`, `user_id`, `application_id`, `scholarship_id`, `nominal_potongan`, `status_pencairan`, `keterangan`, `created_at`) VALUES
(1, 2, 1, 1, 4000000, 'Dipotong ke BKS', 'Potongan otomatis dari Beasiswa Prestasi Akademik Unggulan 2026/2027', '2026-11-25 09:00:00'),
(2, 3, 2, 2, 5000000, 'Dipotong ke BKS', 'Potongan otomatis dari Beasiswa Bantuan UKT & Afirmasi Biaya Hidup', '2026-12-01 09:00:00'),
(3, 4, 3, 1, 4000000, 'Dipotong ke BKS', 'Potongan otomatis dari Beasiswa Prestasi Akademik Unggulan 2026/2027', '2026-11-25 09:00:00'),
(4, 6, 5, 2, 5000000, 'Dipotong ke BKS', 'Potongan otomatis dari Beasiswa Bantuan UKT & Afirmasi Biaya Hidup', '2026-12-01 09:00:00'),
(5, 9, 8, 1, 4000000, 'Dipotong ke BKS', 'Potongan otomatis dari Beasiswa Prestasi Akademik Unggulan 2026/2027', '2026-11-25 09:00:00'),
(6, 10, 9, 2, 5000000, 'Dipotong ke BKS', 'Potongan otomatis dari Beasiswa Bantuan UKT & Afirmasi Biaya Hidup', '2026-12-01 09:00:00')
ON DUPLICATE KEY UPDATE `nominal_potongan`=`nominal_potongan`;
