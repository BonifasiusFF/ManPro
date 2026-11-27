<?php
// includes/footer.php - Global Footer
?>
</main>

<footer class="mt-5">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
            <div class="col-lg-5 col-md-6">
                <h5 class="text-white fw-bold d-flex align-items-center gap-2 mb-3">
                    <span class="badge bg-primary"><i class="bi bi-mortarboard-fill"></i> SEBAYA</span>
                </h5>
                <p class="text-light-emphasis small mb-3">
                    <strong>Sistem Elektronik Beasiswa & Bantuan Biaya</strong> adalah portal terpadu administrasi beasiswa universitas yang memudahkan mahasiswa menemukan peluang pendanaan studi dan membantu pengelola memverifikasi berkas secara transparan.
                </p>
                <div class="text-light-emphasis small">
                    <p class="mb-1"><i class="bi bi-geo-alt me-2 text-primary"></i> Gedung Rektorat Lt. 2, Biro Kemahasiswaan & Alumni</p>
                    <p class="mb-0"><i class="bi bi-envelope me-2 text-primary"></i> beasiswa@sebaya.ac.id | (021) 789-0123</p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Tautan Cepat</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                    <li><a href="<?= BASE_URL ?>/index.php"><i class="bi bi-chevron-right me-1"></i> Beranda</a></li>
                    <?php if (is_logged_in()): ?>
                        <li><a href="<?= BASE_URL ?>/scholarships.php"><i class="bi bi-chevron-right me-1"></i> Katalog Beasiswa</a></li>
                    <?php else: ?>
                        <li><a href="<?= BASE_URL ?>/login.php"><i class="bi bi-chevron-right me-1"></i> Masuk Akun</a></li>
                        <li><a href="<?= BASE_URL ?>/register.php"><i class="bi bi-chevron-right me-1"></i> Pendaftaran Mahasiswa</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="col-lg-4 col-md-12">
                <h6 class="text-white fw-semibold mb-3">Tentang Tim Proyek</h6>
                <div class="bg-dark bg-opacity-25 p-3 rounded-3 border border-secondary border-opacity-25 small text-light-emphasis">
                    <div class="mb-2">
                        <strong class="text-white">Bonifasius Frith Farandy</strong><br>
                        <span class="text-muted">PM, System Analyst, Backend & Database Lead</span>
                    </div>
                    <div>
                        <strong class="text-white">Theresa Immanuela Silitonga</strong><br>
                        <span class="text-muted">UI/UX Designer, Frontend Lead</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="pt-3 text-center small text-light-emphasis">
            <p class="mb-0">&copy; 2026 - 2027 SEBAYA (Sistem Elektronik Beasiswa & Bantuan Biaya). Dikembangkan untuk Manajemen Proyek Sistem Informasi.</p>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>

</body>
</html>

