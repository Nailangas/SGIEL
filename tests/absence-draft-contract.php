<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    require $root . '/models/NoticeOfAbsence.php';
    require $root . '/controllers/NoticeOfAbsenceController.php';
    define('BASE_PATH', '');
    function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    function csrfToken(): string { return 'fixture-token'; }
    function validCsrf(): bool { return ($_POST['csrf'] ?? '') === csrfToken(); }
    function redirectTo(string $path): void { header('Location: ' . $path, true, 303); }
    function renderView(string $name, array $data): void { extract($data); require dirname(__DIR__) . '/views/' . $name . '.php'; }
    $_SESSION = [];
    $db = new PDO('sqlite:' . getenv('ABSENCE_FIXTURE'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $controller = new NoticeOfAbsenceController(new NoticeOfAbsence($db));
    $controller->handle(['id_usuario' => isset($_GET['denied']) ? 99 : 1], $_SERVER['REQUEST_METHOD'] === 'POST');
    return;
}
$tmp = sys_get_temp_dir() . '/absence-draft-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700);
$db = new PDO('sqlite:' . $tmp . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,funcion_operativa TEXT,activo INTEGER); CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER); CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT); CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY,prioridad TEXT); CREATE TABLE aviso_inasistencia(id_aviso INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,fecha_ausencia TEXT,turno TEXT,motivo TEXT,tipo_novedad TEXT,observacion TEXT,estado TEXT,id_asignacion_original INTEGER,id_auxiliar_original INTEGER,id_alerta_cobertura INTEGER,actualizado_en TEXT DEFAULT CURRENT_TIMESTAMP); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT); INSERT INTO personal_voluntario VALUES(1,1,'Ana','Ejemplo','Auxiliar de Sala',1); INSERT INTO auxiliar_sala VALUES(1,1); INSERT INTO aviso_inasistencia(id_auxiliar,fecha_ausencia,turno,motivo,tipo_novedad,observacion,estado) VALUES(1,'2099-01-01','Manana','Salud','Inasistencia Total','previo','Vigente'),(1,'2099-01-02','Tarde','Estudio','Llegada Tardía','previo','Cancelado Confirmado');");
$db = null;
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $err);
$port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1); fclose($socket);
$env = array_merge(getenv(), ['ABSENCE_FIXTURE' => $tmp . '/fixture.sqlite']);
$process = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, __FILE__], [0=>['pipe','r'],1=>['file',$tmp.'/server.log','a'],2=>['file',$tmp.'/server.log','a']], $pipes, $root, $env);
$checks = 0; $failed = 0;
function req(string $method, string $path = '/', array $data = []): array {
    global $port;
    $c = curl_init('http://127.0.0.1:' . $port . $path);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>5]);
    if ($method === 'POST') curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($data));
    $response = curl_exec($c); if ($response === false) throw new RuntimeException(curl_error($c));
    $size = curl_getinfo($c, CURLINFO_HEADER_SIZE); $status = curl_getinfo($c, CURLINFO_HTTP_CODE);
    return [$status, substr($response, $size), substr($response, 0, $size)];
}
function check(bool $ok, string $label): void { global $checks, $failed; $checks++; if (!$ok) $failed++; echo ($ok ? 'PASS: ' : 'FAIL: ') . $label . "\n"; }
function rows(string $body): array { preg_match_all('~<tr data-absence-notice>.*?</tr>~s', $body, $m); return $m[0]; }
function selected(string $body, string $name, string $value): bool { return preg_match('~<select name="' . preg_quote($name, '~') . '"[^>]*>.*?<option value="' . preg_quote($value, '~') . '"\s+selected(?:="selected")?\s*>~s', $body) === 1; }
try {
    if (!is_resource($process)) throw new RuntimeException('Server did not start');
    for ($i=0; $i<50; $i++) { $s=@fsockopen('127.0.0.1',$port,$n,$e,.1); if ($s) { fclose($s); break; } usleep(100000); }
    [$status,$before] = req('GET');
    check($status === 200 && count(rows($before)) === 2 && substr_count($before, '/ausencias/anular') === 1, 'GET shows current notices and only eligible cancellation');
    $draft = ['csrf'=>'fixture-token','fecha'=>'2000-01-01','turno'=>'Tarde','tipo_novedad'=>'Llegada Tardía','motivo'=>'Trámite personal','observacion'=>'Consulta "<script>alert(1)</script>"'];
    [$status,$body] = req('POST','/',$draft);
    check($status === 422 && str_contains($body, '<p role="alert" class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Completá los campos obligatorios con una fecha actual o futura.</p>'), 'invalid POST returns exact 422 alert');
    [$getStatus,$after] = req('GET');
    check($getStatus === 200 && rows($before) === rows($after) && count(rows($before)) === count(rows($after)), 'rejection preserves public notice rows and visible count');
    check(str_contains($body, 'name="fecha"') && preg_match('~name="fecha"[^>]*value="2000-01-01"~', $body) === 1, 'past date retained');
    foreach (['turno','tipo_novedad','motivo'] as $field) check(selected($body,$field,$draft[$field]), "$field retained in supported option");
    check(str_contains($body, 'Consulta &quot;&lt;script&gt;alert(1)&lt;/script&gt;&quot;</textarea>') && !str_contains($body, '<script>alert(1)</script>'), 'observation retained and escaped');
    check(preg_match('~<input type="checkbox"[^>]*checked~', $body) !== 1, 'confirmation requires fresh affirmation');
    [$arrayStatus,$arrayBody] = req('POST','/',array_replace($draft,['fecha'=>['x'], 'observacion'=>['<script>']]));
    check($arrayStatus === 422 && !str_contains($arrayBody, '<script>') && !str_contains($arrayBody, 'Array') && !str_contains($arrayBody, 'TypeError'), 'array inputs rejected without reflection or TypeError');
    [$enumStatus,$enumBody] = req('POST','/',array_replace($draft,['tipo_novedad'=>'<script>']));
    check($enumStatus === 422 && !str_contains($enumBody, '<script>') && !str_contains($enumBody, 'value="&lt;script&gt;"'), 'unsupported enum is not invented');
    [$deniedStatus,$deniedBody] = req('POST','/?denied=1',$draft);
    check($deniedStatus === 403 && $deniedBody === 'Se requiere un legajo activo de Auxiliar de Sala vinculado a tu cuenta.', 'unauthorized response contains no draft');
    [$csrfStatus,$csrfBody] = req('POST','/',array_replace($draft,['csrf'=>'wrong']));
    check($csrfStatus === 403 && $csrfBody === 'Solicitud inválida.', 'invalid CSRF behavior preserved');
    [$validStatus,,$headers] = req('POST','/',array_replace($draft,['fecha'=>'2099-02-01']));
    check($validStatus === 303 && str_contains($headers, 'Location: /ausencias'), 'valid POST redirects');
    [$lastStatus,$last] = req('GET');
    check($lastStatus === 200 && count(rows($last)) === 3 && str_contains($last, '2099-02-01'), 'valid submission publicly listed');
    echo "CHECKS: $checks FAILURES: $failed\n";
} catch (Throwable $e) { fwrite(STDERR, $e->getMessage() . "\n"); $failed++; }
finally {
    if (is_resource($process)) { proc_terminate($process); proc_close($process); }
    foreach (glob($tmp . '/*') ?: [] as $file) unlink($file);
    rmdir($tmp);
    echo "CLEANUP: $tmp\n";
}
exit($failed ? 1 : 0);
