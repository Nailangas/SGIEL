/**
 * SGIEL - Sistema de Diseño Institucional Fotosíntesis
 * Controlador UI Maestro y Componentes Reutilizables
 * Jardín Maternal "Rayito de Luz" & Huerta Educativa — Fundación "Esperanza de Luz"
 */
(function() {
    'use strict';

    // =========================================================================
    // 1. SISTEMA DE NOTIFICACIONES TOAST (showToast)
    // =========================================================================
    function getToastContainer() {
        var container = document.getElementById('sgiel-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'sgiel-toast-container';
            container.setAttribute('aria-live', 'polite');
            container.setAttribute('role', 'region');
            container.setAttribute('aria-label', 'Notificaciones del sistema');
            document.body.appendChild(container);
        }
        return container;
    }

    window.showToast = function(message, type, duration) {
        type = type || 'info';
        duration = duration || 3800;

        var container = getToastContainer();
        var toast = document.createElement('div');
        toast.className = 'sgiel-toast sgiel-toast-' + type;

        var iconClass = 'fa-solid fa-circle-info';
        if (type === 'success') iconClass = 'fa-solid fa-circle-check';
        else if (type === 'error') iconClass = 'fa-solid fa-circle-xmark';
        else if (type === 'warning') iconClass = 'fa-solid fa-triangle-exclamation';

        toast.innerHTML = '<i class="' + iconClass + '" style="font-size: 1.15rem; flex-shrink: 0;"></i>' +
                          '<div style="flex: 1; line-height: 1.35;">' + escapeHtml(message) + '</div>' +
                          '<button type="button" aria-label="Cerrar notificación" style="background: transparent; border: none; color: inherit; opacity: 0.7; cursor: pointer; padding: 2px 6px; margin: 0; font-size: 0.9rem; border-radius: 4px;">&times;</button>';

        var closeBtn = toast.querySelector('button');
        if (closeBtn) {
            closeBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                dismissToast(toast);
            });
        }

        container.appendChild(toast);

        var timer = setTimeout(function() {
            dismissToast(toast);
        }, duration);

        toast.addEventListener('mouseenter', function() { clearTimeout(timer); });
        toast.addEventListener('mouseleave', function() {
            timer = setTimeout(function() { dismissToast(toast); }, 1500);
        });
    };

    function dismissToast(toast) {
        if (!toast || toast.classList.contains('dismissing')) return;
        toast.classList.add('dismissing');
        toast.style.animation = 'sgielToastOut 0.25s cubic-bezier(0.4, 0, 1, 1) forwards';
        setTimeout(function() {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 260);
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function copyText(text, onSuccess, onError) {
        var value = String(text || '');
        if (!value) return;
        function fallbackCopy() {
            try {
                var ta = document.createElement('textarea');
                ta.value = value;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                var ok = document.execCommand('copy');
                document.body.removeChild(ta);
                if (ok && typeof onSuccess === 'function') onSuccess();
                else if (!ok && typeof onError === 'function') onError();
            } catch (err) {
                if (typeof onError === 'function') onError(err);
            }
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(value).then(function() {
                if (typeof onSuccess === 'function') onSuccess();
            }).catch(fallbackCopy);
        } else {
            fallbackCopy();
        }
    }

    // =========================================================================
    // 2. BOTÓN DE OJITO ANIMADO REUTILIZABLE (.sgiel-eye-toggle)
    // =========================================================================
    function createEyeSvg(isOpen) {
        var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.classList.add('sgiel-eye-svg');

        if (isOpen) {
            // Ojo Abierto
            svg.innerHTML = '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" class="eye-lid"/>' +
                            '<circle cx="12" cy="12" r="3" class="eye-pupil" fill="currentColor"/>';
        } else {
            // Ojo Cerrado / Tachado
            svg.innerHTML = '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" class="eye-pupil"/>' +
                            '<path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" class="eye-lid"/>' +
                            '<path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" class="eye-lid"/>' +
                            '<line x1="2" y1="2" x2="22" y2="22" class="eye-strike" stroke-width="2.2"/>';
        }
        return svg;
    }

    function initEyeToggles() {
        // Buscar campos de contraseña
        var passwordInputs = document.querySelectorAll('input[type="password"], input[data-sgiel-password]');
        passwordInputs.forEach(function(input) {
            // Verificar si ya tiene el toggle adjunto
            if (input.dataset.sgielEyeReady === 'true') return;

            var parent = input.parentElement;
            if (!parent) return;

            // Verificar si hay un botón viejo tipo 👁️ para reemplazarlo
            var existingButtons = parent.querySelectorAll('button[type="button"]');
            var oldBtn = null;
            existingButtons.forEach(function(b) {
                if (b.textContent.includes('👁') || (b.getAttribute('aria-label') || '').toLowerCase().includes('contraseña')) {
                    oldBtn = b;
                }
            });

            var toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'sgiel-eye-toggle';
            toggleBtn.title = 'Mostrar u ocultar contraseña';
            toggleBtn.setAttribute('aria-label', 'Mostrar contraseña');
            toggleBtn.appendChild(createEyeSvg(false));

            toggleBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var isCurrentlyPassword = (input.type === 'password');
                input.type = isCurrentlyPassword ? 'text' : 'password';

                toggleBtn.innerHTML = '';
                toggleBtn.appendChild(createEyeSvg(isCurrentlyPassword));
                toggleBtn.setAttribute('aria-label', isCurrentlyPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
                input.focus();
            });

            if (oldBtn) {
                parent.replaceChild(toggleBtn, oldBtn);
            } else {
                // Asegurar que el contenedor sea position: relative
                var computed = window.getComputedStyle(parent);
                if (computed.position === 'static') {
                    parent.style.position = 'relative';
                }
                parent.appendChild(toggleBtn);
            }

            input.dataset.sgielEyeReady = 'true';
        });
    }

    // =========================================================================
    // 3. TABLAS: PAGINACIÓN LOCAL Y ACCIONES EN LOTE
    // =========================================================================
    window.SgielTables = {
        applyPageSize: function(tableSelector, size) {
            var num = parseInt(size, 10);
            if (!num || num < 1) return;
            var table = document.querySelector(tableSelector);
            if (!table) return;
            var rows = table.querySelectorAll('tbody tr');
            rows.forEach(function(row, index) {
                row.style.display = (index < num) ? '' : 'none';
            });
        },

        initBatchSelection: function(config) {
            var checkAll = document.getElementById(config.checkAllId);
            var batchBar = document.getElementById(config.batchBarId);
            var counter = document.getElementById(config.counterId);
            var clearBtn = document.getElementById(config.clearBtnId);
            var copyDniBtn = document.getElementById(config.copyDniBtnId);
            var itemChecks = document.querySelectorAll(config.itemCheckSelector);

            if (!checkAll || !itemChecks.length) return;

            function updateBatchBar() {
                var checked = document.querySelectorAll(config.itemCheckSelector + ':checked');
                var count = checked.length;

                if (counter) counter.textContent = count;
                if (batchBar) {
                    batchBar.style.display = (count > 0) ? 'flex' : 'none';
                }
                checkAll.checked = (count === itemChecks.length && count > 0);
                checkAll.indeterminate = (count > 0 && count < itemChecks.length);
            }

            checkAll.addEventListener('change', function() {
                itemChecks.forEach(function(chk) {
                    chk.checked = checkAll.checked;
                });
                updateBatchBar();
            });

            itemChecks.forEach(function(chk) {
                chk.addEventListener('change', updateBatchBar);
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function() {
                    itemChecks.forEach(function(chk) { chk.checked = false; });
                    checkAll.checked = false;
                    checkAll.indeterminate = false;
                    updateBatchBar();
                });
            }

            if (copyDniBtn) {
                copyDniBtn.addEventListener('click', function() {
                    var dnis = [];
                    var checked = document.querySelectorAll(config.itemCheckSelector + ':checked');
                    checked.forEach(function(chk) {
                        var dni = chk.dataset.dni || chk.value;
                        if (dni && !dnis.includes(dni)) dnis.push(dni);
                    });
                    if (dnis.length) {
                        copyText(dnis.join(', '), function() {
                            window.showToast('¡' + dnis.length + ' DNIs copiados al portapapeles!', 'success');
                        });
                    }
                });
            }
        }
    };

    // =========================================================================
    // 5. FRASES ROTATIVAS DIARIAS DE LA HUERTA Y JARDÍN
    // =========================================================================
    var BOTANICAL_QUOTES = [
        "Sembrar en la huerta y acompañar en la sala es lo mismo: dar luz, agua limpia y tiempo para crecer.",
        "Cada niño florece a su propio ritmo cuando la tierra que lo abraza es cálida y segura.",
        "En el cuidado amoroso de las primeras infancias germina el porvenir de toda nuestra comunidad.",
        "La paciencia del sembrador es la sabiduría de la educadora.",
        "Raíces firmes para sostener la vida; brotes tiernos para abrazar el sol.",
        "El juego en la huerta es el abono más fértil para el aprendizaje temprano.",
        "Cuidar la huerta nos enseña el valor de esperar, regar y celebrar cada brote verde.",
        "Una sonrisa en la sala de lactantes es un rayo de sol que alumbra toda la jornada.",
        "La primera infancia es la primavera de la vida: lo que se siembra con ternura, perdura.",
        "En la diversidad de nuestros brotes y flores reside la belleza del jardín.",
        "Acompañar los primeros pasos es ofrecer una mano firme sin apresurar el andar.",
        "Nutrir con alimentos sanos y afecto sincero es sembrar salud para toda la vida.",
        "El agua limpia y el abrazo oportuno hacen crecer la confianza de los más pequeños.",
        "La tierra fértil de Posadas nos recuerda que con dedicación compartida, todo florece.",
        "Enseñar a cuidar un plantín es enseñar a cuidar a quien camina a nuestro lado.",
        "Las huellas pequeñas de hoy serán los caminos luminosos del mañana.",
        "Dar tiempo de calidad es el mejor fertilizante para el alma infantil.",
        "Cada semilla encierra un bosque; cada infante un universo de posibilidades.",
        "Un espacio seguro y sereno es el mejor refugio para crecer con alegría.",
        "Sembrar valores de solidaridad comunitaria desde los primeros cuarenta y cinco días.",
        "La huerta agroecológica nos enseña que el respeto a la naturaleza empieza en el aula.",
        "Cuidar a quien cuida: nuestro personal voluntario es el corazón protector de la casa.",
        "El ritmo de la naturaleza nos enseña la serenidad que los niños necesitan para aprender.",
        "Proteger a la niñez no es un deber formal: es una promesa de amor con la vida.",
        "Donde hay una sala con cantos y sonrisas, la esperanza de luz se hace presente.",
        "La ternura pedagógica es el puente que transforma cada desafío en crecimiento.",
        "Cada nuevo brote verde en nuestra huerta celebra el esfuerzo compartido de la comunidad.",
        "La nutrición saludable es el cimiento biológico del juego y la alegría infantil.",
        "Acompañar a las familias del Barrio A-4 es tejer una red que abraza el futuro.",
        "En el Jardín Rayito de Luz sabemos que cuidar con devoción es hacer crecer con libertad.",
        "Sembrar, cuidar, cosechar y compartir: el ciclo virtuoso de nuestra huerta comunitaria."
    ];

    function initFooterQuotes() {
        var targets = document.querySelectorAll('#daily-botanical-quote, .js-daily-botanical-quote');
        if (!targets.length) return;
        var day = new Date().getDate(); // 1 al 31
        var idx = (day - 1) % BOTANICAL_QUOTES.length;
        var quoteText = '“' + BOTANICAL_QUOTES[idx] + '”';
        targets.forEach(function(el) {
            el.textContent = quoteText;
        });
    }

    // =========================================================================
    // 6. BARRA DE NAVEGACIÓN Y MENÚS DESPLEGABLES GLASSMORPHISM
    // =========================================================================
    function initNavDropdowns() {
        var navItems = document.querySelectorAll('.op-nav-system .nav-item');
        if (!navItems.length) return;
        var isSidebarNav = !!document.querySelector('.app-shell .site-navigation');

        function alignDropdown(item) {
            if (isSidebarNav) return;
            var dropdown = item.querySelector('.nav-dropdown-content');
            if (!dropdown) return;
            dropdown.classList.remove('nav-dropdown-content--align-right');
            var rect = item.getBoundingClientRect();
            var vw = window.innerWidth || document.documentElement.clientWidth;
            var estimatedWidth = Math.max(dropdown.offsetWidth || 0, 250);
            if (rect.left + estimatedWidth > vw - 12 && rect.right - estimatedWidth >= 8) {
                dropdown.classList.add('nav-dropdown-content--align-right');
            }
        }

        function closeAllDropdowns() {
            navItems.forEach(function(item) {
                item.classList.remove('is-open');
                if (!isSidebarNav) item.classList.add('is-closed');
                var btn = item.querySelector('.nav-item-btn[aria-haspopup="true"], button.nav-item-btn');
                if (btn) {
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        navItems.forEach(function(item) {
            var dropdown = item.querySelector('.nav-dropdown-content');
            var btn = item.querySelector('button.nav-item-btn');

            if (!dropdown || !btn) return;

            btn.setAttribute('aria-haspopup', 'true');
            if (isSidebarNav && item.classList.contains('active')) {
                item.classList.add('is-open');
                btn.setAttribute('aria-expanded', 'true');
            } else if (!btn.hasAttribute('aria-expanded')) {
                btn.setAttribute('aria-expanded', 'false');
            }

            if (!isSidebarNav) {
                // Sincronizar hover con alineación de viewport
                item.addEventListener('mouseenter', function() {
                    item.classList.remove('is-closed');
                    alignDropdown(item);
                });
            }

            // Click para alternar apertura/cierre sin desync con hover
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                var isOpen = item.classList.contains('is-open');
                closeAllDropdowns();

                if (!isOpen) {
                    item.classList.remove('is-closed');
                    alignDropdown(item);
                    item.classList.add('is-open');
                    btn.setAttribute('aria-expanded', 'true');
                }
            });

            if (!isSidebarNav) {
                // Al salir el cursor del ítem, limpiar estados
                item.addEventListener('mouseleave', function() {
                    item.classList.remove('is-closed');
                    item.classList.remove('is-open');
                    btn.setAttribute('aria-expanded', 'false');
                });

                // Al salir el foco por teclado, limpiar is-closed para permitir reabrir con Tab
                item.addEventListener('focusout', function(e) {
                    if (!item.contains(e.relatedTarget)) {
                        item.classList.remove('is-closed');
                        item.classList.remove('is-open');
                        btn.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            // Navegación con flechas dentro del desplegable
            item.addEventListener('keydown', function(e) {
                if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(e.key)) return;
                var links = Array.prototype.slice.call(dropdown.querySelectorAll('a[href], button[data-consultant-open]:not(:disabled)'));
                if (!links.length) return;
                if (e.target === btn && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
                    e.preventDefault();
                    closeAllDropdowns();
                    item.classList.remove('is-closed');
                    alignDropdown(item);
                    item.classList.add('is-open');
                    btn.setAttribute('aria-expanded', 'true');
                    (e.key === 'ArrowDown' ? links[0] : links[links.length - 1]).focus();
                    return;
                }
                var idx = links.indexOf(e.target);
                if (idx === -1) return;
                e.preventDefault();
                if (e.key === 'ArrowDown') links[(idx + 1) % links.length].focus();
                else if (e.key === 'ArrowUp') links[(idx - 1 + links.length) % links.length].focus();
                else if (e.key === 'Home') links[0].focus();
                else if (e.key === 'End') links[links.length - 1].focus();
            });
        });

        // Cerrar al hacer clic fuera
        document.addEventListener('click', function(e) {
            var isInsideNav = false;
            navItems.forEach(function(item) {
                if (item.contains(e.target)) {
                    isInsideNav = true;
                }
            });
            if (!isInsideNav) {
                closeAllDropdowns();
            }
        });

        // Cerrar con la tecla Escape devolviendo el foco al botón del menú
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' || e.key === 'Esc') {
                var activeEl = document.activeElement;
                var triggerBtn = null;
                var anyOpen = false;
                navItems.forEach(function(item) {
                    if (item.classList.contains('is-open') || item.matches(':hover') || item.matches(':focus-within')) {
                        anyOpen = true;
                        if (activeEl && item.contains(activeEl)) {
                            triggerBtn = item.querySelector('button.nav-item-btn');
                        }
                    }
                });
                if (anyOpen) {
                    closeAllDropdowns();
                    if (triggerBtn && activeEl !== triggerBtn) {
                        triggerBtn.focus();
                    }
                }
            }
        });
    }

    // =========================================================================
    // 7. POSICIONAMIENTO AUTOMÁTICO DE TOOLTIPS (.sgiel-tooltip-wrapper)
    // =========================================================================
    function initTooltips(root) {
        var scope = root || document;
        var wrappers = scope.querySelectorAll('.sgiel-tooltip-wrapper');
        if (!wrappers.length) return;
        wrappers.forEach(function(wrapper) {
            if (wrapper.dataset.sgielTooltipBound === '1') return;
            var content = wrapper.querySelector('.sgiel-tooltip-content');
            if (!content) return;
            wrapper.dataset.sgielTooltipBound = '1';
            var reposition = function() {
                wrapper.classList.remove('sgiel-tooltip-wrapper--right');
                var rect = wrapper.getBoundingClientRect();
                var vw = window.innerWidth || document.documentElement.clientWidth;
                if (rect.left + 170 > vw - 16) {
                    wrapper.classList.add('sgiel-tooltip-wrapper--right');
                }
            };
            wrapper.addEventListener('mouseenter', reposition);
            wrapper.addEventListener('focusin', reposition);
        });
    }

    // =========================================================================
    // 8. MODAL GLOBAL REUTILIZABLE (window.SGIELModal)
    // =========================================================================
    var modalLastTrigger = null;
    var modalBound = false;

    function getModalEls() {
        return {
            backdrop: document.getElementById('sgiel-global-modal-backdrop'),
            dialog: document.getElementById('sgiel-global-modal'),
            title: document.getElementById('sgiel-modal-title'),
            subtitle: document.getElementById('sgiel-modal-subtitle'),
            badge: document.getElementById('sgiel-modal-badge'),
            body: document.getElementById('sgiel-modal-body'),
            footer: document.getElementById('sgiel-modal-footer')
        };
    }

    function bindModalEvents() {
        if (modalBound) return;
        var els = getModalEls();
        if (!els.backdrop || !els.dialog) return;
        modalBound = true;

        els.backdrop.addEventListener('click', function(e) {
            if (e.target === els.backdrop || e.target.closest('[data-sgiel-modal-close], [data-modal-close]')) {
                closeGlobalModal();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (!els.backdrop.classList.contains('is-open')) return;
            if (e.key === 'Escape' || e.key === 'Esc') {
                closeGlobalModal();
            } else if (e.key === 'Tab') {
                var controls = Array.prototype.filter.call(els.dialog.querySelectorAll('a[href], area[href], button, input, select, textarea, iframe, [tabindex], [contenteditable="true"]'), function(el) {
                    return el.tabIndex >= 0 && !el.matches(':disabled') && el.getClientRects().length && window.getComputedStyle(el).visibility === 'visible';
                });
                var first = controls[0], last = controls[controls.length - 1];
                if (!first) {
                    e.preventDefault();
                    els.dialog.focus();
                } else if (e.shiftKey && (document.activeElement === first || !els.dialog.contains(document.activeElement) || document.activeElement === els.dialog)) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && (document.activeElement === last || !els.dialog.contains(document.activeElement))) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });
    }

    function injectModalCsrf(container, csrfValue) {
        if (!container || !csrfValue) return;
        container.querySelectorAll('form').forEach(function(form) {
            var method = (form.getAttribute('method') || 'get').toLowerCase();
            if (method !== 'post') return;
            var existing = form.querySelector('input[name="csrf"]');
            if (!existing) {
                var hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'csrf';
                hidden.value = csrfValue;
                form.insertBefore(hidden, form.firstChild);
            } else if (!existing.value) {
                existing.value = csrfValue;
            }
        });
    }

    function openGlobalModal(options) {
        options = options || {};
        bindModalEvents();
        var els = getModalEls();
        if (!els.backdrop || !els.dialog) return;

        if (!els.backdrop.classList.contains('is-open')) {
            modalLastTrigger = document.activeElement;
        }
        els.title.textContent = options.title || 'Detalle';

        els.dialog.classList.remove('glass-modal--md', 'glass-modal--lg', 'glass-modal--xl');
        var size = options.size === 'lg' ? 'lg' : (options.size === 'xl' ? 'xl' : 'md');
        els.dialog.classList.add('glass-modal--' + size);

        if (options.subtitle) {
            els.subtitle.textContent = options.subtitle;
            els.subtitle.hidden = false;
        } else {
            els.subtitle.textContent = '';
            els.subtitle.hidden = true;
        }

        if (options.badge) {
            if (typeof options.badge === 'string') {
                els.badge.className = 'glass-modal__badge';
                els.badge.textContent = options.badge;
            } else {
                els.badge.className = options.badge.className || 'glass-modal__badge';
                els.badge.textContent = options.badge.text || '';
            }
            els.badge.hidden = !els.badge.textContent;
        } else {
            els.badge.textContent = '';
            els.badge.className = 'glass-modal__badge';
            els.badge.hidden = true;
        }

        els.body.innerHTML = options.bodyHtml || '';

        if (options.footerHtml) {
            els.footer.innerHTML = options.footerHtml;
            els.footer.hidden = false;
        } else {
            els.footer.innerHTML = '';
            els.footer.hidden = true;
        }

        var csrfTokenVal = els.backdrop.getAttribute('data-csrf') || '';
        injectModalCsrf(els.dialog, csrfTokenVal);
        initTooltips(els.dialog);

        els.backdrop.classList.add('is-open');
        els.backdrop.setAttribute('aria-hidden', 'false');
        document.body.classList.add('sgiel-modal-open');
        void els.backdrop.offsetWidth;
        els.dialog.focus();
    }

    function closeGlobalModal() {
        var els = getModalEls();
        if (!els.backdrop) return;
        els.backdrop.classList.remove('is-open');
        els.backdrop.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('sgiel-modal-open');
        if (modalLastTrigger && typeof modalLastTrigger.focus === 'function') {
            modalLastTrigger.focus();
        }
        modalLastTrigger = null;
    }

    window.SGIELModal = {
        open: openGlobalModal,
        close: closeGlobalModal
    };

    // =========================================================================
    // 8B. MODAL UNIFICADO DE OPCIONES PDF (VER / IMPRIMIR / DESCARGAR)
    // =========================================================================
    function buildPdfVariantUrl(rawUrl, mode) {
        try {
            var u = new URL(rawUrl, window.location.origin);
            if (mode === 'inline') {
                u.searchParams.delete('download');
                u.searchParams.set('inline', '1');
            } else {
                u.searchParams.delete('inline');
                u.searchParams.set('download', '1');
            }
            return u.pathname + u.search + u.hash;
        } catch (err) {
            var sep = rawUrl.indexOf('?') === -1 ? '?' : '&';
            return mode === 'inline' ? (rawUrl + sep + 'inline=1') : (rawUrl + sep + 'download=1');
        }
    }

    window.openPdfOptionsModal = function(title, pdfUrl, scopeNote) {
        if (!pdfUrl) return;
        var inlineUrl = buildPdfVariantUrl(pdfUrl, 'inline');
        var downloadUrl = buildPdfVariantUrl(pdfUrl, 'download');
        var docTitle = title || 'Documento Oficial PDF';
        var scopeHtml = scopeNote
            ? '<div class="sgiel-pdf-scope-note"><i class="fa-solid fa-filter" aria-hidden="true"></i> <span>' + escapeHtml(scopeNote) + '</span></div>'
            : '';

        var bodyHtml =
            '<div style="display:flex;flex-direction:column;gap:0.75rem;">' +
                scopeHtml +
                '<iframe id="sgiel-pdf-preview-iframe" class="sgiel-pdf-preview-frame" src="' + escapeHtml(inlineUrl) + '" title="Vista previa PDF A4"></iframe>' +
                '<p style="margin:0;font-size:0.8rem;color:var(--text-muted);text-align:center;">' +
                    '<i class="fa-solid fa-circle-info"></i> Documento institucional A4 foliado. Puede abrirlo en una pestaña nueva, imprimirlo directamente o descargarlo.' +
                '</p>' +
            '</div>';

        var footerHtml =
            '<span class="audit-compliance-seal">' +
                '<i class="fa-solid fa-shield-halved"></i> Resguardo Institucional · Ley N° 25.326' +
            '</span>' +
            '<div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">' +
                '<a href="' + escapeHtml(inlineUrl) + '" target="_blank" rel="noopener noreferrer" class="btn btn-secondary" style="margin:0;text-decoration:none;padding:0.48rem 0.9rem;font-size:0.84rem;">' +
                    '<i class="fa-solid fa-up-right-from-square"></i> Ver en pestaña nueva' +
                '</a>' +
                '<button type="button" id="sgiel-pdf-print-btn" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#ffffff;padding:0.48rem 0.95rem;font-size:0.84rem;">' +
                    '<i class="fa-solid fa-print"></i> Imprimir' +
                '</button>' +
                '<a href="' + escapeHtml(downloadUrl) + '" download class="btn btn-accent" style="margin:0;background:#4A235A;color:#ffffff;text-decoration:none;padding:0.48rem 0.95rem;font-size:0.84rem;">' +
                    '<i class="fa-solid fa-file-arrow-down"></i> Descargar PDF' +
                '</a>' +
                '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;padding:0.48rem 0.85rem;font-size:0.84rem;">Cerrar</button>' +
            '</div>';

        openGlobalModal({
            title: docTitle,
            subtitle: 'Fundación "Esperanza de Luz" — Jardín Maternal "Rayito de Luz" · Formato A4',
            badge: 'PDF Oficial A4',
            size: 'xl',
            bodyHtml: bodyHtml,
            footerHtml: footerHtml
        });

        var printBtn = document.getElementById('sgiel-pdf-print-btn');
        if (printBtn) {
            printBtn.addEventListener('click', function() {
                var iframe = document.getElementById('sgiel-pdf-preview-iframe');
                try {
                    if (iframe && iframe.contentWindow) {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                        return;
                    }
                } catch (err) {}
                var w = window.open(inlineUrl, '_blank', 'noopener');
                if (w) {
                    w.addEventListener('load', function() { try { w.print(); } catch (ex) {} });
                }
            });
        }
    };

    document.addEventListener('click', function(e) {
        var trigger = e.target.closest('[data-pdf-modal]');
        if (!trigger) return;
        var url = trigger.getAttribute('data-pdf-url') || trigger.getAttribute('href');
        if (!url) return;
        e.preventDefault();
        var title = trigger.getAttribute('data-pdf-title') || trigger.textContent.trim() || 'Documento Oficial PDF';
        var scopeNote = trigger.getAttribute('data-pdf-scope') || '';
        window.openPdfOptionsModal(title, url, scopeNote);
    });

    // =========================================================================
    // 8C. MODALES REUTILIZABLES COMPARTIDOS (TUTOR EMAIL / HISTORIAL CUSTODIA)
    // =========================================================================
    function openTutorEmailModal(config) {
        config = config || {};
        var formId = config.formId || 'sgiel-tutor-email-form';
        var actionUrl = config.actionUrl || '/tutores/notificar-correo';
        var returnTo = config.returnTo || window.location.pathname;
        var csrfVal = config.csrf || '';
        var subjectPlaceholder = config.subjectPlaceholder || 'Comunicación institucional — Jardín Maternal Rayito de Luz';
        var defaultSubject = config.defaultSubject || '';
        var defaultBody = config.defaultBody || '';
        var tutorEmail = config.tutorEmail || '';
        var rows = config.rows || 5;
        var bannerHtml = config.offerBannerHtml || '';

        var bodyHtml =
            bannerHtml +
            '<form id="' + escapeHtml(formId) + '" method="post" action="' + escapeHtml(actionUrl) + '" style="display:flex;flex-direction:column;gap:0.8rem;">' +
                '<input type="hidden" name="csrf" value="' + escapeHtml(csrfVal) + '">' +
                '<input type="hidden" name="id_tutor" value="' + escapeHtml(config.idTutor || '') + '">' +
                (config.idInfante !== undefined && config.idInfante !== '' ? '<input type="hidden" name="id_infante" value="' + escapeHtml(config.idInfante) + '">' : '') +
                (config.idEspera !== undefined && config.idEspera !== '' ? '<input type="hidden" name="id_espera" value="' + escapeHtml(config.idEspera) + '">' : '') +
                '<input type="hidden" name="return_to" value="' + escapeHtml(returnTo) + '">' +
                '<label style="margin:0;font-weight:600;">Correo electrónico del tutor' +
                    '<input type="email" name="destinatario" maxlength="120" value="' + escapeHtml(tutorEmail) + '" placeholder="tutor@correo.com" required>' +
                '</label>' +
                '<label style="display:flex;align-items:center;gap:0.45rem;font-size:0.85rem;margin:0;cursor:pointer;">' +
                    '<input type="checkbox" name="guardar_email" value="1"' + (!tutorEmail ? ' checked' : '') + '> Guardar/actualizar este correo en la ficha del tutor' +
                '</label>' +
                '<label style="margin:0;font-weight:600;">Asunto' +
                    '<input type="text" name="asunto" maxlength="150" required value="' + escapeHtml(defaultSubject) + '" placeholder="' + escapeHtml(subjectPlaceholder) + '">' +
                '</label>' +
                '<label style="margin:0;font-weight:600;">Mensaje' +
                    '<textarea name="mensaje" rows="' + rows + '" maxlength="2000" required placeholder="Escribí el mensaje para el tutor responsable..." style="width:100%;padding:0.55rem 0.75rem;border:1.5px solid var(--border);border-radius:var(--radius);font-family:inherit;font-size:0.92rem;">' + escapeHtml(defaultBody) + '</textarea>' +
                '</label>' +
            '</form>';

        var footerHtml =
            '<button type="submit" form="' + escapeHtml(formId) + '" class="btn btn-primary" style="margin:0;"><i class="fa-solid fa-paper-plane mr-1"></i> Enviar Correo</button>' +
            '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cancelar</button>';

        openGlobalModal({
            title: config.title || ('Enviar Correo al Tutor — ' + (config.tutorName || 'Responsable')),
            subtitle: config.subtitle || 'Notificación institucional vía SMTP (SGIEL)',
            badge: config.badge || 'Correo',
            size: 'md',
            bodyHtml: bodyHtml,
            footerHtml: footerHtml
        });
    }

    document.addEventListener('click', function(e) {
        var histBtn = e.target.closest('.btn-assignment-history');
        if (!histBtn) return;
        var d;
        try { d = JSON.parse(histBtn.getAttribute('data-assign-history') || '{}'); } catch (err) { return; }
        var versions = Array.isArray(d.versions) ? d.versions : [];
        var html = versions.length
            ? versions.map(function(v) {
                var antName = v.anterior ? (v.anterior.auxiliar_nombre || ('Auxiliar #' + (v.anterior.id_auxiliar || '-'))) : '';
                var postName = v.posterior ? (v.posterior.auxiliar_nombre || ('Auxiliar #' + (v.posterior.id_auxiliar || '-'))) : '';
                var before = v.anterior ? (escapeHtml(antName) + ' · ' + escapeHtml(v.anterior.estado_cobertura || '-')) : 'Sin asignación previa';
                var after = v.posterior ? (escapeHtml(postName) + ' · ' + escapeHtml(v.posterior.estado_cobertura || '-')) : '-';
                var actorLabel = v.usuario ? escapeHtml(v.usuario) : ('Usuario #' + escapeHtml(v.id_usuario || '-'));
                return '<section style="border:1px solid var(--border);background:var(--surface-alt);border-radius:10px;padding:0.75rem;margin-bottom:0.7rem;">' +
                    '<div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.4rem;margin-bottom:0.4rem;">' +
                        '<strong>Versión ' + escapeHtml(v.version) + '</strong>' +
                        '<span style="font-size:0.78rem;color:var(--text-muted);">' + escapeHtml(v.capturado_en) + ' · ' + actorLabel + ' (' + escapeHtml(v.origen) + ')</span>' +
                    '</div>' +
                    '<div style="font-size:0.84rem;"><strong>Antes:</strong> ' + before + '<br><strong>Después:</strong> ' + after + '</div>' +
                '</section>';
            }).join('')
            : '<p style="margin:0;color:var(--text-muted);">No hay cambios versionados registrados para esta asignación todavía.</p>';
        openGlobalModal({
            title: 'Historial de Custodia — ' + (d.room || 'Sala'),
            subtitle: (d.fecha || '') + ' · Turno ' + (d.turno === 'Manana' ? 'Mañana' : (d.turno || '')),
            badge: versions.length + ' versión(es)',
            bodyHtml: html,
            footerHtml: '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
        });
    });

    // =========================================================================
    // 9. INICIALIZACIÓN GLOBAL AL CARGAR EL DOM
    // =========================================================================
    document.addEventListener('DOMContentLoaded', function() {
        initEyeToggles();
        initFooterQuotes();
        initNavDropdowns();
        initTooltips();
        bindModalEvents();
    });

    // Exponer API global
    window.SgielUI = {
        escapeHtml: escapeHtml,
        copyText: copyText,
        openTutorEmailModal: openTutorEmailModal,
        initEyeToggles: initEyeToggles,
        initFooterQuotes: initFooterQuotes,
        initNavDropdowns: initNavDropdowns,
        initTooltips: initTooltips,
        showToast: window.showToast,
        modal: window.SGIELModal
    };
})();


document.addEventListener('DOMContentLoaded', function () {
    var pills = document.querySelectorAll('.assignment-filter-pill');
    var cards = document.querySelectorAll('.assignment-board .assignment-room');
    var counter = document.getElementById('assignment-filter-counter');
    var emptyMsg = document.getElementById('assignment-filter-empty');
    var total = cards.length;
    if (!pills.length || !cards.length) return;
    pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            var filter = pill.getAttribute('data-coverage-filter') || 'all';
            pills.forEach(function (p) { p.classList.remove('is-active'); });
            pill.classList.add('is-active');
            var visible = 0;
            cards.forEach(function (card) {
                var show = filter === 'all' || card.getAttribute('data-coverage-status') === filter;
                card.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            if (counter) counter.textContent = 'Mostrando ' + visible + ' de ' + total + ' salas';
            if (emptyMsg) emptyMsg.style.display = visible === 0 ? 'block' : 'none';
        });
    });
});
