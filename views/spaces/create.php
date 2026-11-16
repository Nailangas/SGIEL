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
    <p>Total de espacios: <?= count($spaces) ?></p>
    <h2>Salas y Cupos</h2>
    <p>Dotación recomendada según matrículas vigentes y Niños por persona, redondeada hacia arriba. No asigna personal automáticamente. Sin matrículas: 0 personas.</p>
    <div style="overflow-x:auto"><table>
        <thead><tr><th>Nombre</th><th>Tipo</th><th>Turno</th><th>Cupo máximo</th><th>Cupo disponible</th><th>Vigentes</th><th>Dotación recomendada</th><th>Editar cupos y estado</th></tr></thead>
        <tbody>
        <?php foreach ($spaces as $space): ?>
            <tr>
                <td><?= escape($space['nombre_espacio']) ?></td>
                <td><?= escape($space['tipo_espacio']) ?></td>
                <td><?= escape($space['turno'] === 'Manana' ? 'Mañana' : $space['turno']) ?></td>
                <td><?= escape((string) $space['cupo_maximo']) ?></td>
                <td><?= escape((string) $space['cupo_disponible']) ?></td>
                <td><?= escape((string) $space['ocupados']) ?></td>
                <td><?= escape((string) $space['personas_recomendadas']) ?> personas
                    <?php if ($space['personas_recomendadas'] > 2): ?><strong>Supera 2 personas</strong><?php endif; ?>
                </td>
                <td><form method="post" action="<?= escape(BASE_PATH) ?>/salas">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" value="<?= escape((string) $space['id_espacio']) ?>">
                    <label>Cupo máximo <input name="cupo" type="number" min="1" max="2147483647" step="1" value="<?= escape((string) $space['cupo_maximo']) ?>" required></label>
                    <label>Niños por persona <input name="ratio" type="number" min="1" max="2147483647" step="1" value="<?= escape((string) $space['ratio_recomendado_auxiliar']) ?>" required></label>
                    <label>Estado <select name="activo"><option value="1" <?= $space['activo'] ? 'selected' : '' ?>>Activa</option><option value="0" <?= !$space['activo'] ? 'selected' : '' ?>>Inactiva</option></select></label>
                    <button type="submit">Guardar cupos y estado</button>
                </form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p>Nombre, tipo y turno no se modifican al editar. Inactivar no elimina matrículas ni asignaciones.</p>
    <h2><i class="fa-solid fa-chalkboard mr-1"></i> Registrar sala o taller</h2>
    <form method="post" action="<?= escape(BASE_PATH) ?>/salas/alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="accion" value="crear">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
        <label>Nombre <input name="nombre" maxlength="80" pattern="[^\x00-\x1F\x7F]+" required></label>
        <label>Tipo <select name="tipo" required>
            <option value="">Seleccionar</option>
            <option value="Salita Maternal">Salita Maternal</option>
            <option value="Taller Apoyo Escolar">Apoyo Escolar</option>
            <option value="Taller Comunitario">Taller Comunitario</option>
        </select></label>
        <label>Turno <select name="turno" required>
            <option value="">Seleccionar</option><option value="Manana">Mañana</option><option value="Tarde">Tarde</option>
        </select></label>
        <label>Cupo máximo <input name="cupo" type="number" min="1" max="2147483647" step="1" required></label>
        <label>Niños por persona <input name="ratio" type="number" min="1" max="2147483647" step="1" value="10" required></label>
        </div>
        <button type="submit" class="btn btn-accent"><i class="fa-solid fa-plus mr-1"></i> Registrar Espacio</button>
    </form>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
