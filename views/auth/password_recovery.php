<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recuperar contraseña — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
    <script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script>
</head>
<body class="operational-shell">
<main style="max-width: 480px; margin: 6vh auto 2rem; background: var(--surface); border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); padding: 2rem 2.25rem;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-light);">
    <div style="display: inline-flex; align-items: center; gap: 0.6rem;">
        <div style="width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, #1E4D2B, #4A235A); display: flex; align-items: center; justify-content: center; border: 2px solid #a7f3d0; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <i class="fa-solid fa-seedling" style="color: #6ee7b7; font-size: 1.15rem;"></i>
        </div>
        <div>
            <div style="font-weight: 800; font-size: 0.95rem; color: var(--primary); letter-spacing: 0.02em;">S.G.I.E.L.</div>
            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">Jardín Maternal "Rayito de Luz"</div>
        </div>
    </div>
    <button type="button" id="theme-toggle-btn" class="theme-toggle no-print" onclick="toggleTheme()" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">🌙 Modo Oscuro</button>
</div>
<h1 style="color: var(--primary); font-size: 1.5rem; font-weight: 800; margin: 0 0 0.5rem;"><i class="fa-solid fa-envelope-open-text mr-1" style="color: var(--primary);"></i> Recuperar contraseña</h1>
<p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 1.25rem;">Ingrese su DNI para solicitar el código de seis dígitos al correo registrado (validez de 15 minutos). El correo es opcional; si lo completa, debe coincidir con el registrado.</p>

<?php if ($localNotice ?? false): ?>
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 8px; padding: 0.65rem 0.85rem; margin-bottom: 1rem; font-size: 0.82rem; color: var(--text-muted);">
    <p role="note" style="margin: 0;">Solo entorno local: consulte Mailpit/MailCatcher o los archivos privados de storage/mail_outbox/ desde el explorador local para leer el OTP cuando corresponda. Este aviso no confirma una cuenta ni una entrega.</p>
</div>
<?php endif; ?>

<form method="post" action="<?= escape(BASE_PATH) ?>/recuperar-contrasena">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<label for="dni" style="font-weight: 600; color: var(--text); font-size: 0.9rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-id-card mr-1" style="color: var(--primary);"></i> DNI</label>
<input id="dni" name="dni" required inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="DNI de exactamente 8 dígitos, incluidos ceros iniciales" autocomplete="off" placeholder="Ej: 38452910" style="width: 100%; padding: 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin-bottom: 1rem; background: var(--surface); color: var(--text);">

<label for="email" style="font-weight: 600; color: var(--text); font-size: 0.9rem; margin-bottom: 0.3rem;"><i class="fa-solid fa-at mr-1" style="color: var(--primary);"></i> Correo electrónico (opcional)</label>
<input id="email" name="email" type="email" autocomplete="email" placeholder="nombre@ejemplo.com" style="width: 100%; padding: 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.95rem; margin-bottom: 1.25rem; background: var(--surface); color: var(--text);">

<button type="submit" class="btn btn-accent" style="width: 100%; padding: 0.75rem; font-size: 1rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease; box-shadow: var(--shadow-sm);"><i class="fa-solid fa-paper-plane mr-1"></i> Solicitar Código</button>
</form>

<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    var dni = document.getElementById('dni');
    var email = document.getElementById('email');
    if (dni && !dni.value) {
        var sDni = sessionStorage.getItem('sgiel_recovery_dni');
        if (sDni) dni.value = sDni;
    }
    if (email && !email.value) {
        var sEmail = sessionStorage.getItem('sgiel_recovery_email');
        if (sEmail) email.value = sEmail;
    }
    var form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function() {
            if (dni && dni.value) sessionStorage.setItem('sgiel_recovery_dni', dni.value);
            if (email && email.value) sessionStorage.setItem('sgiel_recovery_email', email.value);
        });
    }
});
</script>

<p style="text-align: center; margin-top: 1.25rem; font-size: 0.88rem;"><a href="<?= escape(BASE_PATH) ?>/login" style="color: var(--accent); font-weight: 600; text-decoration: none;"><i class="fa-solid fa-arrow-left mr-1"></i> Iniciar sesión</a></p>
</main>
</body>
</html>
