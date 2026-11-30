// SGIEL - Gestor de Tema Institucional "Fotosíntesis" (Modo Claro / Modo Oscuro) con Persistencia
(function() {
    'use strict';

    // Configuración de Tailwind CSS (offline / preflight: false / prefix: 'tw-')
    if (typeof window !== 'undefined') {
        window.tailwind = window.tailwind || {};
        window.tailwind.config = {
            darkMode: 'class',
            corePlugins: { preflight: false },
            prefix: 'tw-',
            important: false,
            theme: {
                extend: {
                    colors: {
                        ginura: {
                            forest: '#1E4D2B',
                            forestDark: '#14361E',
                            purple: '#4A235A',
                            purpleHover: '#633078',
                            purpleSoft: '#F5EEF8',
                            bg: '#F8F9FA'
                        }
                    }
                }
            }
        };
    }

    function getPreferredTheme() {
        var stored = localStorage.getItem('sgiel-theme');
        if (stored === 'dark' || stored === 'light') return stored;
        return 'light'; // Por defecto, Modo Claro institucional Ginura (#F6F4F9)
    }

    function applyTheme(theme) {
        var isDark = (theme === 'dark');
        document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
        if (isDark) {
            document.documentElement.classList.add('dark', 'dark-mode');
            if (document.body) {
                document.body.classList.add('dark', 'dark-mode');
            }
        } else {
            document.documentElement.classList.remove('dark', 'dark-mode');
            if (document.body) {
                document.body.classList.remove('dark', 'dark-mode');
            }
        }

        var btn = document.getElementById('theme-toggle-btn');
        var icon = document.getElementById('theme-icon');
        var label = document.getElementById('theme-label');

        if (btn) {
            btn.setAttribute('aria-label', isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        }
        if (icon && label) {
            icon.className = isDark ? 'fa-solid fa-sun text-amber-300' : 'fa-solid fa-moon';
            label.textContent = isDark ? 'Modo Claro' : 'Modo Oscuro';
        } else if (btn) {
            btn.innerHTML = isDark
                ? '<i id="theme-icon" class="fa-solid fa-sun text-amber-300" aria-hidden="true"></i> <span id="theme-label">Modo Claro</span>'
                : '<i id="theme-icon" class="fa-solid fa-moon" aria-hidden="true"></i> <span id="theme-label">Modo Oscuro</span>';
        }
    }

    // Fallback ligero para alternancia de visibilidad de contraseña (reemplazado por sgiel-ui.js)
    window.togglePasswordVisibility = function(inputId, btn) {
        var input = document.getElementById(inputId);
        if (!input) return;
        var isPassword = (input.type === 'password');
        input.type = isPassword ? 'text' : 'password';
        if (btn) {
            var icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);
            }
            var txt = isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña';
            btn.setAttribute('aria-label', txt);
            btn.setAttribute('title', txt);
        }
    };

    // Aplicar de inmediato para evitar destellos (FOUC)
    var current = getPreferredTheme();
    document.documentElement.setAttribute('data-theme', current);
    if (current === 'dark') {
        document.documentElement.classList.add('dark', 'dark-mode');
    }

    document.addEventListener('DOMContentLoaded', function() {
        applyTheme(getPreferredTheme());
    });

    window.toggleTheme = function() {
        var isDark = document.documentElement.classList.contains('dark') || (document.body && document.body.classList.contains('dark-mode'));
        var newTheme = isDark ? 'light' : 'dark';
        localStorage.setItem('sgiel-theme', newTheme);
        applyTheme(newTheme);
    };

    window.toggleDarkMode = window.toggleTheme;
})();
