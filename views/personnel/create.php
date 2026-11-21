<?php
$pageHeading = 'Registrar Personal Voluntario (CU-07)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<div style="margin-bottom: 1.25rem;">
    <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary"><i class="fa-solid fa-arrow-left mr-1"></i> Volver al padrón de personal</a>
</div>

<?php if ($error !== ''): ?>
    <p class="alert alert-danger" role="alert"><i class="fa-solid fa-triangle-exclamation mr-1"></i> <?= escape($error) ?></p>
<?php endif; ?>

<div class="card" style="max-width: 820px; margin: 0 auto 2rem; background: var(--surface); padding: 1.75rem 2rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
    <div style="border-bottom: 2px solid var(--border-light); padding-bottom: 1rem; margin-bottom: 1.5rem;">
        <h2 style="margin: 0; color: var(--primary); font-size: 1.35rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fa-solid fa-user-plus"></i> Alta de Nuevo Personal Voluntario
        </h2>
        <p style="margin: 0.35rem 0 0; color: var(--text-muted); font-size: 0.88rem;">
            Ingresá los datos filiatorios y operativos del colaborador. El PIN asignado es confidencial para fichaje en terminal.
        </p>
    </div>

    <form method="post" action="<?= escape(BASE_PATH) ?>/personal/alta" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem 1.5rem;">
            <label style="font-weight: 600; font-size: 0.9rem;">DNI
                <input type="text" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="8 dígitos numéricos" required>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">Nombre
                <input name="nombre" maxlength="80" placeholder="Nombre de pila" required>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">Apellido
                <input name="apellido" maxlength="80" placeholder="Apellido familiar" required>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">Teléfono WhatsApp
                <input type="tel" name="telefono_whatsapp" maxlength="25" placeholder="+54 9 11 ..." required>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">Función operativa
                <select name="funcion_operativa">
                    <?php foreach (PersonalVoluntario::ROLES as $role): ?>
                        <option value="<?= escape($role) ?>"><?= escape($role) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">Valor por hora ($)
                <input name="valor_hora" inputmode="decimal" placeholder="0.00" required>
            </label>
            <label style="font-weight: 600; font-size: 0.9rem;">PIN de fichaje (4 dígitos)
                <input type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="new-password" placeholder="••••" required>
            </label>
        </div>

        <div style="background: var(--surface-alt); padding: 0.85rem 1.15rem; border-radius: var(--radius); margin: 1.5rem 0; border: 1px solid var(--border);">
            <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0; line-height: 1.45;">
                <i class="fa-solid fa-circle-info mr-1" style="color: var(--primary);"></i>
                El personal se registra en estado <strong>activo</strong> sin crear cuenta web. El PIN no se vuelve a mostrar por seguridad. La tarifa por hora ingresada rige a partir de este registro y no modifica liquidaciones anteriores.
            </p>
        </div>

        <div style="display: flex; gap: 0.75rem; align-items: center; justify-content: flex-end;">
            <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff;">
                <i class="fa-solid fa-user-plus mr-1"></i> Registrar Personal
            </button>
        </div>
    </form>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
