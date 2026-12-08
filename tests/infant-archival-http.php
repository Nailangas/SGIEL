<?php
declare(strict_types=1);
require __DIR__ . '/fixtures/infant-archival-router.php';

/** Only isolated fixture databases and optional git-show source copies are written. */
function removeArchivalScratch(string $dir): void
{
    foreach (scandir($dir) as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $path = $dir . '/' . $entry;
        if (is_dir($path)) removeArchivalScratch($path); else unlink($path);
    }
    rmdir($dir);
}

function archivalChecks(string $root): array
{
    $dir = sys_get_temp_dir() . '/sgiel-archival-' . bin2hex(random_bytes(8));
    mkdir($dir);
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    archivalFixture($db);
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException('Cannot reserve fixture port.');
    $address = stream_socket_get_name($socket, false); fclose($socket);
    $env = ['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '',
        'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(),
        'ARCHIVAL_FIXTURE_DB'=>$dir . '/fixture.sqlite', 'ARCHIVAL_SOURCE_ROOT'=>$root];
    $process = proc_open([PHP_BINARY,'-S',$address,__DIR__ . '/fixtures/infant-archival-router.php'],
        [['pipe','r'],['file',$dir . '/stdout','a'],['file',$dir . '/stderr','a']], $pipes, dirname(__DIR__), $env);
    if (!is_resource($process)) throw new RuntimeException('Cannot start fixture server.');
    $evidence = []; $count = 0;
    $request = static function (string $path, ?array $post = null, int $actor = 1, string $method = '', string $fixtureRole = '') use ($address): array {
        $curl = curl_init('http://' . $address . $path);
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_HEADER=>true,CURLOPT_HTTPHEADER=>['X-Actor: ' . $actor, 'X-Fixture-Role: ' . $fixtureRole]]);
        if ($post !== null) curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($post));
        if ($method !== '') curl_setopt($curl,CURLOPT_CUSTOMREQUEST,$method);
        $raw = curl_exec($curl);
        if ($raw === false) throw new RuntimeException('HTTP fixture failed: ' . curl_error($curl));
        $size = curl_getinfo($curl,CURLINFO_HEADER_SIZE);
        $headers = substr($raw,0,$size);
        preg_match('/^Location: (.+)\r?$/mi',$headers,$location);
        return [curl_getinfo($curl,CURLINFO_HTTP_CODE),substr($raw,$size),trim($location[1] ?? '')];
    };
    $state = static function () use ($request): array {
        [$code,$body] = $request('/fixture/state');
        if ($code !== 200) throw new RuntimeException('Observation endpoint failed.');
        return json_decode($body,true,512,JSON_THROW_ON_ERROR);
    };
    $assert = static function (bool $ok, string $label) use (&$count): void {
        if (!$ok) throw new RuntimeException('FAIL ' . $label);
        $count++; echo 'PASS ' . $label . "\n";
    };
    $normalize = static function (array $value): array {
        foreach ($value['lista_espera'] as &$row) {
            if ($row['token_confirmacion_tutor'] !== null) $row['token_confirmacion_tutor'] = '<generated-token>';
        }
        unset($row); return $value;
    };
    $unchanged = static function (string $path, ?array $post, int $actor, array $expected, string $label, string $method = '') use ($request,$state,$assert,&$evidence,$normalize): void {
        $before = $state(); $response = $request($path,$post,$actor,$method); $after = $state();
        $assert($response === $expected && $after === $before,$label);
        $evidence[] = [$label,$response,$normalize($after)];
    };
    try {
        for ($i=0;$i<100;$i++) {
            $probe = @stream_socket_client('tcp://' . $address,$errno,$error,0.05);
            if ($probe) { fclose($probe); break; } usleep(20000);
        }
        $post = ['csrf'=>'fixture-csrf','id_infante'=>'1','id_matricula'=>'1','confirmar'=>'1'];
        $before = $state();
        $response = $request('/infantes/baja?id=1',null,5);
        $assert($response[0] === 200 && $state() === $before,'active SuperAdmin without personnel can access actual archival controller');
        foreach ([6,7] as $admin) { $before = $state(); $r = $request('/infantes/baja?id=1',null,$admin); $assert($r[0] === 200 && $state() === $before,'administrative alias or inactive personnel GET '.$admin); }
        $before = $state();
        [$code,$html,$location] = $request('/infantes/baja?id=1');
        $assert($code === 200 && $location === '' && $state() === $before,'GET actual Directora mapped pedagogic role is read-only');
        $document = new DOMDocument(); @$document->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xpath = new DOMXPath($document);
        $assert($xpath->query('//form[@method="post" and @action="/infantes/baja"]')->length === 1
            && $xpath->query('//input[@name="csrf" and @value="fixture-csrf"]')->length === 1
            && $xpath->query('//input[@name="id_infante" and @value="1"]')->length === 1
            && $xpath->query('//select[@name="id_matricula" and @required]/option[@value="1"]')->length === 1
            && $xpath->query('//select[@name="id_matricula"]/option[@value="3"]')->length === 0
            && $xpath->query('//input[@name="confirmar" and @value="1" and @required]')->length === 1
            && str_contains($html,'2026') && str_contains($html,'Sala A'),'real view explicit active enrollment cycle space confirmation CSRF');
        $evidence[] = ['view',[$code,$html,$location],$normalize($before)];
        $csrf = $xpath->query('//input[@name="csrf"]')->item(0)->getAttribute('value');
        foreach ([2,3,4,99] as $actor) {
            foreach ([false,true] as $save) $unchanged('/infantes/baja' . ($save ? '' : '?id=1'),$save ? $post : null,$actor,
                [403,'Solo la Directora activa puede dar de baja.',''],'inactive auxiliary and non-Director ' . $actor . ($save ? ' POST' : ' GET'));
        }
        $unchanged('/infantes/baja?id=1',null,0,[303,'','/login'],'guest redirect');
        foreach (['id_infante','id_matricula','confirmar','csrf'] as $key) {
            $missing = $post; unset($missing[$key]);
            $expected = $key === 'csrf' ? [403,'Solicitud inválida.',''] : [400,'Datos incompletos.',''];
            $unchanged('/infantes/baja',$missing,1,$expected,'missing ' . $key);
            $unchanged('/infantes/baja',array_replace($post,[$key=>['1']]),1,$expected,'array ' . $key);
        }
        foreach (['0','-1','2147483648','1x'] as $invalid) $unchanged('/infantes/baja',array_replace($post,['id_matricula'=>$invalid]),1,[400,'Datos incompletos.',''],'invalid enrollment ' . $invalid);
        $unchanged('/infantes/baja',array_replace($post,['csrf'=>'wrong']),1,[403,'Solicitud inválida.',''],'wrong CSRF');
        $unchanged('/infantes/baja',array_replace($post,['confirmar'=>'0']),1,[400,'Datos incompletos.',''],'explicit confirmation required');
        $unchanged('/infantes/baja',array_replace($post,['id_matricula'=>'2']),1,[409,'Matrícula vigente no encontrada para el infante.',''],'foreign infant enrollment');
        $unchanged('/infantes/baja',array_replace($post,['id_matricula'=>'3']),1,[409,'Matrícula vigente no encontrada para el infante.',''],'inactive enrollment');
        $unchanged('/infantes/baja',array_replace($post,['id_infante'=>'999']),1,[404,'Infante no encontrado.',''],'unknown infant');
        $unchanged('/infantes/baja?id[]=1',null,1,[400,'Datos incompletos.',''],'GET array infant');
        $unchanged('/infantes/baja',null,1,[400,'Datos incompletos.',''],'GET missing infant');
        $unchanged('/infantes/baja',null,1,[405,'Método no permitido.',''],'unsupported method','PUT');
        // Separate second active enrollment keeps the dossier active and skips the older enrolled FIFO row.
        $db->exec("INSERT INTO matricula (id_matricula,id_infante,id_espacio,ciclo_lectivo,estado_matricula) VALUES (4,1,1,2027,'Vigente')");
        foreach (['audit','promotion'] as $failure) {
            $sql = $failure === 'audit'
                ? "CREATE TRIGGER fixture_failure BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'fixture audit failure'); END"
                : "CREATE TRIGGER fixture_failure BEFORE UPDATE ON lista_espera WHEN NEW.estado_espera='Vacante Notificada' BEGIN SELECT RAISE(ABORT,'fixture promotion failure'); END";
            $db->exec($sql);
            $unchanged('/infantes/baja',$post,1,[503,'Servicio temporalmente no disponible. Intentá nuevamente más tarde.',''],$failure . ' failure rolls back full state and counters');
            $db->exec('DROP TRIGGER fixture_failure');
        }
        $before = $state(); $response = $request('/infantes/baja',$post,5); $after = $state();
        $expected = $before;
        $expected['matricula'][0]['estado_matricula'] = 'Inactiva';
        $expected['espacio_formativo'][0]['cupo_disponible'] = 1;
        // Physical cupo is not debited by reservation; timestamp ties use lowest ID.
        foreach ($expected['lista_espera'] as &$row) {
            if ($row['id_espera'] !== 10) continue;
            $row['estado_espera'] = 'Vacante Notificada'; $row['fecha_hora_notificacion'] = '2026-01-01 00:00:00';
            $row['fecha_hora_vencimiento'] = '2026-01-03 00:00:00';
            $token = array_column($after['lista_espera'],null,'id_espera')[10]['token_confirmacion_tutor'];
            $assert(is_string($token) && preg_match('/^[a-f0-9]{32}$/D',$token) === 1,'promotion creates fresh token');
            $row['token_confirmacion_tutor'] = $token;
        }
        unset($row);
        $expected['log_auditoria'][] = ['id'=>2,'id_usuario'=>5,'accion'=>'Baja lógica de matrícula','tabla_afectada'=>'matricula','id_registro_afectado'=>1,'detalle_cambio'=>'{"id_infante":1,"id_espacio":1}','ip_origen'=>'127.0.0.1'];
        foreach ($expected['sqlite_sequence'] as &$row) if ($row['name'] === 'log_auditoria') $row['seq'] = 2;
        unset($row);
        $assert($response === [303,'','/infantes/legajo?id=1'] && $after === $expected,'success exact full state audit single release FIFO stable histories unchanged');
        $evidence[] = ['success',$response,$normalize($after)];
        $unchanged('/infantes/baja',$post,1,[409,'Matrícula vigente no encontrada para el infante.',''],'duplicate archival does not release promote or audit again');
        $post['id_matricula'] = '4';
        $before = $state(); $response = $request('/infantes/baja',$post,6); $after = $state();
        $expected = $before; $expected['matricula'][3]['estado_matricula'] = 'Inactiva';
        $expected['infante'][0]['estado_expediente'] = 'Baja Logica'; $expected['espacio_formativo'][0]['cupo_disponible'] = 2;
        foreach ($expected['lista_espera'] as &$row) {
            if ($row['id_espera'] !== 9) continue;
            $row['estado_espera'] = 'Vacante Notificada'; $row['fecha_hora_notificacion'] = '2026-01-01 00:00:00';
            $row['fecha_hora_vencimiento'] = '2026-01-03 00:00:00';
            $row['token_confirmacion_tutor'] = array_column($after['lista_espera'],null,'id_espera')[9]['token_confirmacion_tutor'];
        }
        unset($row);
        $audit = $expected['log_auditoria'][1]; $audit['id'] = 3; $audit['id_usuario'] = 6; $audit['id_registro_afectado'] = 4; $expected['log_auditoria'][] = $audit;
        foreach ($expected['sqlite_sequence'] as &$row) if ($row['name'] === 'log_auditoria') $row['seq'] = 3;
        unset($row);
        $assert($response === [303,'','/infantes/legajo?id=1'] && $after === $expected,'last active enrollment archives dossier preserving all historical rows');
        $evidence[] = ['last enrollment',$response,$normalize($after)];
        $before = $state(); [$code,$html] = $request('/infantes/baja?id=1');
        $assert($code === 200 && str_contains($html,'No hay matrículas vigentes.') && !str_contains($html,'<form') && $state() === $before,'inactive dossier preview read-only without form');
        $evidence[] = ['inactive view',[$code,$html],$normalize($before)];
        $individual = ['csrf'=>$csrf,'individual'=>'1','id_infante'=>'2','id_matricula'=>'2',
            'confirmar'=>'1','accion'=>'baja','motivo'=>'Cambio de domicilio'];
        $unchanged('/infantes/baja',$individual,2,[403,'Solo la Directora activa puede dar de baja.',''],
            'individual Auxiliar forbidden with complete state unchanged');
        $before = $state(); $response = $request('/infantes/baja',$individual,7,'','SuperAdmin'); $after = $state();
        $expected = $before;
        $expected['infante'][1]['estado_expediente'] = 'Baja Logica';
        $expected['matricula'][1]['estado_matricula'] = 'Inactiva';
        $expected['espacio_formativo'][1]['cupo_disponible'] = 1;
        $expected['log_auditoria'][] = ['id'=>4,'id_usuario'=>7,'accion'=>'Baja lógica de matrícula',
            'tabla_afectada'=>'matricula','id_registro_afectado'=>2,
            'detalle_cambio'=>'{"id_infante":2,"id_espacio":2,"motivo":"Cambio de domicilio"}','ip_origen'=>'127.0.0.1'];
        foreach ($expected['sqlite_sequence'] as &$row) if ($row['name'] === 'log_auditoria') $row['seq'] = 4;
        unset($row);
        $assert($response === [303,'','/infantes'] && $after === $expected,
            'individual Directora redirects and records reason with single capacity release');
        $evidence[] = ['individual success',$response,$normalize($after)];
        $reactivate = array_replace($individual, ['accion'=>'reactivar','id_espacio'=>'2',
            'turno'=>'Manana','ciclo'=>'2027','motivo'=>'Retorno institucional']);
        $before = $state(); $response = $request('/infantes/baja',$reactivate,1,'','SuperAdmin'); $after = $state();
        $expected = $before;
        $expected['infante'][1]['estado_expediente'] = 'Activo';
        $expected['espacio_formativo'][1]['cupo_disponible'] = 0;
        $expected['matricula'][] = ['id_matricula'=>5,'id_infante'=>2,'id_espacio'=>2,
            'ciclo_lectivo'=>2027,'estado_matricula'=>'Vigente','fecha_alta'=>'2026-01-01'];
        $expected['log_auditoria'][] = ['id'=>5,'id_usuario'=>1,'accion'=>'Lote de infantes',
            'tabla_afectada'=>'matricula','id_registro_afectado'=>null,
            'detalle_cambio'=>'{"accion":"reactivar","fecha":"2026-01-01 00:00:00","miembros":[{"id_infante":2,"origen":2,"nueva":5}],"destino":2,"ciclo":2027,"motivo":"Retorno institucional"}',
            'ip_origen'=>'127.0.0.1'];
        foreach ($expected['sqlite_sequence'] as &$row) {
            if ($row['name'] === 'log_auditoria' || $row['name'] === 'matricula') $row['seq'] = 5;
        }
        unset($row);
        $assert($response === [303,'','/infantes'] && $after === $expected,
            'individual reactivation creates enrollment and retains history with capacity and reason audit');
        $evidence[] = ['individual reactivation',$response,$normalize($after)];
        $before = $state(); $response = $request('/infantes/baja',$reactivate,1,'','SuperAdmin'); $after = $state();
        $assert($response === [409,'El expediente ya no está dado de baja.',''] && $after === $before,
            'stale individual reactivation rejected without state or counter changes');
        $evidence[] = ['stale individual reactivation',$response,$normalize($after)];
        $dispatcher = file_get_contents($root . '/index.php');
        foreach (['infantArchive'=>')','infantArchiveSave'=>', true)'] as $action=>$suffix) {
            $assert(str_contains($dispatcher,"'" . $action . "' => (new InfantArchivalController(new InfantArchival(\$db), new AdminAccessPolicy(\$db)))->handle(\$user" . $suffix),'index wiring ' . $action);
        }
        $assert(file_get_contents($dir . '/stdout') === '', 'server stdout empty');
        $stderr = file_get_contents($dir . '/stderr');
        $assert(!preg_match('/PHP (Warning|Fatal|Notice|Parse)|Stack trace|Uncaught/',$stderr),'server stderr contains only built-in server transport log');
        echo 'CHECKS ' . $count . "\n";
        return $evidence;
    } finally {
        proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process);
        $db = null; removeArchivalScratch($dir);
    }
}

if (($argv[1] ?? '') === '--differential') {
    $revision = $argv[2] ?? '';
    if (!preg_match('/^[a-f0-9]{40}$/D',$revision)) throw new InvalidArgumentException('Full baseline commit required.');
    $scratch = sys_get_temp_dir() . '/sgiel-archival-base-' . bin2hex(random_bytes(8)); mkdir($scratch);
    try {
        foreach (['models/InfantArchival.php','models/DirectorPolicy.php','models/VacancyReservations.php','models/ParametroSistema.php','controllers/InfantArchivalController.php','config/routes.php','views/infants/archive.php','index.php'] as $file) {
            $process = proc_open(['git','show',$revision . ':' . $file],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,dirname(__DIR__));
            fclose($pipes[0]); $source = stream_get_contents($pipes[1]); $error = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]); $exit = proc_close($process);
            if ($exit !== 0 || $error !== '') throw new RuntimeException('Baseline read failed: ' . $file);
            if (!is_dir(dirname($scratch . '/' . $file))) mkdir(dirname($scratch . '/' . $file),0777,true);
            file_put_contents($scratch . '/' . $file,$source);
        }
        ob_start(); $before = archivalChecks($scratch); $baseOutput = ob_get_clean();
        ob_start(); $after = archivalChecks(dirname(__DIR__)); $candidateOutput = ob_get_clean();
        if ($before !== $after || $baseOutput !== $candidateOutput) throw new RuntimeException('Differential public responses/effects differ.');
        echo $candidateOutput;
        echo "PASS differential baseline/candidate exact responses, normalized full states/counters and check stdout identical; git stderr empty\n";
    } finally { removeArchivalScratch($scratch); }
} elseif (isset($argv[1])) {
    throw new InvalidArgumentException('Usage: php tests/infant-archival-http.php [--differential FULL_COMMIT]');
} else {
    archivalChecks(dirname(__DIR__));
}
