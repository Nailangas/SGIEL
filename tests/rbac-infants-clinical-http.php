<?php
declare(strict_types=1);
/**
 * Isolated HTTP/RBAC acceptance test for /infantes/legajo, /infantes/editar,
 * /infantes/observaciones, and the clinical matrix (/infantes/medica*).
 * Uses an ephemeral SQLite fixture + loopback PHP built-in server; zero production access.
 */

$root = dirname(__DIR__);
$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sgiel-rbac-clinical-' . bin2hex(random_bytes(6));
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
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER, username TEXT);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT);
        INSERT INTO personal_voluntario VALUES (1, 1, 'Directora', 1, 'Directora', 'Prueba', NULL), (2, 2, 'Auxiliar de Sala', 1, 'Auxiliar', 'Prueba', '555123');
        CREATE TABLE auxiliar_sala (id_auxiliar INTEGER PRIMARY KEY, id_voluntario INTEGER);
        INSERT INTO auxiliar_sala VALUES (1, 2);
        CREATE TABLE parametro_sistema (id INTEGER, id_parametro INTEGER, tarifa_hora REAL, paginacion_filas INTEGER, disponibilidad_horas INTEGER, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT);
        INSERT INTO parametro_sistema VALUES (1, 1, NULL, 20, 24, '08:00', '12:00', '13:30', '17:30');
        CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT, parentesco TEXT, domicilio_barrio TEXT);
        CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, estado_expediente TEXT, escuela_contra_turno TEXT);
        CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, tipo TEXT, turno TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER, activo INTEGER);
        CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT, ciclo_lectivo INTEGER, fecha_alta TEXT, fecha_baja TEXT, motivo_baja TEXT);
        CREATE TABLE asignacion_sala_turno (id_asignacion INTEGER PRIMARY KEY, id_auxiliar INTEGER, id_espacio INTEGER, fecha_asignacion TEXT, turno TEXT, estado_cobertura TEXT);
        CREATE TABLE observacion_pedagogica (id_observacion INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_usuario INTEGER, observacion TEXT, fecha_registro TEXT);
        CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, grupo_sanguineo TEXT, factor_rh TEXT, peso_kg REAL, talla_cm REAL, derivacion_caps23 INTEGER, seguimiento_escuela45 TEXT, ultima_actualizacion TEXT, obs_psicopedagogica_confidencial TEXT, derivacion TEXT);
        CREATE TABLE alergia_infante (id_alergia INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, alergeno TEXT, menu_sustituto_indicado TEXT, severidad TEXT, activa INTEGER);
        CREATE TABLE vacuna_infante (id_vacuna INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, nombre_vacuna TEXT, dosis TEXT, estado_vacunacion TEXT, fecha_aplicacion TEXT, lote TEXT, centro_salud_efector TEXT);
        CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, profesional_firmante TEXT, matricula_profesional TEXT, fecha_emision TEXT, fecha_vencimiento TEXT, observaciones TEXT, resultado TEXT, medico_firmante TEXT);
        CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, fecha_estudio TEXT, cardiologo_firmante TEXT, matricula_profesional TEXT, resultado_diagnostico TEXT, indicaciones_cuidado TEXT, resultado TEXT, medico_cardiologo TEXT);
        CREATE TABLE retiro_infante (id_retiro INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_matricula INTEGER, fecha TEXT, turno TEXT, hora_retiro TEXT, retirado_por TEXT, motivo TEXT, estado TEXT, anulado_en TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
        CREATE VIEW certificado_apto_fisico AS SELECT * FROM apto_fisico;

        INSERT INTO tutor_responsable VALUES (1, '99887766', 'Contacto', 'Prueba', '555987', 'Madre', 'DOMICILIO_SECRETO');
        INSERT INTO infante VALUES (1, 1, '11111111', 'Infante', 'Prueba', '2021-01-01', 'Activo', 'Escuela Norte');
        INSERT INTO espacio_formativo VALUES (1, 'Sala Prueba', 'Sala', 'Manana', 20, 19, 1);
        INSERT INTO matricula VALUES (1, 1, 1, 'Vigente', 2026, '2026-01-01', NULL, NULL);
        INSERT INTO ficha_medica (id_ficha, id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23, seguimiento_escuela45, ultima_actualizacion, obs_psicopedagogica_confidencial, derivacion)
            VALUES (1, 1, 'O', '+', 16.5, 102.0, 0, 'Seguimiento normal', '2026-01-10', 'DIAGNOSTICO_SECRETO', NULL);
        INSERT INTO alergia_infante (id_ficha, alergeno, menu_sustituto_indicado, severidad, activa)
            VALUES (1, 'Mani', 'Menu sin frutos secos', 'Severa', 1);
    ");
    $hash = password_hash('synthetic-password', PASSWORD_BCRYPT);
    $q = $db->prepare('INSERT INTO usuario VALUES (?, ?, 1, ?, 0, ?)');
    $q->execute([1, 1, $hash, 'director']);
    $q->execute([2, 2, $hash, 'aux']);
    $db = null;

    // Probe free port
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
    $cmd = ['php', '-S', "127.0.0.1:$port", '-t', $root, $router];
    $server = proc_open($cmd, $spec, $pipes, $root, $env);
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
    $check($ready, 'ephemeral loopback server started');

    $request = static function (string $method, string $path, array $post = [], string &$cookie = '') use ($base): array {
        $headers = [];
        if ($cookie !== '') {
            $headers[] = "Cookie: $cookie";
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
                if ($pair !== '') {
                    $cookie = $pair;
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

    $login = static function (string $username) use ($request, $extractCsrf, $check): string {
        $cookie = '';
        $get = $request('GET', '/login', [], $cookie);
        $csrf = $extractCsrf($get['body']);
        $post = $request('POST', '/login', ['username' => $username, 'password' => 'synthetic-password', 'csrf' => $csrf], $cookie);
        $check($post['status'] === 303, "login $username returns 303", "got {$post['status']}");
        return $cookie;
    };

    // 1. Guest checks
    $guestCookie = '';
    foreach (['/infantes/legajo?id=1', '/infantes/editar?id=1', '/infantes/medica?id=1'] as $route) {
        $r = $request('GET', $route, [], $guestCookie);
        $check($r['status'] === 303, "guest GET $route redirects", "got {$r['status']}");
    }

    // 2. Auxiliar (Personal Pedagogico)
    $auxCookie = $login('aux');

    $legajoAux = $request('GET', '/infantes/legajo?id=1', [], $auxCookie);
    $check($legajoAux['status'] === 200, 'aux GET /infantes/legajo?id=1 returns 200');
    $check(str_contains($legajoAux['body'], 'Infante') && !str_contains($legajoAux['body'], '99887766') && !str_contains($legajoAux['body'], 'DOMICILIO_SECRETO'), 'aux legajo redacts tutor DNI and address');
    $check(!str_contains($legajoAux['body'], 'DIAGNOSTICO_SECRETO'), 'aux legajo does not leak clinical diagnosis');
    $check(str_contains($legajoAux['body'], '/salud-preventiva'), 'aux legajo links to /salud-preventiva');

    $medAux = $request('GET', '/infantes/medica?id=1', [], $auxCookie);
    $check(!str_contains($medAux['body'], 'DIAGNOSTICO_SECRETO'), 'aux GET /infantes/medica?id=1 does not expose clinical diagnosis');

    $editGetAux = $request('GET', '/infantes/editar?id=1', [], $auxCookie);
    $check($editGetAux['status'] === 403, 'aux GET /infantes/editar?id=1 denied 403', "got {$editGetAux['status']}");

    $auxCsrf = $extractCsrf($legajoAux['body']);
    $editPostAux = $request('POST', '/infantes/editar', [
        'csrf' => $auxCsrf,
        'id' => '1',
        'id_tutor' => '1',
        'dni' => '11111111',
        'nombre' => 'Hackeado',
        'apellido' => 'Prueba',
        'fecha_nacimiento' => '2021-01-01',
    ], $auxCookie);
    $check($editPostAux['status'] === 403, 'aux POST /infantes/editar denied 403', "got {$editPostAux['status']}");

    $medBasicAux = $request('POST', '/infantes/medica/basica', ['csrf' => $auxCsrf, 'id_infante' => '1', 'grupo_sanguineo' => 'AB'], $auxCookie);
    $check($medBasicAux['status'] === 403, 'aux POST /infantes/medica/basica denied 403', "got {$medBasicAux['status']}");

    $medCompAux = $request('POST', '/infantes/medica/componente', ['csrf' => $auxCsrf, 'id_infante' => '1', 'id_ficha' => '1', 'component_type' => 'alergia', 'alergeno' => 'Soja'], $auxCookie);
    $check($medCompAux['status'] === 403, 'aux POST /infantes/medica/componente denied 403', "got {$medCompAux['status']}");

    $obsAux = $request('POST', '/infantes/observaciones', ['csrf' => $auxCsrf, 'id' => '1', 'observacion' => 'Observacion pedagogica valida'], $auxCookie);
    $check($obsAux['status'] === 303, 'aux POST /infantes/observaciones allowed 303', "got {$obsAux['status']}");

    // Verify no unauthorized mutations occurred
    $dbCheck = new PDO('sqlite:' . $dbPath);
    $check($dbCheck->query("SELECT nombre FROM infante WHERE id_infante = 1")->fetchColumn() === 'Infante', 'infant name unchanged after aux denials');
    $check($dbCheck->query("SELECT grupo_sanguineo FROM ficha_medica WHERE id_infante = 1")->fetchColumn() === 'O', 'medical record unchanged after aux denials');
    $check((int)$dbCheck->query("SELECT COUNT(*) FROM alergia_infante")->fetchColumn() === 1, 'allergy count unchanged after aux denial');
    $check((int)$dbCheck->query("SELECT COUNT(*) FROM observacion_pedagogica")->fetchColumn() === 1, 'pedagogical observation appended by aux');

    // 3. Directora (SuperAdmin)
    $dirCookie = $login('director');

    $legajoDir = $request('GET', '/infantes/legajo?id=1', [], $dirCookie);
    $check($legajoDir['status'] === 200, 'director GET /infantes/legajo?id=1 returns 200');
    $check(str_contains($legajoDir['body'], '99887766') && str_contains($legajoDir['body'], 'DOMICILIO_SECRETO'), 'director legajo shows full tutor details');

    $editGetDir = $request('GET', '/infantes/editar?id=1', [], $dirCookie);
    $check($editGetDir['status'] === 200, 'director GET /infantes/editar?id=1 returns 200');
    $dirEditCsrf = $extractCsrf($editGetDir['body']);
    $check($dirEditCsrf !== '', 'director edit form exposes CSRF token');

    $editBadCsrf = $request('POST', '/infantes/editar', [
        'csrf' => 'invalid-csrf-token',
        'id' => '1',
        'id_tutor' => '1',
        'dni' => '11111111',
        'nombre' => 'NoDebeGuardar',
        'apellido' => 'Prueba',
        'fecha_nacimiento' => '2021-01-01',
    ], $dirCookie);
    $check($editBadCsrf['status'] === 403, 'director POST /infantes/editar rejects invalid CSRF 403');
    $check($dbCheck->query("SELECT nombre FROM infante WHERE id_infante = 1")->fetchColumn() === 'Infante', 'infant name unchanged on bad CSRF');

    $editOk = $request('POST', '/infantes/editar', [
        'csrf' => $dirEditCsrf,
        'id' => '1',
        'id_tutor' => '1',
        'dni' => '11111111',
        'nombre' => 'Infante Editado',
        'apellido' => 'Prueba',
        'fecha_nacimiento' => '2021-01-01',
        'escuela_contra_turno' => 'Escuela Sur',
    ], $dirCookie);
    $check($editOk['status'] === 303, 'director POST /infantes/editar succeeds 303', "got {$editOk['status']}");
    $check($dbCheck->query("SELECT nombre FROM infante WHERE id_infante = 1")->fetchColumn() === 'Infante Editado', 'infant name updated in DB');

    $medDir = $request('GET', '/infantes/medica?id=1', [], $dirCookie);
    $check($medDir['status'] === 200 && str_contains($medDir['body'], 'Seguimiento normal') && str_contains($medDir['body'], 'Mani'), 'director GET /infantes/medica?id=1 shows clinical record');
    $medCsrf = $extractCsrf($medDir['body']);

    $medBasicDir = $request('POST', '/infantes/medica/basica', [
        'csrf' => $medCsrf,
        'id_infante' => '1',
        'grupo_sanguineo' => 'A',
        'factor_rh' => '+',
        'peso_kg' => '17.0',
        'talla_cm' => '103.5',
        'obs_psicopedagogica_confidencial' => 'DIAGNOSTICO_ACTUALIZADO',
    ], $dirCookie);
    $check($medBasicDir['status'] === 303, 'director POST /infantes/medica/basica succeeds 303', "got {$medBasicDir['status']}");
    $check($dbCheck->query("SELECT grupo_sanguineo FROM ficha_medica WHERE id_infante = 1")->fetchColumn() === 'A', 'medical basic record updated in DB');

    $medCompDir = $request('POST', '/infantes/medica/componente', [
        'csrf' => $medCsrf,
        'id_infante' => '1',
        'id_ficha' => '1',
        'component_type' => 'alergia',
        'alergeno_prohibido' => 'Lactosa',
        'dieta_sustituta' => 'Sin lactosa',
        'nivel_gravedad' => 'Moderada',
    ], $dirCookie);
    $check($medCompDir['status'] === 303, 'director POST /infantes/medica/componente succeeds 303', "got {$medCompDir['status']}");
    $check((int)$dbCheck->query("SELECT COUNT(*) FROM alergia_infante")->fetchColumn() === 2, 'allergy component added in DB');

    $dbCheck = null;
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if (is_dir($dir)) {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $file) {
            $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
        }
        @rmdir($dir);
    }
}

echo "CHECKS " . ($passed + $failed) . " FAILURES $failed\n";
exit($failed > 0 ? 1 : 0);
