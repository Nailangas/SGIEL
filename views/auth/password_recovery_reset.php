<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restablecer contraseña — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script>
</head>
<body><main style="max-width: 480px; margin: 6vh auto 2rem; background: var(--surface); border: 1.5px solid var(--border); border-top: 5px solid var(--primary); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); padding: 2rem 2.25rem;">
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-light);">
    <div style="display: inline-flex; align-items: center; gap: 0.6rem;">
        <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; border: 2px solid #a7f3d0; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <i class="fa-solid fa-seedling" style="color: #6ee7b7; font-size: 1.1rem;"></i>
        </div>
        <div>
            <div style="font-weight: 800; font-size: 0.92rem; color: var(--primary); letter-spacing: 0.02em;">S.G.I.E.L.</div>
            <div style="font-size: 0.72rem; color: var(--text-muted);">Jardín Maternal Rayito de Luz</div>
        </div>
    </div>
    <button type="button" id="theme-toggle-btn" class="theme-toggle no-print" onclick="toggleTheme()" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">🌙 Modo Oscuro</button>
</div>
<h1 style="color: var(--primary); font-size: 1.5rem; font-weight: 800; margin: 0 0 0.5rem;"><i class="fa-solid fa-key mr-1" style="color: var(--primary);"></i> Restablecer contraseña</h1>
<?php if ($notice !== ''): ?><p role="status"><?= escape($notice) ?></p><?php endif; ?>
<?php if ($localNotice ?? false): ?><p role="note">Solo entorno local: si corresponde un envío, consulte Mailpit/MailCatcher; si SMTP no está disponible, lea el código OTP en los archivos privados de storage/mail_outbox/ desde el explorador local, no desde el navegador. Este aviso no confirma una cuenta ni una entrega.</p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>

<form method="post" action="<?= escape(BASE_PATH) ?>/restablecer-contrasena">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">

<!-- Paso 1: Identidad -->
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 0.85rem 1rem; margin-bottom: 1rem;">
    <div style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--primary); margin-bottom: 0.4rem; letter-spacing: 0.04em;">
        <i class="fa-solid fa-user-check mr-1"></i> Paso 1: Datos de la Cuenta
    </div>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
        <div>
            <label for="dni" style="font-weight: 600; color: var(--text); font-size: 0.82rem; margin-bottom: 0.2rem;">DNI</label>
            <input id="dni" name="dni" value="<?= escape($identity['dni']) ?>" required inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="DNI de exactamente 8 dígitos, incluidos ceros iniciales" autocomplete="off" placeholder="Ej: 38452910" style="width: 100%; padding: 0.5rem 0.65rem; border: 1.5px solid var(--border); border-radius: 8px; font-size: 0.88rem; margin: 0; background: var(--surface); color: var(--text);">
        </div>
        <div>
            <label for="email" style="font-weight: 600; color: var(--text); font-size: 0.82rem; margin-bottom: 0.2rem;">Correo electrónico</label>
            <input id="email" name="email" type="email" value="<?= escape($identity['email']) ?>" required autocomplete="email" placeholder="nombre@ejemplo.com" style="width: 100%; padding: 0.5rem 0.65rem; border: 1.5px solid var(--border); border-radius: 8px; font-size: 0.88rem; margin: 0; background: var(--surface); color: var(--text);">
        </div>
    </div>
</div>

<!-- Paso 2: Código OTP -->
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 0.85rem 1rem; margin-bottom: 1rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
        <span style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--accent); letter-spacing: 0.04em;">
            <i class="fa-solid fa-shield-halved mr-1"></i> Paso 2: Código de Verificación
        </span>
        <button type="button" id="btn-paste-otp" onclick="navigator.clipboard?.readText().then(function(t) { if (t) document.getElementById('code').value = t.trim(); })" style="padding: 0.2rem 0.55rem; font-size: 0.72rem; margin: 0; background: var(--surface); color: var(--accent); border: 1.5px solid var(--border); border-radius: 6px; cursor: pointer; font-weight: 600;">
            <i class="fa-solid fa-paste mr-1"></i> Pegar código
        </button>
    </div>
    <label for="code" style="display: none;">Código de verificación</label>
    <input id="code" name="code" required autocomplete="one-time-code" placeholder="Pegue aquí el código recibido (64 caracteres)" style="width: 100%; padding: 0.65rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; font-family: monospace; letter-spacing: 0.05em; margin: 0; background: var(--surface); color: var(--text);">
</div>

<!-- Paso 3: Nueva Contraseña -->
<div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: var(--radius); padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
    <div style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: var(--primary); margin-bottom: 0.4rem; letter-spacing: 0.04em;">
        <i class="fa-solid fa-lock mr-1"></i> Paso 3: Nueva Contraseña Segura
    </div>
    <label for="password" style="font-weight: 600; color: var(--text); font-size: 0.82rem; margin-bottom: 0.2rem;">Nueva contraseña</label>
    <div style="position: relative; margin-bottom: 0.35rem;">
        <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password" placeholder="Nueva contraseña segura" style="width: 100%; padding: 0.6rem 2.4rem 0.6rem 0.75rem; border: 1.5px solid var(--border); border-radius: 8px; font-size: 0.92rem; margin: 0; background: var(--surface); color: var(--text);">
        <button type="button" onclick="var p = document.getElementById('password'); p.type = p.type === 'password' ? 'text' : 'password';" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: transparent; border: none; margin: 0; padding: 4px; color: var(--text-muted); cursor: pointer;" title="Mostrar / Ocultar contraseña" aria-label="Mostrar u ocultar contraseña">👁️</button>
    </div>
    <small style="display: block; color: var(--text-muted); font-size: 0.8rem; margin-bottom: 0.75rem;">Mínimo 8 caracteres</small>

    <label for="confirmation" style="font-weight: 600; color: var(--text); font-size: 0.82rem; margin-bottom: 0.2rem;">Confirmar nueva contraseña</label>
    <div style="position: relative;">
        <input id="confirmation" name="confirmation" type="password" required autocomplete="new-password" placeholder="Repita la nueva contraseña" style="width: 100%; padding: 0.6rem 2.4rem 0.6rem 0.75rem; border: 1.5px solid var(--border); border-radius: 8px; font-size: 0.92rem; margin: 0; background: var(--surface); color: var(--text);">
        <button type="button" onclick="var p = document.getElementById('confirmation'); p.type = p.type === 'password' ? 'text' : 'password';" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: transparent; border: none; margin: 0; padding: 4px; color: var(--text-muted); cursor: pointer;" title="Mostrar / Ocultar contraseña" aria-label="Mostrar u ocultar confirmación de contraseña">👁️</button>
    </div>
</div>

<button type="submit" class="btn btn-accent" style="width: 100%; padding: 0.75rem; font-size: 1rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease; box-shadow: var(--shadow-sm);"><i class="fa-solid fa-circle-check mr-1"></i> Actualizar Contraseña</button>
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
});
</script>
<div style="display: flex; justify-content: space-between; margin-top: 1.25rem; font-size: 0.88rem;">
<p style="margin: 0;"><a href="<?= escape(BASE_PATH) ?>/recuperar-contrasena" style="color: var(--text-muted); text-decoration: none;"><i class="fa-solid fa-envelope mr-1"></i> Solicitar Código</a></p>
<p style="margin: 0;"><a href="<?= escape(BASE_PATH) ?>/login" style="color: var(--accent); font-weight: 600; text-decoration: none;"><i class="fa-solid fa-arrow-left mr-1"></i> Iniciar sesión</a></p>
</div>
</main></body></html>
