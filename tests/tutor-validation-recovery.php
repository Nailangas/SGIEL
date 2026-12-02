<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (($argv[1] ?? '') === 'child') {
    define('BASE_PATH', '');
    require $root . '/vendor/autoload.php';
    require $root . '/models/TutorRegistry.php';
    require $root . '/models/WhatsAppContact.php';
    require $root . '/models/DirectorPolicy.php';
    require $root . '/controllers/TutorController.php';
    $db = new PDO('sqlite:' . $argv[2], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    class Database { public static function getConexion(): PDO { return $GLOBALS['db']; } }
    function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    function csrfToken(): string { return 'synthetic-token'; }
    function validCsrf(): bool { return ($_POST['csrf'] ?? '') === csrfToken(); }
    function redirectTo(string $url): void { echo "REDIRECT:$url"; exit; }
    function renderView(string $view, array $data): void { extract($data); require dirname(__DIR__) . '/views/' . $view . '.php'; }
    $_POST = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    $_GET = []; $_SESSION = []; $_SERVER['REQUEST_URI'] = '/tutores/alta';
    ob_start();
    (new TutorController(new TutorRegistry($db), new DirectorPolicy($db)))->handle(['id_usuario' => (int)$argv[3]], true);
    $body = ob_get_clean();
    echo 'STATUS:' . http_response_code() . "\n" . $body;
    exit;
}
$path = tempnam(sys_get_temp_dir(), 'sgiel-tutor-recovery-');
$checks = 0; $failures = 0;
function check(bool $ok, string $label): void { global $checks, $failures; $checks++; if (!$ok) $failures++; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; }
function request(array $post, int $user = 1): array {
    global $path;
    $p = proc_open([PHP_BINARY, __FILE__, 'child', $path, (string)$user], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
    fwrite($pipes[0], json_encode($post, JSON_THROW_ON_ERROR)); fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]); fclose($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[2]); $code = proc_close($p);
    check($code === 0 && $err === '', 'child exit 0 and empty stderr' . ($code !== 0 || $err !== '' ? ': exit=' . $code . ' stdout=' . $out . ' stderr=' . $err : ''));
    return [$out, $err];
}
try {
    $db = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1); CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,email TEXT,domicilio_barrio TEXT); INSERT INTO tutor_responsable VALUES(1,'12345678','Existente','Tutor','Madre','+5491134567890',NULL,'Centro'); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);");
    $db = null;
    $snapshot = static function () use ($path): array { $db = new PDO('sqlite:' . $path); $result=[]; foreach (['tutor_responsable','log_auditoria','sqlite_sequence'] as $table) $result[$table]=$db->query('SELECT * FROM '.$table)->fetchAll(PDO::FETCH_ASSOC); return $result; };
    $valid = ['csrf'=>'synthetic-token','dni'=>'87654321','nombre'=>' Nombre <x>','apellido'=>'Apellido "x"','parentesco'=>'Madre','telefono_whatsapp'=>'+5491134567890','email'=>'test@example.org','domicilio_barrio'=>'Barrio & centro','password'=>'secret-marker'];
    foreach (['invalid DNI'=>['dni'=>' 87654321'], 'duplicate DNI'=>['dni'=>'12345678']] as $label=>$override) {
        $post = array_replace($valid, $override); $before=$snapshot(); [$out] = request($post);
        check(str_starts_with($out, "STATUS:422\n") && str_contains($out, 'Datos inválidos o DNI ya registrado. Revisá los campos.') && str_contains($out, 'role="alert"') && str_contains($out, 'data-reopen-create="1"'), $label.' returns 422 with alert and reopen state');
        foreach (['dni','nombre','apellido','parentesco','telefono_whatsapp','email','domicilio_barrio'] as $field) check((bool)preg_match('~name="'.preg_quote($field,'~').'"[^>]*value="'.preg_quote(htmlspecialchars($post[$field], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),'~').'"~', $out), $label.' retains escaped '.$field);
        check(!str_contains($out, 'secret-marker') && $snapshot() === $before, $label.' no secret or database/audit/counter changes');
    }
    $before=$snapshot(); [$out]=request(array_replace($valid,['csrf'=>'wrong'])); check($out === "STATUS:403\nSolicitud inválida." && $snapshot()===$before, 'CSRF exact 403/body and no writes');
    [$out]=request($valid,2); check($out === "STATUS:403\nSolo la Directora activa puede registrar tutores." && $snapshot()===$before, 'unauthorized exact 403/body and no writes');
    [$out]=request($valid); check($out === 'REDIRECT:/tutores/alta?dni=87654321' && count($snapshot()['tutor_responsable'])===2 && count($snapshot()['log_auditoria'])===1, 'valid create redirects and audits once');
} finally { $db=null; if (!unlink($path)) { fwrite(STDERR, "Owned SQLite cleanup failed: $path\n"); $failures++; } }
echo "CHECKS $checks FAILURES $failures\n"; exit($failures ? 1 : 0);
