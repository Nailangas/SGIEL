<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Gestión de Salas y Espacios Formativos (CU-21)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gestión de Salas y Espacios Formativos (CU-21) — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Gestión de Salas y Espacios Formativos (CU-21)</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>
<div class="card" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid var(--primary); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
        <h2 style="color: var(--primary); margin: 0; font-size: 1.25rem;"><i class="fa-solid fa-chalkboard-user mr-1"></i> Salas y Cupos</h2>
        <span class="badge" style="background: var(--primary-light); color: var(--primary); font-weight: 700; font-size: 0.88rem;">Total de espacios: <?= count($spaces) ?></span>
    </div>
    <p style="color: var(--text-muted); font-size: 0.88rem; margin: 0 0 1rem;">Dotación recomendada según matrículas vigentes y Niños por persona, redondeada hacia arriba. No asigna personal automáticamente. Sin matrículas: 0 personas.</p>
    <div style="overflow-x:auto"><table>
        <thead><tr><th>Nombre</th><th>Tipo</th><th>Turno</th><th>Cupo máximo</th><th>Cupo disponible</th><th>Vigentes</th><th>Dotación recomendada</th><th>Editar cupos y estado</th></tr></thead>
        <tbody>
        <?php foreach ($spaces as $space): ?>
            <tr>
                <td><strong><?= escape($space['nombre_espacio']) ?></strong></td>
                <td><span class="badge" style="background: var(--surface-alt); border: 1px solid var(--border); font-weight: 600;"><?= escape($space['tipo_espacio']) ?></span></td>
                <td><span class="badge <?= $space['turno'] === 'Manana' ? 'badge-manana' : 'badge-tarde' ?>" style="<?= $space['turno'] === 'Manana' ? 'background: #eaf2eb; color: #1E4D2B; border: 1px solid #cce3d0; font-weight: 700; padding: 0.25rem 0.6rem; border-radius: 999px;' : 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-weight: 700; padding: 0.25rem 0.6rem; border-radius: 999px;' ?>"><i class="fa-solid <?= $space['turno'] === 'Manana' ? 'fa-sun' : 'fa-cloud-sun' ?> mr-1"></i><?= escape($space['turno'] === 'Manana' ? 'Mañana' : $space['turno']) ?></span></td>
                <td><?= escape((string) $space['cupo_maximo']) ?></td>
                <td><strong style="color: <?= $space['cupo_disponible'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;"><?= escape((string) $space['cupo_disponible']) ?></strong></td>
                <td><?= escape((string) $space['ocupados']) ?></td>
                <td><?= escape((string) $space['personas_recomendadas']) ?> personas
                    <?php if ($space['personas_recomendadas'] > 2): ?><strong style="color: var(--amber); display: block; font-size: 0.8rem;">Supera 2 personas</strong><?php endif; ?>
                </td>
                <td><form method="post" action="<?= escape(BASE_PATH) ?>/salas" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" value="<?= escape((string) $space['id_espacio']) ?>">
                    <label style="font-size: 0.8rem; margin: 0;">Cupo máximo <input name="cupo" type="number" min="1" max="2147483647" step="1" value="<?= escape((string) $space['cupo_maximo']) ?>" required style="width: 70px; padding: 0.2rem 0.4rem;"></label>
                    <label style="font-size: 0.8rem; margin: 0;">Niños por persona <input name="ratio" type="number" min="1" max="2147483647" step="1" value="<?= escape((string) $space['ratio_recomendado_auxiliar']) ?>" required style="width: 60px; padding: 0.2rem 0.4rem;"></label>
                    <label style="font-size: 0.8rem; margin: 0;">Estado <select name="activo" style="padding: 0.2rem 0.4rem;"><option value="1" <?= $space['activo'] ? 'selected' : '' ?>>Activa</option><option value="0" <?= !$space['activo'] ? 'selected' : '' ?>>Inactiva</option></select></label>
                    <button type="submit" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;"><i class="fa-solid fa-save mr-1"></i> Guardar cupos y estado</button>
                </form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0.75rem 0 0;"><em>Nombre, tipo y turno no se modifican al editar. Inactivar no elimina matrículas ni asignaciones.</em></p>
</div>

<div class="card" style="background: var(--surface); border: 1.5px solid var(--border); border-top: 4px solid var(--accent); border-radius: var(--radius-lg); padding: 1.5rem; box-shadow: var(--shadow-sm);">
    <h2 style="color: var(--accent); margin: 0 0 1rem; font-size: 1.25rem;"><i class="fa-solid fa-chalkboard mr-1"></i> Registrar sala o taller</h2>
    <form method="post" action="<?= escape(BASE_PATH) ?>/salas/alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="accion" value="crear">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <label>Nombre <input name="nombre" maxlength="80" pattern="[^\x00-\x1F\x7F]+" placeholder="Ej: Salita Rosa" required style="width: 100%; margin-top: 0.25rem;"></label>
        <label>Tipo <select name="tipo" required style="width: 100%; margin-top: 0.25rem;">
            <option value="">Seleccionar tipo</option>
            <option value="Salita Maternal">Salita Maternal</option>
            <option value="Taller Apoyo Escolar">Apoyo Escolar</option>
            <option value="Taller Comunitario">Taller Comunitario</option>
        </select></label>
        <label>Turno <select name="turno" required style="width: 100%; margin-top: 0.25rem;">
            <option value="">Seleccionar turno</option><option value="Manana">Mañana</option><option value="Tarde">Tarde</option>
        </select></label>
        <label>Cupo máximo <input name="cupo" type="number" min="1" max="2147483647" step="1" placeholder="Ej: 15" required style="width: 100%; margin-top: 0.25rem;"></label>
        <label>Niños por persona <input name="ratio" type="number" min="1" max="2147483647" step="1" value="10" required style="width: 100%; margin-top: 0.25rem;"></label>
        </div>
        <button type="submit" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff; padding: 0.65rem 1.5rem; font-weight: 700; border: none; border-radius: var(--radius); cursor: pointer;"><i class="fa-solid fa-plus mr-1"></i> Registrar Espacio</button>
    </form>
</div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
