(() => {
    const root = document.documentElement;
    const toggle = document.getElementById('themeToggle');
    const savedTheme = localStorage.getItem('lapoo-theme');
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;

    function applyTheme(theme) {
        root.setAttribute('data-bs-theme', theme);
        if (toggle) {
            const icon = toggle.querySelector('.theme-icon');
            if (icon) {
                icon.classList.toggle('bi-sun-fill', theme === 'dark');
                icon.classList.toggle('bi-moon-fill', theme !== 'dark');
            }
            toggle.setAttribute('aria-label', theme === 'dark' ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
        }
    }

    applyTheme(savedTheme || (prefersDark ? 'dark' : 'light'));
    if (toggle) {
        toggle.addEventListener('click', () => {
            const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            localStorage.setItem('lapoo-theme', next);
            applyTheme(next);
        });
    }

    // Cegah pengiriman form tanpa sengaja saat tombol Enter ditekan pada kontrol tertentu.
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (event) => {
            if (!window.confirm(el.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?')) event.preventDefault();
        });
    });
})();
