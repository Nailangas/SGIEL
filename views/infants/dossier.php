<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Legajo de Infante — SGIEL</title>
    <link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css">
    <style>
        .dossier-box { background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 20px; }
        .dossier-title { border-bottom: 2px solid #2c3e50; padding-bottom: 8px; color: #2c3e50; }
        .badge-active { background: #d4edda; color: #155724; padding: 4px 8px; border-radius: 4px; font-weight: bold; }
    </style>
</head>
<body>
<main>
    <h1>Legajo Integral de Infante (CU-28)</h1>
    <nav>
        <a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes">Padrón de Infantes</a>
        <?php if ($userRole === 'SuperAdmin'): ?>
            <a href="<?= escape(BASE_PATH) ?>/infantes/matricular?id_infante=<?= (int)$d['id_infante'] ?>">Matricular</a>
        <?php endif; ?>
    </nav>

    <?php if ($success !== ''): ?>
        <p role="status" style="color: green; font-weight: bold;"><?= escape($success) ?></p>
    <?php endif; ?>

    <div class="dossier-box">
        <h2 class="dossier-title">Datos Filiatorios del Infante</h2>
        <p><strong>Apellido y Nombre:</strong> <?= escape($d['apellido'] . ', ' . $d['nombre']) ?></p>
        <p><strong>DNI:</strong> <?= escape($d['dni']) ?></p>
        <p><strong>Fecha de Nacimiento:</strong> <?= escape($d['fecha_nacimiento']) ?> (<?= (int)$d['edad'] ?> años)</p>
        <p><strong>Estado del Expediente:</strong> <span class="badge-active"><?= escape($d['estado_expediente']) ?></span></p>
    </div>

    <div class="dossier-box">
        <h2 class="dossier-title">Tutor Responsable</h2>
        <p><strong>Nombre completo:</strong> <?= escape($d['tutor_apellido'] . ', ' . $d['tutor_nombre']) ?> (DNI <?= escape($d['tutor_dni']) ?>)</p>
        <p><strong>Parentesco:</strong> <?= escape($d['tutor_parentesco'] ?? 'No especificado') ?></p>
        <p><strong>Teléfono WhatsApp:</strong>
            <?php if (!empty($d['tutor_telefono'])):
                $wUrl = WhatsAppContact::url((string)$d['tutor_telefono']);
                if ($wUrl): ?>
                    <a href="<?= escape($wUrl) ?>" target="_blank" rel="noopener noreferrer"><?= escape($d['tutor_telefono']) ?></a>
                <?php else: ?>
                    <?= escape($d['tutor_telefono']) ?>
                <?php endif;
            else: ?>
                <em>Sin teléfono registrado</em>
            <?php endif; ?>
        </p>
        <p><strong>Domicilio / Barrio:</strong> <?= escape($d['tutor_domicilio'] ?? '-') ?></p>
    </div>

    <div class="dossier-box">
        <h2 class="dossier-title">Matrícula y Espacio Formativo</h2>
        <?php if ($d['matricula']): ?>
            <p><strong>Salita actual:</strong> <?= escape($d['matricula']['nombre_espacio']) ?></p>
            <p><strong>Ciclo lectivo:</strong> <?= (int)$d['matricula']['ciclo_lectivo'] ?></p>
            <p><strong>Fecha de alta:</strong> <?= escape($d['matricula']['fecha_alta']) ?></p>
            <p><strong>Estado de matrícula:</strong> <span class="badge-active"><?= escape($d['matricula']['estado_matricula']) ?></span></p>

            <h3>Cadena de Custodia Infantil Ex-Ante (Hoy)</h3>
            <?php if (!empty($d['custodia_hoy'])): ?>
                <ul>
                    <?php foreach ($d['custodia_hoy'] as $c): ?>
                        <li>
                            <strong>Turno <?= escape($c['turno']) ?>:</strong> <?= escape($c['aux_apellido'] . ', ' . $c['aux_nombre']) ?>
                            (Tel: <?= escape($c['aux_telefono']) ?>)
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p><em>No hay auxiliares asignadas a cargo de esta salita en la fecha actual.</em></p>
            <?php endif; ?>
        <?php else: ?>
            <p><em>El menor no registra matrícula activa en el ciclo lectivo vigente.</em></p>
            <?php if ($userRole === 'SuperAdmin'): ?>
                <a href="<?= escape(BASE_PATH) ?>/infantes/matricular?id_infante=<?= (int)$d['id_infante'] ?>">Iniciar trámite de matriculación</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
