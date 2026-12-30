(function () {
    var tabs = document.querySelectorAll('[data-dash-tab]');
    var panelD1 = document.getElementById('dash-panel-d1');
    var panelD2 = document.getElementById('dash-panel-d2');
    if (!tabs.length || !panelD1 || !panelD2) return;

    function activateTab(key, persist) {
        tabs.forEach(function (tab) {
            var active = tab.getAttribute('data-dash-tab') === key;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panelD1.hidden = (key === 'd2');
        panelD2.hidden = (key === 'd1');
        if (persist) {
            try { sessionStorage.setItem('sgiel_dash_tab', key); } catch (e) {}
        }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            activateTab(tab.getAttribute('data-dash-tab'), true);
        });
    });

    try {
        var saved = sessionStorage.getItem('sgiel_dash_tab');
        if (saved === 'd1' || saved === 'd2' || saved === 'all') {
            activateTab(saved, false);
        }
    } catch (e) {}
})();

(function () {
    var track = document.getElementById('dash-cal-track');
    var prevBtn = document.getElementById('dash-cal-prev');
    var nextBtn = document.getElementById('dash-cal-next');
    if (!track) return;

    var basePath = track.getAttribute('data-base-path') || '';
    var todayEl = track.querySelector('.is-today');
    if (todayEl) {
        var targetLeft = Math.max(0, todayEl.offsetLeft - track.offsetLeft - 76);
        track.scrollLeft = targetLeft;
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            track.scrollBy({ left: -240, behavior: 'smooth' });
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            track.scrollBy({ left: 240, behavior: 'smooth' });
        });
    }

    var popover = null;
    var activeTrigger = null;

    function escHtml(val) {
        return String(val === null || val === undefined ? '' : val)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function closePopover(restoreFocus) {
        if (popover && popover.parentNode) {
            popover.parentNode.removeChild(popover);
        }
        popover = null;
        if (activeTrigger) {
            activeTrigger.setAttribute('aria-expanded', 'false');
            if (restoreFocus && typeof activeTrigger.focus === 'function') {
                activeTrigger.focus();
            }
        }
        activeTrigger = null;
    }

    function positionPopover(triggerEl, popEl) {
        var margin = 12;
        var rect = triggerEl.getBoundingClientRect();
        popEl.style.visibility = 'hidden';
        popEl.style.left = '0px';
        popEl.style.top = '0px';

        var popW = popEl.offsetWidth || 300;
        var popH = popEl.offsetHeight || 160;
        var vw = window.innerWidth;
        var vh = window.innerHeight;

        var left = rect.left + (rect.width / 2) - (popW / 2);
        left = Math.max(margin, Math.min(left, vw - popW - margin));

        var top;
        if (rect.bottom + 8 + popH <= vh - margin) {
            top = rect.bottom + 8;
        } else if (rect.top - 8 - popH >= margin) {
            top = rect.top - 8 - popH;
        } else {
            top = Math.max(margin, Math.min(rect.bottom + 8, vh - popH - margin));
        }

        popEl.style.left = Math.round(left) + 'px';
        popEl.style.top = Math.round(top) + 'px';
        popEl.style.visibility = 'visible';
    }

    function openPopover(triggerEl) {
        var raw = triggerEl.getAttribute('data-cal-payload');
        if (!raw) return;
        var data;
        try { data = JSON.parse(raw); } catch (err) { return; }

        if (activeTrigger === triggerEl && popover) {
            closePopover(false);
            return;
        }
        closePopover(false);

        var itemsHtml = '';
        (data.birthdays || []).forEach(function (b) {
            itemsHtml +=
                '<div class="dash-cal-popover__item">' +
                    '<i class="fa-solid fa-cake-candles dash-cal-ico--bday" style="margin-top:2px;" aria-hidden="true"></i>' +
                    '<div>' +
                        '<div class="dash-cal-popover__item-title">' + escHtml(b.title) + '</div>' +
                        '<div class="dash-cal-popover__item-sub">Cumpleaños · ' + escHtml(b.detail) + '</div>' +
                    '</div>' +
                '</div>';
        });
        (data.expiries || []).forEach(function (ex) {
            var href = ex.url ? (basePath + ex.url) : '';
            var tagOpen = href ? '<a href="' + escHtml(href) + '" class="dash-cal-popover__item">' : '<div class="dash-cal-popover__item">';
            var tagClose = href ? '</a>' : '</div>';
            itemsHtml +=
                tagOpen +
                    '<i class="fa-solid fa-triangle-exclamation dash-cal-ico--exp" style="margin-top:2px;" aria-hidden="true"></i>' +
                    '<div>' +
                        '<div class="dash-cal-popover__item-title">' + escHtml(ex.title) + '</div>' +
                        '<div class="dash-cal-popover__item-sub">' + escHtml(ex.detail) + (href ? ' · Ver →' : '') + '</div>' +
                    '</div>' +
                tagClose;
        });

        popover = document.createElement('div');
        popover.className = 'dash-cal-popover';
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-label', 'Detalle del día ' + (data.date_ar || ''));
        popover.innerHTML =
            '<div class="dash-cal-popover__head">' +
                '<h3 class="dash-cal-popover__title">' + escHtml((data.day_name || '') + ' ' + (data.date_ar || '')) + (data.is_today ? ' (Hoy)' : '') + '</h3>' +
                '<button type="button" class="dash-cal-popover__close" aria-label="Cerrar detalle">&times;</button>' +
            '</div>' +
            '<div class="dash-cal-popover__list">' + itemsHtml + '</div>';

        document.body.appendChild(popover);
        activeTrigger = triggerEl;
        triggerEl.setAttribute('aria-expanded', 'true');
        positionPopover(triggerEl, popover);

        var closeBtn = popover.querySelector('.dash-cal-popover__close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                closePopover(true);
            });
        }
    }

    track.addEventListener('click', function (e) {
        var btn = e.target.closest('button.dash-cal-day[data-cal-payload]');
        if (!btn) return;
        e.stopPropagation();
        openPopover(btn);
    });

    document.addEventListener('click', function (e) {
        if (!popover) return;
        if (popover.contains(e.target) || e.target.closest('button.dash-cal-day[data-cal-payload]')) return;
        closePopover(false);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && popover) {
            closePopover(true);
        }
    });

    window.addEventListener('resize', function () {
        if (popover && activeTrigger) {
            positionPopover(activeTrigger, popover);
        }
    });

    track.addEventListener('scroll', function () {
        if (popover) closePopover(false);
    });
})();
