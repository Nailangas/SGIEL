(function () {
    'use strict';
    var panel = document.getElementById('consultant-panel');
    if (!panel) return;
    var triggers = document.querySelectorAll('[data-consultant-open]');
    var close = panel.querySelector('[data-consultant-close]');
    var draft = document.getElementById('consultant-draft');
    var mobile = window.matchMedia('(max-width: 900px)');
    var opener = null;
    var previousOverflow = '';
    function expanded(value) { triggers.forEach(function (button) { button.setAttribute('aria-expanded', String(value)); }); }
    function hide() {
        if (panel.hidden) return;
        panel.hidden = true;
        expanded(false);
        document.body.style.overflow = previousOverflow;
        if (opener) opener.focus({ preventScroll: true });
    }
    function show(button) {
        opener = button;
        previousOverflow = document.body.style.overflow;
        panel.hidden = false;
        expanded(true);
        if (mobile.matches) { document.body.style.overflow = 'hidden'; close.focus({ preventScroll: true }); }
    }
    triggers.forEach(function (button) { button.addEventListener('click', function () { if (panel.hidden) show(button); else hide(); }); });
    close.addEventListener('click', hide);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !panel.hidden) { event.preventDefault(); hide(); return; }
        if (event.key !== 'Tab' || panel.hidden || !mobile.matches) return;
        var controls = [close, draft];
        if (event.shiftKey && document.activeElement === controls[0]) { event.preventDefault(); controls[1].focus({ preventScroll: true }); }
        else if (!event.shiftKey && document.activeElement === controls[1]) { event.preventDefault(); controls[0].focus({ preventScroll: true }); }
    });
    window.addEventListener('pagehide', function () { draft.value = ''; hide(); });
})();
