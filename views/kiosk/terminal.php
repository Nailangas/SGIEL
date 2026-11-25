<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Habilitar Terminal de Fichaje Institucional (CU-13 / CU-14)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Habilitar terminal</title></head>
<body><main><h1>Habilitar terminal de fichaje</h1>
<?php } ?>

<div style="max-width: 680px; margin: 1.5rem auto;">
    <div class="card" style="background: var(--surface); padding: 2rem; border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); box-shadow: var(--shadow);">
        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; border-bottom: 2px solid var(--border-light); padding-bottom: 1.25rem;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.35rem; flex-shrink: 0;">
                <i class="fa-solid fa-desktop"></i>
            </div>
            <div>
                <h2 style="margin: 0; font-size: 1.35rem; color: var(--primary); font-weight: 700;">Modo Quiosco de Entrada / Salida</h2>
                <p style="margin: 0.2rem 0 0; color: var(--text-muted); font-size: 0.88rem;">Terminal fija para tablets o computadoras de recepción (A-4)</p>
            </div>
        </div>

        <div style="background: var(--surface-alt); padding: 1.15rem 1.35rem; border-radius: var(--radius); margin-bottom: 1.75rem; border: 1px solid var(--border);">
            <p style="margin: 0 0 0.65rem; font-weight: 700; color: var(--accent); display: flex; align-items: center; gap: 0.4rem;">
                <i class="fa-solid fa-shield-halved"></i> Protocolo de Seguridad Institucional:
            </p>
            <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.88rem; color: var(--text); line-height: 1.6;">
                <li>Habilitá este modo <strong>únicamente en un navegador de uso institucional</strong> dentro del Jardín Maternal.</li>
                <li>El sistema generará un <strong>token criptográfico persistente</strong> con la duración configurada y revocará las credenciales activas anteriores.</li>
                <li>Por seguridad, <strong>tu sesión de Directora se cerrará automáticamente</strong> y el navegador pasará al panel de fichaje rápido con DNI y PIN.</li>
            </ul>
        </div>

        <p><strong>Se requiere HTTPS para habilitar la terminal.</strong> Una conexión HTTPS mediante ngrok cumple este requisito cuando el proxy local es reconocido. Como excepción local, se permite HTTP solo desde loopback con un nombre de host local autorizado; HTTP remoto no está permitido. Confirmar revoca las credenciales anteriores y cierra tu sesión.</p>
        <form id="terminal-enable-form" method="post" action="<?= escape(BASE_PATH) ?>/terminal" style="text-align: center;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <button type="submit" class="btn btn-accent" style="background: #4A235A; color: #ffffff; border: none; padding: 12px 28px; font-size: 1.05rem; width: 100%; justify-content: center; font-weight: 700; border-radius: 10px; cursor: pointer;">
                Cerrar las sesiones anteriores y habilitar esta terminal
            </button>
        </form>

        <div style="text-align: center; margin-top: 1.25rem;">
            <a href="<?= escape(BASE_PATH) ?>/" style="color: var(--text-muted); font-size: 0.88rem; text-decoration: none; font-weight: 600;">&larr; Cancelar y volver al panel</a>
        </div>
    </div>
</div>

<script>
document.getElementById('terminal-enable-form').addEventListener('submit', function (event) {
    if (!window.SGIELModal || !document.getElementById('sgiel-global-modal-backdrop')) return;
    event.preventDefault();
    var form = this;
    window.SGIELModal.open({title: 'Se requiere HTTPS para habilitar la terminal.', bodyHtml: '<p>Una conexión HTTPS mediante ngrok cumple este requisito cuando el proxy local es reconocido. Solo se admite HTTP como excepción local desde loopback con un host local autorizado; HTTP remoto no está permitido.</p><p>Se revocarán las credenciales anteriores y se cerrará tu sesión de Dirección.</p>', footerHtml: '<button type="button" class="btn btn-secondary" data-sgiel-modal-close>Cancelar</button><button type="button" class="btn btn-accent" id="terminal-confirm">Cerrar las sesiones anteriores y habilitar esta terminal</button>'});
    document.getElementById('terminal-confirm').addEventListener('click', function () { form.submit(); });
});
</script>
<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
