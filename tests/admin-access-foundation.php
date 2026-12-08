<?php
declare(strict_types=1);

$root = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    require $root . '/middleware/AuthMiddleware.php';
    class Usuario {
        public function byId(int $id): ?array {
            return ['role' => $_GET['role'] ?? 'SuperAdmin', 'activo' => (int)($_GET['active'] ?? 1), 'password_hash' => 'test'];
        }
    }
    function destroyWebSession(): void { $_SESSION = []; }
    function redirectTo(string $path): never { header('Location: ' . $path, true, 302); exit; }
    $_SESSION = ['password_binding' => hash('sha256', 'test')];
    if (!isset($_GET['anonymous'])) $_SESSION['user_id'] = 1;
    (new AuthMiddleware(new Usuario()))->requireUser([$_GET['allow'] ?? 'SuperAdmin']);
    echo 'allowed';
    return;
}

require $root . '/models/AdminAccessPolicy.php';
require $root . '/models/DirectorPolicy.php';
$dir = sys_get_temp_dir() . '/sgiel-foundation-' . bin2hex(random_bytes(6));
mkdir($dir);
$db = new PDO('sqlite:' . $dir . '/test.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER, nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER,id_rol INTEGER,activo INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO rol VALUES(1,'Directora'),(2,'SuperAdmin'),(3,'Admin'),(4,'Auxiliar de Sala'),(5,'Personal Pedagogico'); INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,1,0),(4,2,0),(5,3,1),(6,4,1),(7,5,1); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,3,'Directora',0)");
$checks = 0; $failures = 0;
function foundationCheck(bool $ok, string $label): void { global $checks, $failures; ++$checks; if (!$ok) ++$failures; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; }
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
$address = stream_socket_get_name($socket, false); fclose($socket); $port = (int)substr(strrchr($address, ':'), 1);
$process = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", __FILE__], [0 => ['pipe','r'], 1 => ['file', "$dir/out", 'w'], 2 => ['file', "$dir/err", 'w']], $pipes, $root);
function foundationRequest(string $query): array {
    global $port;
    $context = stream_context_create(['http' => ['ignore_errors' => true, 'follow_location' => 0, 'timeout' => 3]]);
    $stream = fopen("http://127.0.0.1:$port/?$query", 'r', false, $context);
    $headers = stream_get_meta_data($stream)['wrapper_data']; $body = stream_get_contents($stream); fclose($stream);
    preg_match('~HTTP/\S+ (\d+)~', $headers[0], $match);
    return [(int)$match[1], $body, $headers];
}
try {
    $ready = false;
    for ($i = 0; $i < 50; ++$i) { $s = @fsockopen('127.0.0.1', $port, $e, $m, 0.1); if ($s) { fclose($s); $ready = true; break; } usleep(100000); }
    if (!$ready) throw new RuntimeException('server unavailable');
    foreach ([['Directora','SuperAdmin',200],['SuperAdmin','Directora',200],['Directora','Directora',200],['SuperAdmin','SuperAdmin',200],['Admin','SuperAdmin',403],['Auxiliar de Sala','SuperAdmin',403],['Personal Pedagogico','SuperAdmin',403],['Directora','Personal Pedagogico',403],['Personal Pedagogico','Personal Pedagogico',200]] as [$role,$allow,$expected]) {
        [$status,$body] = foundationRequest(http_build_query(compact('role','allow')));
        foundationCheck($status === $expected && $body === ($expected === 200 ? 'allowed' : 'Acceso denegado.'), "$role allowed by $allow: $expected");
    }
    foreach (['anonymous=1','active=0&role=Directora','active=0&role=SuperAdmin'] as $query) {
        [$status,$body,$headers] = foundationRequest($query);
        foundationCheck($status === 302 && in_array('Location: /login', $headers, true) && $body === '', "$query redirects");
    }
    foreach (['Directora'=>true,'SuperAdmin'=>true,'Admin'=>false,'Auxiliar de Sala'=>false,'Personal Pedagogico'=>false,'directora'=>false] as $role=>$expected) foundationCheck(AdminAccessPolicy::isAdministrativeRole($role) === $expected, "role $role");
    $policy = new AdminAccessPolicy($db);
    foreach ([1=>true,2=>true,3=>false,4=>false,5=>false,6=>false,7=>false,99=>false] as $id=>$expected) foundationCheck($policy->actorCanAdmin($id) === $expected, "actor $id");
    $director = new DirectorPolicy($db);
    foundationCheck($director->isDirector(1) && !$director->isDirector(2) && !$director->isDirector(3), 'operational director remains personnel based');
    echo "$checks checks, $failures failures\n";
} finally {
    proc_terminate($process); foreach ($pipes as $pipe) fclose($pipe); proc_close($process); unset($director, $policy); $db = null;
    foreach (scandir($dir) as $file) if ($file !== '.' && $file !== '..') unlink("$dir/$file"); rmdir($dir);
}
exit($failures ? 1 : 0);
