-- SEBAYA: Seed Data untuk Demo dan Pengujian

USE `db_sebaya`;

-- 1. Insert Users (Admin & Mahasiswa)
-- Password untuk admin: 'admin123'
-- Password untuk mahasiswa: 'mhs123'
INSERT INTO `users` (`id`, `nama_lengkap`, `email`, `password_hash`, `role`, `nim`, `fakultas`, `prodi`, `no_hp`, `status_akun`) VALUES
(1, 'Administrator Beasiswa SEBAYA', 'admin@sebaya.ac.id', '$2y$10$PpmG6gY2TWU038XJYeqHbeCT91AK3aKaKb8COXyHJgL.d9GNEER7C', 'admin', 'ADM-001', 'Biro Kemahasiswaan & Alumni', 'Layanan Beasiswa', '081234567890', 'aktif'),
(2, 'Budi Pratama Wijaya', 'mahasiswa@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '230101001', 'Fakultas Ilmu Komputer', 'Teknik Informatika', '081298765431', 'aktif'),
(3, 'Siti Nurhaliza', 'siti@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '230101002', 'Fakultas Ekonomi dan Bisnis', 'Manajemen', '081398765432', 'aktif'),
(4, 'Rian Kusuma Dewa', 'rian@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '220101015', 'Fakultas Teknik', 'Teknik Elektro', '081498765433', 'aktif'),
(5, 'Amanda Putri Maharani', 'amanda@sebaya.ac.id', '$2y$10$xrrtq71XwzOmb4jv07yEZeAWzqSwBCAMJOrBSvMBaj.Hidk7XjZsS', 'mahasiswa', '210101008', 'Fakultas Ilmu Budaya', 'Sastra Inggris', '081598765434', 'aktif')
ON DUPLICATE KEY UPDATE `email`=`email`;

-- 2. Insert Scholarships
INSERT INTO `scholarships` (`id`, `nama_program`, `penyelenggara`, `kategori`, `deskripsi`, `persyaratan`, `dokumen_wajib`, `kuota`, `nominal_bantuan`, `tanggal_buka`, `tanggal_tutup`, `tanggal_pengumuman`, `status_publikasi`, `created_by`) VALUES
(1, 'Beasiswa Prestasi Akademik Unggulan 2026/2027', 'Biro Kemahasiswaan Universitas', 'Prestasi', 
'Program beasiswa prestasi akademik ditujukan bagi mahasiswa aktif berprestasi tinggi yang memiliki integritas dan kontribusi akademik istimewa untuk mendukung kelancaran studi sarjana dan vokasi.',
'1. Mahasiswa aktif jenjang S1/D4 minimal semester 3 dan maksimal semester 7.\n2. Indeks Prestasi Kumulatif (IPK) minimal 3.50 skala 4.00.\n3. Tidak sedang menerima beasiswa atau bantuan biaya pendidikan dari instansi/perusahaan lain.\n4. Aktif dalam organisasi kampus atau memiliki karya ilmiah/prestasi kejuaraan minimal tingkat universitas.',
'Transkrip Nilai Terakhir (disahkan fakultas)\nKartu Tanda Mahasiswa (KTM) & KTP\nSertifikat Prestasi/Penghargaan Akademik\nSurat Pernyataan Tidak Sedang Menerima Beasiswa Lain',
50, 'Rp 4.000.000 / Semester', '2026-11-01', '2026-12-31', '2027-01-28', 'dipublikasikan', 1),

(2, 'Beasiswa Bantuan UKT & Afirmasi Biaya Hidup', 'Kementerian Pendidikan & Universitas SEBAYA', 'Bantuan Biaya', 
'Beasiswa bantuan biaya pendidikan khusus bagi mahasiswa aktif dari keluarga dengan keterbatasan ekonomi namun memiliki potensi akademik baik untuk menjamin kelangsungan studi tanpa kendala finansial.',
'1. Mahasiswa aktif jenjang Sarjana (S1) atau Diploma (D3/D4) semua semester berjalan.\n2. IPK minimal 3.00.\n3. Pendapatan gabungan orang tua/wali tidak melebihi Rp 4.000.000 atau Rp 750.000 per anggota keluarga.\n4. Memiliki Surat Keterangan Tidak Mampu (SKTM) dari Kelurahan/Desa atau bukti kepemilikan KIP/PKH.',
'Scan Kartu Tanda Mahasiswa (KTM)\nSurat Keterangan Tidak Mampu (SKTM) / KIP / PKH\nSlip Gaji Orang Tua / Surat Keterangan Penghasilan RT/RW\nKartu Keluarga (KK)\nRekening Listrik/PBB Bulan Terakhir',
100, 'Pembebasan UKT 100% + Rp 700.000/bln', '2026-11-05', '2027-01-15', '2027-02-07', 'dipublikasikan', 1),

(3, 'Beasiswa Riset Tugas Akhir & Inovasi Sains', 'Lembaga Penelitian dan Pengabdian Masyarakat (LPPM)', 'Riset', 
'Bantuan dana hibah riset dan penulisan skripsi/tugas akhir bagi mahasiswa tingkat akhir yang mengembangkan riset aplikatif, inovasi teknologi, atau publikasi bereputasi.',
'1. Mahasiswa semester 7 atau 8 yang telah lulus seminar proposal skripsi/tugas akhir.\n2. IPK minimal 3.25.\n3. Topik riset selaras dengan prioritas penelitian universitas atau pengabdian masyarakat.\n4. Disetujui oleh Dosen Pembimbing Utama.',
'Proposal Skripsi/Tugas Akhir yang telah disetujui\nSurat Rekomendasi Dosen Pembimbing\nTranskrip Nilai Sementara\nRencana Anggaran Biaya (RAB) Penelitian',
30, 'Dana Riset Rp 5.000.000 / Proyek', '2026-11-10', '2027-01-20', '2027-02-11', 'dipublikasikan', 1),

(4, 'Beasiswa Bakat Seni, Olahraga & Keagamaan', 'Yayasan Bakti Kampus Nusantara', 'Bakat Minat', 
'Apresiasi dan dukungan pendidikan bagi mahasiswa bertalenta luar biasa yang telah mengharumkan nama almamater di cabang olahraga, seni tari/musik, karya sastra, atau hafalan kitab suci.',
'1. Mahasiswa aktif maksimal semester 6.\n2. IPK minimal 2.75.\n3. Pernah menjuarai kejuaraan resmi minimal tingkat Kota/Provinsi/Nasional dalam 2 tahun terakhir, atau hafidz Quran minimal 10 juz.',
'KTM & KTP\nSertifikat Juara / Piagam Penghargaan / Ijazah Tahfidz\nTranskrip Nilai\nVideo/Portofolio Karya atau Surat Rekomendasi Pembina UKM',
25, 'Rp 3.500.000 / Semester', '2026-11-01', '2026-12-20', '2027-01-15', 'dipublikasikan', 1),

(5, 'Beasiswa Ikatan Dinas BUMN Industri Digital (Closed/Draft)', 'PT Industri Mandiri Global', 'Ikatan Dinas', 
'Program persiapan beasiswa kepemimpinan dan pelatihan karir langsung dari mitra industri.',
'1. Mahasiswa jurusan IT, SI, Elektro, atau Manajemen Informatika semester 5.\n2. IPK minimal 3.50.',
'Curriculum Vitae (CV)\nTranskrip Nilai\nEssay Motivasi 500 Kata',
15, 'Uang Saku + Pelatihan Industri', '2026-12-01', '2027-02-28', NULL, 'draft', 1)
ON DUPLICATE KEY UPDATE `nama_program`=`nama_program`;

-- 3. Insert Applications
INSERT INTO `applications` (`id`, `user_id`, `scholarship_id`, `ipk`, `semester`, `penghasilan_ortu`, `alasan_pengajuan`, `prestasi_relevan`, `status`, `catatan_admin`, `submitted_at`) VALUES
(1, 2, 1, 3.82, 5, 'Rp 3.500.000 - Rp 5.000.000', 
'Saya bertekad mempertahankan prestasi akademik dan aktif dalam kegiatan pengembangan perangkat lunak kampus. Beasiswa ini akan sangat membantu meringankan pengeluaran orang tua untuk pembelian buku dan sertifikasi kompetensi keahlian.',
'Juara 2 Lomba Competitive Programming Tingkat Nasional 2025; Finalis Gemastik 2024.',
'Sedang Ditinjau', 'Berkas awal telah lengkap, sedang diverifikasi verifikator akademik fakultas.', '2026-11-06 10:15:00'),

(2, 3, 2, 3.45, 3, '< Rp 2.000.000', 
'Keluarga saya mengalami penurunan pendapatan setelah ayah saya pensiun dini. Bantuan UKT ini sangat krusial bagi saya agar dapat terus melanjutkan kuliah tanpa terancam cuti akademik.',
'Juara Harapan Business Case Competition 2025.',
'Perlu Perbaikan', 'Mohon unggah ulang Surat Keterangan Tidak Mampu (SKTM) terbaru yang masih berlaku (tahun 2026) dan berstempel basah kelurahan/desa. Dokumen sebelumnya tidak memiliki cap legalisir.', '2026-11-06 11:30:00'),

(3, 4, 1, 3.90, 7, 'Rp 5.000.000 - Rp 7.500.000', 
'Mengajukan beasiswa untuk pendanaan riset smart energy dan IoT sebelum tugas akhir.',
'Ketua Divisi Robotika Himpunan Mahasiswa Elektro; Publikasi Paper Nasional Sinta 3.',
'Diterima', 'Selamat! Pengajuan Anda telah lolos seleksi administrasi dan berkas telah divalidasi oleh dewan beasiswa.', '2026-11-05 09:00:00'),

(4, 5, 4, 3.10, 5, 'Rp 2.000.000 - Rp 3.500.000', 
'Saya aktif sebagai atlet pencak silat universitas dan telah mewakili kampus di POMDA serta Pekan Olahraga Nasional.',
'Medali Emas POMDA Cabang Pencak Silat Tunggal Putra/Putri 2025.',
'Terkirim', NULL, '2026-11-06 14:20:00')
ON DUPLICATE KEY UPDATE `status`=`status`;

-- 4. Insert Application Documents
INSERT INTO `application_documents` (`id`, `application_id`, `jenis_dokumen`, `nama_file`, `lokasi_file`, `tipe_file`, `ukuran_file`, `uploaded_at`) VALUES
(1, 1, 'Transkrip Nilai Terakhir', 'transkrip_budi_sem4.pdf', 'transkrip_budi_sem4.pdf', 'application/pdf', 412500, '2026-11-06 10:15:00'),
(2, 1, 'KTM & KTP', 'ktm_ktp_budi.pdf', 'ktm_ktp_budi.pdf', 'application/pdf', 285400, '2026-11-06 10:15:00'),
(3, 1, 'Sertifikat Prestasi', 'sertifikat_gemastik.pdf', 'sertifikat_gemastik.pdf', 'application/pdf', 540100, '2026-11-06 10:15:00'),
(4, 2, 'KTM & KTP', 'ktm_siti.pdf', 'ktm_siti.pdf', 'application/pdf', 312000, '2026-11-06 11:30:00'),
(5, 2, 'Surat Keterangan Tidak Mampu (SKTM)', 'sktm_buram_2024.pdf', 'sktm_buram_2024.pdf', 'application/pdf', 189000, '2026-11-06 11:30:00'),
(6, 3, 'Transkrip Nilai Terakhir', 'transkrip_rian.pdf', 'transkrip_rian.pdf', 'application/pdf', 450000, '2026-11-05 09:00:00'),
(7, 4, 'Sertifikat Kejuaraan', 'piagam_pomda_amanda.pdf', 'piagam_pomda_amanda.pdf', 'application/pdf', 620000, '2026-11-06 14:20:00')
ON DUPLICATE KEY UPDATE `nama_file`=`nama_file`;

-- 5. Insert Application Status History
INSERT INTO `application_status_history` (`id`, `application_id`, `status_lama`, `status_baru`, `catatan`, `admin_id`, `changed_at`) VALUES
(1, 1, NULL, 'Terkirim', 'Pengajuan berhasil dikirim oleh mahasiswa.', NULL, '2026-11-06 10:15:00'),
(2, 1, 'Terkirim', 'Sedang Ditinjau', 'Berkas awal telah lengkap, sedang diverifikasi verifikator akademik fakultas.', 1, '2026-11-06 13:00:00'),

(3, 2, NULL, 'Terkirim', 'Pengajuan berhasil dikirim oleh mahasiswa.', NULL, '2026-11-06 11:30:00'),
(4, 2, 'Terkirim', 'Sedang Ditinjau', 'Admin mulai memeriksa berkas ekonomi & SKTM.', 1, '2026-11-06 12:45:00'),
(5, 2, 'Sedang Ditinjau', 'Perlu Perbaikan', 'Mohon unggah ulang Surat Keterangan Tidak Mampu (SKTM) terbaru yang masih berlaku (tahun 2026) dan berstempel basah kelurahan/desa. Dokumen sebelumnya tidak memiliki cap legalisir.', 1, '2026-11-06 13:10:00'),

(6, 3, NULL, 'Terkirim', 'Pengajuan berhasil dikirim oleh mahasiswa.', NULL, '2026-11-05 09:00:00'),
(7, 3, 'Terkirim', 'Sedang Ditinjau', 'Pemeriksaan berkas dan validasi IPK.', 1, '2026-11-05 10:30:00'),
(8, 3, 'Sedang Ditinjau', 'Diterima', 'Selamat! Pengajuan Anda telah lolos seleksi administrasi dan berkas telah divalidasi oleh dewan beasiswa.', 1, '2026-11-05 15:00:00'),

(9, 4, NULL, 'Terkirim', 'Pengajuan berhasil dikirim oleh mahasiswa.', NULL, '2026-11-06 14:20:00')
ON DUPLICATE KEY UPDATE `status_baru`=`status_baru`;

