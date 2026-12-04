<?php
// index.php - P-01: Beranda Utama SEBAYA (Modern UI/UX Revamped)
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'Beranda - Portal Beasiswa Universitas';

$db = get_db();

// Ambil program beasiswa aktif yang paling mendekati masa tutup pendaftaran
$todayStr = date('Y-m-d');
$stmt = $db->prepare("
    SELECT * FROM scholarships 
    WHERE status_publikasi = 'dipublikasikan' 
      AND tanggal_tutup >= :today
    ORDER BY tanggal_tutup ASC, id ASC 
    LIMIT 3
");
$stmt->execute([':today' => $todayStr]);
$featuredScholarships = $stmt->fetchAll();

// Ambil statistik ringkas
$statsQuery = $db->query("
    SELECT 
        (SELECT COUNT(*) FROM scholarships WHERE status_publikasi = 'dipublikasikan') as total_programs,
        (SELECT COALESCE(SUM(kuota), 0) FROM scholarships WHERE status_publikasi = 'dipublikasikan') as total_kuota,
        (SELECT COUNT(*) FROM applications) as total_applicants,
        (SELECT COUNT(*) FROM applications WHERE status = 'Diterima') as total_accepted
");
$stats = $statsQuery->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner Modern -->
<section class="hero-section">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="d-inline-flex align-items-center gap-2 bg-white bg-opacity-10 border border-white border-opacity-20 px-3 py-2 rounded-pill small mb-4 shadow-sm">
                    <span class="badge bg-warning text-dark fw-bold px-2 py-1"><i class="bi bi-mortarboard-fill"></i> SEBAYA</span>
                    <span class="text-white-50">Sistem Elektronik Beasiswa & Bantuan Biaya</span>
                </div>

                <h1 class="display-4 fw-extrabold text-white mb-3" style="line-height: 1.18;">
                    Raih Masa Depan Gemilang dengan <span class="text-warning">Beasiswa Kampus</span>
                </h1>
                
                <p class="lead text-white-50 mb-4" style="line-height: 1.6; max-width: 600px;">
                    Portal terpadu universitas untuk mempermudah pencarian beasiswa, pendaftaran daring, unggah berkas administrasi, dan pemantauan status seleksi secara transparan.
                </p>

                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= BASE_URL ?>/scholarships.php" class="btn btn-warning btn-lg px-4 py-3 fw-bold shadow">
                        <i class="bi bi-search me-2"></i> Jelajahi Program Beasiswa
                    </a>
                    <?php if (!is_logged_in()): ?>
                        <a href="<?= BASE_URL ?>/register.php" class="btn btn-outline-light btn-lg px-4 py-3 fw-semibold">
                            <i class="bi bi-person-plus me-2"></i> Daftar Akun Mahasiswa
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/my_applications.php" class="btn btn-outline-light btn-lg px-4 py-3 fw-semibold">
                            <i class="bi bi-journal-text me-2"></i> Pengajuan Saya
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Horizontal Quick Stats Strip -->
                <div class="stats-strip mt-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="text-center flex-fill py-1">
                        <div class="fw-extrabold text-warning fs-5 lh-1"><?= (int)$stats['total_programs'] ?></div>
                        <small class="text-white-50" style="font-size: 0.78rem;">Program Aktif</small>
                    </div>
                    <div class="vr bg-white bg-opacity-25 my-auto" style="height: 28px;"></div>
                    <div class="text-center flex-fill py-1">
                        <div class="fw-extrabold text-warning fs-5 lh-1"><?= (int)$stats['total_kuota'] ?></div>
                        <small class="text-white-50" style="font-size: 0.78rem;">Kuota Penerima</small>
                    </div>
                    <div class="vr bg-white bg-opacity-25 my-auto" style="height: 28px;"></div>
                    <div class="text-center flex-fill py-1">
                        <div class="fw-extrabold text-warning fs-5 lh-1"><?= (int)$stats['total_applicants'] ?></div>
                        <small class="text-white-50" style="font-size: 0.78rem;">Pengajuan Masuk</small>
                    </div>
                    <div class="vr bg-white bg-opacity-25 my-auto" style="height: 28px;"></div>
                    <div class="text-center flex-fill py-1">
                        <div class="fw-extrabold text-warning fs-5 lh-1"><?= (int)$stats['total_accepted'] ?></div>
                        <small class="text-white-50" style="font-size: 0.78rem;">Mahasiswa Diterima</small>
                    </div>
                </div>
            </div>
            
            <!-- Hero Auto-Slide Carousel (10 Seconds Interval) -->
            <div class="col-lg-5">
                <div id="heroScholarshipCarousel" class="carousel slide hero-carousel shadow-lg" data-bs-ride="carousel" data-bs-interval="10000" data-bs-pause="hover">
                    <!-- Carousel Indicators -->
                    <div class="carousel-indicators">
                        <button type="button" data-bs-target="#heroScholarshipCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
                        <button type="button" data-bs-target="#heroScholarshipCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
                        <button type="button" data-bs-target="#heroScholarshipCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
                        <button type="button" data-bs-target="#heroScholarshipCarousel" data-bs-slide-to="3" aria-label="Slide 4"></button>
                    </div>

                    <!-- Carousel Slides -->
                    <div class="carousel-inner">
                        <!-- Slide 1 -->
                        <div class="carousel-item active" data-bs-interval="10000">
                            <img src="<?= BASE_URL ?>/assets/img/slider/slide1_prestasi.jpg" alt="Beasiswa Prestasi Akademik">
                            <div class="carousel-caption-overlay">
                                <span class="badge bg-warning text-dark mb-2 fw-bold">
                                    <i class="bi bi-award-fill me-1"></i> Prestasi Unggulan
                                </span>
                                <h5 class="fw-bold text-white mb-1">Dukungan Studi Mahasiswa Berprestasi</h5>
                                <p class="small text-white-50 mb-0">Raih beasiswa penuh dan pembiayaan semester untuk talenta akademik terbaik universitas.</p>
                            </div>
                        </div>

                        <!-- Slide 2 -->
                        <div class="carousel-item" data-bs-interval="10000">
                            <img src="<?= BASE_URL ?>/assets/img/slider/slide2_kelulusan.jpg" alt="Bantuan Biaya UKT & Afirmasi">
                            <div class="carousel-caption-overlay">
                                <span class="badge bg-success mb-2 fw-bold">
                                    <i class="bi bi-mortarboard-fill me-1"></i> Bantuan UKT & Afirmasi
                                </span>
                                <h5 class="fw-bold text-white mb-1">Kuliah Lancar Tanpa Kendala Finansial</h5>
                                <p class="small text-white-50 mb-0">Bantuan keringanan biaya kuliah dan biaya hidup bagi mahasiswa yang membutuhkan.</p>
                            </div>
                        </div>

                        <!-- Slide 3 -->
                        <div class="carousel-item" data-bs-interval="10000">
                            <img src="<?= BASE_URL ?>/assets/img/slider/slide3_riset.jpg" alt="Hibah Riset & Inovasi Skripsi">
                            <div class="carousel-caption-overlay">
                                <span class="badge bg-primary mb-2 fw-bold">
                                    <i class="bi bi-lightbulb-fill me-1"></i> Hibah Riset & Inovasi
                                </span>
                                <h5 class="fw-bold text-white mb-1">Pendanaan Riset Tugas Akhir</h5>
                                <p class="small text-white-50 mb-0">Bantuan pendanaan proyek penelitian aplikatif, laboratorium, dan publikasi ilmiah bereputasi.</p>
                            </div>
                        </div>

                        <!-- Slide 4 -->
                        <div class="carousel-item" data-bs-interval="10000">
                            <img src="<?= BASE_URL ?>/assets/img/slider/slide4_kegiatan.jpg" alt="Bakat, Seni & Olahraga Kampus">
                            <div class="carousel-caption-overlay">
                                <span class="badge bg-danger mb-2 fw-bold">
                                    <i class="bi bi-trophy-fill me-1"></i> Bakat & Talenta Kampus
                                </span>
                                <h5 class="fw-bold text-white mb-1">Apresiasi Juara Seni & Olahraga</h5>
                                <p class="small text-white-50 mb-0">Apresiasi beasiswa istimewa bagi mahasiswa berprestasi di kancah kejuaraan daerah dan nasional.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Carousel Controls (Previous / Next to Right) -->
                    <button class="carousel-control-prev hero-carousel-control ms-3" type="button" data-bs-target="#heroScholarshipCarousel" data-bs-slide="prev" aria-label="Slide Sebelumnya">
                        <i class="bi bi-chevron-left fs-5 text-white"></i>
                    </button>
                    <button class="carousel-control-next hero-carousel-control me-3" type="button" data-bs-target="#heroScholarshipCarousel" data-bs-slide="next" aria-label="Slide Selanjutnya">
                        <i class="bi bi-chevron-right fs-5 text-white"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Program Beasiswa Paling Mendekati Masa Tutup -->
<section class="container py-5 my-3">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
        <div>
            <span class="text-danger fw-bold text-uppercase small" style="letter-spacing: 1px;">
                <i class="bi bi-hourglass-split me-1"></i> Segera Berakhir
            </span>
            <h2 class="fw-bold mb-1 text-dark">Beasiswa Mendekati Masa Tutup</h2>
            <p class="text-muted small mb-0">Program beasiswa aktif yang batas waktu pendaftarannya paling dekat.</p>
        </div>
        <a href="<?= BASE_URL ?>/scholarships.php" class="btn btn-outline-sebaya btn-sm px-3">
            Lihat Semua Program <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <?php if (!empty($featuredScholarships)): ?>
        <?php
        $todayDate = new DateTimeImmutable($todayStr);
        $mostUrgent = $featuredScholarships[0];
        $urgentCloseDate = new DateTimeImmutable(date('Y-m-d', strtotime($mostUrgent['tanggal_tutup'])));
        $urgentDaysLeft = (int)$todayDate->diff($urgentCloseDate)->format('%r%a');
        $urgentCountdownText = $urgentDaysLeft === 0 ? 'Tutup Hari Ini!' : "Sisa {$urgentDaysLeft} Hari Lagi";
        ?>
        <!-- Sorotan Beasiswa Paling Mendekati Tutup -->
        <div class="card card-sebaya border-0 shadow-sm p-4 mb-4" style="background: linear-gradient(135deg, #fff7ed 0%, #ffffff 55%, #eff6ff 100%); border-left: 5px solid #f59e0b !important;">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-danger text-white px-3 py-2">
                            <i class="bi bi-alarm-fill me-1"></i> Paling Mendekati Masa Tutup
                        </span>
                        <span class="badge bg-warning text-dark px-3 py-2 fw-bold">
                            <i class="bi bi-clock-history me-1"></i> <?= e($urgentCountdownText) ?>
                        </span>
                        <span class="badge-category">
                            <i class="bi bi-tag-fill"></i> <?= e($mostUrgent['kategori']) ?>
                        </span>
                    </div>
                    <h4 class="fw-bold text-primary mb-1">
                        <a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $mostUrgent['id'] ?>" class="text-decoration-none text-primary">
                            <?= e($mostUrgent['nama_program']) ?>
                        </a>
                    </h4>
                    <p class="text-muted small mb-2">
                        <i class="bi bi-building me-1"></i> <?= e($mostUrgent['penyelenggara']) ?>
                        &bull; <i class="bi bi-cash-stack text-success ms-1 me-1"></i> <strong><?= e($mostUrgent['nominal_bantuan'] ?: 'Sesuai Ketentuan') ?></strong>
                        &bull; <i class="bi bi-people text-primary ms-1 me-1"></i> Kuota <?= (int)$mostUrgent['kuota'] ?> Mahasiswa
                    </p>
                    <p class="text-secondary small mb-0">
                        <i class="bi bi-calendar-event-fill text-danger me-1"></i> Batas akhir pendaftaran: <strong class="text-danger"><?= format_date($mostUrgent['tanggal_tutup']) ?></strong>
                        <?php if (!empty($mostUrgent['tanggal_pengumuman'])): ?>
                            &bull; <i class="bi bi-megaphone-fill text-primary ms-1 me-1"></i> Pengumuman: <strong class="text-primary"><?= format_date($mostUrgent['tanggal_pengumuman']) ?></strong>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $mostUrgent['id'] ?>" class="btn btn-primary-sebaya px-4 py-3 fw-bold">
                        <i class="bi bi-send-fill me-2"></i> Ajukan Sebelum Tutup
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <?php if (!empty($featuredScholarships)): ?>
            <?php foreach ($featuredScholarships as $idx => $item): ?>
                <?php
                $closeDate = new DateTimeImmutable(date('Y-m-d', strtotime($item['tanggal_tutup'])));
                $daysLeft = (int)$todayDate->diff($closeDate)->format('%r%a');
                if ($daysLeft === 0) {
                    $countdownLabel = 'Tutup Hari Ini!';
                    $countdownClass = 'bg-danger text-white';
                } elseif ($daysLeft <= 7) {
                    $countdownLabel = "Sisa {$daysLeft} Hari";
                    $countdownClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                } elseif ($daysLeft <= 30) {
                    $countdownLabel = "Sisa {$daysLeft} Hari";
                    $countdownClass = 'bg-warning-subtle text-dark border border-warning-subtle';
                } else {
                    $countdownLabel = "Sisa {$daysLeft} Hari";
                    $countdownClass = 'bg-success-subtle text-success border border-success-subtle';
                }
                ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card card-sebaya h-100 d-flex flex-column p-4 border-0">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                            <span class="badge-category">
                                <i class="bi bi-tag-fill"></i> <?= e($item['kategori']) ?>
                            </span>
                            <span class="badge <?= $countdownClass ?>">
                                <i class="bi bi-clock me-1"></i> <?= e($countdownLabel) ?>
                            </span>
                        </div>

                        <h5 class="fw-bold text-primary mb-2">
                            <a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $item['id'] ?>" class="text-decoration-none text-primary">
                                <?= e($item['nama_program']) ?>
                            </a>
                        </h5>
                        <p class="text-muted small mb-3">
                            <i class="bi bi-building me-1"></i> Penyelenggara: <?= e($item['penyelenggara']) ?>
                        </p>
                        
                        <p class="text-secondary small mb-3 flex-grow-1" style="line-height: 1.6;">
                            <?= e(mb_strimwidth($item['deskripsi'], 0, 130, '...')) ?>
                        </p>

                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <span class="badge bg-light text-dark border small fw-normal">
                                <i class="bi bi-clock-history text-primary me-1"></i><?= e($item['durasi_beasiswa'] ?? '1 Semester') ?>
                            </span>
                            <?php if ((int)($item['bisa_double'] ?? 0) === 1): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle small fw-normal">
                                    <i class="bi bi-layers-fill me-1"></i>Bisa Double Funding
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle small fw-normal">
                                    <i class="bi bi-shield-lock-fill me-1"></i>Tidak Bisa Double
                                </span>
                            <?php endif; ?>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle small fw-normal">
                                <i class="bi bi-bank me-1"></i><?= ($item['metode_pencairan'] ?? 'potong_bks') === 'potong_bks' ? 'Potong BKS' : 'Transfer Pribadi' ?>
                            </span>
                        </div>

                        <div class="p-3 bg-light rounded-3 small text-muted mb-4 border border-light-subtle">
                            <div class="d-flex justify-content-between mb-1">
                                <span><i class="bi bi-cash-stack text-success me-1"></i> Bantuan:</span>
                                <strong class="text-dark"><?= e($item['nominal_bantuan'] ?: 'Sesuai Ketentuan') ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span><i class="bi bi-people text-primary me-1"></i> Kuota:</span>
                                <strong class="text-dark"><?= (int)$item['kuota'] ?> Mahasiswa</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><i class="bi bi-megaphone text-info me-1"></i> Pengumuman:</span>
                                <strong class="text-dark"><?= !empty($item['tanggal_pengumuman']) ? format_date($item['tanggal_pengumuman']) : 'Menunggu Konfirmasi' ?></strong>
                            </div>
                        </div>

                        <div class="pt-3 border-top d-flex justify-content-between align-items-center mt-auto">
                            <small class="<?= $idx === 0 || $daysLeft <= 7 ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                <i class="bi bi-calendar3 me-1"></i> Tutup: <?= format_date($item['tanggal_tutup']) ?>
                            </small>
                            <a href="<?= BASE_URL ?>/scholarship_detail.php?id=<?= $item['id'] ?>" class="btn btn-primary-sebaya btn-sm px-3">
                                Detail & Ajukan <i class="bi bi-chevron-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info text-center py-4 rounded-4">
                    Saat ini belum ada program beasiswa yang sedang dibuka pendaftarannya.
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Alur Pendaftaran Modern Step Cards -->
<section class="bg-white py-5 border-top border-bottom">
    <div class="container py-3">
        <div class="text-center mx-auto mb-5" style="max-width: 650px;">
            <span class="text-primary fw-bold text-uppercase small" style="letter-spacing: 1px;">Transparan & Terstruktur</span>
            <h2 class="fw-bold text-dark">Alur Pengajuan Beasiswa di SEBAYA</h2>
            <p class="text-muted">Pengajuan beasiswa dilakukan sepenuhnya secara daring, memudahkan mahasiswa dan verifikator dalam pemeriksaan berkas.</p>
        </div>

        <div class="row g-4 text-center">
            <div class="col-md-3">
                <div class="p-4 rounded-4 h-100 border border-light-subtle shadow-sm bg-light bg-opacity-50">
                    <div class="rounded-3 text-white d-inline-flex align-items-center justify-content-center mb-3 shadow" style="background: var(--primary-gradient); width: 56px; height: 56px; font-size: 1.4rem; font-weight: bold;">
                        1
                    </div>
                    <h5 class="fw-bold mb-2">Pilih Program</h5>
                    <p class="text-muted small mb-0">Cari beasiswa prestasi, bantuan UKT, atau riset yang sesuai dengan kriteria Anda.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-4 rounded-4 h-100 border border-light-subtle shadow-sm bg-light bg-opacity-50">
                    <div class="rounded-3 text-white d-inline-flex align-items-center justify-content-center mb-3 shadow" style="background: var(--primary-gradient); width: 56px; height: 56px; font-size: 1.4rem; font-weight: bold;">
                        2
                    </div>
                    <h5 class="fw-bold mb-2">Isi Data & Unggah</h5>
                    <p class="text-muted small mb-0">Lengkapi data akademik, motivasi studi, dan berkas wajib (KTM, transkrip, SKTM maks 2MB).</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-4 rounded-4 h-100 border border-light-subtle shadow-sm bg-light bg-opacity-50">
                    <div class="rounded-3 text-white d-inline-flex align-items-center justify-content-center mb-3 shadow" style="background: var(--primary-gradient); width: 56px; height: 56px; font-size: 1.4rem; font-weight: bold;">
                        3
                    </div>
                    <h5 class="fw-bold mb-2">Verifikasi Berkas</h5>
                    <p class="text-muted small mb-0">Tim pengelola memeriksa keabsahan dokumen dan melakukan seleksi kelayakan berkas.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-4 rounded-4 h-100 border border-light-subtle shadow-sm bg-light bg-opacity-50">
                    <div class="rounded-3 text-white d-inline-flex align-items-center justify-content-center mb-3 shadow" style="background: var(--gold-gradient); width: 56px; height: 56px; font-size: 1.4rem; font-weight: bold;">
                        4
                    </div>
                    <h5 class="fw-bold mb-2">Pantau Status & Hasil</h5>
                    <p class="text-muted small mb-0">Pantau proses verifikasi secara *real-time* hingga pengumuman penerima beasiswa resmi.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to action Section -->
<section class="container py-5 my-4 text-center">
    <div class="p-5 rounded-5 text-white shadow-lg position-relative overflow-hidden" style="background: linear-gradient(135deg, #091a38 0%, #0f2b5c 50%, #1e40af 100%);">
        <h2 class="display-6 fw-bold mb-3">Siap Mengajukan Beasiswa Sekarang?</h2>
        <p class="lead text-white-50 mb-4 mx-auto" style="max-width: 650px;">
            Dapatkan bantuan biaya pendidikan dan penghargaan atas prestasi akademikmu. Daftarkan diri Anda dan kirimkan berkas pengajuan sebelum tenggat waktu berakhir.
        </p>
        <div class="d-flex justify-content-center gap-3">
            <a href="<?= BASE_URL ?>/scholarships.php" class="btn btn-warning btn-lg px-4 py-3 fw-bold">
                <i class="bi bi-search me-2"></i> Cari Program Beasiswa
            </a>
            <?php if (!is_logged_in()): ?>
                <a href="<?= BASE_URL ?>/register.php" class="btn btn-outline-light btn-lg px-4 py-3">
                    <i class="bi bi-person-plus me-2"></i> Buat Akun Mahasiswa
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
