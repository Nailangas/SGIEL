(function () {
    document.addEventListener('click', function (e) {
        var trigger = e.target && e.target.closest ? e.target.closest('[data-terminal-modal]') : null;
        if (!trigger) return;
        if (!window.SGIELModal || typeof window.SGIELModal.open !== 'function') return;
        e.preventDefault();
        var bp = trigger.getAttribute('data-base-path') || '';
        var bodyHtml =
            '<div style="display:flex;flex-direction:column;gap:0.75rem;">' +
                '<p style="margin:0;font-size:0.86rem;color:var(--text-muted);line-height:1.45;">Elegí cómo operar con la Terminal Única de Fichaje institucional:</p>' +
                '<a href="' + bp + '/fichaje" target="_blank" rel="noopener noreferrer" class="btn btn-primary" style="margin:0;background:#1E4D2B;color:#ffffff;justify-content:center;text-decoration:none;padding:0.65rem 1rem;font-weight:700;">' +
                    '<i class="fa-solid fa-clock mr-1"></i> Abrir Terminal de Fichaje (nueva pestaña)' +
                '</a>' +
                '<a href="' + bp + '/terminal" class="btn btn-accent" style="margin:0;background:#4A235A;color:#ffffff;justify-content:center;text-decoration:none;padding:0.65rem 1rem;font-weight:700;">' +
                    '<i class="fa-solid fa-shield-halved mr-1"></i> Habilitar este equipo y cerrar otras terminales' +
                '</a>' +
            '</div>';
        window.SGIELModal.open({
            title: 'Gestión de Terminal de Fichaje',
            subtitle: 'Acceso rápido y control de terminales activas',
            badge: 'Terminal',
            bodyHtml: bodyHtml,
            footerHtml: '<button type="button" class="btn btn-secondary" data-sgiel-modal-close style="margin:0;">Cerrar</button>'
        });
    });
})();
