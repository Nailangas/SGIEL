<?php
$pageHeading = 'Registrar Personal Voluntario (CU-07)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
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
        <i class="fa-solid fa-leaf mr-1"></i> Alta Esencial (7 Campos)
    </span>
</div>

<?php if ($error !== ''): ?>
    <p class="alert alert-danger" role="alert"><i class="fa-solid fa-triangle-exclamation mr-1"></i> <?= escape($error) ?></p>
<?php endif; ?>

<div class="card" style="max-width: 820px; margin: 0 auto 2rem; background: var(--surface); padding: 1.75rem 2rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
    <div style="border-bottom: 2px solid var(--border-light); padding-bottom: 1rem; margin-bottom: 1.5rem;">
        <h2 style="margin: 0; color: var(--primary); font-size: 1.35rem; display: flex; align-items: center; gap: 0.5rem; font-weight: 800;">
            <i class="fa-solid fa-user-plus"></i> Alta de Nuevo Personal Voluntario
        </h2>
        <p style="margin: 0.35rem 0 0; color: var(--text-muted); font-size: 0.88rem;">
            Completá los 7 datos esenciales del colaborador. El PIN de 4 dígitos se almacena cifrado para fichaje en terminal local.
        </p>
    </div>

    <form method="post" action="<?= escape(BASE_PATH) ?>/personal/alta" autocomplete="off" id="form-personal-alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem 1.35rem;">
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">1. DNI
                <input type="text" id="alta_dni" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="8 dígitos numéricos" required>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">2. Apellido
                <input id="alta_apellido" name="apellido" maxlength="80" placeholder="Apellido" required>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">3. Nombre
                <input id="alta_nombre" name="nombre" maxlength="80" placeholder="Nombre" required>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">4. WhatsApp
                <input type="tel" id="alta_telefono_whatsapp" name="telefono_whatsapp" maxlength="25" placeholder="+54 9 3764 123456" required>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">5. Función operativa
                <select id="alta_funcion_operativa" name="funcion_operativa" class="form-control">
                    <?php foreach (PersonalVoluntario::ROLES as $role): ?>
                        <option value="<?= escape($role) ?>" <?= $role === 'Auxiliar de Sala' ? 'selected' : '' ?>><?= escape($role) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">6. Valor hora ($)
                <input id="alta_valor_hora" name="valor_hora" inputmode="decimal" value="<?= escape($rateVal) ?>" required>
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text); margin: 0;">7. PIN de fichaje (4 dígitos)
                <input type="password" id="alta_pin" name="pin" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="new-password" placeholder="••••" required>
            </label>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 1.5rem;">
            <button type="submit" class="btn btn-accent" style="margin: 0; background-color: var(--accent); color: #ffffff; font-weight: 700; padding: 0.65rem 1.5rem;">
                <i class="fa-solid fa-user-plus mr-1"></i> Registrar Personal
            </button>
        </div>
    </form>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
