<?php
declare(strict_types=1);
/**
 * Autonomous End-to-End Integration Flow Test (isolated SQLite + loopback HTTP).
 * 1. Creates isolated temp workspace & SQLite DB (zero production impact).
 * 2. Seeds synthetic personnel, auxiliary, tutor, infant, room, and medical data.
 * 3. Exercises full HTTP flows: Directora login, Terminal enable, Custody assignment,
 *    Kiosk ENTRADA & SALIDA, Auxiliar login, Attendance + Early Departure, Kitchen Order,
 *    and Preventive Alerts execution.
 * 4. Cleans up server process and all temp files automatically.
 */

$root = dirname(__DIR__);
$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sgiel-e2e-' . bin2hex(random_bytes(6));
if (!mkdir($dir, 0700, true) && !is_dir($dir)) {
    fwrite(STDERR, "FAIL could not create temp dir\n");
    exit(1);
}

$passed = 0;
$failed = 0;
$check = static function (bool $ok, string $label, string $detail = '') use (&$passed, &$failed): void {
    if ($ok) {
        $passed++;
        echo "PASS $label\n";
    } else {
        $failed++;
        fwrite(STDERR, "FAIL $label" . ($detail !== '' ? ": $detail" : '') . "\n");
    }
};

$server = null;
try {
    $dbPath = $dir . DIRECTORY_SEPARATOR . 'fixture.sqlite';
    $db = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("
        CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
        INSERT INTO rol VALUES (1, 'SuperAdmin'), (2, 'Auxiliar de Sala');
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER, username TEXT, email TEXT);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, dni TEXT, nombre TEXT, apellido TEXT, funcion_operativa TEXT, telefono_whatsapp TEXT, valor_hora REAL, pin_fichaje TEXT, activo INTEGER);
        CREATE TABLE auxiliar_sala (id_auxiliar INTEGER PRIMARY KEY, id_voluntario INTEGER);
        CREATE TABLE parametro_sistema (id INTEGER, id_parametro INTEGER, tarifa_hora REAL, paginacion_filas INTEGER, disponibilidad_horas INTEGER, vacante_horas INTEGER, alerta_seguro_dias INTEGER, kiosco_token_dias INTEGER, comedor_corte_turno_hora TEXT, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT, faltas_limite INTEGER, ia_modelo TEXT, ia_timeout_segundos INTEGER, version INTEGER);
        INSERT INTO parametro_sistema VALUES (1, 1, 1500.0, 20, 12, 120, 15, 30, '13:00', '08:00', '12:00', '13:30', '17:30', 3, 'llama3.1:8b', 15, 1);
        CREATE TABLE dispositivo_fichaje (id_dispositivo INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, token_hash TEXT, creado_en TEXT DEFAULT CURRENT_TIMESTAMP, vence_en TEXT, revocado_en TEXT);
        CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas REAL, estado_jornada TEXT, regularizada_por_usuario INTEGER, motivo_regularizacion TEXT);
        CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT, parentesco TEXT, domicilio_barrio TEXT);
        CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, estado_expediente TEXT, escuela_contra_turno TEXT);
        CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, tipo_espacio TEXT, turno TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER, ratio_infantes_por_auxiliar INTEGER, activo INTEGER);
        CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT, ciclo_lectivo INTEGER, fecha_alta TEXT, fecha_baja TEXT, motivo_baja TEXT);
        CREATE TABLE asignacion_sala_turno (id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT, id_auxiliar INTEGER, id_espacio INTEGER, fecha_asignacion TEXT, turno TEXT, estado_cobertura TEXT, asignado_por_directora INTEGER);
        CREATE TABLE asignacion_custodia_version (id_version INTEGER PRIMARY KEY AUTOINCREMENT, id_asignacion INTEGER, version INTEGER, id_usuario INTEGER, origen_anterior TEXT, anterior TEXT, posterior TEXT, capturado_en TEXT);
        CREATE TABLE disponibilidad_auxiliar (id_disponibilidad INTEGER PRIMARY KEY AUTOINCREMENT, id_auxiliar INTEGER, dia_semana TEXT, turno TEXT, disponible INTEGER);
        CREATE TABLE aviso_inasistencia (id_aviso INTEGER PRIMARY KEY AUTOINCREMENT, id_auxiliar INTEGER, fecha_ausencia TEXT, turno TEXT, tipo_novedad TEXT, motivo TEXT, observacion TEXT, estado TEXT, id_asignacion_original INTEGER, id_alerta_cobertura INTEGER);
        CREATE TABLE alerta_sistema (id_alerta INTEGER PRIMARY KEY AUTOINCREMENT, tipo_alerta TEXT, prioridad TEXT, mensaje TEXT, enlace_whatsapp_uri TEXT, leida INTEGER DEFAULT 0, fecha_creacion TEXT DEFAULT CURRENT_TIMESTAMP, id_infante_apto INTEGER, id_espacio_alerta INTEGER, fecha_alerta TEXT, turno_alerta TEXT, id_jornada INTEGER);
        CREATE TABLE asistencia_infante (id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT, id_matricula INTEGER, fecha TEXT, estado_presentismo TEXT, hora_registro TEXT, id_asignacion_custodia INTEGER);
        CREATE TABLE asistencia_evento (id_evento INTEGER PRIMARY KEY AUTOINCREMENT, id_asistencia INTEGER, id_usuario INTEGER, fecha TEXT, hora_registro TEXT, estado_presentismo TEXT, id_asignacion INTEGER, id_auxiliar INTEGER, id_espacio INTEGER, fecha_asignacion TEXT, turno TEXT, estado_cobertura TEXT);
        CREATE TABLE retiro_infante (id_retiro INTEGER PRIMARY KEY AUTOINCREMENT, id_asistencia INTEGER, id_asignacion INTEGER, id_usuario INTEGER, registrado_en TEXT, activo INTEGER DEFAULT 1);
        CREATE TABLE retiro_evento (id_evento INTEGER PRIMARY KEY AUTOINCREMENT, id_retiro INTEGER, id_usuario INTEGER, tipo TEXT, registrado_en TEXT, motivo TEXT);
        CREATE TABLE orden_comedor (id_orden INTEGER PRIMARY KEY AUTOINCREMENT, fecha TEXT, turno TEXT, total_presentes INTEGER, raciones_estandar INTEGER, raciones_especiales_alergia INTEGER, detalle_alertas_nominales TEXT, generado_en TEXT);
        CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY, id_infante INTEGER, grupo_sanguineo TEXT, factor_rh TEXT, peso_kg REAL, talla_cm REAL, derivacion_caps23 INTEGER, seguimiento_escuela45 TEXT, ultima_actualizacion TEXT, obs_psicopedagogica_confidencial TEXT, derivacion TEXT);
        CREATE TABLE alergia_infante (id_alergia INTEGER PRIMARY KEY, id_ficha INTEGER, alergeno TEXT, menu_sustituto_indicado TEXT, severidad TEXT, activa INTEGER);
        CREATE TABLE vacuna_infante (id_vacuna INTEGER PRIMARY KEY, id_ficha INTEGER, nombre_vacuna TEXT, dosis TEXT, estado_vacunacion TEXT, fecha_aplicacion TEXT, id_alerta_pendiente INTEGER);
        CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY, id_ficha INTEGER, profesional_firmante TEXT, matricula_profesional TEXT, fecha_emision TEXT, fecha_vencimiento TEXT, observaciones TEXT);
        CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY, id_ficha INTEGER, fecha_estudio TEXT, cardiologo_firmante TEXT, matricula_profesional TEXT, resultado_diagnostico TEXT, indicaciones_cuidado TEXT, resultado TEXT, medico_cardiologo TEXT);
        CREATE VIEW certificado_apto_fisico AS SELECT * FROM apto_fisico;
        CREATE TABLE poliza_seguro (id_poliza INTEGER PRIMARY KEY, numero_poliza TEXT, aseguradora TEXT, tipo_cobertura TEXT, fecha_inicio TEXT, fecha_vencimiento TEXT, estado TEXT);
        CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio INTEGER, turno TEXT, estado_espera TEXT, fecha_solicitud TEXT, notificado_en TEXT, expira_en TEXT, token_confirmacion TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
    ");

    $webHash = password_hash('E2e-Synthetic-Pass-2026!', PASSWORD_BCRYPT);
    $pinHash = password_hash('4829', PASSWORD_BCRYPT);

    $db->prepare('INSERT INTO usuario VALUES (?, ?, 1, ?, 0, ?, ?)')->execute([1, 1, $webHash, 'e2e_directora', 'dir@ejemplo.org']);
    $db->prepare('INSERT INTO usuario VALUES (?, ?, 1, ?, 0, ?, ?)')->execute([2, 2, $webHash, 'e2e_auxiliar', 'aux@ejemplo.org']);
    $db->prepare('INSERT INTO personal_voluntario VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)')
        ->execute([1, 1, '20111222', 'Laura', 'Directora', 'Directora', '+5493764000001', 2000.0, $pinHash]);
    $db->prepare('INSERT INTO personal_voluntario VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)')
        ->execute([2, 2, '30222333', 'Sofia', 'Auxiliar', 'Auxiliar de Sala', '+5493764000002', 1500.0, $pinHash]);
    $db->exec("INSERT INTO auxiliar_sala VALUES (1, 2)");
    $db->exec("INSERT INTO espacio_formativo VALUES (1, 'Sala Sol', 'Sala', 'Manana', 15, 14, 10, 1)");
    $db->exec("INSERT INTO tutor_responsable VALUES (1, '28444555', 'Carlos', 'Gomez', '+5493764111222', 'Padre', 'Barrio A-4')");
    $db->exec("INSERT INTO infante VALUES (1, 1, '55666777', 'Mateo', 'Gomez', '2022-05-10', 'Activo', NULL)");
    $db->exec("INSERT INTO matricula VALUES (1, 1, 1, 'Vigente', 2026, '2026-03-01', NULL, NULL)");
    $db->exec("INSERT INTO ficha_medica VALUES (1, 1, 'O', '+', 14.5, 96.0, 0, NULL, '2026-03-01', 'DIAGNOSTICO_CONFIDENCIAL_E2E', NULL)");
    $db->exec("INSERT INTO alergia_infante VALUES (1, 1, 'Leche', 'Leche vegetal', 'Moderada', 1)");
    $db->exec("INSERT INTO poliza_seguro VALUES (1, 'POL-E2E-01', 'Seguros Misiones', 'Responsabilidad Civil', '2026-01-01', '2027-01-01', 'Vigente')");
    $db = null;

    $sock = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
    if (!$sock) {
        throw new RuntimeException("Could not allocate port: $errstr");
    }
    $addr = stream_socket_get_name($sock, false);
    fclose($sock);
    $port = (int)substr((string)$addr, strrpos((string)$addr, ':') + 1);
    $base = "http://127.0.0.1:$port";

    $router = $root . '/tests/fixtures/urgent-defense-http.php';
    $env = array_merge(getenv(), ['URGENT_HTTP_DIR' => $dir]);
    $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $server = proc_open(['php', '-S', "127.0.0.1:$port", '-t', $root, $router], $spec, $pipes, $root, $env);
    if (!is_resource($server)) {
        throw new RuntimeException('Failed to start PHP server');
    }
    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $ready = false;
    for ($i = 0; $i < 80; $i++) {
        $fp = @fsockopen('127.0.0.1', $port, $e1, $e2, 0.1);
        if ($fp) {
            fclose($fp);
            $ready = true;
            break;
        }
        usleep(50000);
    }
    $check($ready, 'isolated loopback server started');

    $request = static function (string $method, string $path, array $post, array &$cookies) use ($base): array {
        $headers = [];
        if ($cookies !== []) {
            $pairs = [];
            foreach ($cookies as $k => $v) {
                $pairs[] = "$k=$v";
            }
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $opts = [
            'http' => [
                'method' => $method,
                'ignore_errors' => true,
                'follow_location' => 0,
                'header' => implode("\r\n", $headers),
            ],
        ];
        if ($method === 'POST') {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $opts['http']['header'] = implode("\r\n", $headers);
            $opts['http']['content'] = http_build_query($post);
        }
        $ctx = stream_context_create($opts);
        $body = @file_get_contents($base . $path, false, $ctx);
        $respHeaders = $http_response_header ?? [];
        $status = 0;
        if (isset($respHeaders[0]) && preg_match('#HTTP/\S+\s+(\d{3})#', $respHeaders[0], $m)) {
            $status = (int)$m[1];
        }
        foreach ($respHeaders as $h) {
            if (stripos($h, 'Set-Cookie:') === 0) {
                $val = trim(substr($h, 11));
                $pair = explode(';', $val, 2)[0];
                if (str_contains($pair, '=')) {
                    [$ck, $cv] = explode('=', $pair, 2);
                    if ($cv === 'deleted' || $cv === '') {
                        unset($cookies[$ck]);
                    } else {
                        $cookies[$ck] = $cv;
                    }
                }
            }
        }
        return ['status' => $status, 'body' => (string)$body, 'headers' => $respHeaders];
    };

    $extractCsrf = static function (string $html): string {
        if (preg_match('/name=["\']csrf["\'][^>]*value=["\']([a-f0-9]+)["\']/i', $html, $m)) {
            return $m[1];
        }
        if (preg_match('/value=["\']([a-f0-9]+)["\'][^>]*name=["\']csrf["\']/i', $html, $m)) {
            return $m[1];
        }
        return '';
    };

    $login = static function (string $user, array &$cookies) use ($request, $extractCsrf, $check): void {
        $g = $request('GET', '/login', [], $cookies);
        $csrf = $extractCsrf($g['body']);
        $p = $request('POST', '/login', ['username' => $user, 'password' => 'E2e-Synthetic-Pass-2026!', 'csrf' => $csrf], $cookies);
        $check($p['status'] === 303, "login $user succeeds 303", "got {$p['status']}");
    };

    // 1. Directora enables Kiosk terminal & assigns Auxiliar custody
    $dirCookies = [];
    $login('e2e_directora', $dirCookies);
    $termGet = $request('GET', '/terminal', [], $dirCookies);
    $check($termGet['status'] === 200, 'Directora GET /terminal 200');
    $termPost = $request('POST', '/terminal', ['csrf' => $extractCsrf($termGet['body']), 'nombre_equipo' => 'Terminal-E2E'], $dirCookies);
    $check($termPost['status'] === 303 && isset($dirCookies['SGIEL_KIOSK']), 'Directora enables kiosk terminal and gets SGIEL_KIOSK cookie');

    // Re-login Directora (enabling terminal closes web session by design)
    $login('e2e_directora', $dirCookies);
    $today = (new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d');
    $assignGet = $request('GET', '/asignaciones', [], $dirCookies);
    $check($assignGet['status'] === 200, 'Directora GET /asignaciones 200');
    $assignPost = $request('POST', '/asignaciones/asignar', [
        'csrf' => $extractCsrf($assignGet['body']),
        'id_auxiliar' => '1',
        'id_espacio' => '1',
        'fecha' => $today,
        'turno' => 'Manana',
        'forzar' => '1',
    ], $dirCookies);
    $check($assignPost['status'] === 303, 'Directora assigns Auxiliar custody 303', "got {$assignPost['status']}");

    // 2. Kiosk ENTRADA punch (using SGIEL_KIOSK cookie)
    $kioskCookies = ['SGIEL_KIOSK' => $dirCookies['SGIEL_KIOSK']];
    $punchIn = $request('POST', '/fichaje', ['dni' => '30222333', 'pin' => '4829'], $kioskCookies);
    $check($punchIn['status'] === 303, 'Kiosk ENTRADA punch returns 303', "got {$punchIn['status']}");

    // 3. Auxiliar logs in, takes attendance, registers departure, checks preventive health
    $auxCookies = [];
    $login('e2e_auxiliar', $auxCookies);
    $attGet = $request('GET', "/asistencia?id_espacio=1&turno=Manana&fecha=$today", [], $auxCookies);
    $check($attGet['status'] === 200 && str_contains($attGet['body'], 'Mateo'), 'Auxiliar GET /asistencia shows Mateo');
    $attCsrf = $extractCsrf($attGet['body']);
    $attPost = $request('POST', '/asistencia/guardar', [
        'csrf' => $attCsrf,
        'id_asignacion' => '1',
        'id_espacio' => '1',
        'turno' => 'Manana',
        'fecha' => $today,
        'asistencia' => [1 => 'Presente'],
    ], $auxCookies);
    $check($attPost['status'] === 303, 'Auxiliar saves attendance 303', "got {$attPost['status']}");

    $depPost = $request('POST', '/asistencia/retiro', [
        'csrf' => $attCsrf,
        'id_asistencia' => '1',
        'id_asignacion' => '1',
        'motivo' => 'Turno medico',
    ], $auxCookies);
    $check($depPost['status'] === 303, 'Auxiliar registers early departure 303', "got {$depPost['status']}");

    $prevGet = $request('GET', '/salud-preventiva?id=1', [], $auxCookies);
    $check($prevGet['status'] === 200 && str_contains($prevGet['body'], 'Leche') && !str_contains($prevGet['body'], 'DIAGNOSTICO_CONFIDENCIAL_E2E'), 'Auxiliar /salud-preventiva shows allergy without clinical diagnosis');

    // RBAC negative check: Auxiliar cannot access Directora-only routes
    $auxDeniedComedor = $request('GET', '/comedor', [], $auxCookies);
    $check($auxDeniedComedor['status'] === 403, 'RBAC denies Auxiliar GET /comedor with 403', "got {$auxDeniedComedor['status']}");
    $auxDeniedConfig = $request('GET', '/configuracion', [], $auxCookies);
    $check($auxDeniedConfig['status'] === 403, 'RBAC denies Auxiliar GET /configuracion with 403', "got {$auxDeniedConfig['status']}");

    // 4. Directora emits Kitchen Order & runs Preventive Alerts
    $comGet = $request('GET', "/comedor?fecha=$today&turno=Manana", [], $dirCookies);
    $check($comGet['status'] === 200, 'Directora GET /comedor 200');
    $comPost = $request('POST', '/comedor/emitir', [
        'csrf' => $extractCsrf($comGet['body']),
        'fecha' => $today,
        'turno' => 'Manana',
    ], $dirCookies);
    $check($comPost['status'] === 303, 'Directora emits kitchen order 303', "got {$comPost['status']}");

    $alertGet = $request('GET', '/alertas', [], $dirCookies);
    $check($alertGet['status'] === 200, 'Directora GET /alertas 200');
    $alertRun = $request('POST', '/alertas/ejecutar', ['csrf' => $extractCsrf($alertGet['body'])], $dirCookies);
    $check($alertRun['status'] === 303, 'Directora runs preventive controls 303', "got {$alertRun['status']}");

    // 5. Kiosk SALIDA punch (wait 1.1s so hora_salida > hora_entrada)
    usleep(1100000);
    $punchOut = $request('POST', '/fichaje', ['dni' => '30222333', 'pin' => '4829'], $kioskCookies);
    $check($punchOut['status'] === 303, 'Kiosk SALIDA punch returns 303', "got {$punchOut['status']}");

    // 6. Verify persisted E2E database state
    $dbCheck = new PDO('sqlite:' . $dbPath);
    $check($dbCheck->query("SELECT estado_jornada FROM jornada WHERE id_voluntario = 2")->fetchColumn() === 'Cerrada', 'Auxiliar jornada closed after ENTRADA + SALIDA');
    $check((int)$dbCheck->query("SELECT COUNT(*) FROM asistencia_evento")->fetchColumn() >= 1, 'asistencia_evento provenance recorded');
    $check((int)$dbCheck->query("SELECT COUNT(*) FROM retiro_infante WHERE activo = 1")->fetchColumn() === 1, 'early departure recorded');
    $order = $dbCheck->query("SELECT total_presentes, raciones_especiales_alergia, detalle_alertas_nominales FROM orden_comedor LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $check(is_array($order) && (int)$order['total_presentes'] === 1 && (int)$order['raciones_especiales_alergia'] === 1, 'kitchen order persisted with 1 special allergy ration');
    $check(is_array($order) && str_contains((string)$order['detalle_alertas_nominales'], 'Leche') && !str_contains((string)$order['detalle_alertas_nominales'], 'DIAGNOSTICO_CONFIDENCIAL_E2E'), 'kitchen order exposes allergy alert without clinical diagnosis');
    $check((int)$dbCheck->query("SELECT COUNT(*) FROM log_auditoria")->fetchColumn() >= 6, 'audit trail recorded across E2E flow');
    $dbCheck = null;
} finally {
    $serverStopped = 'no';
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
        $serverStopped = 'yes';
    }
    $tempRemoved = 'no';
    if (is_dir($dir)) {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $file) {
            $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
        }
        $tempRemoved = @rmdir($dir) ? 'yes' : 'no';
    }
    echo "CLEANUP: server_stopped=$serverStopped temp_removed=$tempRemoved\n";
}

echo "CHECKS " . ($passed + $failed) . " FAILURES $failed\n";
exit($failed > 0 ? 1 : 0);
