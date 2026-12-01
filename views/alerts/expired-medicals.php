<?php
$pageHeading = 'Aptos físicos vencidos — Requiere atención';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';

$dniMap = [];
$tutorMap = [];
if (!empty($rows) && class_exists('Database')) {
    try {
        $ids = array_values(array_unique(array_map(static fn($r) => (int)$r['id_infante'], $rows)));
        if ($ids !== []) {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $qDni = Database::getConexion()->prepare(
                "SELECT i.id_infante, i.dni, t.telefono_whatsapp, t.nombre AS tutor_nombre
                 FROM infante i
                 LEFT JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
                 WHERE i.id_infante IN ($ph)"
            );
            $qDni->execute($ids);
            foreach ($qDni->fetchAll(PDO::FETCH_ASSOC) as $dr) {
                $iid = (int)$dr['id_infante'];
                $dniMap[$iid] = (string)$dr['dni'];
                $tutorMap[$iid] = [
                    'telefono' => (string)($dr['telefono_whatsapp'] ?? ''),
                    'nombre' => (string)($dr['tutor_nombre'] ?? ''),
                ];
            }
        }
    } catch (Throwable) {}
}
?>
<div id="contenido">
    <div class="card" style="background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); border-top: 5px solid var(--primary); box-shadow: var(--shadow); padding: 2rem;">
        <h2 style="color: var(--primary); font-size: 1.4rem; font-weight: 800; margin-top: 0; margin-bottom: 0.75rem;">Aptos físicos vencidos — Requiere atención <span class="sgiel-tooltip-wrapper"><i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre aptos físicos vencidos"></i><span class="sgiel-tooltip-content">Lista infantes con certificado vencido para acompañamiento preventivo. Podés abrir el legajo o contactar al tutor por WhatsApp.</span></span></h2>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 1.5rem; line-height: 1.5; font-weight: 500;">Dirección: revisar la documentación desde el día siguiente al vencimiento. Esta consulta no cambia el estado del infante ni marca alertas como leídas.</p>
        <?php if (!$rows): ?>
            <div style="background: var(--surface-alt); border: 1px solid var(--border); border-radius: 10px; padding: 1rem; color: var(--text-muted); font-size: 0.95rem;">
                <p style="margin: 0;">No hay alertas pendientes de aptos vencidos para infantes activos con matrícula vigente.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; border-radius: var(--radius-lg); overflow: hidden;">
                    <caption style="text-align: left; font-weight: 800; color: var(--primary); margin-bottom: 0.75rem; font-size: 1rem;">Alertas pendientes de revisión por Dirección</caption>
                    <thead>
                        <tr style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff;">
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">DNI del Infante</th>
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Infante</th>
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: left; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Vencimiento</th>
                            <th scope="col" style="padding: 0.85rem 1rem; text-align: right; font-size: 0.85rem; font-weight: 700; color: #ffffff; white-space: nowrap;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row):
                        $idInf = (int)$row['id_infante'];
                        $dniVal = $row['dni'] ?? $dniMap[$idInf] ?? (string)$idInf;
                    ?>
                        <tr>
                            <td style="white-space: nowrap; font-family: monospace; font-weight: 700;"><?= escape((string)$dniVal) ?></td>
                            <td style="white-space: nowrap; font-weight: 700;"><?= escape($row['apellido'] . ', ' . $row['nombre']) ?></td>
                            <td style="white-space: nowrap;" data-iso="<?= escape($row['fecha_vencimiento']) ?>" title="<?= escape($row['fecha_vencimiento']) ?>"><i class="fa-regular fa-calendar-xmark mr-1 text-amber-500"></i> <?= escape(format_date_ar($row['fecha_vencimiento'])) ?></td>
                            <td style="white-space: nowrap; text-align: right;">
                                <div style="display: inline-flex; gap: 0.35rem; align-items: center; flex-wrap: wrap; justify-content: flex-end;">
                                    <a href="<?= escape(BASE_PATH) ?>/infantes/medica/<?= $idInf ?>" class="btn btn-accent" style="margin: 0; padding: 0.35rem 0.78rem; font-size: 0.8rem; background-color: #117A65; color: #ffffff; text-decoration: none; border-radius: 8px;">
                                        <i class="fa-solid fa-notes-medical"></i> Actualizar Apto (Ficha Médica)
                                    </a>
                                    <a href="<?= escape(BASE_PATH) ?>/infantes/legajo?id=<?= $idInf ?>" class="btn btn-secondary" style="margin: 0; padding: 0.35rem 0.72rem; font-size: 0.8rem; text-decoration: none; border-radius: 8px;">
                                        <i class="fa-solid fa-folder-open"></i> Legajo
                                    </a>
                                    <?php
                                    $tInfo = $tutorMap[$idInf] ?? null;
                                    $waBase = ($tInfo && $tInfo['telefono'] !== '' && class_exists('WhatsAppContact')) ? WhatsAppContact::url($tInfo['telefono']) : null;
                                    if ($waBase):
                                        $waMsg = 'Hola' . ($tInfo['nombre'] !== '' ? ' ' . $tInfo['nombre'] : '') . ', te recordamos cordialmente desde el Jardín Maternal "Rayito de Luz" renovar el certificado de apto físico de ' . $row['nombre'] . ' ' . $row['apellido'] . ' (vencido el ' . format_date_ar($row['fecha_vencimiento']) . ').';
                                    ?>
                                        <a href="<?= escape($waBase . '?text=' . rawurlencode($waMsg)) ?>" target="_blank" rel="noopener noreferrer" class="btn" style="margin: 0; padding: 0.35rem 0.7rem; font-size: 0.8rem; background-color: #25D366; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700;">
                                            <i class="fa-brands fa-whatsapp"></i> WhatsApp
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <p style="color: var(--text-muted); font-size: 0.85rem; line-height: 1.4; margin-top: 1rem; margin-bottom: 1.5rem;">Una renovación vigente deja de aparecer aquí. La ausencia de alertas no acredita aptitud médica ni ejecución del proceso nocturno.</p>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
            <a href="<?= escape(BASE_PATH) ?>/alertas" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.65rem 1.2rem; font-weight: 700; font-size: 0.9rem; border-radius: 12px; text-decoration: none;"><i class="fa-solid fa-bell"></i> Volver a Bandeja de Alertas</a>
            <a href="<?= escape(BASE_PATH) ?>/" class="btn btn-accent" style="display: inline-flex; align-items: center; justify-content: center; background: var(--accent); color: #ffffff; padding: 0.65rem 1.35rem; font-weight: 700; font-size: 0.9rem; border-radius: 12px; text-decoration: none;">Volver al inicio</a>
        </div>
    </div>
</div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
