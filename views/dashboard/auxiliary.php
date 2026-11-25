<?php
$pageHeading = 'Inicio — Auxiliar de Sala';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<section class="med-section">
    <h2>Mis tareas</h2>
    <p>La asignación de sala y turno se verifica al abrir Asistencia Diaria.</p>
    <ul>
        <li><a href="<?= escape(BASE_PATH) ?>/disponibilidad">Mi disponibilidad</a></li>
        <li><a href="<?= escape(BASE_PATH) ?>/ausencias">Avisos de inasistencia</a></li>
        <li><a href="<?= escape(BASE_PATH) ?>/asistencia">Asistencia diaria</a></li>
        <li><a href="<?= escape(BASE_PATH) ?>/salud-preventiva">Salud preventiva</a></li>
    </ul>
</section>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
