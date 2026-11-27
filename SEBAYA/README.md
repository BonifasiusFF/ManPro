# SEBAYA - Sistem Elektronik Beasiswa & Bantuan Biaya

**SEBAYA** adalah sistem informasi berbasis web yang dirancang untuk memusatkan publikasi informasi beasiswa dan bantuan biaya pendidikan universitas, memfasilitasi pengajuan beasiswa serta pengunggahan berkas dokumen secara daring, dan membantu admin pengelola beasiswa memverifikasi administrasi berkas secara transparan, terstruktur, dan akuntabel.

Dikembangkan berdasarkan dokumen **Proposal Proyek SEBAYA 2026** (Mata Kuliah: Manajemen Proyek).

---

## 🚀 Fitur Utama & Kepatuhan Spesifikasi Proposal

Sistem ini mengimplementasikan seluruh kebutuhan fungsional (FR-01 s.d. FR-12) dan peta halaman sistem (Sitemap):

### 🎓 Area Mahasiswa & Pengunjung (P-01 s.d. P-09)
- **P-01: Beranda (`index.php`)**: Hero banner informasi, program beasiswa unggulan, ringkasan statistik (program aktif, kuota, jumlah pemohon, mahasiswa diterima), dan 4 langkah alur pendaftaran.
- **P-02: Registrasi Mahasiswa (`register.php`)**: Pendaftaran akun mahasiswa baru (Nama lengkap, NIM, email, no HP/WhatsApp, Fakultas, Prodi, Password) dengan validasi lengkap.
- **P-03: Masuk Akun (`login.php`)**: Autentikasi dengan pengalihan otomatis sesuai peran (Admin ke dashboard, Mahasiswa ke katalog/pengajuan), disertai tombol pengisian otomatis akun demo.
- **P-04: Katalog Beasiswa (`scholarships.php`)**: Pencarian kata kunci, filter kategori (Prestasi, Bantuan Biaya, Riset, Bakat Minat, Ikatan Dinas), dan filter status tenggat (Masih Buka / Telah Tutup).
- **P-05: Detail Beasiswa (`scholarship_detail.php`)**: Informasi rinci program, deskripsi, persyaratan, berkas wajib, nominal bantuan, kuota, countdown batas waktu, dan tombol aksi cerdas sesuai hak akses & riwayat pelamar.
- **P-06: Formulir Pengajuan (`apply.php`)**: Pengisian data akademik (IPK, semester, kondisi ekonomi), alasan/motivasi, serta pengunggahan berkas (KTM, Transkrip, Surat Pernyataan/SKTM) dengan validasi tipe (PDF, JPG, PNG) dan ukuran maksimal 2.00 MB (**BR-03**).
- **P-07: Pengajuan Saya (`my_applications.php`)**: Daftar pengajuan aktif milik mahasiswa beserta status warna terkini dan catatan ringkas admin.
- **P-08: Detail Status & Catatan (`application_detail.php`)**: Linimasa riwayat status pengajuan (`application_status_history`), catatan resmi tim pemeriksa, berkas yang terunggah, serta **fitur perbaikan dan pengiriman ulang berkas (UC-09 & BR-07)** jika berstatus *Perlu Perbaikan*.
- **P-09: Profil Mahasiswa (`profile.php`)**: Pengaturan data diri mahasiswa dan penggantian kata sandi akun.

### 🛡️ Area Pengelola / Admin (A-01 s.d. A-06)
- **A-01: Dashboard Admin (`admin/index.php`)**: Ringkasan metrik program aktif, total pengajuan masuk, rekapitulasi status pengajuan (Terkirim, Sedang Ditinjau, Perlu Perbaikan, Diterima, Ditolak), serta antrean pengajuan terbaru.
- **A-02: Kelola Program (`admin/scholarships.php`)**: Tabel daftar program beasiswa, jumlah pelamar, kuota, status publikasi, dan aksi cepat.
- **A-03: Form Program Beasiswa (`admin/scholarship_form.php`)**: Formulir tambah dan edit program beasiswa (nama, penyelenggara, kategori, kuota, tanggal buka/tutup, deskripsi, persyaratan, dokumen wajib, status publikasi).
- **A-04: Daftar Pengajuan (`admin/applications.php`)**: Filter per program beasiswa, filter per status administrasi, pencarian nama mahasiswa/NIM, dan tabel verifikasi.
- **A-05 & A-06: Pemeriksaan Pengajuan & Pembaruan Status (`admin/application_review.php`)**: Pemeriksaan detail data pelamar, pratinjau (*preview*) dan unduh berkas secara aman, pembaruan status administrasi disertai input catatan resmi yang otomatis dicatat ke riwayat log perubahan.
- **U-01: Halaman Kesalahan / Hak Akses (`error.php`)**: Tampilan ramah untuk error 403 Forbidden dan 404 Not Found.

---

## 🔒 Implementasi Aturan Bisnis (Business Rules)
1. **BR-01**: Mahasiswa hanya dapat mengajukan program yang berstatus dipublikasikan dan belum melewati tenggat waktu.
2. **BR-02**: Satu mahasiswa hanya memiliki satu pengajuan aktif untuk satu program beasiswa (pemeriksaan `UNIQUE(user_id, scholarship_id)`).
3. **BR-03**: Validasi ekstensi dokumen (PDF, JPG, JPEG, PNG) dan pembatasan ukuran maksimal 2 MB di sisi frontend maupun backend.
4. **BR-04**: Mahasiswa hanya berhak melihat dan mengubah pengajuan miliknya sendiri.
5. **BR-05**: Hanya admin yang berhak memperbarui status pengajuan. Setiap perubahan mencatat admin, waktu, dan catatan ke tabel `application_status_history`.
6. **BR-06**: Status "Diterima" dan "Ditolak" bersifat final pada MVP (formulir dikunci).
7. **BR-07**: Pengajuan "Perlu Perbaikan" dapat diperbaiki dan diunggah ulang dokumennya oleh mahasiswa; setelah dikirim ulang, status otomatis kembali menjadi "Terkirim".
8. **BR-08**: Program yang dinonaktifkan tidak muncul pada katalog publik, namun seluruh data pengajuan lama tetap aman tersimpan.
9. **BR-09**: Password dienkripsi dengan algoritma aman `password_hash()` dan diverifikasi dengan `password_verify()`. Sesi PHP dikelola di sisi server dengan proteksi CSRF.
10. **BR-10**: Dokumen disimpan di direktori tertutup (`uploads/documents/` diproteksi `.htaccess`) dan hanya dapat diakses melalui endpoint terotorisasi `download.php`.

---

## 🔑 Akun Demo untuk Pengujian & Presentasi

| Peran | Alamat Email | Kata Sandi | Keterangan |
|---|---|---|---|
| **Admin** | `admin@sebaya.ac.id` | `admin123` | Pengelola Beasiswa / Biro Kemahasiswaan |
| **Mahasiswa 1** | `mahasiswa@sebaya.ac.id` | `mhs123` | Budi Pratama (Pengajuan "Sedang Ditinjau") |
| **Mahasiswa 2** | `siti@sebaya.ac.id` | `mhs123` | Siti Nurhaliza (Pengajuan "Perlu Perbaikan") |
| **Mahasiswa 3** | `rian@sebaya.ac.id` | `mhs123` | Rian Kusuma Dewa (Pengajuan "Diterima") |
| **Mahasiswa 4** | `amanda@sebaya.ac.id` | `mhs123` | Amanda Putri (Pengajuan baru "Terkirim") |

---

## ⚙️ Cara Menjalankan Sistem di Lingkungan XAMPP

1. **Pastikan Apache dan MySQL Aktif** pada XAMPP Control Panel.
2. Letakkan folder proyek di `c:\xampp\htdocs\SEBAYA`.
3. Inisialisasi database telah otomatis dijalankan melalui skrip `setup_db.php` ke database `db_sebaya`.
   *(Jika ingin mereset ulang database kapan saja, cukup jalankan perintah `php setup_db.php` di terminal).*
4. Buka peramban (browser) dan akses URL:
   ```
   http://localhost/SEBAYA/
   ```
5. Anda dapat langsung menjelajahi katalog beasiswa, masuk menggunakan akun demo di atas, atau mendaftarkan akun mahasiswa baru.

