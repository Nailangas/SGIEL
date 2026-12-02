<?php
declare(strict_types=1);
// Usage: php tests/liquidation-receipt-contract.php [--public-http]
// --public-http: actual controller + exact global catch, isolated loopback fixture.
// Default: public model + real receipt template; synthetic SQLite in memory.
if (PHP_SAPI === 'cli' && in_array('--help', $argv, true)) {
    echo "Usage: php tests/liquidation-receipt-contract.php [--public-http]\n"
        ."  Default: model/template SQLite in-memory contract (27 checks).\n"
        ."  --public-http: controller/global503 contract on owned loopback fixture.\n";
    exit(0);
}
require_once __DIR__ . '/../models/WeeklyLiquidation.php';
const BASE_PATH = '/sgiel';
function escape(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$checks = 0; $failures = 0;
function check(bool $ok, string $name): void {
    global $checks, $failures; ++$checks;
    echo ($ok ? 'PASS: ' : 'FAIL: ') . $name . "\n";
    if (!$ok) ++$failures;
}
function fixture(bool $storage = true): PDO {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("PRAGMA foreign_keys=ON;
    CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, nombre TEXT, apellido TEXT, dni TEXT, funcion_operativa TEXT, valor_hora NUMERIC, activo INTEGER);
    CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas NUMERIC, estado_jornada TEXT);
    CREATE TABLE liquidacion (id_liquidacion INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER, fecha_desde TEXT, fecha_hasta TEXT, total_horas_liquidadas NUMERIC, tarifa_hora_congelada NUMERIC, monto_total NUMERIC, fecha_emision TEXT DEFAULT '2026-01-08 12:00:00');
    CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
    INSERT INTO personal_voluntario VALUES (1,'Ana <script>','Prueba','111','Cocina y Comedor',12.50,1),(2,'Otro','Prueba','222','Gabinete Profesional',20,1);
    INSERT INTO jornada VALUES (1,1,'2026-01-05','08:00:00','10:00:00',2,'Cerrada'),(2,1,'2026-01-06','08:00:00','09:30:00',1.5,'Regularizada'),(3,2,'2026-01-05','08:00:00','16:00:00',8,'Cerrada'),(4,1,'2026-01-07','08:00:00',NULL,0,'Abierta');");
    if ($storage) $db->exec("CREATE TABLE liquidacion_jornada (id_liquidacion INTEGER NOT NULL REFERENCES liquidacion, id_jornada INTEGER NOT NULL UNIQUE REFERENCES jornada, fecha TEXT NOT NULL, hora_entrada TEXT NOT NULL, hora_salida TEXT, horas_trabajadas NUMERIC NOT NULL, estado_jornada TEXT NOT NULL, PRIMARY KEY(id_liquidacion,id_jornada));");
    return $db;
}
function state(PDO $db): array {
    $out = [];
    foreach (['personal_voluntario','jornada','liquidacion','log_auditoria','sqlite_sequence'] as $t) $out[$t] = $db->query("SELECT * FROM $t ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    if ($db->query("SELECT COUNT(*) FROM sqlite_master WHERE name='liquidacion_jornada'")->fetchColumn()) $out['liquidacion_jornada'] = $db->query('SELECT * FROM liquidacion_jornada ORDER BY 1,2')->fetchAll(PDO::FETCH_ASSOC);
    return $out;
}
function callPublic(callable $fn): array {
    ob_start(); $error = null; $value = null;
    try { $value = $fn(); } catch (Throwable $e) { $error = $e; }
    return [$value, $error, ob_get_clean()];
}
function reject(PDO $db, callable $fn, string $class, ?string $message, string $name): void {
    $before = state($db); [$v,$e,$stdout] = callPublic($fn);
    check($v === null && $e instanceof $class && ($message === null || $e->getMessage() === $message) && $stdout === '' && state($db) === $before && !$db->inTransaction(), $name . ' exact exception/output; rows/audit/counters unchanged');
}
function html(array $r, bool $isPdf = false): string { ob_start(); require __DIR__ . '/../views/liquidation/receipt.php'; return ob_get_clean(); }
// The copied runner doubles as a fixture router; no production bootstrap/config is loaded.
if (PHP_SAPI === 'cli-server') {
    require_once __DIR__.'/../controllers/LiquidationController.php';
    function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'fixture-valid'; }
    eval(file_get_contents(__DIR__.'/redirect-helper.txt'));
    function renderView(string $view, array $data): void {
        if ($view !== 'liquidation/receipt') throw new LogicException('Unexpected fixture view');
        echo html($data['r']);
    }
    $emitFixture = str_contains($_SERVER['REQUEST_URI'], 'fixture=emit');
    $db = fixture($emitFixture);
    if (!$emitFixture) $db->exec("INSERT INTO liquidacion (id_voluntario,fecha_desde,fecha_hasta,total_horas_liquidadas,tarifa_hora_congelada,monto_total) VALUES (1,'2026-01-05','2026-01-07',7,10,70)");
    if (str_contains($_SERVER['REQUEST_URI'], 'domain=1')) $db->exec("UPDATE jornada SET estado_jornada='Inconclusa' WHERE id_jornada=4");
    $before = state($db); session_start(); $_SESSION = [];
    ob_start();
    register_shutdown_function(static function () use ($db, $before): void {
        header('X-Fixture-State: '.(state($db) === $before && !$db->inTransaction() ? 'unchanged' : 'CHANGED'));
        header('X-Fixture-Data: '.base64_encode(json_encode(['state'=>state($db), 'session'=>$_SESSION, 'transaction'=>$db->inTransaction()])));
        if (ob_get_level()) ob_end_flush();
    });
    try {
        // Execute the production catch verbatim, not a permissive fixture substitute.
        $catch = file_get_contents(__DIR__.'/global-catch.txt');
        eval('try { $controller = new LiquidationController(new WeeklyLiquidation($db), $db); '
            .'switch (parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH)) {'
            .'case "/preview": $controller->form(["id_usuario"=>9]); break; '
            .'case "/emit": $controller->emit(["id_usuario"=>9]); break; '
            .'case "/receipt": $controller->receipt(["id_usuario"=>9]); break; '
            .'default: throw new LogicException("Unknown fixture route"); }' . $catch);
    } finally {
        // Shutdown also runs for the real redirect helper's exit.
    }
    return;
}
function publicHttp(): void {
    $root = sys_get_temp_dir().'/sgiel-receipt-'.bin2hex(random_bytes(8));
    $proc = null; $created = [];
    try {
        if (!mkdir($root)) throw new RuntimeException('Cannot create owned temp');
        foreach (['tests','models','controllers','views','views/liquidation','views/layout'] as $dir) {
            if (!mkdir($root.'/'.$dir)) throw new RuntimeException('Cannot create fixture directory');
        }
        foreach (['tests/liquidation-receipt-contract.php','models/WeeklyLiquidation.php','controllers/LiquidationController.php','views/liquidation/receipt.php','views/layout/particles.php','views/layout/modal.php'] as $file) {
            $dest = $root.'/'.$file; $created[] = $dest;
            if (!copy(__DIR__.'/../'.$file,$dest)) throw new RuntimeException('Cannot copy public manifest');
        }
        $index = file_get_contents(__DIR__.'/../index.php');
        $marker = '} catch (Throwable $error) {';
        $pos = strrpos($index,$marker);
        if ($pos === false) throw new RuntimeException('Global catch not found');
        $catch = substr($index,$pos);
        if (!str_contains($catch,"http_response_code(503);") || !str_contains($catch,'Servicio temporalmente no disponible. Intentá nuevamente más tarde.')) throw new RuntimeException('Global service contract changed');
        $created[] = $root.'/tests/global-catch.txt'; file_put_contents(end($created),$catch);
        $bootstrap = file_get_contents(__DIR__.'/../config/bootstrap.php');
        if (!preg_match('/function redirectTo\(string \$path\): never\s*\{.*?\n\}/s', $bootstrap, $helper)) throw new RuntimeException('Production redirect helper not found');
        $created[] = $root.'/tests/redirect-helper.txt'; file_put_contents(end($created),$helper[0]);
        echo 'Production redirect helper SHA256: '.hash('sha256', $helper[0])."\n";
        $socket = stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
        if (!$socket) throw new RuntimeException('Cannot reserve loopback port');
        $address = stream_socket_get_name($socket,false); fclose($socket);
        foreach (['stdout','stderr','errors'] as $name) $created[] = $root.'/'.$name.'.log';
        $proc = proc_open([PHP_BINARY,'-d','display_errors=0','-d','log_errors=1','-d','error_log='.$root.'/errors.log','-S',$address,$root.'/tests/liquidation-receipt-contract.php'],
            [0=>['pipe','r'],1=>['file',$root.'/stdout.log','w'],2=>['file',$root.'/stderr.log','w']],$pipes,$root);
        if (!is_resource($proc)) throw new RuntimeException('Cannot start owned server');
        fclose($pipes[0]); $status = proc_get_status($proc); $pid = $status['pid'];
        $ready = false;
        for ($i=0;$i<50;++$i) {
            $probe = @stream_socket_client('tcp://'.$address,$errno,$error,0.1);
            if ($probe) { fclose($probe); $ready=true; break; } usleep(20000);
        }
        if (!$ready) throw new RuntimeException('Owned server not ready');
        $query = 'id_voluntario=1&desde=2026-01-05&hasta=2026-01-07';
        $legacyDb = fixture(false);
        $legacyDb->exec("INSERT INTO liquidacion (id_voluntario,fecha_desde,fecha_hasta,total_horas_liquidadas,tarifa_hora_congelada,monto_total) VALUES (1,'2026-01-05','2026-01-07',7,10,70)");
        $expectedHtml = html((new WeeklyLiquidation($legacyDb))->receipt(1));
        foreach ([['GET','/preview?'.$query,'',503],['POST','/emit',$query.'&csrf=fixture-valid',503],['POST','/emit',$query,403],['GET','/receipt?id=1','',200]] as [$method,$path,$body,$code]) {
            $context = stream_context_create(['http'=>['method'=>$method,'header'=>"Content-Type: application/x-www-form-urlencoded\r\nConnection: close\r\n",'content'=>$body,'ignore_errors'=>true,'timeout'=>2]]);
            $response = file_get_contents('http://'.$address.$path,false,$context);
            $headers = http_get_last_response_headers();
            $expected = $code === 503 ? 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.' : 'Solicitud inválida.';
            check(str_contains($headers[0],' '.$code.' ') && in_array('X-Fixture-State: unchanged',$headers,true) &&
                ($code === 200 ? $response === $expectedHtml : $response === $expected),
                $method.' '.strtok($path,'?').' HTTP'.$code.' exact public body/no rows/audit/counter effects');
        }
        $domain = 'No es posible liquidar el período porque existen fichajes inconclusos sin resolver. Diríjase primero a la sección de Regularización de Jornadas (CU-15).';
        $cases = [
            ['?fixture=emit', $query.'&csrf=fixture-valid', 'fetch', 200, '{"ok":true,"id_liquidacion":1,"pdf_url":"/sgiel/liquidacion/recibo?id=1&pdf=1","redirect_url":"/sgiel/liquidacion?desde=2026-01-05&hasta=2026-01-07"}', 'CHANGED'],
            ['?fixture=emit&domain=1', $query.'&csrf=fixture-valid', 'fetch', 409, json_encode(['ok'=>false,'error'=>$domain,'redirect_url'=>'/sgiel/liquidacion?desde=2026-01-05&hasta=2026-01-07'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), 'unchanged'],
            ['?fixture=emit', 'id_voluntario=1&desde=bad&hasta=2026-01-07&csrf=fixture-valid', 'fetch', 422, '{"ok":false,"error":"Fechas con formato inválido. Use YYYY-MM-DD."}', 'unchanged'],
            ['?fixture=emit&domain=1', $query.'&csrf=fixture-valid', 'plain', 409, escape($domain), 'unchanged'],
        ];
        $cases[] = ['?fixture=emit', $query.'&csrf=fixture-valid', 'html', 303, '', 'CHANGED'];
        $cases[] = ['?fixture=emit&domain=1', $query.'&csrf=fixture-valid', 'html', 303, '', 'unchanged'];
        $initial = state(fixture());
        $success = $initial;
        $success['liquidacion'] = [['id_liquidacion'=>1,'id_voluntario'=>1,'fecha_desde'=>'2026-01-05','fecha_hasta'=>'2026-01-07','total_horas_liquidadas'=>3.5,'tarifa_hora_congelada'=>12.5,'monto_total'=>43.75,'fecha_emision'=>'2026-01-08 12:00:00']];
        $success['log_auditoria'] = [['id_log'=>1,'id_usuario'=>9,'accion'=>'Emitir Liquidacion','tabla_afectada'=>'liquidacion','id_registro_afectado'=>1,'detalle_cambio'=>'{"id_voluntario":1,"periodo":"2026-01-05 al 2026-01-07","total_horas":3.5,"tarifa_congelada":12.5,"monto_total":43.75}','ip_origen'=>'127.0.0.1']];
        $success['sqlite_sequence'][] = ['name'=>'liquidacion','seq'=>1];
        $success['sqlite_sequence'][] = ['name'=>'log_auditoria','seq'=>1];
        foreach (array_slice($initial['jornada'],0,2) as $j) { unset($j['id_voluntario']); $success['liquidacion_jornada'][] = ['id_liquidacion'=>1] + $j; }
        foreach ($cases as [$suffix,$body,$kind,$code,$expected,$state]) {
            $header = "Content-Type: application/x-www-form-urlencoded\r\nConnection: close\r\n".($kind === 'fetch' ? "X-Requested-With: fetch\r\n" : ($kind === 'html' ? "Accept: text/html\r\n" : ''));
            $context = stream_context_create(['http'=>['method'=>'POST','header'=>$header,'content'=>$body,'ignore_errors'=>true,'follow_location'=>0,'timeout'=>2]]);
            $response = file_get_contents('http://'.$address.'/emit'.$suffix,false,$context);
            $headers = http_get_last_response_headers();
            $data = null;
            foreach ($headers as $line) if (str_starts_with($line, 'X-Fixture-Data: ')) $data = json_decode(base64_decode(substr($line,16)),true);
            $expectedState = $state === 'CHANGED' ? $success : $initial;
            if (str_contains($suffix,'domain=1')) $expectedState['jornada'][3]['estado_jornada'] = 'Inconclusa';
            $session = $kind === 'fetch' && $code === 200 ? ['liq_success'=>'Liquidación #000001 emitida correctamente. Se inició la descarga del recibo PDF.'] : ((str_contains($suffix,'domain=1') && $kind !== 'plain') ? ['liq_error'=>$domain] : []);
            $location = $code !== 303 || (in_array('Content-Length: 0',$headers,true) && in_array('Location: /sgiel/liquidacion'.(str_contains($suffix,'domain=1') ? '?desde=2026-01-05&hasta=2026-01-07' : '/recibo?id=1&pdf=1'),$headers,true));
            check(str_contains($headers[0], ' '.$code.' ') && $response === $expected && in_array('X-Fixture-State: '.$state,$headers,true) && ($kind !== 'fetch' || in_array('Content-Type: application/json; charset=utf-8',$headers,true)) && $location && $data !== null && $data['state'] == $expectedState && $data['session'] === $session && $data['transaction'] === false, 'emit '.$kind.' HTTP'.$code.' exact body/headers/session/complete state');
        }
        $records = static function (string $log): array {
            if ($log === '') return [];
            $lines = preg_split('/\r?\n/', $log);
            if (end($lines) === '' && str_ends_with($log, "\n")) array_pop($lines);
            return $lines;
        };
        $logs = file_get_contents($root.'/errors.log');
        $errorLines = $records($logs);
        $stderr = file_get_contents($root.'/stderr.log');
        $transportLines = $records($stderr);
        $errorPattern = '/^\[[^\]\r\n]+\] SGIEL: request failed \(RuntimeException\): La emisión requiere la migración 022 de jornadas de liquidación\. in '.preg_quote(str_replace('\\', '/', $root), '/').'\/models\/WeeklyLiquidation\.php:\d+$/u';
        $matchesError = static fn($line) => (bool)preg_match($errorPattern, str_replace('\\', '/', $line));
        $sample = '[fixture] SGIEL: request failed (RuntimeException): La emisión requiere la migración 022 de jornadas de liquidación. in '.str_replace('/', '\\', $root).'\\models\\WeeklyLiquidation.php:383';
        $validErrors = static fn($lines) => count($lines) === 2 && count(array_filter($lines, static fn($line) => !$matchesError($line))) === 0;
        check($validErrors($records($sample."\n".$sample."\n")) && $validErrors($records($sample."\r\n".$sample."\r\n"))
            && !$validErrors($records(str_replace('RuntimeException', 'WrongException', $sample)."\n".$sample."\n"))
            && !$validErrors($records(str_replace('WeeklyLiquidation.php', 'Other.php', $sample)."\r\n".$sample."\r\n"))
            && !$validErrors($records($sample."\n".$sample."\nextra\n"))
            && !$validErrors($records($sample." \n".$sample."\n")), 'diagnostic oracle accepts LF/CRLF only and rejects altered message/file/extra line/whitespace');
        $transportPattern = '/^\[[^\]\r\n]+\] (?:PHP [0-9.]+ Development Server \(http:\/\/'.preg_quote($address, '/').'\) started|127\.0\.0\.1:\d+ (?:Accepted|Closing|Closed without sending a request; it was probably just an unused speculative preconnection))$/';
        $unknownErrors = array_filter($errorLines, static fn($line) => !$matchesError($line));
        $unknownTransport = array_filter($transportLines, static fn($line) => !preg_match($transportPattern, $line));
        $knownErrors = count($errorLines) === 2 && count($unknownErrors) === 0;
        $knownTransport = count($unknownTransport) === 0;
        $serverStdout = file_get_contents($root.'/stdout.log');
        if (!$knownErrors || !$knownTransport || $serverStdout !== '') {
            fwrite(STDERR, "Synthetic fixture diagnostic: errors count=".count($errorLines).", knownErrors=".(int)$knownErrors.", knownTransport=".(int)$knownTransport.", stdoutEmpty=".(int)($serverStdout === '')."\n");
            $redact = static fn($value) => str_replace([$root, str_replace('\\', '/', $root), str_replace('/', '\\', $root)], '[fixture-root]', $value);
            foreach ($unknownErrors as $line) fwrite(STDERR, "UNRECOGNIZED ERROR: ".$redact($line)."\n");
            foreach ($unknownTransport as $line) fwrite(STDERR, "UNRECOGNIZED TRANSPORT: ".$redact($line)."\n");
            if ($serverStdout !== '') fwrite(STDERR, "SERVER STDOUT: ".$redact($serverStdout)."\n");
        }
        check($knownErrors && $knownTransport && $serverStdout === '', 'only two expected private diagnostics and known server transport; stdout empty');
    } finally {
        if (is_resource($proc)) {
            proc_terminate($proc); proc_close($proc);
            $probe = @stream_socket_client('tcp://'.$address,$errno,$error,0.1);
            $closed = $probe === false;
            if (is_resource($probe)) fclose($probe);
            check($closed, 'owned loopback socket closed after server termination');
        }
        foreach (array_reverse($created) as $file) if (is_file($file) && !unlink($file)) throw new RuntimeException('Owned file cleanup failed');
        foreach (['views/layout','views/liquidation','views','controllers','models','tests',''] as $dir) if (is_dir($root.($dir ? '/'.$dir : '')) && !rmdir($root.($dir ? '/'.$dir : ''))) throw new RuntimeException('Owned directory cleanup failed');
        check(!is_dir($root), 'owned server stopped and temporary fixture removed');
    }
}
try {
    if (in_array('--public-http',$argv,true)) {
        publicHttp();
    } else {
    $db = fixture(); $m = new WeeklyLiquidation($db); $initial = state($db);
    [$id,$err,$out] = callPublic(fn() => $m->emit(1,'2026-01-05','2026-01-07',9));
    check($id === 1 && $err === null && $out === '', 'emit returns ID1 silently');
    $r = $m->receipt(1);
    check(array_column($r['desglose'], 'id_jornada') === [1,2], 'new receipt exact membership excludes other volunteer/open');
    $s = state($db);
    check(count($s['liquidacion']) === 1 && count($s['log_auditoria']) === 1 && count($s['liquidacion_jornada']) === 2, 'one liquidation/two snapshots/one audit');
    $a = $s['log_auditoria'][0];
    check($a['id_usuario'] === 9 && $a['accion'] === 'Emitir Liquidacion' && $a['tabla_afectada'] === 'liquidacion' && $a['id_registro_afectado'] === 1 && $a['ip_origen'] === '127.0.0.1' && $a['detalle_cambio'] === '{"id_voluntario":1,"periodo":"2026-01-05 al 2026-01-07","total_horas":3.5,"tarifa_congelada":12.5,"monto_total":43.75}', 'existing audit exact actor/action/JSON/IP');
    $expected = $initial;
    $expected['liquidacion'] = [['id_liquidacion'=>1,'id_voluntario'=>1,'fecha_desde'=>'2026-01-05','fecha_hasta'=>'2026-01-07','total_horas_liquidadas'=>3.5,'tarifa_hora_congelada'=>12.5,'monto_total'=>43.75,'fecha_emision'=>'2026-01-08 12:00:00']];
    $expected['log_auditoria'] = [['id_log'=>1,'id_usuario'=>9,'accion'=>'Emitir Liquidacion','tabla_afectada'=>'liquidacion','id_registro_afectado'=>1,'detalle_cambio'=>'{"id_voluntario":1,"periodo":"2026-01-05 al 2026-01-07","total_horas":3.5,"tarifa_congelada":12.5,"monto_total":43.75}','ip_origen'=>'127.0.0.1']];
    $expected['sqlite_sequence'][] = ['name'=>'liquidacion','seq'=>1];
    $expected['sqlite_sequence'][] = ['name'=>'log_auditoria','seq'=>1];
    foreach (array_slice($initial['jornada'],0,2) as $j) {
        unset($j['id_voluntario']); $expected['liquidacion_jornada'][] = ['id_liquidacion'=>1] + $j;
    }
    check($s == $expected, 'success complete stored rows/audit/counters; source rows untouched');
    check((float)$r['total_horas_liquidadas'] === 3.5 && (float)$r['tarifa_hora_congelada'] === 12.5 && (float)$r['monto_total'] === 43.75, 'frozen aggregates');
    $before = state($db); $h = html($r);
    check(state($db) === $before && str_contains($h,'Ana &lt;script&gt;') && str_contains($h,'43.75') && str_contains($h,'3.50 hs') && str_contains($h,'12.50'), 'read/render silent persistence and escaped formatted totals');
    $pdfHtml = html($r, true);
    check(!str_contains($pdfHtml, '/public/style.css') && !str_contains($pdfHtml, '/public/theme.js')
        && !str_contains($pdfHtml, 'window.print()') && str_contains($pdfHtml, '43.75')
        && str_contains($h, '/public/style.css') && str_contains($h, '/public/theme.js'),
        'PDF template excludes browser CSS/font discovery and scripts; HTML assets preserved');
    check(str_contains($h,'@media print') && str_contains($h,'window.print()') && str_contains($h,'no fiscal') && str_contains($h,'Firma del Colaborador/a') && str_contains($h,'Firma Dirección') && str_contains($h,'Posadas, Misiones'), 'print/nonfiscal/letterhead/signatures preserved');
    $db->exec("UPDATE personal_voluntario SET valor_hora=99 WHERE id_voluntario=1; UPDATE jornada SET horas_trabajadas=9, hora_salida='17:00:00' WHERE id_jornada=1; UPDATE jornada SET estado_jornada='Cerrada',hora_salida='11:00:00',horas_trabajadas=3 WHERE id_jornada=4");
    check($m->receipt(1) === $r, 'receipt snapshot unaffected by later edits/rate/closure');
    check(array_column($m->preview(1,'2026-01-05','2026-01-07')['jornadas'],'id_jornada') === [4], 'newly closed later eligible; already paid IDs excluded');
    check($m->emit(1,'2026-01-05','2026-01-07',9) === 2 && array_column($m->receipt(2)['desglose'],'id_jornada') === [4], 'later liquidation owns only later closure');
    $empty = 'El colaborador no registra horas pendientes de liquidación en el período seleccionado.';
    reject($db,fn()=>$m->emit(1,'2026-01-05','2026-01-07',9),DomainException::class,$empty,'repeat guard');
    foreach (['bad','2026-01-08'] as $from) reject($db,fn()=>$m->emit(1,$from,'2026-01-07',9),InvalidArgumentException::class,$from === 'bad' ? 'Fechas con formato inválido. Use YYYY-MM-DD.' : 'La fecha de inicio debe ser anterior o igual a la fecha de fin.','date guard');
    reject($db,fn()=>$m->emit(99,'2026-01-05','2026-01-07',9),OutOfBoundsException::class,'Colaborador no encontrado.','missing collaborator');
    $db = fixture(); $m = new WeeklyLiquidation($db);
    $db->exec("UPDATE jornada SET estado_jornada='Inconclusa' WHERE id_jornada=4");
    reject($db,fn()=>$m->emit(1,'2026-01-05','2026-01-07',9),DomainException::class,'No es posible liquidar el período porque existen fichajes inconclusos sin resolver. Diríjase primero a la sección de Regularización de Jornadas (CU-15).','pending block');
    $db = fixture(); $m = new WeeklyLiquidation($db);
    $db->exec('UPDATE jornada SET horas_trabajadas=0 WHERE id_voluntario=1');
    reject($db,fn()=>$m->emit(1,'2026-01-05','2026-01-07',9),DomainException::class,$empty,'zero hours');
    foreach (['liquidacion_jornada','log_auditoria'] as $target) {
        $db = fixture(); $m = new WeeklyLiquidation($db);
        $db->exec("CREATE TRIGGER injected BEFORE INSERT ON $target BEGIN SELECT RAISE(ABORT,'injected failure'); END");
        reject($db,fn()=>$m->emit(1,'2026-01-05','2026-01-07',9),PDOException::class,'SQLSTATE[23000]: Integrity constraint violation: 19 injected failure',$target.' rollback');
    }
    foreach ([true,false] as $storage) {
        $db = fixture($storage); $m = new WeeklyLiquidation($db);
        $db->exec("INSERT INTO liquidacion (id_voluntario,fecha_desde,fecha_hasta,total_horas_liquidadas,tarifa_hora_congelada,monto_total) VALUES (1,'2026-01-05','2026-01-07',7,10,70)");
        $before = state($db); $legacy = $m->receipt(1);
        check($legacy['desglose'] === [] && (float)$legacy['monto_total'] === 70.0 && str_contains(html($legacy),'Detalle histórico no disponible.') && state($db) === $before,'legacy summary/no fabricated detail storage='.(int)$storage);
        if ($storage) reject($db,fn()=>$m->emit(1,'2026-01-05','2026-01-07',9),DomainException::class,$empty,'legacy range prevents repayment');
        else reject($db,fn()=>$m->emit(1,'2026-01-08','2026-01-09',9),RuntimeException::class,'La emisión requiere la migración 022 de jornadas de liquidación.','missing022 fail closed');
        check($m->receipt(999) === null,'unknown receipt remains null');
    }
    $migration = file_get_contents(__DIR__.'/../database/migrations/022_liquidacion_jornadas.sql');
    $ddl = substr($migration, strpos($migration, 'CREATE TABLE'));
    check(str_contains(file_get_contents(__DIR__.'/../database/schema.sql'), $ddl), 'schema includes exact additive022 definitions');
    }
} catch (Throwable $e) { ++$failures; fwrite(STDERR, get_class($e).': '.$e->getMessage()."\n"); }
echo "CHECKS: $checks\nFAILURES: $failures\n";
exit($failures ? 1 : 0);
