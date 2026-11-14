// SGIEL - Gestor de Tema (Modo Claro / Modo Oscuro) con Persistencia
(function() {
    function getPreferredTheme() {
        var stored = localStorage.getItem('sgiel-theme');
        if (stored === 'dark' || stored === 'light') return stored;
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function applyTheme(theme) {
        if (theme === 'dark') {
            document.documentElement.classList.add('dark');
            document.body && document.body.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
            document.body && document.body.classList.remove('dark');
        }
        var btn = document.getElementById('theme-toggle-btn');
        if (btn) {
            btn.innerHTML = theme === 'dark' ? '☀️ Modo Claro' : '🌙 Modo Oscuro';
            btn.setAttribute('aria-label', theme === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
        }
    }

    // Aplicar de inmediato para evitar destellos blancos
    var current = getPreferredTheme();
    if (current === 'dark') {
        document.documentElement.classList.add('dark');
    }

    document.addEventListener('DOMContentLoaded', function() {
        applyTheme(getPreferredTheme());
    });

    window.toggleTheme = function() {
        var isDark = document.documentElement.classList.contains('dark');
        var newTheme = isDark ? 'light' : 'dark';
        localStorage.setItem('sgiel-theme', newTheme);
        applyTheme(newTheme);
    };
})();
