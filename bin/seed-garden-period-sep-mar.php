<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$apply = false;
if ($args === ['--apply']) {
    $apply = true;
} elseif ($args !== [] && $args !== ['--dry-run']) {
    fwrite(STDERR, "Usage: php bin/seed-garden-period-sep-mar.php [--dry-run | --apply]\n");
    exit(2);
}

require_once __DIR__ . '/../config/Database.php';

$db = Database::getConexion();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$actorStmt = $db->prepare("SELECT id_usuario FROM usuario WHERE username = 'andrea.motte' AND activo = 1");
$actorStmt->execute();
$actorId = (int) $actorStmt->fetchColumn();
if ($actorId <= 0) {
    fwrite(STDERR, "Actor andrea.motte not found or inactive.\n");
    exit(1);
}

// 1. Load calendar rules for 2027-01-01 .. 2027-03-31
$calRows = $db->query("SELECT activity_date, activity, status FROM child_activity_calendar WHERE activity_date BETWEEN '2027-01-01' AND '2027-03-31'")->fetchAll(PDO::FETCH_ASSOC);
$calendar = [];
foreach ($calRows as $r) {
    $calendar[$r['activity_date']][$r['activity']] = $r['status'];
}

// 2. Load active non-test enrollments + custody + allergies
$enrollments = $db->query(
    "SELECT m.id_matricula, m.id_infante, m.id_espacio, e.tipo_espacio, e.turno,
            (SELECT MAX(ast.id_asignacion) FROM asignacion_sala_turno ast WHERE ast.id_espacio = m.id_espacio) AS id_custodia,
            EXISTS(SELECT 1 FROM alergia_infante al JOIN ficha_medica fm ON fm.id_ficha = al.id_ficha WHERE fm.id_infante = m.id_infante AND al.activa = 1) AS has_allergy
     FROM matricula m
     JOIN espacio_formativo e ON e.id_espacio = m.id_espacio
     WHERE m.estado_matricula = 'Vigente'
       AND e.activo = 1
       AND e.nombre_espacio NOT LIKE '%PRUEBA%'
     ORDER BY m.id_matricula"
)->fetchAll(PDO::FETCH_ASSOC);

// 3. Load active volunteers excluding protected users
$volunteers = $db->query(
    "SELECT pv.id_voluntario, pv.funcion_operativa, pv.valor_hora
     FROM personal_voluntario pv
     LEFT JOIN usuario u ON u.id_usuario = pv.id_usuario
     WHERE pv.activo = 1
       AND (u.username IS NULL OR u.username NOT IN ('naila.lesiw', 'nailalesiw'))
     ORDER BY pv.id_voluntario"
)->fetchAll(PDO::FETCH_ASSOC);

$stats = [
    'mode' => $apply ? 'apply' : 'dry-run',
    'parametro_operativo_extra' => 0,
    'insurance_policy_attachment' => 0,
    'report_evidence' => 0,
    'report_attachment' => 0,
    'report_attachment_selection' => 0,
    'report_incident_selection' => 0,
    'annual_report_reopenings' => 0,
    'asistencia_infante' => 0,
    'orden_comedor' => 0,
    'jornada' => 0,
    'liquidacion' => 0,
    'liquidacion_jornada' => 0,
];

$minimalPdf = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \ntrailer<< /Size 4 /Root 1 0 R >>\nstartxref\n190\n%%EOF\n";

$db->beginTransaction();
try {
    // --- Empty tables ---
    $extraParams = [
        'periodo_activo_simulacion' => '2026-09_2027-03',
        'cierre_receso_verano' => '2027-02-26',
        'inicio_lectivo_2027' => '2027-03-01',
    ];
    $chkParam = $db->prepare('SELECT 1 FROM parametro_operativo_extra WHERE clave = ?');
    $insParam = $db->prepare('INSERT INTO parametro_operativo_extra (clave, valor) VALUES (?, ?)');
    foreach ($extraParams as $k => $v) {
        $chkParam->execute([$k]);
        if ($chkParam->fetchColumn() === false) {
            if ($apply) $insParam->execute([$k, $v]);
            $stats['parametro_operativo_extra']++;
        }
    }

    $policyAttId = (int) $db->query('SELECT id FROM insurance_policy_attachment ORDER BY id LIMIT 1')->fetchColumn();
    if ($policyAttId === 0) {
        $policyId = (int) $db->query("SELECT id_poliza FROM poliza_seguro WHERE estado_poliza = 'Vigente' ORDER BY id_poliza DESC LIMIT 1")->fetchColumn();
        if ($policyId > 0) {
            if ($apply) {
                $st = $db->prepare('INSERT INTO insurance_policy_attachment (policy_id, actor_id, filename, mime, payload, created_at) VALUES (?, ?, ?, ?, ?, ?)');
                $st->execute([$policyId, $actorId, 'poliza-vigente-2026-2027.pdf', 'application/pdf', $minimalPdf, '2026-12-11 10:00:00']);
                $policyAttId = (int) $db->lastInsertId();
            } else {
                $policyAttId = -1;
            }
            $stats['insurance_policy_attachment']++;
        }
    }

    $reportId = (int) $db->query('SELECT id_memoria FROM memoria_anual_ia ORDER BY id_memoria DESC LIMIT 1')->fetchColumn();
    if ($reportId > 0 && $policyAttId !== 0 && (int) $db->query('SELECT COUNT(*) FROM report_evidence')->fetchColumn() === 0) {
        if ($apply) {
            $db->prepare('INSERT INTO report_evidence (report_id, epoch, attachment_id) VALUES (?, 0, ?)')->execute([$reportId, $policyAttId]);
        }
        $stats['report_evidence']++;
    }

    $repAttId = (int) $db->query('SELECT id FROM report_attachment ORDER BY id LIMIT 1')->fetchColumn();
    if ($reportId > 0 && $repAttId === 0) {
        if ($apply) {
            $st = $db->prepare('INSERT INTO report_attachment (report_id, epoch, actor_id, filename, mime, payload, created_at) VALUES (?, 0, ?, ?, ?, ?, ?)');
            $st->execute([$reportId, $actorId, 'anexo-estadistico-cierre.pdf', 'application/pdf', $minimalPdf, '2026-12-11 10:05:00']);
            $repAttId = (int) $db->lastInsertId();
        } else {
            $repAttId = -1;
        }
        $stats['report_attachment']++;
    }

    if ($reportId > 0 && $repAttId !== 0 && (int) $db->query('SELECT COUNT(*) FROM report_attachment_selection')->fetchColumn() === 0) {
        if ($apply) {
            $db->prepare('INSERT INTO report_attachment_selection (report_id, epoch, attachment_id) VALUES (?, 0, ?)')->execute([$reportId, $repAttId]);
        }
        $stats['report_attachment_selection']++;
    }

    if ($reportId > 0 && (int) $db->query('SELECT COUNT(*) FROM report_incident_selection')->fetchColumn() === 0) {
        $incidents = $db->query('SELECT id, title FROM insurance_incident ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_ASSOC);
        $order = 1;
        $insInc = $db->prepare('INSERT INTO report_incident_selection (report_id, epoch, incident_id, selection_order, institutional_summary) VALUES (?, 0, ?, ?, ?)');
        foreach ($incidents as $inc) {
            if ($apply) {
                $insInc->execute([$reportId, (int) $inc['id'], $order, 'Resumen institucional: ' . $inc['title']]);
            }
            $order++;
            $stats['report_incident_selection']++;
        }
    }

    if ($reportId > 0 && (int) $db->query('SELECT COUNT(*) FROM annual_report_reopenings')->fetchColumn() === 0) {
        $year = (int) $db->query('SELECT anio_ejercicio FROM memoria_anual_ia WHERE id_memoria = ' . $reportId)->fetchColumn();
        if ($year > 0) {
            if ($apply) {
                $st = $db->prepare('INSERT INTO annual_report_reopenings (report_id, year, version, report_json, reason, actor_id, reopened_at) VALUES (?, ?, 1, ?, ?, ?, ?)');
                $st->execute([
                    $reportId,
                    $year,
                    json_encode(['id_memoria' => $reportId, 'anio' => $year, 'estado' => 'Revision historica documentada'], JSON_THROW_ON_ERROR),
                    'Incorporacion de respaldos y evidencias de poliza en cierre institucional',
                    $actorId,
                    '2026-12-11 10:10:00',
                ]);
            }
            $stats['annual_report_reopenings']++;
        }
    }

    // --- Attendance & Kitchen Orders (2027-01-01 .. 2027-03-31) ---
    $chkAtt = $db->prepare('SELECT 1 FROM asistencia_infante WHERE id_matricula = ? AND fecha = ?');
    $insAtt = $db->prepare('INSERT INTO asistencia_infante (id_matricula, id_asignacion_custodia, fecha, estado_presentismo, hora_registro) VALUES (?, ?, ?, ?, ?)');
    $chkOrden = $db->prepare('SELECT 1 FROM orden_comedor WHERE fecha = ? AND turno = ?');
    $insOrden = $db->prepare('INSERT INTO orden_comedor (fecha, turno, total_presentes, raciones_estandar, raciones_especiales_alergia, detalle_alertas_nominales, generado_en) VALUES (?, ?, ?, ?, ?, ?, ?)');

    $start = new DateTimeImmutable('2027-01-01');
    $end = new DateTimeImmutable('2027-03-31');
    for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) {
        $date = $d->format('Y-m-d');
        $dow = (int) $d->format('N'); // 1..7
        if ($dow >= 6) continue; // weekend

        $isRecess = $date <= '2027-02-26';
        $dayCal = $calendar[$date] ?? [];
        if (!$isRecess) {
            // School restart 2027-03-01 .. 2027-03-31; exclude closed holidays and 2027-03-25 pending_no_attendance
            if (($dayCal['school'] ?? 'closed') === 'closed' || $date === '2027-03-25') {
                continue;
            }
        }

        $presentByTurno = ['Manana' => ['total' => 0, 'allergy' => 0], 'Tarde' => ['total' => 0, 'allergy' => 0]];
        foreach ($enrollments as $enr) {
            $custodia = (int) $enr['id_custodia'];
            if ($custodia <= 0) continue;

            $isDaycare = $enr['tipo_espacio'] === 'Salita Maternal';
            if ($isRecess) {
                if ($isDaycare && ($dayCal['daycare'] ?? 'closed') !== 'open') continue;
                if (!$isDaycare && ($dayCal['workshop'] ?? 'closed') !== 'open') continue;
            }

            $chkAtt->execute([(int) $enr['id_matricula'], $date]);
            if ($chkAtt->fetchColumn() !== false) continue;

            $hash = crc32($date . ':' . $enr['id_matricula']) % 100;
            $status = $hash < 86 ? 'Presente' : ($hash < 95 ? 'Ausente' : 'Justificado');
            $hora = $enr['turno'] === 'Manana' ? '08:05:00' : '14:05:00';

            if ($apply) {
                $insAtt->execute([(int) $enr['id_matricula'], $custodia, $date, $status, $hora]);
            }
            $stats['asistencia_infante']++;

            if ($status === 'Presente') {
                $t = $enr['turno'] === 'Tarde' ? 'Tarde' : 'Manana';
                $presentByTurno[$t]['total']++;
                if ((int) $enr['has_allergy'] === 1) {
                    $presentByTurno[$t]['allergy']++;
                }
            }
        }

        foreach (['Manana', 'Tarde'] as $turno) {
            $tot = $presentByTurno[$turno]['total'];
            if ($tot === 0) continue;
            $chkOrden->execute([$date, $turno]);
            if ($chkOrden->fetchColumn() !== false) continue;
            $allergy = $presentByTurno[$turno]['allergy'];
            $std = $tot - $allergy;
            $detail = $allergy > 0
                ? "$allergy racion(es) adaptada(s) por alergia alimentaria."
                : 'Sin restricciones alimentarias registradas.';
            $genAt = $date . ($turno === 'Manana' ? ' 10:05:00' : ' 16:05:00');
            if ($apply) {
                $insOrden->execute([$date, $turno, $tot, $std, $allergy, $detail, $genAt]);
            }
            $stats['orden_comedor']++;
        }
    }

    // --- Volunteer Shifts (2026-12-10 .. 2027-03-31) ---
    $chkJor = $db->prepare('SELECT 1 FROM jornada WHERE id_voluntario = ? AND fecha = ?');
    $insJor = $db->prepare("INSERT INTO jornada (id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada, justificacion_directora) VALUES (?, ?, ?, ?, ?, 'Cerrada', ?)");

    $jStart = new DateTimeImmutable('2026-12-10');
    $jEnd = new DateTimeImmutable('2027-03-31');
    $selectedVols = array_slice($volunteers, 0, 8);
    $saturdayDates = ['2026-12-26', '2027-01-09', '2027-02-06', '2027-03-06'];

    for ($d = $jStart; $d <= $jEnd; $d = $d->modify('+1 day')) {
        $date = $d->format('Y-m-d');
        $dow = (int) $d->format('N');
        $isSatShift = in_array($date, $saturdayDates, true);
        if ($dow === 7 || ($dow === 6 && !$isSatShift)) continue;

        foreach ($selectedVols as $idx => $vol) {
            if ($isSatShift && $vol['funcion_operativa'] !== 'Mantenimiento y Limpieza') continue;
            // Rotate weekday volunteers deterministically (~3 per day)
            if (!$isSatShift && ((crc32($date) + $idx) % 3 !== 0)) continue;

            $volId = (int) $vol['id_voluntario'];
            $chkJor->execute([$volId, $date]);
            if ($chkJor->fetchColumn() !== false) continue;

            $in = $isSatShift ? '08:30:00' : '08:00:00';
            $out = $isSatShift ? '13:00:00' : '12:00:00';
            $hours = $isSatShift ? '4.50' : '4.00';
            $note = $isSatShift ? 'Mantenimiento general fin de semana' : 'Jornada operativa registrada';

            if ($apply) {
                $insJor->execute([$volId, $date, $in, $out, $hours, $note]);
            }
            $stats['jornada']++;
        }
    }

    // --- Liquidaciones for 2026-12, 2027-01, 2027-02, 2027-03 ---
    if ($apply) {
        $months = [
            ['2026-12-07', '2026-12-31', '2026-12-31 18:00:00'],
            ['2027-01-01', '2027-01-31', '2027-01-31 18:00:00'],
            ['2027-02-01', '2027-02-28', '2027-02-28 18:00:00'],
            ['2027-03-01', '2027-03-31', '2027-03-31 18:00:00'],
        ];
        $findUnliq = $db->prepare(
            "SELECT j.id_jornada, j.fecha, j.hora_entrada, j.hora_salida, j.horas_trabajadas, j.estado_jornada
             FROM jornada j
             LEFT JOIN liquidacion_jornada lj ON lj.id_jornada = j.id_jornada
             WHERE j.id_voluntario = ? AND j.estado_jornada = 'Cerrada'
               AND j.fecha BETWEEN ? AND ?
               AND lj.id_jornada IS NULL
             ORDER BY j.fecha"
        );
        $insLiq = $db->prepare('INSERT INTO liquidacion (id_voluntario, fecha_desde, fecha_hasta, total_horas_liquidadas, tarifa_hora_congelada, ajuste_monto, ajuste_concepto, monto_total, ruta_recibo_pdf, fecha_emision) VALUES (?, ?, ?, ?, ?, 0.00, NULL, ?, NULL, ?)');
        $insLiqJor = $db->prepare('INSERT INTO liquidacion_jornada (id_liquidacion, id_jornada, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES (?, ?, ?, ?, ?, ?, ?)');

        foreach ($selectedVols as $vol) {
            $volId = (int) $vol['id_voluntario'];
            $rate = (float) $vol['valor_hora'];
            foreach ($months as [$from, $to, $emitted]) {
                $findUnliq->execute([$volId, $from, $to]);
                $jRows = $findUnliq->fetchAll(PDO::FETCH_ASSOC);
                if (!$jRows) continue;
                $totHours = 0.0;
                foreach ($jRows as $jr) {
                    $totHours += (float) $jr['horas_trabajadas'];
                }
                $amount = round($totHours * $rate, 2);
                $insLiq->execute([$volId, $from, $to, number_format($totHours, 2, '.', ''), number_format($rate, 2, '.', ''), number_format($amount, 2, '.', ''), $emitted]);
                $liqId = (int) $db->lastInsertId();
                $stats['liquidacion']++;
                foreach ($jRows as $jr) {
                    $insLiqJor->execute([$liqId, (int) $jr['id_jornada'], $jr['fecha'], $jr['hora_entrada'], $jr['hora_salida'], $jr['horas_trabajadas'], $jr['estado_jornada']]);
                    $stats['liquidacion_jornada']++;
                }
            }
        }
    }

    if ($apply) {
        $db->commit();
    } else {
        $db->rollBack();
    }
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . "\n");
    exit(1);
}

echo json_encode($stats, JSON_PRETTY_PRINT) . "\n";
