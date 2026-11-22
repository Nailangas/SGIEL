<?php
$hasLayout = is_file(dirname(__DIR__) . '/layout/header.php');
if ($hasLayout) {
    $pageHeading = 'Padrón institucional de infantes (CU-18)';
    require dirname(__DIR__) . '/layout/header.php';
    require dirname(__DIR__) . '/layout/nav.php';
} else { ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Padrón institucional de infantes — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main>
<h1>Padrón institucional de infantes</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<?php } ?>

<div style="display: flex; gap: 0.6rem; margin-bottom: 1.5rem; flex-wrap: wrap; align-items: center;">
    <?php if (($user['role'] ?? '') === 'SuperAdmin'): ?>
        <a href="<?= escape(BASE_PATH) ?>/infantes/alta" class="btn btn-accent" style="margin: 0; padding: 0.55rem 1.15rem; font-size: 0.85rem; font-weight: 700; background-color: #4A235A; color: #ffffff; border-radius: 12px;"><i class="fa-solid fa-child-reaching mr-1 text-amber-300"></i> + Registrar Nuevo Infante</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes/espera" class="btn btn-secondary" style="margin: 0; padding: 0.55rem 1.15rem; font-size: 0.85rem; font-weight: 700; border-radius: 12px;"><i class="fa-solid fa-list-ol mr-1 text-purple-600"></i> Lista de Espera FIFO</a>
        <a href="<?= escape(BASE_PATH) ?>/tutores/alta" class="btn btn-secondary" style="margin: 0; padding: 0.55rem 1.15rem; font-size: 0.85rem; font-weight: 700; border-radius: 12px;"><i class="fa-solid fa-user-group mr-1 text-emerald-600"></i> Tutores responsables</a>
    <?php endif; ?>
    <a href="<?= escape(BASE_PATH) ?>/infantes/lote" class="btn btn-secondary" style="margin: 0; padding: 0.55rem 1.15rem; font-size: 0.85rem; font-weight: 700; border-radius: 12px;"><i class="fa-solid fa-layer-group mr-1 text-amber-500"></i> Gestión Múltiple en Lote</a>
</div>

    <?php if (($success ?? '') !== ''): ?>
        <p role="status" class="alert alert-success" style="font-weight: 700;"><?= escape($success) ?></p>
    <?php endif; ?>

<div class="card" style="background: var(--surface); border: 1px solid var(--border); border-top: 5px solid #1E4D2B; border-radius: var(--radius-lg); padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow);">
    <p id="infant-filter-help" style="margin: 0 0 1rem; color: var(--text-muted); font-size: 0.88rem; font-weight: 500;"><i class="fa-solid fa-filter mr-1"></i> El padrón se muestra al ingresar. Los filtros se aplican automáticamente al modificarlos; también puede presionar Buscar.</p>
    <form id="infant-filters" method="get" action="<?= escape(BASE_PATH) ?>/infantes" aria-describedby="infant-filter-help">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; margin-bottom: 1rem;">
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">DNI Infante:
            <input type="text" name="dni" value="<?= escape($filters['dni']) ?>" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="8 dígitos" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">Nombre o apellido:
            <input type="text" name="nombre" value="<?= escape($filters['nombre']) ?>" maxlength="80" placeholder="Nombre / apellido" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">DNI Tutor:
            <input type="text" name="dni_tutor" value="<?= escape($filters['dni_tutor']) ?>" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="8 dígitos" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">Salita / Taller:
            <select name="id_espacio" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
                <option value="">Todas</option>
                <?php foreach ($spaces as $s): ?>
                    <option value="<?= (int)$s['id_espacio'] ?>" <?= $filters['id_espacio'] === (string)$s['id_espacio'] ? 'selected' : '' ?>>
                        <?= escape($s['nombre_espacio']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">Turno:
            <select name="turno" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
                <option value="">Todos</option>
                <option value="Manana" <?= $filters['turno'] === 'Manana' ? 'selected' : '' ?>>Mañana</option>
                <option value="Tarde" <?= $filters['turno'] === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
            </select>
        </label>
        <label style="font-weight: 700; font-size: 0.82rem; margin: 0;">Estado:
            <select name="estado" style="width: 100%; margin-top: 0.2rem; border-radius: 10px;">
                <option value="">Todos</option>
                <?php foreach (InfantRegistry::STATES as $st): ?>
                    <option value="<?= escape($st) ?>" <?= $filters['estado'] === $st ? 'selected' : '' ?>><?= escape($st) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center;">
            <button type="submit" class="btn btn-primary" style="background-color: #1E4D2B; color: #fff; padding: 0.55rem 1.35rem; border-radius: 12px;"><i class="fa-solid fa-search mr-1"></i> Buscar</button>
            <a href="<?= escape(BASE_PATH) ?>/infantes" class="btn btn-secondary" style="padding: 0.55rem 1.15rem; border-radius: 12px;">Limpiar filtros</a>
        </div>
    </form>
</div>
    <script>
    (() => {
        const form = document.getElementById('infant-filters');
        let timer;
        const applyFilters = () => {
            clearTimeout(timer);
            if (form.checkValidity()) form.requestSubmit();
        };
        form.addEventListener('input', (event) => {
            if (!event.target.matches('input[type="text"]')) return;
            clearTimeout(timer);
            timer = setTimeout(applyFilters, 800);
        });
        form.addEventListener('change', applyFilters);
        form.addEventListener('submit', () => clearTimeout(timer));
    })();
    </script>

<div class="card" style="background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
        <h3 style="margin: 0; color: #1E4D2B; font-size: 1.15rem; font-weight: 800;"><i class="fa-solid fa-children mr-1"></i> Nómina de Infantes</h3>
        <p style="margin: 0; font-size: 0.88rem; color: var(--text-muted); font-weight: 600;">Total de infantes encontrados: <strong><?= (int)$result['total'] ?></strong></p>
    </div>

    <?php if (empty($result['rows'])): ?>
        <p><em>No se encontraron infantes registrados con los criterios ingresados.</em></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>DNI</th>
                    <th>Apellido y nombre</th>
                    <th>Edad</th>
                    <th>Salita / Turno</th>
                    <th>Tutor Responsable</th>
                    <th>Teléfono Tutor</th>
                    <th>Estado</th><th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['rows'] as $row): ?>
                    <tr>
                        <td><?= escape($row['dni']) ?></td>
                        <td><strong><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></strong></td>
                        <td><?= (int)$row['edad'] ?> años</td>
                        <td>
                            <?php if ($row['nombre_espacio']): ?>
                                <?= escape($row['nombre_espacio']) ?> (<span style="font-weight: 600;"><?= escape($row['turno'] === 'Manana' ? 'Mañana' : $row['turno']) ?></span>)
                            <?php else: ?>
                                <em style="color: #94a3b8;">Sin salita asignada</em>
                            <?php endif; ?>
                        </td>
                        <td><?= escape($row['tutor_apellido'] . ', ' . $row['tutor_nombre'] . ' (DNI ' . $row['tutor_dni'] . ')') ?></td>
                        <td><?= escape($row['tutor_telefono'] ?? '-') ?></td>
                        <td><?= escape($row['estado_expediente']) ?></td>
                        <td style="white-space: nowrap;">
                            <div style="display: inline-flex; gap: 0.35rem; align-items: center; flex-wrap: wrap;">
                                <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= (int)$row['id_infante'] ?>" class="btn btn-secondary" style="padding: 0.28rem 0.55rem; font-size: 0.78rem; font-weight: 700; text-decoration: none; border-radius: 6px;"><i class="fa-solid fa-folder-open mr-1 text-purple-600"></i> Legajo</a>
                                <a href="<?= escape(BASE_PATH) ?>/infantes/medica?id=<?= (int)$row['id_infante'] ?>" class="btn btn-secondary" style="padding: 0.28rem 0.55rem; font-size: 0.78rem; font-weight: 700; text-decoration: none; border-radius: 6px;"><i class="fa-solid fa-notes-medical mr-1 text-emerald-600"></i> Médica</a>
                                <?php if ($canManageInfants ?? false): ?>
                                    <a href="<?= escape(BASE_PATH) ?>/infantes/custodia?id=<?= (int)$row['id_infante'] ?>" class="btn btn-accent" style="padding: 0.28rem 0.55rem; font-size: 0.78rem; font-weight: 700; background-color: #4A235A; color: #ffffff; text-decoration: none; border-radius: 6px;"><i class="fa-solid fa-user-shield mr-1 text-amber-300"></i> Custodia</a>
                                    <a href="<?= escape(BASE_PATH) ?>/infantes/editar?id=<?= (int)$row['id_infante'] ?>" class="btn btn-secondary" style="padding: 0.28rem 0.5rem; font-size: 0.78rem; font-weight: 700; text-decoration: none; border-radius: 6px;" title="Editar"><i class="fa-solid fa-pen-to-square"></i></a>
                                <?php endif; ?>
                                <?php if (($user['role'] ?? '') === 'SuperAdmin'): ?>
                                    <a href="<?= escape(BASE_PATH) ?>/infantes/matricular?id_infante=<?= (int)$row['id_infante'] ?>" class="btn btn-secondary" style="padding: 0.28rem 0.5rem; font-size: 0.78rem; font-weight: 700; text-decoration: none; border-radius: 6px;" title="Matricular"><i class="fa-solid fa-graduation-cap text-amber-500"></i></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <nav aria-label="Paginación">
            <?php
            $totalPages = (int)ceil($result['total'] / $result['limit']);
            if ($page > 1): ?>
                <a href="<?= escape(BASE_PATH . '/infantes?' . http_build_query(array_merge($filters, ['pagina' => $page - 1]))) ?>">Anterior</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a href="<?= escape(BASE_PATH . '/infantes?' . http_build_query(array_merge($filters, ['pagina' => $page + 1]))) ?>">Siguiente</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>

<?php if ($hasLayout): ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
<?php else: ?>
</main></body></html>
<?php endif; ?>
