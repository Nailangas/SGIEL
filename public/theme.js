// SGIEL - Gestor de Tema Institucional "Fotosíntesis" (Modo Claro / Modo Oscuro) con Persistencia
(function() {
    'use strict';

    // Configuración de Tailwind CSS (offline / preflight: false / prefix: 'tw-')
    if (typeof window !== 'undefined') {
        window.tailwind = window.tailwind || {};
        window.tailwind.config = {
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

    async function initPhotosynthesisParticles() {
        if (typeof tsParticles === 'undefined') return;
        var el = document.getElementById('tsparticles-bg');
        if (!el) return;

        var isDark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark-mode');
        var particleColors = isDark
            ? ['#FDE047', '#C084FC', '#34D399', '#FBBF24']
            : ['#D97706', '#7E22CE', '#059669', '#EAB308'];

        try {
            await tsParticles.load('tsparticles-bg', {
                fpsLimit: 60,
                particles: {
                    number: { value: 36, density: { enable: true, area: 900 } },
                    color: { value: particleColors },
                    shape: { type: ['circle'] },
                    opacity: {
                        value: { min: 0.18, max: 0.55 },
                        animation: { enable: true, speed: 0.8, sync: false }
                    },
                    size: {
                        value: { min: 2, max: 5.5 },
                        animation: { enable: true, speed: 1.5, sync: false }
                    },
                    move: {
                        enable: true,
                        speed: 0.65,
                        direction: 'top',
                        random: true,
                        straight: false,
                        outModes: { default: 'out' }
                    }
                },
                interactivity: {
                    detectsOn: 'window',
                    events: {
                        resize: true
                    }
                },
                detectRetina: true
            });
        } catch (e) {
            // tsParticles graceful fallback
        }
    }

    function applyTheme(theme) {
        var isDark = (theme === 'dark');
        if (isDark) {
            document.documentElement.classList.add('dark');
            document.documentElement.classList.add('dark-mode');
            if (document.body) {
                document.body.classList.add('dark');
                document.body.classList.add('dark-mode');
            }
        } else {
            document.documentElement.classList.remove('dark');
            document.documentElement.classList.remove('dark-mode');
            if (document.body) {
                document.body.classList.remove('dark');
                document.body.classList.remove('dark-mode');
            }
        }

        var btn = document.getElementById('theme-toggle-btn');
        if (btn) {
            btn.innerHTML = isDark ? '☀️ Modo Claro' : '🌙 Modo Oscuro';
            btn.setAttribute('aria-label', isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
        }

        var icon = document.getElementById('theme-icon');
        var label = document.getElementById('theme-label');
        if (icon) {
            icon.className = isDark ? 'fa-solid fa-sun text-amber-300' : 'fa-solid fa-moon';
        }
        if (label) {
            label.textContent = isDark ? 'Modo Claro' : 'Modo Oscuro';
        }

        initPhotosynthesisParticles();
    }

    // Alternancia de visibilidad de contraseña (ojito accesible)
    window.togglePasswordVisibility = function(inputId, btn) {
        var input = document.getElementById(inputId);
        if (!input) return;
        var isPassword = (input.type === 'password');
        input.type = isPassword ? 'text' : 'password';

        if (btn) {
            var icon = btn.querySelector('i');
            if (icon) {
                if (isPassword) {
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            }
            var label = isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña';
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
        }
    };

    // Reloj institucional 24hs en vivo
    function updateLiveClock() {
        var el = document.getElementById('live-clock-time');
        if (!el) return;
        var d = new Date();
        var h = String(d.getHours()).padStart(2, '0');
        var m = String(d.getMinutes()).padStart(2, '0');
        var s = String(d.getSeconds()).padStart(2, '0');
        el.textContent = h + ':' + m + ':' + s;
    }
    window.updateLiveClock = updateLiveClock;

    // Aplicar de inmediato para evitar destellos
    var current = getPreferredTheme();
    if (current === 'dark') {
        document.documentElement.classList.add('dark');
        document.documentElement.classList.add('dark-mode');
    }

    document.addEventListener('DOMContentLoaded', function() {
        applyTheme(getPreferredTheme());
        updateLiveClock();
        setInterval(updateLiveClock, 1000);
    });

    window.toggleTheme = function() {
        var isDark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark-mode');
        var newTheme = isDark ? 'light' : 'dark';
        localStorage.setItem('sgiel-theme', newTheme);
        applyTheme(newTheme);
    };

    window.toggleDarkMode = window.toggleTheme;
    window.initPhotosynthesisParticles = initPhotosynthesisParticles;
})();
