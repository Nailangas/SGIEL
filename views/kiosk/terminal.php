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

<div style="max-width: 640px; margin: 1.5rem auto;">
    <div style="background: var(--surface, #fff); padding: 1.75rem; border: 1.5px solid var(--border, #ddd); border-radius: var(--radius-lg, 8px); box-shadow: var(--shadow, 0 4px 12px rgba(0,0,0,0.06));">
        <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
            <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--primary-light, #eaf2eb); color: var(--primary, #1e4d2b); display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                <i class="fa-solid fa-desktop"></i>
            </div>
            <div>
                <h2 style="margin: 0; font-size: 1.3rem; color: var(--primary, #1e4d2b);">Modo Quiosco de Entrada / Salida</h2>
                <p style="margin: 0; color: var(--text-muted, #666); font-size: 0.85rem;">Terminal fija para tablets o computadoras de recepción</p>
            </div>
        </div>

        <div style="background: var(--surface-alt, #f9f9f9); padding: 1rem 1.25rem; border-radius: var(--radius, 6px); margin-bottom: 1.5rem; border: 1px solid var(--border, #eee);">
            <p style="margin: 0 0 0.5rem; font-weight: 600; color: var(--accent, #4a235a);">
                <i class="fa-solid fa-shield-halved mr-1"></i> Protocolo de Seguridad:
            </p>
            <ul style="margin: 0; padding-left: 1.2rem; font-size: 0.88rem; color: var(--text-muted, #555); line-height: 1.6;">
                <li>Habilite este modo <strong>únicamente en un navegador de uso institucional</strong> dentro del Jardín Maternal.</li>
                <li>El sistema generará un <strong>token criptográfico persistente</strong> válido por 30 días en este equipo.</li>
                <li>Por seguridad, <strong>su sesión de Directora se cerrará automáticamente</strong> y el navegador pasará al panel de fichaje rápido con DNI y PIN.</li>
            </ul>
        </div>

        <form method="post" action="<?= escape(BASE_PATH) ?>/terminal" style="text-align: center;">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <button type="submit" class="btn btn-amber" style="padding: 12px 28px; font-size: 1.05rem; width: 100%;">
                <i class="fa-solid fa-key mr-1"></i> Habilitar Esta Terminal Ahora
            </button>
        </form>

        <div style="text-align: center; margin-top: 1rem;">
            <a href="<?= escape(BASE_PATH) ?>/" class="text-muted" style="font-size: 0.85rem;">&larr; Cancelar y volver al panel</a>
        </div>
    </div>
</div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
