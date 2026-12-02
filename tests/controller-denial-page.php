<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    define('BASE_PATH', '/app');
    spl_autoload_register(static function ($class) use ($root) {
        foreach (['middleware', 'controllers'] as $dir) {
            $path = "$root/$dir/$class.php";
            if (is_file($path)) { require $path; return; }
        }
    });
    class DirectorPolicy { public function __construct(...$args) {} public function isDirector(int $id): bool { return $id === 1; } }
    class SpaceRegistry { public function all(): array { return []; } public function operationalDetails(): array { return []; } }
    class TutorRegistry { public function search(...$args): array { return []; } }
    class InfantRegistry {}
    class InfantBatch { public function search(array $filters): array { return []; } }
    class InfantArchival { public function activeEnrollments(int $id): array { return []; } }
    class FixturePDO extends PDO { public function __construct() {} }
    function validCsrf(): bool { return false; }
    function renderView(string $view, array $data): void { echo 'VIEW:'.$view; }
    $_SESSION = [];
    $user = ['id_usuario' => isset($_GET['allowed']) ? 1 : 2, 'role' => 'SuperAdmin'];
    $save = isset($_GET['save']);
    switch ($_GET['route'] ?? '') {
        case 'space': (new SpaceController(new SpaceRegistry(), new DirectorPolicy()))->handle($user, $save); break;
        case 'tutor': (new TutorController(new TutorRegistry(), new DirectorPolicy()))->handle($user, $save); break;
        case 'waitlist': (new InfantController(new InfantRegistry(), new FixturePDO()))->waitlist($user); break;
        case 'batch': (new InfantBatchController(new InfantBatch(), new DirectorPolicy()))->handle($user, $save); break;
        case 'archive': (new InfantArchivalController(new InfantArchival(), new DirectorPolicy()))->handle($user, $save); break;
    }
    echo '|RETURN';
    return;
}
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!$socket) throw new RuntimeException($error);
$address = stream_socket_get_name($socket, false); fclose($socket);
$process = proc_open([PHP_BINARY, '-S', $address, __FILE__], [['pipe','r'], ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null','a'], ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null','a']], $pipes, $root);
if (!is_resource($process)) throw new RuntimeException('server start');
function request(string $query, string $accept): array {
    global $address;
    $context = stream_context_create(['http'=>['ignore_errors'=>true, 'timeout'=>2, 'header'=>"Accept: $accept\r\n"]]);
    $body = file_get_contents('http://'.$address.'/?'.$query, false, $context);
    $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : eval('return $http_response_header;');
    preg_match('/\s(\d{3})\s/', $headers[0], $m);
    return [(int)$m[1], $body, $headers];
}
function check(bool $ok, string $label): void { global $checks, $failures; $checks++; if (!$ok) { $failures++; fwrite(STDERR,"FAIL $label\n"); } else echo "PASS $label\n"; }
$checks=0; $failures=0;
try {
    $ready=false; for ($i=0; $i<100; $i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); $ready=true; break; } usleep(20000); }
    if (!$ready) throw new RuntimeException('server startup');
    foreach (['space'=>'Solo la Directora activa puede registrar salas.', 'tutor'=>'Solo la Directora activa puede registrar tutores.', 'waitlist'=>'Acceso denegado.', 'batch'=>'Acceso denegado.', 'archive'=>'Solo la Directora activa puede dar de baja.'] as $route=>$message) {
        [$status,$body,$headers]=request('route='.$route,'text/html');
        check($status===403 && (bool)preg_grep('/^Content-Type: text\/html;\s*charset=UTF-8$/i',$headers) && str_contains($body,'<html lang="es">') && str_contains($body,'<main>') && str_contains($body,htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) && str_ends_with($body,'|RETURN'), "$route HTML and return");
        foreach (['application/json','*/*'] as $accept) {
            [$status,$body]=request('route='.$route,$accept);
            check($status===403 && $body===$message.'|RETURN', "$route $accept unchanged");
        }
    }
    foreach ([
        ['application/json,text/html;q=0', false],
        ['application/json,text/html;q=0.0', false],
        ['application/json,text/html;q=0.5', true],
        ['application/json,TeXt/HtMl;Q=0.5', true],
        ['application/json,text/htmlish', false],
        ['application/json,text/html;q=invalid', false],
    ] as [$accept, $html]) {
        [$status,$body,$headers]=request('route=waitlist',$accept);
        $isHtml = (bool)preg_grep('/^Content-Type: text\/html;\s*charset=UTF-8$/i',$headers) && str_contains($body,'<html lang="es">');
        check($status===403 && ($html ? $isHtml && str_contains($body,'Acceso denegado.') && str_ends_with($body,'|RETURN') : $body==='Acceso denegado.|RETURN'), "Accept $accept");
    }
    foreach (['space','tutor','batch','archive'] as $route) {
        [$status,$body]=request('route='.$route.'&allowed=1&save=1','text/html');
        check($status===403 && $body==='Solicitud inválida.|RETURN', "$route CSRF unchanged");
    }
    foreach (['space'=>'spaces/create','tutor'=>'tutors/create','batch'=>'infants/batch'] as $route=>$view) {
        [$status,$body]=request('route='.$route.'&allowed=1','text/html');
        check($status===200 && $body==='VIEW:'.$view.'|RETURN', "$route allowed");
    }
} finally { proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process); }
echo ($failures ? 'FAIL' : 'PASS').' '.($checks-$failures)."/$checks checks\n";
exit($failures ? 1 : 0);
