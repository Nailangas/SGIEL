<?php
declare(strict_types=1);

$probe = <<<'PROBE'
[$modelsDir, $label] = [$argv[1], $argv[2]];
require $modelsDir . '/ParametroSistema.php';
require $modelsDir . '/CronAutomations.php';

// 1. Validation parity for common settings availability 12 and 24
foreach (['12', '24'] as $hours) {
    $input = [
        'vacante_horas' => '72',
        'disponibilidad_horas' => $hours,
        'manana_inicio' => '08:00',
        'manana_fin' => '12:00',
        'tarde_inicio' => '13:00',
        'tarde_fin' => '17:00',
        'faltas_limite' => '3',
        'tarifa_hora' => '12.50',
        'comedor_corte_turno_hora' => '13:00',
    ];
    $validated = ParametroSistema::validate($input);
    $commonKeys = ['vacante_horas', 'disponibilidad_horas', 'manana_inicio', 'manana_fin', 'tarde_inicio', 'tarde_fin', 'faltas_limite', 'tarifa_hora', 'comedor_corte_turno_hora'];
    $filtered = array_intersect_key($validated, array_flip($commonKeys));
    echo "VALIDATE:$hours:" . json_encode($filtered, JSON_THROW_ON_ERROR) . "\n";
}

// 2. Save / version / audit parity for common settings
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$colInsurance = ($label === 'candidate') ? ', alerta_seguro_dias INTEGER NOT NULL DEFAULT 7' : '';
$db->exec("CREATE TABLE parametro_sistema (
    id INTEGER, version INTEGER, vacante_horas INTEGER, disponibilidad_horas INTEGER,
    manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT,
    faltas_limite INTEGER, tarifa_hora TEXT, comedor_corte_turno_hora TEXT NOT NULL DEFAULT '13:00' $colInsurance
);
INSERT INTO parametro_sistema (id, version, vacante_horas, disponibilidad_horas) VALUES (1, 1, 72, 12);
CREATE TABLE log_auditoria (
    id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER,
    detalle_cambio TEXT, ip_origen TEXT
);
CREATE TABLE jornada (estado_jornada TEXT, fecha TEXT);
CREATE TABLE poliza_seguro (
    id_poliza INTEGER, numero_poliza TEXT, compania_aseguradora TEXT, tipo_cobertura TEXT,
    fecha_vencimiento TEXT, estado_poliza TEXT
);
CREATE TABLE asistencia_infante (id_asistencia INTEGER, id_matricula INTEGER, estado_presentismo TEXT);
CREATE TABLE matricula (id_matricula INTEGER, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT);
CREATE TABLE infante (id_infante INTEGER, nombre TEXT, apellido TEXT);
CREATE TABLE alerta_sistema (tipo_alerta TEXT, prioridad TEXT, mensaje TEXT, leida INTEGER DEFAULT 0);
CREATE TABLE lista_espera (
    id_espera INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio_solicitado INTEGER,
    estado_espera TEXT, fecha_hora_inscripcion TEXT, fecha_hora_notificacion TEXT,
    token_confirmacion_tutor TEXT
);
CREATE TABLE espacio_formativo (id_espacio INTEGER, cupo_disponible INTEGER);
");

$model = new ParametroSistema($db);
$current = $model->current();
$saveInput = [
    'vacante_horas' => '72',
    'disponibilidad_horas' => '24',
    'manana_inicio' => '',
    'manana_fin' => '',
    'tarde_inicio' => '',
    'tarde_fin' => '',
    'faltas_limite' => '',
    'tarifa_hora' => '',
    'comedor_corte_turno_hora' => '13:00',
];
$ok = $model->save(ParametroSistema::validate($saveInput), 1, 1);
$after = $model->current();
$auditRow = $db->query('SELECT accion, tabla_afectada, detalle_cambio FROM log_auditoria WHERE accion="Modificar Parametros"')->fetch(PDO::FETCH_ASSOC);
$detail = json_decode($auditRow['detalle_cambio'], true, 512, JSON_THROW_ON_ERROR);
$filteredDetail = [
    'antes' => array_intersect_key($detail['antes'], array_flip($commonKeys)),
    'despues' => array_intersect_key($detail['despues'], array_flip($commonKeys)),
];
echo "SAVE:ok=" . ($ok ? '1' : '0') . ":version=" . $after['version'] . ":disp=" . $after['disponibilidad_horas'] . "\n";
echo "AUDIT:" . json_encode($filteredDetail, JSON_THROW_ON_ERROR) . "\n";

// 3. CronAutomations public methods parity
$cron = new CronAutomations($db);

// 3a. closeOrphanJornadas()
$db->exec("INSERT INTO jornada (estado_jornada, fecha) VALUES ('Abierta', date('now', '-1 day'))");
$closed = $cron->closeOrphanJornadas();
echo "CRON:closeOrphanJornadas=$closed\n";

// 3b. checkRepeatedAbsences()
$db->exec("INSERT INTO infante (id_infante, nombre, apellido) VALUES (1, 'Juan', 'Perez');
INSERT INTO matricula (id_matricula, id_infante, id_espacio, estado_matricula) VALUES (1, 1, 1, 'Vigente');
INSERT INTO asistencia_infante (id_asistencia, id_matricula, estado_presentismo) VALUES (1, 1, 'Ausente'), (2, 1, 'Ausente'), (3, 1, 'Ausente');
");
$absences = $cron->checkRepeatedAbsences();
echo "CRON:checkRepeatedAbsences=$absences\n";

// 3c. expireWaitlistVacancies()
$db->exec("INSERT INTO lista_espera (id_espera, id_infante, id_espacio_solicitado, estado_espera, fecha_hora_notificacion) VALUES (1, 1, 1, 'Vacante Notificada', datetime('now', '-80 hours'));
INSERT INTO lista_espera (id_espera, id_infante, id_espacio_solicitado, estado_espera, fecha_hora_inscripcion) VALUES (2, 2, 1, 'En Cola FIFO', '2026-01-01 10:00:00');
");
$expired = $cron->expireWaitlistVacancies();
echo "CRON:expireWaitlistVacancies=$expired\n";

// 3d. checkExpiringPoliciesAndMedicals() in common cases (default 7 days / non-insurance medical cases)
$targetDate7 = date('Y-m-d', strtotime('+7 days'));
$targetDate40 = date('Y-m-d', strtotime('+40 days'));
$db->exec("INSERT INTO poliza_seguro (id_poliza, numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vencimiento, estado_poliza) VALUES
    (10, 'POL-7', 'Aseguradora EBY', 'Integral', '$targetDate7', 'Vigente'),
    (20, 'POL-40', 'Aseguradora EBY', 'Integral', '$targetDate40', 'Vigente');
");
$policiesAlerted = $cron->checkExpiringPoliciesAndMedicals();
$alertsCount = (int)$db->query('SELECT COUNT(*) FROM alerta_sistema WHERE tipo_alerta = "Vencimiento Seguro EBY"')->fetchColumn();
echo "CRON:policiesAlerted=$policiesAlerted:totalAlerts=$alertsCount\n";
PROBE;

$paths = [
    'head' => [__DIR__ . '/base/models', 'head'],
    'candidate' => [__DIR__ . '/models', 'candidate'],
];
$results = [];
foreach ($paths as $name => [$dir, $label]) {
    $process = proc_open([PHP_BINARY, '-r', $probe, $dir, $label], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exit = proc_close($process);
    $results[$name] = ['stdout' => $out, 'stderr' => $err, 'exit' => $exit];
}

if ($results['head']['exit'] !== 0 || $results['candidate']['exit'] !== 0) {
    fwrite(STDERR, "Differential run failed with nonzero exit:\n" . json_encode($results, JSON_PRETTY_PRINT));
    exit(1);
}

if ($results['head']['stdout'] !== $results['candidate']['stdout'] || $results['head']['stderr'] !== $results['candidate']['stderr']) {
    fwrite(STDERR, "Differential mismatch between HEAD and candidate:\n" . json_encode($results, JSON_PRETTY_PRINT));
    exit(1);
}

echo "PASS differential HEAD vs candidate: stdout stderr exit matched\n";
echo $results['candidate']['stdout'];
