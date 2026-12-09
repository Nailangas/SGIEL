<?php
declare(strict_types=1);
// Isolated loopback HTTP contract. No production bootstrap or database is used.
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/evidence-http-' . bin2hex(random_bytes(8));
if (!mkdir($tmp, 0700)) throw new RuntimeException('Cannot create fixture directory');
$db = new PDO('sqlite:' . $tmp . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("PRAGMA foreign_keys=ON;
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER DEFAULT 0);
CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY);
CREATE TABLE insurance_policy_attachment(id INTEGER PRIMARY KEY AUTOINCREMENT,policy_id INTEGER REFERENCES poliza_seguro,actor_id INTEGER REFERENCES usuario,filename TEXT,mime TEXT,payload BLOB,created_at TEXT);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico'),(3,'Directora');
INSERT INTO usuario VALUES(1,1,1,'synthetic-hash',0),(2,2,1,'synthetic-hash',0),(3,1,0,'synthetic-hash',0),(4,3,1,'synthetic-hash',0);
INSERT INTO poliza_seguro VALUES(1),(2);");
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!$socket) throw new RuntimeException($error);
$port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
fclose($socket);
$env = getenv(); $env['EVIDENCE_FIXTURE_DB'] = $tmp . '/fixture.sqlite';
$cmd = [PHP_BINARY, '-d', 'upload_max_filesize=8M', '-d', 'post_max_size=9M', '-S', "127.0.0.1:$port", $root . '/tests/fixtures/protected-evidence-router.php'];
$process = proc_open($cmd, [0=>['pipe','r'],1=>['file',$tmp.'/server.log','a'],2=>['file',$tmp.'/server.log','a']], $pipes, $root, $env);
if (!is_resource($process)) throw new RuntimeException('Server start failed');
fclose($pipes[0]);
register_shutdown_function(static function () use (&$process, $tmp): void {
    global $db;
    proc_terminate($process); proc_close($process); $db = null;
    foreach (glob($tmp . '/*') ?: [] as $file) unlink($file);
    rmdir($tmp);
});
function request(string $path, int $actor=1, ?string $body=null, string $type=''): array {
    global $port;
    $headers = "X-Actor: $actor\r\n" . ($body !== null ? "Content-Type: $type\r\n" : '');
    $context = stream_context_create(['http'=>['method'=>$body === null ? 'GET' : 'POST','header'=>$headers,'content'=>$body ?? '', 'ignore_errors'=>true,'follow_location'=>0,'timeout'=>10]]);
    $response = @file_get_contents("http://127.0.0.1:$port$path", false, $context);
    $responseHeaders = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : $http_response_header;
    if ($response === false || !isset($responseHeaders[0])) throw new RuntimeException('Loopback request failed');
    preg_match('~HTTP/\S+ (\d+)~', $responseHeaders[0], $m);
    $h=[]; foreach (array_slice($responseHeaders,1) as $line) if (str_contains($line, ':')) { [$k,$v]=explode(':',$line,2); $h[strtolower($k)]=trim($v); }
    return [(int)$m[1],$h,$response];
}
function multipart(string $name, string $bytes, string $csrf='fixture-csrf', string $field='archivo'): string {
    return "--evidence-boundary\r\nContent-Disposition: form-data; name=\"csrf\"\r\n\r\n$csrf\r\n--evidence-boundary\r\nContent-Disposition: form-data; name=\"$field\"; filename=\"$name\"\r\nContent-Type: application/pdf\r\n\r\n$bytes\r\n--evidence-boundary--\r\n";
}
function upload(string $path, string $name, string $bytes, int $actor=1, string $csrf='fixture-csrf', string $field='archivo'): array {
    return request($path,$actor,multipart($name,$bytes,$csrf,$field),'multipart/form-data; boundary=evidence-boundary');
}
function snapshot(): array {
    global $db; $result=[];
    foreach (['insurance_policy_attachment','log_auditoria','sqlite_sequence'] as $table) $result[]=$db->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC);
    return $result;
}
function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL '.$message); echo "PASS $message\n"; }
function rejected(callable $call, array $statuses, string $name): void {
    $before=snapshot(); [$status]=$call();
    check(in_array($status,$statuses,true) && snapshot()===$before, "$name status=$status and no persisted effects");
}
try {
    // The readiness request is also the RED baseline: this route is absent before T2.
    $response = null;
    for ($i=0;$i<40;$i++) { try { $response=request('/seguros/adjuntos?id=1'); break; } catch (RuntimeException) { usleep(50000); } }
    if ($response === null) throw new RuntimeException('Server did not start');
    check($response[0]===200, 'existing policy attachment page returns 200; got '.$response[0]);
    $pdf="%PDF-1.4\nSynthetic exact bytes\n%%EOF";
    check(str_contains($response[2], 'multipart/form-data') && !str_contains($response[2],$pdf), 'page has multipart form without payload');
    $before=snapshot(); [$status]=upload('/seguros/adjuntos?id=1','evidencia.pdf',$pdf);
    check(in_array($status,[200,303],true) && count(snapshot()[0])===count($before[0])+1 && count(snapshot()[1])===count($before[1])+1, 'real multipart upload and audit');
    $id=(int)$db->query('SELECT id FROM insurance_policy_attachment ORDER BY id DESC LIMIT 1')->fetchColumn();
    [$status,$headers,$bytes]=request('/seguros/adjuntos/descargar?id=1&adjunto='.$id);
    check($status===200 && $bytes===$pdf && ($headers['content-type'] ?? '')==='application/pdf' && (int)($headers['content-length'] ?? -1)===strlen($pdf), 'download exact bytes MIME and length');
    check(strtolower($headers['x-content-type-options'] ?? '')==='nosniff' && str_contains(strtolower($headers['content-disposition'] ?? ''),'attachment') && str_contains($headers['content-disposition'] ?? '',"filename*=UTF-8''"), 'safe download headers');
    [$status,,$html]=request('/seguros/adjuntos?id=1');
    check($status===200 && str_contains($html,'evidencia.pdf') && !str_contains($html,$pdf), 'list metadata only');
    rejected(fn()=>request('/seguros/adjuntos?id=99'),[404],'missing policy');
    rejected(fn()=>request('/seguros/adjuntos/descargar?id=2&adjunto='.$id),[404],'cross policy');
    rejected(fn()=>request('/seguros/adjuntos/descargar?id=1&adjunto=999'),[404],'missing attachment');
    foreach ([0,2,3] as $actor) {
        rejected(fn()=>request('/seguros/adjuntos?id=1',$actor),[302,303,403],"actor $actor list denied");
        rejected(fn()=>upload('/seguros/adjuntos?id=1','e.pdf',$pdf,$actor),[302,303,403],"actor $actor upload denied");
        rejected(fn()=>request('/seguros/adjuntos/descargar?id=1&adjunto='.$id,$actor),[302,303,403],"actor $actor download denied");
    }
    [$st4,,$html4]=request('/seguros/adjuntos?id=1',4);
    check($st4===200 && str_contains($html4,'evidencia.pdf'), 'actor 4 list allowed');
    [$st4d,,$bytes4]=request('/seguros/adjuntos/descargar?id=1&adjunto='.$id,4);
    check($st4d===200 && $bytes4===$pdf, 'actor 4 download allowed');
    [$st4u]=upload('/seguros/adjuntos?id=1','e4.pdf',$pdf,4);
    check(in_array($st4u,[200,303],true), 'actor 4 upload allowed');
    rejected(fn()=>upload('/seguros/adjuntos?id=1','e.pdf',$pdf,1,'wrong'),[403],'invalid csrf');
    rejected(fn()=>upload('/seguros/adjuntos?id=1','e.pdf',str_repeat('x',5242881)),[422],'oversized upload');
    rejected(fn()=>upload('/seguros/adjuntos?id=1','e.pdf','<html>spoof</html>'),[422],'spoofed MIME');
    rejected(fn()=>upload('/seguros/adjuntos?id=1','..%2Fe.pdf',$pdf),[422],'traversal name');
    rejected(fn()=>upload('/seguros/adjuntos?id=1','e.pdf',$pdf,1,'fixture-csrf','archivo[]'),[422],'array upload');
    rejected(fn()=>upload('/seguros/adjuntos','e.pdf',$pdf),[400,404,422],'missing policy id');
    for ($i=2;$i<10;$i++) { [$status]=upload('/seguros/adjuntos?id=1','e.pdf',$pdf); check(in_array($status,[200,303],true),"upload slot $i"); }
    rejected(fn()=>upload('/seguros/adjuntos?id=1','e.pdf',$pdf),[422,409],'ten attachment limit');
    check(!str_contains(json_encode(snapshot()[1]),$pdf) && !str_contains(json_encode(snapshot()[1]),'evidencia.pdf'), 'audit contains neither contents nor filename');
    // Inspect the actual prepared list query, not merely the rendered response.
    $sql=file_get_contents($tmp.'/fixture.sqlite.sql');
    preg_match_all('/^SELECT ([^\n]+) FROM insurance_policy_attachment WHERE policy_id=\? ORDER BY id LIMIT 10$/m', $sql, $queries);
    check(count($queries[1])>0 && $queries[1][0]==='id, filename, mime, created_at, LENGTH(payload) AS size', 'list selects metadata and length, not BLOB bytes');
    $index=file_get_contents($root.'/index.php');
    foreach (['protectedEvidenceList'=>'list','protectedEvidenceUpload'=>'upload','protectedEvidenceDownload'=>'download'] as $action=>$method) {
        check(str_contains($index, "'$action' => (new ProtectedEvidenceController(new ProtectedEvidence(\$db)))->$method(\$user)"), "front dispatch $action to $method");
    }
    check(str_contains($index, "'/models/ProtectedEvidence.php'") && str_contains($index, "'/controllers/ProtectedEvidenceController.php'"), 'front dispatch loads evidence dependencies');
    $db->exec('DROP TABLE insurance_policy_attachment');
    $before=$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC);
    $sequence=$db->query('SELECT * FROM sqlite_sequence')->fetchAll(PDO::FETCH_ASSOC);
    foreach ([fn()=>request('/seguros/adjuntos?id=1'), fn()=>request('/seguros/adjuntos/descargar?id=1&adjunto='.$id), fn()=>upload('/seguros/adjuntos?id=1','e.pdf',$pdf)] as $call) {
        [$status,,$body]=$call();
        check($status===503 && $body==='Servicio temporalmente no disponible. Intentá nuevamente más tarde.' && $before===$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC) && $sequence===$db->query('SELECT * FROM sqlite_sequence')->fetchAll(PDO::FETCH_ASSOC) && !$db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='insurance_policy_attachment'")->fetchColumn(), 'missing table generic failure without effects or migration');
    }
    $db->exec('CREATE TABLE insurance_policy_attachment(id INTEGER PRIMARY KEY AUTOINCREMENT,policy_id INTEGER REFERENCES poliza_seguro,actor_id INTEGER REFERENCES usuario,filename TEXT,mime TEXT,payload BLOB,created_at TEXT)');
    proc_terminate($process); proc_close($process);
    $cmd = [PHP_BINARY, '-d', 'upload_max_filesize=8M', '-d', 'post_max_size=2K', '-d', 'display_errors=0', '-S', "127.0.0.1:$port", $root . '/tests/fixtures/protected-evidence-router.php'];
    $process=proc_open($cmd, [0=>['pipe','r'],1=>['file',$tmp.'/server.log','a'],2=>['file',$tmp.'/server.log','a']], $pipes, $root, $env);
    if (!is_resource($process)) throw new RuntimeException('Small-limit server start failed');
    fclose($pipes[0]);
    $response=null;
    for ($i=0;$i<40;$i++) { try { $response=request('/seguros/adjuntos?id=1'); break; } catch (RuntimeException) { usleep(50000); } }
    if ($response===null) throw new RuntimeException('Small-limit server did not start');
    $before=snapshot(); [$status]=upload('/seguros/adjuntos?id=1','tiny.pdf',$pdf);
    check(in_array($status,[200,303],true) && count(snapshot()[0])===count($before[0])+1 && count(snapshot()[1])===count($before[1])+1, 'small post limit allows tiny PDF');
    $before=snapshot(); [$status,,$body]=upload('/seguros/adjuntos?id=1','large.pdf',$pdf.str_repeat('x',3000));
    check($status===413 && $body==='La solicitud supera el tamaño permitido.' && snapshot()===$before, 'post_max_size has clear 413 and no effects');
    echo "ALL HTTP CHECKS PASSED\n";
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
