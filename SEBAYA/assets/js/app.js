// assets/js/app.js - SEBAYA Interactive Client Script

document.addEventListener('DOMContentLoaded', function () {
    // 1. File input validation: Max 2MB and allowed extensions (PDF, JPG, JPEG, PNG)
    const fileInputs = document.querySelectorAll('input[type="file"].validate-file');
    fileInputs.forEach(input => {
        input.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;

            const maxSize = 2 * 1024 * 1024; // 2MB as per BR-03
            const allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
            const ext = file.name.split('.').pop().toLowerCase();

            if (!allowedExtensions.includes(ext)) {
                alert(`Format file tidak diizinkan! File "${file.name}" memiliki ekstensi .${ext}. Mohon unggah dokumen berformat PDF, JPG, atau PNG.`);
                this.value = '';
                return;
            }

            if (file.size > maxSize) {
                const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
                alert(`Ukuran file "${file.name}" terlalu besar (${sizeMB} MB). Maksimal ukuran file yang diizinkan adalah 2.00 MB.`);
                this.value = '';
                return;
            }
        });
    });

    // 2. Auto dismiss alerts after 6 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alertEl => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
            if (bsAlert) bsAlert.close();
        }, 6000);
    });

    // 3. Confirm Delete / Status change buttons
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    confirmButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            const message = this.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // 4. Live search on table if present
    const tableSearch = document.getElementById('tableSearchInput');
    if (tableSearch) {
        tableSearch.addEventListener('keyup', function () {
            const query = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('.searchable-table tbody tr');
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }

    // 5. Initialize Hero Scholarship Carousel (Auto-slide to the right every 10 seconds / 10000ms)
    const heroCarouselEl = document.getElementById('heroScholarshipCarousel');
    if (heroCarouselEl && typeof bootstrap !== 'undefined') {
        const carousel = new bootstrap.Carousel(heroCarouselEl, {
            interval: 10000,
            ride: 'carousel',
            pause: 'hover',
            wrap: true
        });
        carousel.cycle();
    }
});

