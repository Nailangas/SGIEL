<?php
declare(strict_types=1);

// Parent-run only: this creates and destroys an owned disposable MySQL instance.
const MYSQLD = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
$mode = $argv[1] ?? '';
if (!in_array($mode, ['--smoke', '--audit'], true) || array_slice($argv, 1) !== [$mode, '--mysqld='.MYSQLD]) {
    fwrite(STDERR, "Usage: php tests/fixtures/full-app-isolated-runtime.php --smoke|--audit --mysqld=".MYSQLD."\n");
    exit(1);
}

function auditCopy(string $source, string $target): void {
    if (is_link($source) || !is_dir($source) || !mkdir($target, 0700)) throw new RuntimeException('audit_copy');
    foreach (new DirectoryIterator($source) as $entry) {
        if ($entry->isDot()) continue;
        if ($entry->isLink()) throw new RuntimeException('audit_link');
        $destination = $target.'/'.$entry->getFilename();
        if ($entry->isDir()) auditCopy($entry->getPathname(), $destination);
        elseif (!$entry->isFile() || !copy($entry->getPathname(), $destination)) throw new RuntimeException('audit_copy');
    }
}
function auditRemove(string $root): void {
    if (is_link($root) || !is_dir($root)) throw new RuntimeException('audit_cleanup');
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        if ($item->isLink() || !($item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname()))) throw new RuntimeException('audit_cleanup');
    }
    if (!rmdir($root)) throw new RuntimeException('audit_cleanup');
}
function auditStop(mixed $process): void {
    if (!is_resource($process)) return;
    $status = proc_get_status($process);
    if ($status['running']) {
        $killer = proc_open(['taskkill', '/PID', (string)$status['pid'], '/T', '/F'], [['pipe','r'], ['file','NUL','w'], ['file','NUL','w']], $pipes, null, null, ['bypass_shell'=>true]);
        if (!is_resource($killer)) throw new RuntimeException('audit_stop');
        fclose($pipes[0]);
        $code = proc_close($killer);
        if ($code !== 0 && proc_get_status($process)['running']) throw new RuntimeException('audit_stop');
    }
    proc_close($process);
}
function auditPdfErrorDiagnostics(string $root): void {
    // PHP's built-in server stderr is owned by this audit; never output its raw contents.
    $path = $root.'/http.stderr';
    if (is_link($path) || !is_file($path) || dirname((string)realpath($path)) !== realpath($root)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) return;
    $seen = [];
    foreach ($lines as $line) {
        if (!preg_match('/SGIEL: request failed \((PDOException|Error|TypeError|RuntimeException|Exception|Dompdf\\\\Exception)\): (.*)/', $line, $match)) continue;
        $entry = ['class'=>$match[1]];
        if ($match[1] === 'PDOException' && preg_match('/SQLSTATE\[([A-Z0-9]{5})\]/', $match[2], $sql)) {
            $entry['sqlstate'] = $sql[1];
            if (preg_match('/SQLSTATE\[[A-Z0-9]{5}\]: [A-Za-z ]+: ([0-9]+)\b/', $match[2], $code)) $entry['code'] = $code[1];
            if (preg_match("/Unknown column '([A-Za-z0-9_.]+)'/", $match[2], $column)) $entry['unknown_column'] = $column[1];
        }
        $key = json_encode($entry, JSON_THROW_ON_ERROR);
        $seen[$key] = $entry;
    }
    echo json_encode(['mode'=>'pdf-error-diagnostics', 'scope'=>'caught_requests_unattributed', 'exceptions'=>array_values($seen)], JSON_THROW_ON_ERROR)."\n";
}
function runAudit(string $repo, string $root, int $port, string $dbPassword, string $loginPassword, PDO $db, int $directorId, array $fixtureIds): void {
    $dni = '8'.str_pad((string)random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
    $beforeTutors = (int)$db->query('SELECT COUNT(*) FROM tutor_responsable')->fetchColumn();
    $beforeAudit = (int)$db->query("SELECT COUNT(*) FROM log_auditoria WHERE tabla_afectada='tutor_responsable'")->fetchColumn();
    $snapshot = [];
    $tables = ['tutor_responsable'=>'id_tutor','infante'=>'id_infante','espacio_formativo'=>'id_espacio','matricula'=>'id_matricula','lista_espera'=>'id_espera','personal_voluntario'=>'id_voluntario', 'usuario'=>'id_usuario', 'alergia_infante'=>null, 'apto_fisico'=>null, 'estudio_cardiograma'=>null, 'ficha_medica'=>null, 'vacuna_infante'=>null, 'alerta_sistema'=>null, 'auxiliar_sala'=>null, 'asignacion_sala_turno'=>null, 'asistencia_infante'=>'id_asistencia', 'asistencia_evento'=>'id_evento', 'orden_comedor'=>'id_orden', 'memoria_anual_ia'=>'id_memoria', 'annual_report_reopenings'=>'id', 'disponibilidad_auxiliar'=>'id_disponibilidad', 'aviso_inasistencia'=>'id_aviso', 'asignacion_custodia_version'=>null];
    foreach ($tables as $table => $key) {
        $snapshot[$table] = $db->query("SELECT * FROM $table ORDER BY ".($key ?? '1'))->fetchAll(PDO::FETCH_ASSOC);
    }
    $auditSnapshot = $db->query('SELECT * FROM log_auditoria ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
    $app = $root.'/app';
    if (!mkdir($app, 0700)) throw new RuntimeException('audit_mirror');
    $server = null; $driver = null;
    try {
        foreach (['controllers','models','services','middleware','lib','views','public'] as $dir) auditCopy($repo.'/'.$dir, $app.'/'.$dir);
        foreach (['config','vendor','storage','sessions'] as $dir) if (!mkdir($app.'/'.$dir, 0700)) throw new RuntimeException('audit_mirror');
        foreach (['index.php','config/bootstrap.php','config/Database.php','config/routes.php'] as $file) {
            if (is_link($repo.'/'.$file) || !is_file($repo.'/'.$file) || !copy($repo.'/'.$file, $app.'/'.$file)) throw new RuntimeException('audit_copy');
        }
        $autoload = realpath($repo.'/vendor/autoload.php');
        if ($autoload === false || is_link($repo.'/vendor/autoload.php') || file_put_contents($app.'/vendor/autoload.php', '<?php require '.var_export($autoload, true).';') === false) throw new RuntimeException('audit_vendor');
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
        if (!$socket) throw new RuntimeException('audit_port');
        $address = stream_socket_get_name($socket, false);
        $httpPort = (int)substr($address, strrpos($address, ':') + 1);
        fclose($socket);
        if ($httpPort < 1024 || $httpPort === 3306 || $httpPort === $port) throw new RuntimeException('audit_port');
        $env = [];
        foreach (['SystemRoot','WINDIR','PATH','TEMP','TMP','USERPROFILE','LOCALAPPDATA','APPDATA','COMSPEC','PATHEXT'] as $key) {
            $value = getenv($key); if ($value !== false) $env[$key] = $value;
        }
        $env += ['SGIEL_DB_HOST'=>'127.0.0.1','SGIEL_DB_PORT'=>(string)$port,'SGIEL_DB_NAME'=>'seed_fixture','SGIEL_DB_USER'=>'sgiel_fixture','SGIEL_DB_PASSWORD'=>$dbPassword];
        // The front controller serves only its own allowlisted static paths.
        $server = proc_open([PHP_BINARY,'-d','session.save_path='.$app.'/sessions','-S','127.0.0.1:'.$httpPort,'-t',$app,$app.'/index.php'], [['pipe','r'],['file',$root.'/http.stdout','w'],['file',$root.'/http.stderr','w']], $pipes, $app, $env, ['bypass_shell'=>true]);
        if (!is_resource($server)) throw new RuntimeException('audit_server');
        fclose($pipes[0]);
        $deadline = microtime(true)+10; $probe = false;
        do {
            if (!proc_get_status($server)['running']) throw new RuntimeException('audit_server');
            $probe = @stream_socket_client('tcp://127.0.0.1:'.$httpPort, $errno, $error, 0.2);
            if ($probe) { fclose($probe); break; }
            usleep(50000);
        } while (microtime(true)<$deadline);
        if (!$probe) throw new RuntimeException('audit_server_timeout');
        $pdfTool = getenv('SGIEL_AUDIT_PDFTOTEXT');
        $pdfTool = $pdfTool === false ? false : realpath($pdfTool);
        if ($pdfTool === false || !is_file($pdfTool)) throw new RuntimeException('audit_pdftotext_path');
        $env['SGIEL_AUDIT_PDFTOTEXT'] = $pdfTool;
        $env['SGIEL_AUDIT_BASE_URL'] = 'http://127.0.0.1:'.$httpPort.'/';
        $env['SGIEL_AUDIT_USERNAME'] = 'fixture_login'; $env['SGIEL_AUDIT_PASSWORD'] = $loginPassword;
        $env['SGIEL_AUDIT_TUTOR_DNI'] = $dni;
        $startDate = date('Y-m-d');
        $clock = $db->query('SELECT CURRENT_DATE() AS db_date, YEAR(CURRENT_DATE()) AS db_year')->fetch(PDO::FETCH_ASSOC);
        $assignmentDate = $db->query('SELECT fecha_asignacion FROM asignacion_sala_turno WHERE id_asignacion='.(int)$fixtureIds['ASSIGNMENT'])->fetchColumn();
        echo json_encode(['mode'=>'fixture-date-diagnostics', 'database_matches_php'=>$clock['db_date'] === $startDate, 'database_year_matches_php'=>(int)$clock['db_year'] === (int)substr($startDate, 0, 4), 'assignment_matches_php'=>$assignmentDate === $startDate], JSON_THROW_ON_ERROR)."\n";
        $env['SGIEL_AUDIT_SERVER_DATE'] = $startDate;
        $env['SGIEL_AUDIT_CHECKPOINT_DIR'] = $root;
        foreach ($fixtureIds as $key => $id) $env['SGIEL_AUDIT_'.$key.'_ID'] = (string)$id;
        $driver = proc_open(['node',$repo.'/tests/full-app-isolated-browser.cjs'], [['pipe','r'],['file',$root.'/driver.stdout','w'],['file',$root.'/driver.stderr','w']], $pipes, $repo, $env, ['bypass_shell'=>true]);
        if (!is_resource($driver)) throw new RuntimeException('audit_driver');
        fclose($pipes[0]); $deadline = microtime(true)+120;
        $checkpoints = [];
        do {
            // A failed earlier journey may omit its pair; still service later pairs.
            foreach (range(1, 22) as $next) {
                if (isset($checkpoints[$next]) || !is_file($root.'/checkpoint-'.$next.'.request')) continue;
                $state = [];
                $checkpointTables = $next <= 2 ? ['ficha_medica','vacuna_infante','alerta_sistema','log_auditoria','infante'] : ($next <= 4 ? ['matricula','espacio_formativo','lista_espera','log_auditoria','infante'] : array_merge(array_keys($tables), ['log_auditoria']));
                if ($next >= 13) $checkpointTables = $db->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(PDO::FETCH_COLUMN);
                foreach ($checkpointTables as $table) {
                    $rows = $db->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC);
                    $rows = array_map(static fn(array $row): string => json_encode($row, JSON_THROW_ON_ERROR), $rows);
                    sort($rows, SORT_STRING);
                    $state[$table] = $rows;
                }
                $db->exec('SET SESSION information_schema_stats_expiry=0');
                $state['counters'] = $db->query("SELECT TABLE_NAME, AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
                if (file_put_contents($root.'/checkpoint-'.$next.'.ack', hash('sha256', json_encode($state, JSON_THROW_ON_ERROR))) === false) throw new RuntimeException('checkpoint_write');
                $checkpoints[$next] = true;
            }
            $status = proc_get_status($driver);
            if (!$status['running']) break;
            if (!proc_get_status($server)['running']) throw new RuntimeException('audit_server');
            usleep(100000);
        } while (microtime(true)<$deadline);
        if ($status['running']) throw new RuntimeException('audit_timeout');
        $exit = $status['exitcode']; proc_close($driver); $driver = null;
        $output = file_get_contents($root.'/driver.stdout');
        if ($output !== false && $output !== '') echo $output;
        if ($exit !== 0 || count($checkpoints) !== 22) throw new RuntimeException('audit_driver_failed');
        $tutors = $db->query('SELECT id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,email,domicilio_barrio FROM tutor_responsable')->fetchAll(PDO::FETCH_ASSOC);
        $audits = $db->query("SELECT id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen FROM log_auditoria WHERE tabla_afectada='tutor_responsable'")->fetchAll(PDO::FETCH_ASSOC);
        $matchingTutors = array_values(array_filter($tutors, static fn(array $row): bool => $row['dni'] === $dni));
        $tutor = $matchingTutors[0] ?? [];
        $tutorOk = count($tutors) === $beforeTutors + 1 && count($matchingTutors) === 1 && ($tutor['dni'] ?? null) === $dni && ($tutor['nombre'] ?? null) === 'Zorplin' && ($tutor['apellido'] ?? null) === 'Ficticio' && ($tutor['parentesco'] ?? null) === 'Tutor' && ($tutor['telefono_whatsapp'] ?? null) === '+5493764123456' && ($tutor['email'] ?? null) === 'tutor@example.invalid' && ($tutor['domicilio_barrio'] ?? null) === 'Barrio Sintetico';
        $matchingAudits = array_values(array_filter($audits, static fn(array $row): bool => (int)$row['id_registro_afectado'] === (int)($tutor['id_tutor'] ?? -1)));
        $audit = $matchingAudits[0] ?? [];
        $auditOk = count($audits) === $beforeAudit + 1 && count($matchingAudits) === 1 && (int)($audit['id_usuario'] ?? 0) === $directorId && ($audit['accion'] ?? null) === 'Registrar Tutor' && ($audit['tabla_afectada'] ?? null) === 'tutor_responsable' && (int)($audit['id_registro_afectado'] ?? 0) === (int)($tutor['id_tutor'] ?? -1) && ($audit['detalle_cambio'] ?? null) === 'Alta de tutor responsable.' && ($audit['ip_origen'] ?? null) === '127.0.0.1';
        $endDate = date('Y-m-d');
        $records = $db->query('SELECT * FROM ficha_medica ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
        $vaccines = $db->query('SELECT * FROM vacuna_infante ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
        $clinicalRecords = array_values(array_filter($records, static fn(array $row): bool => (int)$row['id_infante'] === $fixtureIds['ACTIVE_INFANT']));
        $record = count($records) === count($snapshot['ficha_medica']) + 2 && count($clinicalRecords) === 1 ? $clinicalRecords[0] : [];
        $vaccine = count($vaccines) === count($snapshot['vacuna_infante']) + 1 ? end($vaccines) : [];
        $fichaId = (int)($record['id_ficha'] ?? 0); $vaccineId = (int)($vaccine['id_vacuna'] ?? 0);
        $expectedRecord = ['id_ficha'=>$record['id_ficha'] ?? null, 'id_infante'=>$fixtureIds['ACTIVE_INFANT'], 'grupo_sanguineo'=>'AB', 'factor_rh'=>'-', 'peso_kg'=>'17.00', 'talla_cm'=>'105.00', 'derivacion_caps23'=>0, 'seguimiento_escuela45'=>'Seguimiento Sintetico', 'ultima_actualizacion'=>$record['ultima_actualizacion'] ?? null, 'obs_psicopedagogica_confidencial'=>null, 'derivacion'=>null];
        $expectedVaccine = ['id_vacuna'=>$vaccine['id_vacuna'] ?? null, 'id_ficha'=>$fichaId, 'nombre_vacuna'=>'Vacuna Sintetica', 'dosis'=>'Dosis Sintetica', 'estado_vacunacion'=>'Aplicada', 'fecha_aplicacion'=>$startDate, 'lote'=>'Lote Sintetico', 'centro_salud_efector'=>'Centro Sintetico', 'id_alerta_pendiente'=>null, 'vacuna'=>null, 'efector'=>null, 'estado'=>null];
        $normal = static function(array $row): array { foreach (['id_ficha','id_infante','id_vacuna','derivacion_caps23'] as $key) if (isset($row[$key])) $row[$key] = (int)$row[$key]; return $row; };
        $expectedRecord = $normal($expectedRecord); $expectedVaccine = $normal($expectedVaccine);
        $identityLines = []; $attendanceLines = [];
        foreach (explode("\n", (string)$output) as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded) && ($decoded['mode'] ?? null) === 'clinical-form-identity') $identityLines[] = $decoded;
            if (is_array($decoded) && ($decoded['mode'] ?? null) === 'attendance-ui-journey') $attendanceLines[] = $decoded;
        }
        $attendanceEnabled = count($attendanceLines) > 0;
        $attendanceChecks = $attendanceLines[0]['checks'] ?? null;
        $attendanceOk = count($attendanceLines) === 1 && is_array($attendanceChecks) && count($attendanceChecks) > 0 && count(array_filter($attendanceChecks, static fn($check): bool => !is_array($check) || ($check['ok'] ?? null) !== true)) === 0;
        $clinicalOk = $fichaId > 0 && $vaccineId > 0 && count($identityLines) === 1 && ($identityLines[0]['fichaId'] ?? null) === (string)$fichaId && in_array($record['ultima_actualizacion'] ?? null, [$startDate, $endDate], true) && $normal($record) === $expectedRecord && $normal($vaccine) === $expectedVaccine;
        $allergies = $db->query('SELECT * FROM alergia_infante ORDER BY id_alergia')->fetchAll(PDO::FETCH_ASSOC);
        $allergy = count($allergies) === count($snapshot['alergia_infante']) + 1 ? end($allergies) : [];
        $allergyId = (int)($allergy['id_alergia'] ?? 0);
        $expectedAllergy = ['id_alergia'=>$allergyId, 'id_ficha'=>$fichaId, 'alergeno'=>'Alergeno sintetico S8', 'severidad'=>'Leve', 'menu_sustituto_indicado'=>'Dieta sintetica S8', 'activa'=>1, 'protocolo_emergencia'=>null, 'menu_sustituto_obligatorio'=>null, 'gravedad'=>null];
        $normalizedAllergy = $allergy;
        foreach (['id_alergia','id_ficha','activa'] as $key) if (isset($normalizedAllergy[$key])) $normalizedAllergy[$key] = (int)$normalizedAllergy[$key];
        $clinicalOk = $clinicalOk && $allergyId > 0 && $normalizedAllergy === $expectedAllergy;
        $expected = $snapshot;
        $infantRows = $db->query("SELECT * FROM infante WHERE dni='70000009'")->fetchAll(PDO::FETCH_ASSOC);
        $newInfant = $infantRows[0] ?? []; $newInfantId = (int)($newInfant['id_infante'] ?? 0);
        $birth = (new DateTimeImmutable($startDate))->modify('-3 years')->format('Y-m-d');
        $infantExpected = ['id_infante'=>$newInfantId, 'id_tutor'=>$fixtureIds['TUTOR'], 'dni'=>'70000009', 'nombre'=>'Ingreso', 'apellido'=>'Sintetico', 'fecha_nacimiento'=>$birth, 'escuela_contra_turno'=>null, 'estado_expediente'=>'Activo', 'fecha_alta'=>null, 'fecha_baja'=>null, 'motivo_baja'=>null, 'autorizados_retiro'=>null, 'observaciones_pedagogicas'=>null, 'estado'=>'Matriculado'];
        $infantNormalized = $newInfant;
        foreach (['id_infante','id_tutor'] as $key) if (isset($infantNormalized[$key])) $infantNormalized[$key] = (int)$infantNormalized[$key];
        $medicalQuery = $db->prepare('SELECT * FROM ficha_medica WHERE id_infante=?');
        $medicalQuery->execute([$newInfantId]); $medicalRows = $medicalQuery->fetchAll(PDO::FETCH_ASSOC);
        $newMedical = $medicalRows[0] ?? []; $newMedicalId = (int)($newMedical['id_ficha'] ?? 0);
        $medicalExpected = ['id_ficha'=>$newMedicalId, 'id_infante'=>$newInfantId, 'grupo_sanguineo'=>'O', 'factor_rh'=>'+', 'peso_kg'=>'0.00', 'talla_cm'=>'0.00', 'derivacion_caps23'=>0, 'seguimiento_escuela45'=>null, 'ultima_actualizacion'=>$startDate, 'obs_psicopedagogica_confidencial'=>null, 'derivacion'=>null];
        $medicalNormalized = $newMedical;
        foreach (['id_ficha','id_infante','derivacion_caps23'] as $key) if (isset($medicalNormalized[$key])) $medicalNormalized[$key] = (int)$medicalNormalized[$key];
        $registrationOk = $startDate === $endDate && count($infantRows) === 1 && $newInfantId > 0 && $infantNormalized === $infantExpected && count($medicalRows) === 1 && $newMedicalId > 0 && $medicalNormalized === $medicalExpected;
        $expected['infante'][] = $newInfant;
        $notices = $db->query('SELECT * FROM aviso_inasistencia ORDER BY id_aviso')->fetchAll(PDO::FETCH_ASSOC);
        $notice = count($notices) === count($snapshot['aviso_inasistencia']) + 1 ? end($notices) : [];
        $noticeId = (int)($notice['id_aviso'] ?? 0);
        $noticeExpected = ['id_aviso'=>$noticeId, 'id_auxiliar'=>$fixtureIds['AUXILIARY'], 'fecha_ausencia'=>$startDate, 'turno'=>'Tarde', 'motivo'=>'Salud', 'fecha_hora_aviso'=>$notice['fecha_hora_aviso'] ?? null, 'tipo_novedad'=>'Inasistencia Total', 'observacion'=>'Aviso sintetico S8', 'estado'=>'Cancelado Confirmado', 'id_asignacion_original'=>null, 'id_auxiliar_original'=>$fixtureIds['AUXILIARY'], 'id_alerta_cobertura'=>null, 'actualizado_en'=>$notice['actualizado_en'] ?? null];
        $noticeNormalized = $notice;
        foreach (['id_aviso','id_auxiliar','id_auxiliar_original'] as $key) if (isset($noticeNormalized[$key])) $noticeNormalized[$key] = (int)$noticeNormalized[$key];
        $noticeOk = $noticeId > 0 && $startDate === $endDate && substr($notice['fecha_hora_aviso'] ?? '', 0, 10) === $clock['db_date'] && substr($notice['actualizado_en'] ?? '', 0, 10) === $clock['db_date'] && $noticeNormalized === $noticeExpected;
        $expected['aviso_inasistencia'][] = $notice;
        $expected['ficha_medica'][] = $record; $expected['ficha_medica'][] = $newMedical; $expected['vacuna_infante'][] = $vaccine; $expected['alergia_infante'][] = $allergy;
        $matriculas = $db->query('SELECT * FROM matricula ORDER BY id_matricula')->fetchAll(PDO::FETCH_ASSOC);
        $enrollment = count($matriculas) === count($snapshot['matricula']) + 1 ? end($matriculas) : [];
        $enrollmentId = (int)($enrollment['id_matricula'] ?? 0);
        $expectedEnrollment = ['id_matricula'=>$enrollmentId, 'id_infante'=>$fixtureIds['ASPIRANT_INFANT'], 'id_espacio'=>$fixtureIds['SPACE'], 'ciclo_lectivo'=>(int)substr($startDate, 0, 4), 'fecha_alta'=>$startDate, 'estado_matricula'=>'Vigente', 'motivo_baja'=>null];
        $normalizeEnrollment = static function(array $row): array { foreach (['id_matricula','id_infante','id_espacio','ciclo_lectivo'] as $key) if (isset($row[$key])) $row[$key] = (int)$row[$key]; return $row; };
        $matriculationOk = $startDate === $endDate && $enrollmentId > 0 && $normalizeEnrollment($enrollment) === $expectedEnrollment;
        $expected['matricula'][] = $enrollment;
        $foundInfant = 0; $foundSpace = 0;
        foreach ($expected['infante'] as &$row) if ((int)$row['id_infante'] === $fixtureIds['ASPIRANT_INFANT']) { $foundInfant++; $row['estado_expediente'] = 'Activo'; }
        unset($row);
        foreach ($expected['espacio_formativo'] as &$row) if ((int)$row['id_espacio'] === $fixtureIds['SPACE']) { $foundSpace++; $row['cupo_disponible'] = (int)$row['cupo_disponible'] - 1; }
        unset($row);
        $matriculationOk = $matriculationOk && $foundInfant === 1 && $foundSpace === 1;
        $attendanceDetail = []; $orderDetail = []; $attendanceId = 0; $eventId = 0; $orderId = 0;
        if ($attendanceEnabled) {
            $attendanceRows = $db->query('SELECT * FROM asistencia_infante ORDER BY id_asistencia')->fetchAll(PDO::FETCH_ASSOC);
            $eventRows = $db->query('SELECT * FROM asistencia_evento ORDER BY id_evento')->fetchAll(PDO::FETCH_ASSOC);
            $orderRows = $db->query('SELECT * FROM orden_comedor ORDER BY id_orden')->fetchAll(PDO::FETCH_ASSOC);
            $attendance = count($attendanceRows) === count($snapshot['asistencia_infante']) + 1 ? end($attendanceRows) : [];
            $event = count($eventRows) === count($snapshot['asistencia_evento']) + 1 ? end($eventRows) : [];
            $order = count($orderRows) === count($snapshot['orden_comedor']) + 1 ? end($orderRows) : [];
            $attendanceId = (int)($attendance['id_asistencia'] ?? 0); $eventId = (int)($event['id_evento'] ?? 0); $orderId = (int)($order['id_orden'] ?? 0);
            $time = $attendance['hora_registro'] ?? null;
            $generated = $order['generado_en'] ?? null;
            $attendanceExpected = ['id_asistencia'=>$attendanceId, 'id_matricula'=>$fixtureIds['ENROLLMENT'], 'id_asignacion_custodia'=>$fixtureIds['ASSIGNMENT'], 'fecha'=>$startDate, 'estado_presentismo'=>'Presente', 'hora_registro'=>$time];
            $eventExpected = ['id_evento'=>$eventId, 'id_asistencia'=>$attendanceId, 'id_usuario'=>$directorId, 'fecha'=>$startDate, 'hora_registro'=>$time, 'estado_presentismo'=>'Presente', 'id_asignacion'=>$fixtureIds['ASSIGNMENT'], 'id_auxiliar'=>$fixtureIds['AUXILIARY'], 'id_espacio'=>$fixtureIds['SPACE'], 'fecha_asignacion'=>$startDate, 'turno'=>'Manana', 'estado_cobertura'=>'Activa'];
            $orderExpected = ['id_orden'=>$orderId, 'fecha'=>$startDate, 'turno'=>'Manana', 'total_presentes'=>1, 'raciones_estandar'=>1, 'raciones_especiales_alergia'=>0, 'detalle_alertas_nominales'=>'[]', 'generado_en'=>$generated];
            $normalizeIds = static function(array $row): array { foreach ($row as $key => $value) if ($value !== null && (str_starts_with($key, 'id_') || in_array($key, ['total_presentes','raciones_estandar','raciones_especiales_alergia'], true))) $row[$key] = (int)$value; return $row; };
            $attendanceOk = $attendanceOk && $attendanceId > 0 && $eventId > 0 && $orderId > 0 && $startDate === $endDate && is_string($time) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $time) === 1 && is_string($generated) && substr($generated, 0, 10) === $clock['db_date'] && $normalizeIds($attendance) === $attendanceExpected && $normalizeIds($event) === $eventExpected && $normalizeIds($order) === $orderExpected;
            $expected['asistencia_infante'][] = $attendance; $expected['asistencia_evento'][] = $event; $expected['orden_comedor'][] = $order;
            $orderDetail = ['id_orden'=>$orderId, 'fecha'=>$startDate, 'turno'=>'Manana', 'total_presentes'=>1, 'raciones_estandar'=>1, 'raciones_especiales'=>0];
            $attendanceDetail = ['salita'=>'Sala Sintetica', 'turno'=>'Manana', 'asistencias_cargadas'=>1, 'eventos'=>[['id_asistencia'=>$attendanceId, 'id_evento'=>$eventId]], 'orden_comedor'=>$orderDetail];
        }
        $changes = [];
        foreach ([['infante','id_infante',$fixtureIds['ACTIVE_INFANT'],'escuela_contra_turno','Escuela Sintetica'], ['personal_voluntario','id_voluntario',$fixtureIds['PERSONNEL'],'telefono_whatsapp','+5493764123456']] as [$table,$key,$id,$field,$value]) {
            $found = 0;
            foreach ($expected[$table] as &$row) {
                if ((int)$row[$key] !== $id) continue;
                $found++;
                $changes[$table] = [$field => ['before'=>$row[$field], 'after'=>$value]];
                $row[$field] = $value;
            }
            unset($row);
            if ($found !== 1) throw new RuntimeException('fixture_snapshot_identity');
        }
        // The fixture has no availability rows. The save inserts every day/shift exactly once.
        $dayIndex = (int)date('N', strtotime($startDate));
        $days = ['Lunes','Martes','Miercoles','Jueves','Viernes'];
        $selected = [$days[$dayIndex <= 5 ? $dayIndex - 1 : 0].'_Manana', 'Viernes_Tarde'];
        sort($selected);
        $availability = $db->query('SELECT * FROM disponibilidad_auxiliar ORDER BY id_disponibilidad')->fetchAll(PDO::FETCH_ASSOC);
        $availabilityOk = count($snapshot['disponibilidad_auxiliar']) === 0 && count($availability) === 10;
        $seen = [];
        foreach ($availability as $row) {
            $slot = $row['dia_semana'].'_'.$row['turno'];
            $seen[] = $slot;
            $availabilityOk = $availabilityOk && (int)$row['id_disponibilidad'] > 0 && (int)$row['id_auxiliar'] === $fixtureIds['AUXILIARY'] && in_array($row['dia_semana'], $days, true) && in_array($row['turno'], ['Manana','Tarde'], true) && (int)$row['disponible'] === (int)in_array($slot, $selected, true) && substr($row['actualizado_en'], 0, 10) === $clock['db_date'];
        }
        $availabilityOk = $availabilityOk && count(array_unique($seen)) === 10;
        $expected['disponibilidad_auxiliar'] = $availability;
        $rooms = $db->query('SELECT * FROM espacio_formativo ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);
        $roomMatches = array_values(array_filter($rooms, static fn(array $row): bool => $row['nombre_espacio'] === 'Sala S8 Sintetica'));
        $room = $roomMatches[0] ?? []; $roomId = (int)($room['id_espacio'] ?? 0);
        $roomExpected = ['id_espacio'=>$roomId, 'nombre_espacio'=>'Sala S8 Sintetica', 'descripcion'=>'Descripcion sintetica S8 conservada', 'tipo_espacio'=>'Salita Maternal', 'turno'=>'Manana', 'cupo_maximo'=>3, 'cupo_disponible'=>3, 'ratio_recomendado_auxiliar'=>2, 'activo'=>1];
        $roomNormalized = $room;
        foreach (['id_espacio','cupo_maximo','cupo_disponible','ratio_recomendado_auxiliar','activo'] as $key) if (isset($roomNormalized[$key])) $roomNormalized[$key] = (int)$roomNormalized[$key];
        $roomOk = count($roomMatches) === 1 && count($rooms) === count($snapshot['espacio_formativo']) + 1 && $roomId > 0 && $roomNormalized === $roomExpected;
        $expected['espacio_formativo'][] = $room;
        $editedSpaceCount = 0;
        foreach ($expected['espacio_formativo'] as &$space) {
            if ((int)$space['id_espacio'] !== $fixtureIds['SPACE']) continue;
            $editedSpaceCount++;
            $roomOk = $roomOk && (int)$space['ratio_recomendado_auxiliar'] === 10 && array_key_exists('descripcion', $space) && $space['descripcion'] === null;
            $space['ratio_recomendado_auxiliar'] = 9;
        }
        unset($space);
        $roomOk = $roomOk && $editedSpaceCount === 1;
        $preserved = true;
        $preservationDiffKeys = [];
        foreach ($tables as $table => $key) {
            $rows = $db->query("SELECT * FROM $table ORDER BY ".($key ?? '1'))->fetchAll(PDO::FETCH_ASSOC);
            if ($table === 'tutor_responsable') $rows = array_values(array_filter($rows, static fn(array $row): bool => $row['dni'] !== $dni));
            if ($rows !== $expected[$table]) {
                $preserved = false;
                $keys = [];
                foreach (array_unique(array_merge(array_keys($rows), array_keys($expected[$table]))) as $index) {
                    if (!isset($rows[$index], $expected[$table][$index])) { $keys['_row_presence'] = true; continue; }
                    foreach (array_unique(array_merge(array_keys($rows[$index]), array_keys($expected[$table][$index]))) as $column) {
                        if (!array_key_exists($column, $rows[$index]) || !array_key_exists($column, $expected[$table][$index]) || $rows[$index][$column] !== $expected[$table][$index][$column]) $keys[$column] = true;
                    }
                }
                if (!$keys) $keys['_row_order_or_shape'] = true;
                $preservationDiffKeys[$table] = array_keys($keys);
            }
        }
        echo json_encode(['mode'=>'preservation-diff-keys', 'tables'=>$preservationDiffKeys], JSON_THROW_ON_ERROR)."\n";
        // Only the two known synthetic room identities and description shapes are reported.
        $descriptionShape = static function (array $row): array {
            if (!array_key_exists('descripcion', $row)) return ['type'=>'missing', 'empty'=>false];
            return ['type'=>gettype($row['descripcion']), 'empty'=>$row['descripcion'] === ''];
        };
        $descriptionRows = [];
        foreach (['fixture'=>$fixtureIds['SPACE'], 'new_room'=>$roomId] as $label => $id) {
            $findRoom = static fn(array $list): array => array_values(array_filter($list, static fn(array $row): bool => (int)($row['id_espacio'] ?? 0) === $id));
            $before = $findRoom($snapshot['espacio_formativo']);
            $wanted = $findRoom($expected['espacio_formativo']);
            $actual = $findRoom($rooms);
            $descriptionRows[$label] = ['synthetic_id'=>$id, 'baseline_count'=>count($before), 'expected_count'=>count($wanted), 'actual_count'=>count($actual),
                'baseline'=>$descriptionShape($before[0] ?? []), 'expected'=>$descriptionShape($wanted[0] ?? []), 'actual'=>$descriptionShape($actual[0] ?? [])];
        }
        echo json_encode(['mode'=>'room-description-shapes', 'rows'=>$descriptionRows], JSON_THROW_ON_ERROR)."\n";
        $allAudit = $db->query('SELECT * FROM log_auditoria ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
        $newAudit = array_slice($allAudit, count($auditSnapshot));
        $editAuditOk = array_slice($allAudit, 0, count($auditSnapshot)) === $auditSnapshot && count($newAudit) === 20;
        $noticeAudits = array_values(array_filter($newAudit, static fn(array $row): bool => ($row['tabla_afectada'] ?? null) === 'aviso_inasistencia'));
        $noticeOk = $noticeOk && count($noticeAudits) === 3;
        foreach ([['Registrar Aviso de Inasistencia', ['tipo'=>'Inasistencia Total'], $fixtureIds['LOGIN_AUX']], ['Solicitar cancelación de aviso', ['estado'=>'Cancelación Pendiente de Revisión'], $fixtureIds['LOGIN_AUX']], ['Confirmar cancelación de aviso', ['decision'=>'restaurar', 'cobertura_restaurada'=>false], $directorId]] as [$action, $detail, $actor]) {
            $matching = array_values(array_filter($noticeAudits, static fn(array $row): bool => ($row['accion'] ?? null) === $action));
            $entry = $matching[0] ?? [];
            $noticeOk = $noticeOk && count($matching) === 1 && (int)($entry['id_usuario'] ?? 0) === $actor && (int)($entry['id_registro_afectado'] ?? 0) === $noticeId && ($entry['ip_origen'] ?? null) === '127.0.0.1' && json_decode($entry['detalle_cambio'] ?? '', true) === $detail;
        }
        echo json_encode(['mode'=>'absence-final-db-check', 'exact_row_and_audit'=>$noticeOk], JSON_THROW_ON_ERROR)."\n";
        $roomAudits = array_values(array_filter($newAudit, static fn(array $row): bool => ($row['tabla_afectada'] ?? null) === 'espacio_formativo'));
        $createdAudits = array_values(array_filter($roomAudits, static fn(array $row): bool => ($row['accion'] ?? null) === 'RegistrarSala'));
        $updatedAudits = array_values(array_filter($roomAudits, static fn(array $row): bool => ($row['accion'] ?? null) === 'ActualizarSala'));
        $roomAudit = $createdAudits[0] ?? [];
        $occupiedUpdates = array_values(array_filter($updatedAudits, static fn(array $row): bool => (int)($row['id_registro_afectado'] ?? 0) === $fixtureIds['SPACE']));
        $descriptionUpdates = array_values(array_filter($updatedAudits, static fn(array $row): bool => (int)($row['id_registro_afectado'] ?? 0) === $roomId));
        $updateAudit = $occupiedUpdates[0] ?? []; $descriptionAudit = $descriptionUpdates[0] ?? [];
        $roomOk = $roomOk && count($roomAudits) === 3 && count($createdAudits) === 1 && (int)($roomAudit['id_usuario'] ?? 0) === $directorId && (int)($roomAudit['id_registro_afectado'] ?? 0) === $roomId && ($roomAudit['detalle_cambio'] ?? null) === 'Alta de sala o taller.' && ($roomAudit['ip_origen'] ?? null) === '127.0.0.1';
        $roomOk = $roomOk && count($updatedAudits) === 2 && count($occupiedUpdates) === 1 && count($descriptionUpdates) === 1 && (int)($updateAudit['id_usuario'] ?? 0) === $directorId && (int)($updateAudit['id_registro_afectado'] ?? 0) === $fixtureIds['SPACE'] && ($updateAudit['detalle_cambio'] ?? null) === 'Actualización de cupo, ratio, descripción o estado.' && ($updateAudit['ip_origen'] ?? null) === '127.0.0.1';
        $roomOk = $roomOk && (int)($descriptionAudit['id_usuario'] ?? 0) === $directorId && ($descriptionAudit['detalle_cambio'] ?? null) === 'Actualización de cupo, ratio, descripción o estado.' && ($descriptionAudit['ip_origen'] ?? null) === '127.0.0.1';
        echo json_encode(['mode'=>'room-final-db-check', 'exact_row_and_audit'=>$roomOk], JSON_THROW_ON_ERROR)."\n";
        $availabilityAudits = array_values(array_filter($newAudit, static fn(array $row): bool => ($row['tabla_afectada'] ?? null) === 'disponibilidad_auxiliar'));
        $availabilityAudit = $availabilityAudits[0] ?? [];
        $availabilityOk = $availabilityOk && count($availabilityAudits) === 1 && (int)($availabilityAudit['id_usuario'] ?? 0) === $fixtureIds['LOGIN_AUX'] && ($availabilityAudit['accion'] ?? null) === 'Modificar Disponibilidad' && (int)($availabilityAudit['id_registro_afectado'] ?? 0) === $fixtureIds['AUXILIARY'] && ($availabilityAudit['ip_origen'] ?? null) === '127.0.0.1' && json_decode($availabilityAudit['detalle_cambio'] ?? '', true) === ['antes'=>[], 'despues'=>$selected];
        echo json_encode(['mode'=>'availability-final-db-check', 'exact_rows_and_audit'=>$availabilityOk], JSON_THROW_ON_ERROR)."\n";
        $registrationAudits = array_values(array_filter($newAudit, static fn(array $row): bool => ($row['accion'] ?? null) === 'Alta Integral Infante'));
        $registrationAudit = $registrationAudits[0] ?? [];
        $registrationOk = $registrationOk && count($registrationAudits) === 1 && (int)($registrationAudit['id_usuario'] ?? 0) === $fixtureIds['LOGIN_ADMIN'] && ($registrationAudit['tabla_afectada'] ?? null) === 'infante' && (int)($registrationAudit['id_registro_afectado'] ?? 0) === $newInfantId && ($registrationAudit['ip_origen'] ?? null) === '127.0.0.1' && json_decode($registrationAudit['detalle_cambio'] ?? '', true) === ['infante'=>'Sintetico, Ingreso (DNI 70000009)', 'id_tutor'=>$fixtureIds['TUTOR'], 'id_espacio'=>null, 'ciclo_lectivo'=>(int)substr($startDate, 0, 4)];
        echo json_encode(['mode'=>'infant-registration-final-db-check', 'exact_rows_and_audit'=>$registrationOk], JSON_THROW_ON_ERROR)."\n";
        $matriculationAudits = array_values(array_filter($newAudit, static fn(array $row): bool => ($row['tabla_afectada'] ?? null) === 'matricula'));
        $matriculationAudit = $matriculationAudits[0] ?? [];
        $matriculationDetail = ['infante'=>'Aspirante, Fixture (DNI 70000003)', 'salita'=>'Sala Sintetica', 'ciclo_lectivo'=>(int)substr($startDate, 0, 4), 'cupo_restante'=>8];
        $matriculationOk = $matriculationOk && count($matriculationAudits) === 1 && (int)($matriculationAudit['id_usuario'] ?? 0) === $fixtureIds['LOGIN_ADMIN'] && ($matriculationAudit['accion'] ?? null) === 'Matricular Infante' && (int)($matriculationAudit['id_registro_afectado'] ?? 0) === $enrollmentId && ($matriculationAudit['ip_origen'] ?? null) === '127.0.0.1' && json_decode($matriculationAudit['detalle_cambio'] ?? '', true) === $matriculationDetail;
        echo json_encode(['mode'=>'matriculation-final-db-check', 'exact_enrollment_and_audit'=>$matriculationOk], JSON_THROW_ON_ERROR)."\n";
        if ($attendanceEnabled) {
            foreach ([['orden_comedor','Emitir Orden Comedor',$orderId,$orderDetail], ['asistencia_infante','Tomar Asistencia',$fixtureIds['ASSIGNMENT'],$attendanceDetail]] as [$table,$action,$id,$detail]) {
                $matching = array_values(array_filter($newAudit, static fn(array $row): bool => ($row['tabla_afectada'] ?? null) === $table));
                $entry = $matching[0] ?? [];
                $attendanceOk = $attendanceOk && count($matching) === 1 && ($entry['accion'] ?? null) === $action && (int)($entry['id_usuario'] ?? 0) === $directorId && (int)($entry['id_registro_afectado'] ?? 0) === $id && ($entry['ip_origen'] ?? null) === '127.0.0.1' && json_decode($entry['detalle_cambio'] ?? '', true) === $detail;
            }
        }
        echo json_encode(['mode'=>'attendance-final-db-check', 'enabled'=>$attendanceEnabled, 'exact_rows_and_audits'=>$attendanceOk], JSON_THROW_ON_ERROR)."\n";
        $loginAuditOk = true;
        $loginDiagnostics = [];
        foreach (['fixture_login'=>'LOGIN_ADMIN', 'fixture_director'=>'LOGIN_DIRECTOR', 'fixture_auxiliar'=>'LOGIN_AUX'] as $username => $fixtureKey) {
            $id = $fixtureIds[$fixtureKey];
            $matching = array_values(array_filter($newAudit, static fn(array $row): bool => ($row['accion'] ?? null) === 'Inicio de Sesion' && (int)($row['id_usuario'] ?? 0) === $id));
            $entry = $matching[0] ?? [];
            $valid = count($matching) === 1 && (int)($entry['id_usuario'] ?? 0) === $id && ($entry['accion'] ?? null) === 'Inicio de Sesion' && ($entry['tabla_afectada'] ?? null) === 'usuario' && (int)($entry['id_registro_afectado'] ?? 0) === $id && ($entry['detalle_cambio'] ?? null) === 'Evento de sesión web.' && ($entry['ip_origen'] ?? null) === '127.0.0.1';
            $loginAuditOk = $loginAuditOk && $valid;
            $loginDiagnostics[$username] = ['synthetic_id'=>$id, 'matching_count'=>count($matching), 'exact'=>$valid];
        }
        foreach ([['infante','Modificar Infante',$fixtureIds['ACTIVE_INFANT']], ['personal_voluntario','Modificar Personal',$fixtureIds['PERSONNEL']]] as [$table,$action,$id]) {
            $matching = array_values(array_filter($newAudit, static fn(array $row): bool => $row['tabla_afectada'] === $table && $row['accion'] === $action));
            $entry = $matching[0] ?? [];
            $editAuditOk = $editAuditOk && count($matching) === 1 && ($entry['accion'] ?? null) === $action && (int)($entry['id_usuario'] ?? 0) === $directorId && (int)($entry['id_registro_afectado'] ?? 0) === $id && ($entry['ip_origen'] ?? null) === '127.0.0.1' && json_decode($entry['detalle_cambio'] ?? '', true) === $changes[$table];
        }
        foreach ([['ficha_medica','Actualizar Ficha Basica',$fichaId,'Grupo AB-, Peso 17 kg, Talla 105 cm'], ['vacuna_infante','Registrar Dosis Vacuna',$vaccineId,"Ficha $fichaId, Dosis registrada"], ['alergia_infante','Registrar Alergia Alimentaria',$allergyId,"Ficha $fichaId, Alergia registrada"]] as [$table,$action,$id,$detail]) {
            $matching = array_values(array_filter($newAudit, static fn(array $row): bool => $row['tabla_afectada'] === $table));
            $entry = $matching[0] ?? [];
            $clinicalOk = $clinicalOk && count($matching) === 1 && ($entry['accion'] ?? null) === $action && (int)($entry['id_usuario'] ?? 0) === $directorId && (int)($entry['id_registro_afectado'] ?? 0) === $id && ($entry['detalle_cambio'] ?? null) === $detail && ($entry['ip_origen'] ?? null) === '127.0.0.1';
        }
        echo json_encode(['mode'=>'clinical-final-db-check', 'exact_rows_identity_and_audits'=>$clinicalOk, 'ficha_id'=>$fichaId], JSON_THROW_ON_ERROR)."\n";
        // Diagnostics never expose unrelated audit details or a non-loopback address.
        $diagnostics = ['before_count'=>count($auditSnapshot), 'new_count'=>count($newAudit),
            'prefix_preserved'=>array_slice($allAudit, 0, count($auditSnapshot)) === $auditSnapshot,
            'new_count_expected'=>20, 'new_count_exact'=>count($newAudit) === 20, 'logins'=>$loginDiagnostics, 'edits'=>[]];
        foreach ([['infante','Modificar Infante',$fixtureIds['ACTIVE_INFANT'],'escuela_contra_turno'], ['personal_voluntario','Modificar Personal',$fixtureIds['PERSONNEL'],'telefono_whatsapp']] as [$table,$action,$id,$field]) {
            $matching = array_values(array_filter($newAudit, static fn(array $row): bool => $row['tabla_afectada'] === $table && $row['accion'] === $action));
            $entry = $matching[0] ?? [];
            $detail = json_decode($entry['detalle_cambio'] ?? '', true);
            $actualField = is_array($detail) ? ($detail[$field] ?? null) : null;
            $safeDelta = [];
            if (is_array($actualField)) {
                foreach (['before','after'] as $part) {
                    if (array_key_exists($part, $actualField) && (is_string($actualField[$part]) || $actualField[$part] === null)) $safeDelta[$part] = $actualField[$part];
                }
            }
            $types = static function ($value) use ($field): array {
                if (!is_array($value)) return ['type'=>gettype($value)];
                $result = ['type'=>'array', 'known_field_present'=>array_key_exists($field, $value),
                    'other_key_count'=>count(array_diff(array_keys($value), [$field]))];
                if (array_key_exists($field, $value)) {
                    $parts = $value[$field];
                    $result['field_type'] = gettype($parts);
                    if (is_array($parts)) {
                        $result['part_keys'] = array_values(array_intersect(['before','after'], array_keys($parts)));
                        $result['other_part_key_count'] = count(array_diff(array_keys($parts), ['before','after']));
                        foreach (['before','after'] as $part) if (array_key_exists($part, $parts)) $result[$part.'_type'] = gettype($parts[$part]);
                    }
                }
                return $result;
            };
            $diagnostics['edits'][$table] = [
                'matching_count'=>count($matching), 'one_matching'=>count($matching) === 1,
                'action_matches'=>($entry['accion'] ?? null) === $action,
                'table_matches'=>($entry['tabla_afectada'] ?? null) === $table,
                'user_matches'=>(int)($entry['id_usuario'] ?? 0) === $directorId,
                'id_matches'=>(int)($entry['id_registro_afectado'] ?? 0) === $id,
                'user_type'=>gettype($entry['id_usuario'] ?? null), 'id_type'=>gettype($entry['id_registro_afectado'] ?? null),
                'ip_loopback'=>($entry['ip_origen'] ?? null) === '127.0.0.1',
                'ip_category'=>($entry['ip_origen'] ?? null) === '127.0.0.1' ? '127.0.0.1' : 'nonloopback',
                'delta_exact'=>$detail === $changes[$table], 'actual_delta'=>[$field=>$safeDelta],
                'actual_shape'=>$types($detail), 'expected_shape'=>$types($changes[$table]),
            ];
        }
        echo json_encode(['mode'=>'edit-audit-diagnostics'] + $diagnostics, JSON_THROW_ON_ERROR)."\n";
        echo json_encode(['mode'=>'edit-final-db-check', 'exact_deltas_and_preservation'=>$preserved, 'exact_edit_audits'=>$editAuditOk, 'exact_login_audits'=>$loginAuditOk], JSON_THROW_ON_ERROR)."\n";
        echo json_encode(['mode'=>'tutor-final-db-check', 'exact_tutor'=>$tutorOk, 'exact_audit'=>$auditOk, 'fixture_preserved'=>$preserved, 'tutor_count'=>count($tutors), 'tutor_audit_count'=>count($audits), 'limitation'=>'final state only; no per-rejection snapshots or counter proof'], JSON_THROW_ON_ERROR)."\n";
        if (!$tutorOk || !$auditOk || !$preserved || !$editAuditOk || !$loginAuditOk || !$clinicalOk || !$attendanceOk || !$matriculationOk || !$availabilityOk || !$roomOk || !$noticeOk || !$registrationOk) throw new RuntimeException('audit_final_state');
        echo "AUDIT_DRIVER exit=0\n";
    } finally {
        try { auditStop($driver); } finally {
            try { auditStop($server); } finally { auditPdfErrorDiagnostics($root); }
        }
    }
}

$repo = dirname(__DIR__, 2);
$mirror = null;
$failed = false;
try {
    $temp = realpath(sys_get_temp_dir());
    if ($temp === false || is_link($temp)) throw new RuntimeException('temp_invalid');
    $candidate = $temp.'/sgiel-runtime-'.bin2hex(random_bytes(16));
    if (!mkdir($candidate, 0700)) throw new RuntimeException('mirror_create');
    $mirror = $candidate;
    foreach (['lib', 'lib/Seed', 'database', 'storage'] as $dir) {
        if (!mkdir($mirror.'/'.$dir, 0700)) throw new RuntimeException('mirror_create');
    }
    foreach (['lib/Seed/NativeMysqlFactory.php', 'database/schema.sql'] as $file) {
        if (is_link($repo.'/'.$file) || !is_file($repo.'/'.$file) || !copy($repo.'/'.$file, $mirror.'/'.$file)) {
            throw new RuntimeException('mirror_copy');
        }
    }
    require $mirror.'/lib/Seed/NativeMysqlFactory.php';
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($mode, $repo, $mirror): void {
        $db = $owner->connection();
        $identity = $db->query('SELECT @@port AS port, DATABASE() AS db, VERSION() AS version')->fetch(PDO::FETCH_ASSOC);
        $port = (int)$identity['port'];
        if ($port < 1024 || $port > 65535 || $port === 3306 || $identity['db'] !== 'seed_fixture' || $identity['version'] !== '8.4.3') {
            throw new RuntimeException('fixture_identity');
        }
        echo 'IDENTITY port='.$port.' schema=seed_fixture version=8.4.3'."\n";

        $account = 'sgiel_fixture';
        $dbPassword = bin2hex(random_bytes(24));
        $loginPassword = bin2hex(random_bytes(24));
        $hash = password_hash($loginPassword, PASSWORD_DEFAULT);
        if ($hash === false) throw new RuntimeException('password_hash');
        // Identifiers are fixed and the random hexadecimal password is quoted by PDO.
        $db->exec("CREATE USER 'sgiel_fixture'@'127.0.0.1' IDENTIFIED BY ".$db->quote($dbPassword));
        $db->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON seed_fixture.* TO 'sgiel_fixture'@'127.0.0.1'");
        $db->prepare('INSERT INTO rol (nombre_rol, descripcion) VALUES (?, ?)')->execute(['SuperAdmin', 'Synthetic fixture role']);
        $roleId = (int)$db->lastInsertId();
        $insertUser = $db->prepare('INSERT INTO usuario (id_rol, username, email, password_hash, activo, debe_cambiar_password) VALUES (?, ?, ?, ?, 1, 0)');
        $insertUser->execute([$roleId, 'fixture_login', 'fixture@example.invalid', $hash]);
        $adminId = (int)$db->lastInsertId();
        $insertUser->execute([$roleId, 'fixture_director', 'director@example.invalid', $hash]);
        $directorId = (int)$db->lastInsertId();
        $insertPerson = $db->prepare('INSERT INTO personal_voluntario (id_usuario, dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje, activo) VALUES (?, ?, ?, ?, ?, ?, ?, 1)');
        $insertPerson->execute([$directorId, '90000001', 'Fixture', 'Director', '0000000000', 'Directora', $hash]);
        $directorPersonId = (int)$db->lastInsertId();
        $db->prepare('INSERT INTO rol (nombre_rol, descripcion) VALUES (?, ?)')->execute(['Personal Pedagogico', 'Synthetic fixture role']);
        $insertUser->execute([(int)$db->lastInsertId(), 'fixture_auxiliar', 'auxiliar@example.invalid', $hash]);
        $auxiliaryId = (int)$db->lastInsertId();
        $insertPerson->execute([$auxiliaryId, '90000002', 'Fixture', 'Auxiliar', '0000000000', 'Auxiliar de Sala', $hash]);
        $auxiliaryPersonId = (int)$db->lastInsertId();
        // The registration model creates this operational relation for auxiliary personnel.
        $db->prepare('INSERT INTO auxiliar_sala (id_voluntario) VALUES (?)')->execute([$auxiliaryPersonId]);
        $auxiliarySalaId = (int)$db->lastInsertId();

        // Synthetic rows live only in the owned disposable schema. The UI DNI starts with 8.
        $db->prepare('INSERT INTO tutor_responsable (dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio,email) VALUES (?,?,?,?,?,?,?)')->execute(['70000001','Fixture','Tutor','Tutor','0000000000','Barrio Sintetico','fixture-tutor@example.invalid']);
        $tutorId = (int)$db->lastInsertId();
        // Match the PHP application's date for date-sensitive synthetic custody and enrollment.
        $fixtureDate = date('Y-m-d');
        $infant = $db->prepare('INSERT INTO infante (id_tutor,dni,nombre,apellido,fecha_nacimiento,estado_expediente,estado,fecha_alta) VALUES (?,?,?,?,?,?,?,?)');
        $infant->execute([$tutorId,'70000002','Fixture','Activo','2020-01-01','Activo','Matriculado',$fixtureDate]);
        $activeInfantId = (int)$db->lastInsertId();
        $infant->execute([$tutorId,'70000003','Fixture','Aspirante','2020-01-01','Aspirante','Aspirante',$fixtureDate]);
        $aspirantInfantId = (int)$db->lastInsertId();
        $db->prepare('INSERT INTO espacio_formativo (nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible) VALUES (?,?,?,?,?)')->execute(['Sala Sintetica','Salita Maternal','Manana',10,9]);
        $spaceId = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO matricula (id_infante,id_espacio,ciclo_lectivo,fecha_alta,estado_matricula) VALUES (?,?,?,?,'Vigente')")->execute([$activeInfantId,$spaceId,(int)substr($fixtureDate,0,4),$fixtureDate]);
        $enrollmentId = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO asignacion_sala_turno (id_auxiliar,id_espacio,fecha_asignacion,turno,estado_cobertura,asignado_por_directora) VALUES (?,?,?,'Manana','Activa',?)")->execute([$auxiliarySalaId,$spaceId,$fixtureDate,$directorId]);
        $assignmentId = (int)$db->lastInsertId();
        // Synthetic approved state is fixture data only; no approval or reopening operation is run.
        $serverYear = (int)date('Y');
        $db->prepare("INSERT INTO memoria_anual_ia (anio_ejercicio,prompt_metricas_anonimas,borrador_generado_ollama,texto_final_editado,estado_documento,declaracion_revision_humana,aprobado_por_directora,fecha_hora_aprobacion) VALUES (?,?,?,?,'Aprobado Oficial',1,?,CURRENT_TIMESTAMP())")->execute([$serverYear,'Contenido sintetico','Borrador sintetico','Informe sintetico de prueba',$directorId]);
        $annualReportId = (int)$db->lastInsertId();
        $reportQuery = $db->prepare('SELECT * FROM memoria_anual_ia WHERE id_memoria=?');
        $reportQuery->execute([$annualReportId]);
        $report = $reportQuery->fetch(PDO::FETCH_ASSOC);
        if (!$report) throw new RuntimeException('annual_fixture_missing');
        $db->prepare('INSERT INTO annual_report_reopenings (report_id,year,version,report_json,reason,actor_id,reopened_at) VALUES (?,?,1,?,?,?,CURRENT_TIMESTAMP())')->execute([$annualReportId,$serverYear,json_encode($report, JSON_THROW_ON_ERROR),'Fixture sintetico',$directorId]);
        $annualHistoryId = (int)$db->lastInsertId();
        $fixtureIds = ['ANNUAL_REPORT'=>$annualReportId,'ANNUAL_HISTORY'=>$annualHistoryId,'TUTOR'=>$tutorId,'ACTIVE_INFANT'=>$activeInfantId,'ASPIRANT_INFANT'=>$aspirantInfantId,'SPACE'=>$spaceId,'ENROLLMENT'=>$enrollmentId,'PERSONNEL'=>$directorPersonId,'LOGIN_ADMIN'=>$adminId,'LOGIN_DIRECTOR'=>$directorId,'LOGIN_AUX'=>$auxiliaryId,'AUXILIARY'=>$auxiliarySalaId,'ASSIGNMENT'=>$assignmentId];

        // Match config/Database.php's SGIEL_DB_HOST, PORT, NAME, USER and PASSWORD DSN semantics.
        $app = new PDO('mysql:host=127.0.0.1;port='.$port.';dbname=seed_fixture;charset=utf8mb4', $account, $dbPassword, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $appIdentity = $app->query('SELECT @@port AS port, DATABASE() AS db, VERSION() AS version, CURRENT_USER() AS account')->fetch();
        if ((int)$appIdentity['port'] !== $port || $appIdentity['db'] !== 'seed_fixture' || $appIdentity['version'] !== '8.4.3' || $appIdentity['account'] !== 'sgiel_fixture@127.0.0.1') {
            throw new RuntimeException('app_identity');
        }
        $query = $app->prepare('SELECT u.password_hash, u.activo, r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol WHERE u.username=?');
        $query->execute(['fixture_login']);
        $row = $query->fetch();
        if (!$row || (int)$row['activo'] !== 1 || $row['nombre_rol'] !== 'SuperAdmin' || !password_verify($loginPassword, $row['password_hash']) || $query->fetch() !== false) {
            throw new RuntimeException('fixture_login');
        }
        $count = (int)$app->query('SELECT COUNT(*) FROM rol')->fetchColumn();
        if ($count !== 2) throw new RuntimeException('fixture_roles');
        $director = $app->prepare("SELECT COUNT(*) FROM usuario u JOIN personal_voluntario p ON p.id_usuario=u.id_usuario WHERE u.username=? AND u.activo=1 AND p.activo=1 AND p.funcion_operativa='Directora'");
        $director->execute(['fixture_director']);
        if ((int)$director->fetchColumn() !== 1) throw new RuntimeException('fixture_director');
        echo "APP_ACCOUNT nonroot ok\nLOGIN password_verify ok\nROLE_COUNT $count\n";
        $app = null;
        if ($mode === '--audit') runAudit($repo, $mirror, $port, $dbPassword, $loginPassword, $db, $directorId, $fixtureIds);
    });
} catch (Throwable $e) {
    // Do not emit exception messages: database drivers can include SQL or credentials.
    fwrite(STDERR, 'FAILED '.get_class($e)."\n");
    $failed = true;
} finally {
    if ($mirror !== null && is_dir($mirror) && !is_link($mirror)) {
        // Remove only owned audit artifacts; the factory owns storage contents.
        try {
            if (is_dir($mirror.'/app')) auditRemove($mirror.'/app');
            foreach (['http.stdout','http.stderr','driver.stdout','driver.stderr','checkpoint-1.request','checkpoint-1.ack','checkpoint-2.request','checkpoint-2.ack','checkpoint-3.request','checkpoint-3.ack','checkpoint-4.request','checkpoint-4.ack','checkpoint-5.request','checkpoint-5.ack','checkpoint-6.request','checkpoint-6.ack','checkpoint-7.request','checkpoint-7.ack','checkpoint-8.request','checkpoint-8.ack','checkpoint-9.request','checkpoint-9.ack','checkpoint-10.request','checkpoint-10.ack','checkpoint-11.request','checkpoint-11.ack','checkpoint-12.request','checkpoint-12.ack','checkpoint-13.request','checkpoint-13.ack','checkpoint-14.request','checkpoint-14.ack','checkpoint-15.request','checkpoint-15.ack','checkpoint-16.request','checkpoint-16.ack','checkpoint-17.request','checkpoint-17.ack','checkpoint-18.request','checkpoint-18.ack','checkpoint-19.request','checkpoint-19.ack','checkpoint-20.request','checkpoint-20.ack','checkpoint-21.request','checkpoint-21.ack','checkpoint-22.request','checkpoint-22.ack'] as $log) {
                $path = $mirror.'/'.$log;
                if (is_link($path) || (is_file($path) && !unlink($path))) throw new RuntimeException('audit_cleanup');
            }
        } catch (Throwable) { fwrite(STDERR, "MIRROR_RETAINED $mirror\n"); $failed = true; }
        foreach (['lib/Seed/NativeMysqlFactory.php', 'database/schema.sql'] as $file) {
            $path = $mirror.'/'.$file;
            if (is_file($path) && !is_link($path) && !unlink($path)) $failed = true;
        }
        foreach (['lib/Seed', 'lib', 'database', 'storage', ''] as $dir) {
            $path = $mirror.($dir === '' ? '' : '/'.$dir);
            if (is_dir($path) && !is_link($path) && !@rmdir($path)) {
                fwrite(STDERR, "MIRROR_RETAINED $mirror\n");
                $failed = true;
                break;
            }
        }
        if (!file_exists($mirror)) echo "MIRROR_CLEANUP yes\n";
    }
}
exit($failed ? 1 : 0);
