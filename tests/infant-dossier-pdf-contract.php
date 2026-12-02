<?php
declare(strict_types=1);

// Isolated HTTP controller contract; no application configuration or database is loaded.
if (PHP_SAPI === 'cli-server') {
    require __DIR__ . '/../vendor/autoload.php';
    require __DIR__ . '/../services/PdfService.php';
    require __DIR__ . '/../models/InfantRegistry.php';
    require __DIR__ . '/../controllers/InfantController.php';
    function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
    function renderPdf(string $view, array $data, string $filename, string $orientation, bool $attachment, bool $pages): void {
        extract($data);
        ob_start(); require __DIR__ . '/../views/' . $view . '.php'; $html = ob_get_clean();
        if (isset($_GET['html'])) { header('Content-Type: text/html; charset=utf-8'); echo $html; return; }
        PdfService::renderHtml($html, $filename, $orientation, $attachment, $pages);
    }
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
    foreach (['infante','tutor_responsable','matricula','espacio_formativo','ficha_medica','alergia_infante','apto_fisico','vacuna_infante'] as $table) {
        if (!preg_match('/CREATE TABLE `' . $table . '` \((.*?)\n\) ENGINE=/s', $schema, $m)) throw new RuntimeException('Missing schema table ' . $table);
        preg_match_all('/^  `([^`]+)` /m', $m[1], $columns);
        $db->exec('CREATE TABLE ' . $table . ' (' . implode(',', array_map(static fn($c) => '"' . $c . '" TEXT', $columns[1])) . ')');
    }
    $db->exec("INSERT INTO tutor_responsable (id_tutor,nombre,apellido,dni,parentesco,telefono_whatsapp,domicilio_barrio,email) VALUES (1,'Tutor <b>','Apellido','42','Madre','123','Barrio','t@example.test')");
    $db->exec("INSERT INTO infante (id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento) VALUES (1,1,'123/45','Niño <script>','Prueba','2020-01-01'),(2,1,'777','Sin ficha','Prueba','2020-01-01')");
    $db->exec("INSERT INTO espacio_formativo (id_espacio,nombre_espacio,turno) VALUES (1,'Sala Azul','Manana')");
    $db->exec("INSERT INTO matricula (id_infante,id_espacio,estado_matricula) VALUES (1,1,'Vigente')");
    $db->exec("INSERT INTO ficha_medica (id_ficha,id_infante,grupo_sanguineo,factor_rh) VALUES (1,1,'O','+')");
    $db->exec("INSERT INTO alergia_infante (id_ficha,alergeno,activa) VALUES (1,'Maní <x>',1),(1,'Inactiva',0)");
    $db->exec("INSERT INTO apto_fisico (id_ficha) VALUES (1)");
    $db->exec("INSERT INTO vacuna_infante (id_ficha) VALUES (1)");
    try { (new InfantController(new InfantRegistry($db), $db))->fichaPdf(); }
    catch (Throwable $e) { http_response_code(500); header('Content-Type: text/plain'); echo get_class($e) . ': ' . $e->getMessage(); }
    return;
}
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!$socket) throw new RuntimeException($error);
$address = stream_socket_get_name($socket, false); fclose($socket);
$process = proc_open([PHP_BINARY, '-S', $address, __FILE__], [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes, dirname(__DIR__));
if (!is_resource($process)) throw new RuntimeException('Server failed');
$checks = 0; $failures = 0;
function check(bool $condition, string $label): void { global $checks, $failures; $checks++; if (!$condition) { $failures++; echo "FAIL $label\n"; } }
function request(string $query): array {
    global $address;
    $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);
    $body = @file_get_contents('http://' . $address . '/?' . $query, false, $context);
    return [$http_response_header ?? [], $body === false ? '' : $body];
}
try {
    // The TCP connection attempts are bounded startup synchronization, not test retries.
    for ($i = 0; $i < 50; $i++) { $s = @stream_socket_client('tcp://' . $address, $e, $m, 0.1); if ($s) { fclose($s); break; } usleep(20000); }
    [$h,$b] = request('id=1&html=1');
    check(str_contains($h[0] ?? '', '200'), 'populated HTTP 200; response: ' . substr($b, 0, 180));
    foreach (['Niño &lt;script&gt;','Tutor &lt;b&gt;','Sala Azul','Maní &lt;x&gt;','O','Apto Físico','Calendario de Vacunas'] as $value) check(str_contains($b,$value), 'populated ' . $value);
    check(!str_contains($b,'Inactiva') && !str_contains($b,'<script>'), 'inactive allergy and HTML escaping');
    check(substr_count($b,'background:#1e4d2b;border-color:#1e4d2b;') >= 4, 'turno allergy apto and vaccine selected');
    [$h,$b] = request('id=2&html=1'); check(str_contains($h[0] ?? '', '200') && str_contains($b,'Sin ficha') && str_contains($b,'No registra alergias activas'), 'no ficha');
    foreach (['id=1','id=1&inline=1'] as $q) { [$h,$b] = request($q); $headers = implode("\n",$h); check(str_contains($h[0] ?? '', '200') && str_starts_with($b,'%PDF') && str_contains($b,'%%EOF'), 'real PDF ' . $q . ' ' . substr($b,0,120)); check(str_contains(strtolower($headers),'content-type: application/pdf') && str_contains($headers,($q === 'id=1' ? 'attachment' : 'inline') . '; filename="ficha_infante_12345.pdf"'), 'disposition ' . $q); }
    foreach (['id=bad'=>[400,'Identificador inválido.'],'id=999'=>[404,'Infante no encontrado.']] as $q=>$expected) { [$h,$b] = request($q); check(str_contains($h[0] ?? '', (string)$expected[0]) && $b === $expected[1], $q); }
} finally { proc_terminate($process); foreach ($pipes as $pipe) fclose($pipe); proc_close($process); }
echo "$checks checks, $failures failures\n";
exit($failures ? 1 : 0);
