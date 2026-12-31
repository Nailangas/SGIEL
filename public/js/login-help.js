(function () {
    var btn = document.getElementById('login-help-btn');
    var panel = document.getElementById('login-help-panel');
    var closeBtn = document.getElementById('login-help-close');
    if (!btn || !panel) return;

    function setOpen(open) {
        panel.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    btn.addEventListener('click', function () {
        setOpen(panel.hidden);
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            setOpen(false);
            btn.focus();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            btn.focus();
        }
    });
})();
