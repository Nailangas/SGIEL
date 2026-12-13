<?php
$pageHeading = 'Asistencias registradas';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$formatTurn = static fn($t) => $t === 'Manana' ? 'Mañana' : (string)$t;
?>
<nav class="sgiel-subnav" aria-label="Navegación de asistencias y jornadas">
    <a href="<?= escape(BASE_PATH) ?>/presencias" class="sgiel-subnav__link is-active" aria-current="page"><i class="fa-solid fa-user-check" aria-hidden="true"></i> Asistencias del día</a>
    <a href="<?= escape(BASE_PATH) ?>/jornadas/historial" class="sgiel-subnav__link"><i class="fa-solid fa-business-time" aria-hidden="true"></i> Historial de jornadas</a>
    <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas" class="sgiel-subnav__link"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Jornadas inconclusas</a>
</nav>

<section class="sgiel-card sgiel-card--accent-top">
    <p class="sgiel-callout">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        Los registros no indican quién está actualmente en el establecimiento. Para infantes no se muestra una salida en esta consulta.
    </p>
    <form method="get" action="<?= escape(BASE_PATH) ?>/presencias" class="sgiel-toolbar-row">
        <div class="sgiel-field">
            <label for="fecha">Fecha de consulta</label>
            <input id="fecha" name="fecha" type="date" class="sgiel-control" value="<?= escape($date) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Consultar</button>
    </form>
</section>

<?php if ($error !== ''): ?>
    <p role="alert" class="alert alert-danger"><?= escape($error) ?></p>
<?php else: ?>
    <section class="sgiel-card">
        <div class="sgiel-card__header">
            <h2 class="sgiel-card__title"><i class="fa-solid fa-children" aria-hidden="true"></i> Infantes con asistencia registrada como presente</h2>
            <span class="badge badge-purple"><?= count($children) ?> registro(s)</span>
        </div>
        <?php if (!$children): ?>
            <p class="sgiel-empty-state">No hay asistencias de infantes registradas como presentes.</p>
        <?php else: ?>
            <div class="sgiel-table-wrap">
                <table class="sgiel-table">
                    <thead>
                        <tr>
                            <th>Infante</th>
                            <th>Sala registrada</th>
                            <th>Turno</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($children as $row): ?>
                            <tr>
                                <td><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></td>
                                <td><?= escape($row['nombre_espacio']) ?></td>
                                <td><?= escape($formatTurn($row['turno'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="sgiel-card">
        <div class="sgiel-card__header">
            <h2 class="sgiel-card__title"><i class="fa-solid fa-user-clock" aria-hidden="true"></i> Jornadas registradas del personal</h2>
            <span class="badge badge-purple"><?= count($staff) ?> registro(s)</span>
        </div>
        <?php if (!$staff): ?>
            <p class="sgiel-empty-state">No hay jornadas registradas.</p>
        <?php else: ?>
            <div class="sgiel-table-wrap">
                <table class="sgiel-table">
                    <thead>
                        <tr>
                            <th>Personal</th>
                            <th>Entrada</th>
                            <th>Salida</th>
                            <th>Estado</th>
                            <th>Horas registradas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff as $row):
                            $noExit = $row['hora_salida'] === null || $row['hora_salida'] === '';
                            $isInconclusa = stripos((string)$row['estado_jornada'], 'inconclusa') !== false;
                        ?>
                            <tr>
                                <td><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></td>
                                <td><?= escape($row['hora_entrada']) ?></td>
                                <td><?= $noExit ? '<span class="badge badge-warn">Sin salida</span>' : escape($row['hora_salida']) ?></td>
                                <td><span class="badge <?= $isInconclusa ? 'badge-warn' : 'badge-ok' ?>"><?= escape($row['estado_jornada']) ?></span></td>
                                <td><?= $noExit ? 'Sin salida' : escape($row['horas_trabajadas']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
