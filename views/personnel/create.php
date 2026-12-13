<?php
$pageHeading = 'Registrar Personal Voluntario';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$values = $values ?? [];
$val = static fn(string $key): string => is_string($values[$key] ?? null) ? $values[$key] : '';
$selectedRole = $val('funcion_operativa') ?: 'Auxiliar de Sala';
$rateVal = $defaultRate ?? null;
if ($rateVal === null) {
    $rateVal = '5000.00';
    try {
        if (class_exists('Database') && class_exists('ParametroSistema')) {
            $r = (new ParametroSistema(Database::getConexion()))->current()['tarifa_hora'] ?? null;
            if ($r !== null && (float)$r > 0) {
                $rateVal = number_format((float)$r, 2, '.', '');
            }
        }
    } catch (Throwable) {}
}
?>
<div style="margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
    <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary" style="margin: 0;"><i class="fa-solid fa-arrow-left mr-1"></i> Volver al padrón de personal</a>
    <span class="badge" style="background: rgba(74, 35, 90, 0.08); color: var(--accent); font-weight: 700; padding: 0.4rem 0.8rem; border-radius: 9999px;">
        <i class="fa-solid fa-leaf mr-1"></i> Legajo de Alta Completo
    </span>
</div>

<?php if ($error !== ''): ?>
    <p class="alert alert-danger" role="alert"><i class="fa-solid fa-triangle-exclamation mr-1"></i> <?= escape($error) ?></p>
<?php endif; ?>

<div class="card" style="max-width: 820px; margin: 0 auto 2rem; background: var(--surface); padding: 1.75rem 2rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
    <div style="border-bottom: 2px solid var(--border-light); padding-bottom: 1rem; margin-bottom: 1.5rem;">
        <h2 style="margin: 0; color: var(--primary); font-size: 1.35rem; display: flex; align-items: center; gap: 0.5rem; font-weight: 800;">
            <i class="fa-solid fa-user-plus"></i> Alta de Nuevo Personal Voluntario
            <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre alta de personal"></i><span class="sgiel-tooltip-content">El PIN de 4 dígitos se guarda cifrado con bcrypt para fichar en terminal. Directora y Auxiliar de Sala requieren además credenciales web.</span></span>
        </h2>
        <p style="margin: 0.35rem 0 0; color: var(--text-muted); font-size: 0.88rem;">
            Completá los datos personales, laborales y de acceso del colaborador. El PIN de 4 dígitos se almacena cifrado para fichaje en terminal local.
        </p>
    </div>

    <p id="dni-display-help">El DNI tiene 8 dígitos; los puntos son solo visuales.</p>
    <script src="<?= escape(BASE_PATH) ?>/public/js/dni-display.js"></script>
    <form method="post" action="<?= escape(BASE_PATH) ?>/personal/alta" autocomplete="off" id="form-personal-alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem 1.35rem;">
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">1. DNI
                <input type="text" id="alta_dni" data-dni-display aria-describedby="dni-display-help" name="dni" value="<?= escape($val('dni')) ?>" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="8 dígitos numéricos" required>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">2. Apellido
                <input id="alta_apellido" name="apellido" value="<?= escape($val('apellido')) ?>" maxlength="80" placeholder="Apellido" required>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">3. Nombre
                <input id="alta_nombre" name="nombre" value="<?= escape($val('nombre')) ?>" maxlength="80" placeholder="Nombre" required>
            </label>
            <?php $phoneRegion = $val('telefono_region'); $phoneHelpId = 'personnel-create-phone-help'; require __DIR__ . '/phone-country.php'; ?>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">4. WhatsApp
                <input type="tel" id="alta_telefono_whatsapp" name="telefono_whatsapp" aria-describedby="personnel-create-phone-help" value="<?= escape($val('telefono_whatsapp')) ?>" maxlength="25" placeholder="+54 9 3764 123456" required>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">5. Función operativa
                <select id="alta_funcion_operativa" name="funcion_operativa" class="form-control">
                    <?php foreach (PersonalVoluntario::ROLES as $role): ?>
                        <option value="<?= escape($role) ?>" <?= $role === $selectedRole ? 'selected' : '' ?>><?= escape($role) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">6. Valor hora ($)
                <input id="alta_valor_hora" name="valor_hora" inputmode="decimal" value="<?= escape($val('valor_hora') !== '' ? $val('valor_hora') : $rateVal) ?>" required>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">7. PIN de fichaje (4 dígitos)
                <span style="position: relative; display: block;">
                    <input type="password" id="alta_pin" name="pin" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="new-password" placeholder="••••" required style="padding-right: 2.4rem;">
                </span>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">8. Fecha de nacimiento
                <input type="date" id="alta_fecha_nacimiento" name="fecha_nacimiento" value="<?= escape($val('fecha_nacimiento')) ?>" max="<?= escape(date('Y-m-d')) ?>">
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">9. Fecha de ingreso
                <input type="date" id="alta_fecha_ingreso" name="fecha_ingreso" value="<?= escape($val('fecha_ingreso') !== '' ? $val('fecha_ingreso') : date('Y-m-d')) ?>">
            </label>
        </div>

        <noscript><button type="submit" name="choose_role" value="1" formnovalidate>Seleccionar función y continuar</button></noscript>
        <fieldset id="web-credentials" style="margin-top: 1rem;" <?= in_array($selectedRole, ['Directora', 'Auxiliar de Sala'], true) ? '' : 'hidden disabled' ?>>
            <legend>Credenciales de Acceso Web (Solo Directora y Auxiliar de Sala)</legend>
            <p>Completá estos campos únicamente para Directora o Auxiliar de Sala.</p>
            <label>Usuario <input id="web_username" name="username" value="<?= escape($val('username')) ?>" maxlength="50" autocomplete="off" placeholder="nombre.apellido"></label>
            <label>Correo electrónico <input type="email" name="email" value="<?= escape($val('email')) ?>" maxlength="100" autocomplete="off"></label>
            <label>Contraseña inicial <span style="position: relative; display: block;"><input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" style="padding-right: 2.4rem;"></span></label>
            <button type="button" id="generate-web-password">Generar clave segura</button>
        </fieldset>
        <script src="<?= escape(BASE_PATH) ?>/public/assets/js/personnel-web-credentials.js" defer></script>
        <div style="display: flex; justify-content: flex-end; margin-top: 1.5rem;">
            <button type="submit" class="btn btn-accent" style="margin: 0; background-color: var(--accent); color: #ffffff; font-weight: 700; padding: 0.65rem 1.5rem;">
                <i class="fa-solid fa-user-plus mr-1"></i> Registrar Personal
            </button>
        </div>
    </form>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
