(function () {
    const STORAGE_KEY = 'mpp-c45-theme';

    function getPreferredTheme() {
        const saved = window.localStorage.getItem(STORAGE_KEY);
        if (saved === 'dark' || saved === 'light') {
            return saved;
        }
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function syncToggleButtons(theme) {
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            const isDark = theme === 'dark';
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            btn.setAttribute(
                'aria-label',
                isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'
            );
            btn.setAttribute(
                'title',
                isDark ? 'Mode terang' : 'Mode gelap'
            );
        });
    }

    function applyTheme(theme, withAnimation) {
        const next = theme === 'dark' ? 'dark' : 'light';
        const root = document.documentElement;

        if (withAnimation) {
            root.classList.add('theme-animate');
        }

        root.setAttribute('data-bs-theme', next);
        root.setAttribute('data-theme', next);
        syncToggleButtons(next);

        if (withAnimation) {
            window.clearTimeout(applyTheme._timer);
            applyTheme._timer = window.setTimeout(function () {
                root.classList.remove('theme-animate');
            }, 400);
        }
    }

    function toggleTheme() {
        const current = document.documentElement.getAttribute('data-bs-theme') === 'dark'
            ? 'dark'
            : 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        window.localStorage.setItem(STORAGE_KEY, next);
        applyTheme(next, true);
    }

    applyTheme(getPreferredTheme(), false);

    document.addEventListener('DOMContentLoaded', function () {
        applyTheme(getPreferredTheme(), false);
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.addEventListener('click', toggleTheme);
        });
    });

    window.MPPTheme = {
        apply: applyTheme,
        toggle: toggleTheme,
        get: getPreferredTheme
    };
})();
