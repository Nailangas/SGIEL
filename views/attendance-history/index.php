<?php
$pageHeading = 'Historial de jornadas del personal';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<nav class="sgiel-subnav" aria-label="Navegación de asistencias y jornadas">
    <a href="<?= escape(BASE_PATH) ?>/presencias" class="sgiel-subnav__link"><i class="fa-solid fa-user-check" aria-hidden="true"></i> Asistencias del día</a>
    <a href="<?= escape(BASE_PATH) ?>/jornadas/historial" class="sgiel-subnav__link is-active" aria-current="page"><i class="fa-solid fa-business-time" aria-hidden="true"></i> Historial de jornadas</a>
    <a href="<?= escape(BASE_PATH) ?>/jornadas/inconclusas" class="sgiel-subnav__link"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Jornadas inconclusas</a>
</nav>

<section class="sgiel-card sgiel-card--accent-top">
    <p class="sgiel-callout">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        Las horas son las registradas en cada jornada, no una liquidación de haberes. Sin marca de salida no se muestran horas.
    </p>
    <form method="get" action="<?= escape(BASE_PATH) ?>/jornadas/historial" class="sgiel-toolbar-row">
        <div class="sgiel-field">
            <label for="desde">Desde</label>
            <input id="desde" name="desde" type="date" class="sgiel-control" value="<?= escape($from) ?>" required>
        </div>
        <div class="sgiel-field">
            <label for="hasta">Hasta</label>
            <input id="hasta" name="hasta" type="date" class="sgiel-control" value="<?= escape($to) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Consultar</button>
    </form>
</section>

<?php if ($error !== ''): ?>
    <p role="alert" class="alert alert-danger"><?= escape($error) ?></p>
<?php else: ?>
    <section class="sgiel-card">
        <div class="sgiel-card__header">
            <h2 class="sgiel-card__title"><i class="fa-solid fa-business-time" aria-hidden="true"></i> Jornadas registradas</h2>
            <span class="badge badge-purple"><?= count($rows) ?> registro(s)</span>
        </div>
        <?php if (!$rows): ?>
            <p class="sgiel-empty-state">No hay jornadas en el período.</p>
        <?php else: ?>
            <div class="sgiel-table-wrap">
                <table class="sgiel-table">
                    <thead>
                        <tr>
                            <th>Personal</th>
                            <th>Fecha</th>
                            <th>Entrada</th>
                            <th>Salida</th>
                            <th>Estado</th>
                            <th>Horas registradas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row):
                            $noExit = $row['hora_salida'] === null || $row['hora_salida'] === '';
                            $isInconclusa = stripos((string)$row['estado_jornada'], 'inconclusa') !== false;
                        ?>
                            <tr>
                                <td><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></td>
                                <td><?= escape(function_exists('format_date_ar') ? format_date_ar((string)$row['fecha']) : (string)$row['fecha']) ?></td>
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
