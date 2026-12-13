<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php') && function_exists('currentUser') && (bool)currentUser();
if ($hasLayout) {
    $pageHeading = 'Editar Personal Voluntario';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Editar personal — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/assets/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"><script src="<?= escape(BASE_PATH) ?>/public/theme.js"></script><script src="<?= escape(BASE_PATH) ?>/public/sgiel-ui.js" defer></script></head>
<body class="operational-shell"><?php if (is_file(__DIR__ . '/../layout/particles.php')) require __DIR__ . '/../layout/particles.php'; ?><main>
<?php } ?>
<div style="margin-bottom: 1.25rem;">
    <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary">&larr; Cancelar y volver a la ficha</a>
</div>
<div class="card" style="max-width: 820px; margin: 0 auto 2rem; background: var(--surface); padding: 1.75rem 2rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
    <div style="border-bottom: 2px solid var(--border-light); padding-bottom: 1rem; margin-bottom: 1.5rem;">
        <h1 style="margin: 0; color: var(--primary); font-size: 1.5rem;">Editar personal voluntario <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre edición de personal"></i><span class="sgiel-tooltip-content">Modificá datos de contacto, tarifa por hora o función. Si cambiás la función a Directora o Auxiliar, completá las credenciales web.</span></span></h1>
        <p style="margin: 0.35rem 0 0; color: var(--text-muted); font-size: 0.88rem;">Actualizá la información básica o la función operativa del colaborador.</p>
    </div>
    <?php if($error!==''): ?><p role="alert" class="alert alert-danger"><?= escape($error) ?></p><?php endif; ?>
    <?php
        $errField = (string)($errorField ?? '');
        $fieldInvalidAttr = static function (string $field) use ($errField): string {
            if ($errField !== $field) return '';
            return ' aria-invalid="true" style="border-color: #dc2626; box-shadow: 0 0 0 3px rgba(220,38,38,0.16);" autofocus';
        };
    ?>
    <p id="dni-display-help">El DNI tiene 8 dígitos; los puntos son solo visuales.</p>
    <script src="<?= escape(BASE_PATH) ?>/public/js/dni-display.js"></script>
    <form method="post" action="<?= escape(BASE_PATH) ?>/personal/editar">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int)$row['id_voluntario'] ?>">
        <input type="hidden" name="snapshot" value="<?= escape($snapshot) ?>">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem 1.5rem;">
            <?php $phoneRegion = $values['telefono_region'] ?? 'AR'; $phoneHelpId = 'personnel-edit-phone-help'; require __DIR__ . '/phone-country.php'; ?>
            <?php foreach(['dni'=>'DNI','nombre'=>'Nombre','apellido'=>'Apellido','telefono_whatsapp'=>'Teléfono WhatsApp','valor_hora'=>'Valor por hora'] as $key=>$label): ?>
            <label style="font-weight: 600; font-size: 0.9rem;"><?= escape($label) ?>
                <input type="text" <?= $key === 'dni' ? 'data-dni-display aria-describedby="dni-display-help" inputmode="numeric" pattern="[0-9]{8}" minlength="8" title="El DNI debe contener exactamente 8 dígitos."' : '' ?> <?= $key === 'telefono_whatsapp' ? 'aria-describedby="personnel-edit-phone-help"' : '' ?> id="alta_<?= escape($key) ?>" name="<?= escape($key) ?>" value="<?= escape((string)$values[$key]) ?>" maxlength="<?= ['dni'=>8,'nombre'=>80,'apellido'=>80,'telefono_whatsapp'=>25,'valor_hora'=>11][$key] ?>" required<?= $fieldInvalidAttr($key) ?>>
            </label>
            <?php endforeach; ?>
            <label style="font-weight: 600; font-size: 0.9rem;">Fecha de nacimiento
                <input type="date" id="alta_fecha_nacimiento" name="fecha_nacimiento" value="<?= escape((string)($values['fecha_nacimiento'] ?? '')) ?>" max="<?= escape(date('Y-m-d')) ?>"<?= $fieldInvalidAttr('fecha_nacimiento') ?>>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">Fecha de ingreso
                <input type="date" id="alta_fecha_ingreso" name="fecha_ingreso" value="<?= escape((string)($values['fecha_ingreso'] ?? '')) ?>"<?= $fieldInvalidAttr('fecha_ingreso') ?>>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">Función
                <select id="alta_funcion_operativa" name="funcion_operativa"<?= $fieldInvalidAttr('funcion_operativa') ?>>
                    <?php if(!in_array($values['funcion_operativa'],PersonalVoluntario::ROLES,true)): ?>
                        <option value="<?= escape($values['funcion_operativa']) ?>" selected><?= escape($values['funcion_operativa']) ?></option>
                    <?php endif; ?>
                    <?php foreach(PersonalVoluntario::ROLES as $role): ?>
                        <option value="<?= escape($role) ?>" <?= $values['funcion_operativa']===$role?'selected':'' ?>><?= escape($role) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <noscript><button type="submit" name="choose_role" value="1" formnovalidate>Seleccionar función y continuar</button></noscript>
        <fieldset id="web-credentials" data-existing-account="<?= $account ? '1' : '0' ?>" style="margin-top: 1.5rem; padding: 1.15rem 1.35rem; border: 1.5px solid var(--border); border-radius: var(--radius); background: var(--surface-alt);" <?= in_array($values['funcion_operativa'], ['Directora', 'Auxiliar de Sala'], true) ? '' : 'hidden disabled' ?>>
            <legend style="font-weight: 800; font-size: 0.92rem; color: var(--primary); padding: 0 0.45rem;">Credenciales de Acceso Web (Solo Directora y Auxiliar de Sala)</legend>
            <?php
                $isWebRole = in_array($values['funcion_operativa'], ['Directora', 'Auxiliar de Sala'], true);
                $missingEmail = trim((string)$credentials['email']) === '' || !filter_var(trim((string)$credentials['email']), FILTER_VALIDATE_EMAIL);
                if ($isWebRole && (!$account || $missingEmail)):
            ?>
            <div class="alert alert-warning" role="status" style="margin: 0.35rem 0 0.85rem; font-size: 0.86rem;">
                <strong>FALTAN DATOS:</strong>
                <?php if (!$account): ?>
                    completá el <strong>correo electrónico</strong> y definí una <strong>contraseña inicial</strong> (mínimo 8 caracteres) para habilitar la cuenta <strong>@<?= escape($credentials['username'] !== '' ? $credentials['username'] : 'nombre.apellido') ?></strong> directamente desde aquí.
                <?php else: ?>
                    completá un <strong>correo electrónico válido</strong> para mantener habilitado el acceso web.
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.95rem 1.25rem; margin-top: 0.35rem;">
                <label style="margin: 0; font-weight: 600; font-size: 0.88rem;">Usuario <input id="web_username" name="web_credentials[username]" value="<?= escape($credentials['username']) ?>" maxlength="50"<?= $fieldInvalidAttr('web_username') ?>></label>
                <label style="margin: 0; font-weight: 600; font-size: 0.88rem;">Correo electrónico <input type="email" name="web_credentials[email]" value="<?= escape($credentials['email']) ?>" maxlength="100"<?= $fieldInvalidAttr('web_email') ?>></label>
                <label style="margin: 0; font-weight: 600; font-size: 0.88rem;">Contraseña <?= $account ? '(dejar vacía para conservar)' : 'inicial' ?> <input type="password" name="web_credentials[password]" minlength="8" maxlength="72" autocomplete="new-password"<?= $fieldInvalidAttr('web_password') ?>></label>
            </div>
            <div style="margin-top: 0.85rem;">
                <button type="button" id="generate-web-password" class="btn btn-secondary" style="margin: 0; font-size: 0.84rem; padding: 0.42rem 0.9rem;"><i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Generar clave segura</button>
            </div>
        </fieldset>
        <script src="<?= escape(BASE_PATH) ?>/public/assets/js/personnel-web-credentials.js" defer></script>
        <div style="background: var(--surface-alt); padding: 0.85rem 1.15rem; border-radius: var(--radius); margin: 1.5rem 0; border: 1px solid var(--border);">
            <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0; line-height: 1.45;">Corregir el DNI conserva el mismo legajo e historial y se audita. No se cambia el PIN. No se puede quitar la función de auxiliar con asignaciones vigentes.</p>
        </div>
        <div style="display: flex; gap: 0.75rem; justify-content: flex-end; align-items: center;">
            <a href="<?= escape(BASE_PATH) ?>/personal/ficha?id=<?= (int)$row['id_voluntario'] ?>" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff;">Guardar cambios</button>
        </div>
    </form>
</div>
<?php if ($hasLayout): require dirname(__DIR__) . '/layout/footer.php'; else: ?></main></body></html><?php endif; ?>