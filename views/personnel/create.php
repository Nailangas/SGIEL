<?php
$pageHeading = 'Registrar Personal Voluntario (CU-04)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<div style="margin-bottom: 1rem;"><a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary">&larr; Volver al padrón de personal</a></div>
<?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
<form method="post" action="<?= escape(BASE_PATH) ?>/personal/alta" autocomplete="off">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem 1.5rem;">
<label>DNI<input type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." required></label>
<label>Nombre<input name="nombre" maxlength="80" required></label>
<label>Apellido<input name="apellido" maxlength="80" required></label>
<label>Teléfono WhatsApp<input type="tel" name="telefono_whatsapp" maxlength="25" required></label>
<label>Función<select name="funcion_operativa"><?php foreach (PersonalVoluntario::ROLES as $role): ?><option value="<?= escape($role) ?>"><?= escape($role) ?></option><?php endforeach; ?></select></label>
<label>Valor por hora<input name="valor_hora" inputmode="decimal" placeholder="0.00" required></label>
<label>PIN de fichaje (4 dígitos)<input type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="new-password" required></label>
</div>
<p style="color: var(--text-muted); font-size: 0.88rem; margin: 1rem 0;">Se registra activo, sin crear una cuenta web. El PIN no se vuelve a mostrar. La tarifa se ingresa explícitamente; no modifica valores anteriores.</p>
<button type="submit" class="btn btn-accent"><i class="fa-solid fa-user-plus mr-1"></i> Registrar Personal</button></form>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
