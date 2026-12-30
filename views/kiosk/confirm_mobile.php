<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirmar Fichaje — SGIEL</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%23eaf2eb' stroke='%231E4D2B' stroke-width='3'/%3E%3Cpath d='M32 50V26' stroke='%231E4D2B' stroke-width='4.5' stroke-linecap='round'/%3E%3Cpath d='M32 33C20 33 14 24 14 15c10 0 18 7 18 18z' fill='%231E4D2B'/%3E%3Cpath d='M32 27c12 0 18-9 18-18-10 0-18 7-18 18z' fill='%232E7D32'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/kiosk-ui.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
</head>
<body>
<?php require __DIR__ . '/../layout/particles.php'; ?>
<header class="kiosk-brand">
    <div class="kiosk-brand-left">
        <div class="kiosk-brand-badge" aria-hidden="true">
            <i class="fa-solid fa-seedling"></i>
        </div>
        <div>
            <div class="kiosk-brand-name">S.G.I.E.L. — Confirmación Móvil</div>
            <div class="kiosk-brand-sub">Fundación Esperanza de Luz</div>
        </div>
    </div>
    <button type="button" id="theme-toggle-btn" class="btn-theme-toggle no-print" onclick="toggleTheme()">
        <i id="theme-icon" class="fa-solid fa-moon" aria-hidden="true"></i>
        <span id="theme-label">Modo Oscuro</span>
    </button>
</header>
<main style="position:relative;z-index:1;width:min(520px, calc(100% - 28px));margin:2.5rem auto;">
    <section class="kiosk-verification-panel" style="padding:1.75rem;">
        <?php if (!empty($result)): ?>
            <div style="text-align:center;">
                <p class="kiosk-eyebrow" style="color:var(--primary);margin-top:0;">Fichaje confirmado</p>
                <h1 style="margin:0.35rem 0 0.75rem;color:var(--primary);font-size:1.55rem;">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <?= escape((string)$result['punch']['tipo']) ?> REGISTRADA
                </h1>
                <p class="kiosk-verification-meta" style="margin-bottom:0.5rem;">
                    Colaborador: <strong><?= escape((string)$result['volunteer']['apellido'] . ', ' . (string)$result['volunteer']['nombre']) ?></strong>
                </p>
                <p class="kiosk-notice" style="margin-top:1rem;margin-bottom:0;">
                    <?= escape((string)$result['punch']['mensaje']) ?>
                </p>
                <p class="kiosk-secondary-hint" style="margin-top:1rem;">Ya podés cerrar esta ventana en tu celular.</p>
            </div>
        <?php elseif (!empty($info)): ?>
            <div class="kiosk-verification-header">
                <h1 style="margin:0;font-size:1.3rem;color:var(--accent);">
                    <i class="fa-solid fa-user-check" aria-hidden="true"></i> Confirmar identidad
                </h1>
            </div>
            <p class="kiosk-verification-meta">
                Colaborador: <strong><?= escape((string)$info['apellido'] . ', ' . (string)$info['nombre']) ?></strong><br>
                ¿Confirmás que sos vos quien solicitó registrar su fichaje?
            </p>
            <p class="kiosk-verification-timer">
                Vence a las <?= escape(date('H:i:s', (int)$info['expires_at'])) ?>
            </p>
            <form method="post" action="<?= escape(BASE_PATH) ?>/fichaje/confirmar-celular">
                <?php if (function_exists('csrfToken')): ?>
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <?php endif; ?>
                <input type="hidden" name="token" value="<?= escape((string)$token) ?>">
                <button type="submit" class="kiosk-submit">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Sí, soy yo — Confirmar fichaje
                </button>
            </form>
        <?php else: ?>
            <div style="text-align:center;">
                <h1 style="margin:0 0 0.65rem;font-size:1.35rem;color:var(--danger-text);">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Enlace no válido
                </h1>
                <p class="kiosk-error" role="alert" style="text-align:left;"><?= escape((string)($error ?? 'El enlace expiró o ya fue utilizado.')) ?></p>
                <p class="kiosk-secondary-hint">Si necesitás fichar, solicitá un nuevo código en la terminal o pedí un código temporal a Dirección.</p>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
