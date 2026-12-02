<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    define('BASE_PATH', '/app');
    final class Usuario {
        public function byId(int $id): ?array { return ['id_usuario'=>$id, 'activo'=>1, 'role'=>'SuperAdmin', 'password_hash'=>'fixture']; }
    }
    final class DirectorPolicy { public function isDirector(int $id): bool { return true; } }
    function redirectTo(string $path): never { header('Location: /app'.$path, true, 303); exit; }
    function destroyWebSession(): void { $_SESSION=[]; }
    require $root.'/middleware/RolePreview.php';
    require $root.'/middleware/AuthMiddleware.php';
    $actor = $_GET['actor'] ?? 'admin';
    $_SESSION = $actor === 'guest' ? [] : ['user_id'=>1, 'password_binding'=>hash('sha256','fixture')];
    if ($actor === 'preview') $_SESSION['role_preview']=['id'=>1, 'binding'=>hash('sha256','fixture')];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $roles = str_contains($path, '/effective') ? ['SuperAdmin'] : ['Personal Pedagogico'];
    if (str_contains($path, '/allowed') || $path === '/app/') $roles = ['SuperAdmin'];
    if (str_contains($path, '/asistencia')) $roles = ['Personal Pedagogico'];
    $user = (new AuthMiddleware(new Usuario(), new RolePreview(new DirectorPolicy())))->requireUser($roles);
    echo 'OK:'.$user['role'].':'.($user['real_role'] ?? '-');
    return;
}
$socket=stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!$socket) throw new RuntimeException('socket: '.$error);
$address=stream_socket_get_name($socket, false); fclose($socket);
$process=proc_open([PHP_BINARY,'-S',$address,__FILE__], [['pipe','r'],['file',PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null','a'],['file',PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null','a']], $pipes, $root);
if (!is_resource($process)) throw new RuntimeException('server start');
function request(string $path, string $accept): array {
    global $address;
    $context=stream_context_create(['http'=>['ignore_errors'=>true,'follow_location'=>0,'timeout'=>2,'header'=>"Accept: $accept\r\n"]]);
    $body=file_get_contents('http://'.$address.$path,false,$context);
    $headers=function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : eval('return $http_response_header;');
    preg_match('/\s(\d{3})\s/',$headers[0],$m);
    return [(int)$m[1],$body,$headers];
}
function check(bool $ok, string $label): void { global $failures, $checks; $checks++; if (!$ok) { $failures++; fwrite(STDERR,"FAIL $label\n"); } else echo "PASS $label\n"; }
$failures=0; $checks=0;
try {
    $ready=false; for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); $ready=true; break; } usleep(20000); }
    if (!$ready) throw new RuntimeException('server startup');
    foreach (['/app/blocked?actor=preview','/app/denied','/app/effective?actor=preview'] as $path) {
        [$status,$body,$headers]=request($path,'text/html,application/xhtml+xml');
        check($status===403 && (bool)preg_grep('/^Content-Type: text\/html;\s*charset=UTF-8$/i',$headers), "$path status and content type");
        check(str_contains($body,'<html lang="es">') && str_contains($body,'<title>Acceso denegado — S.G.I.E.L.</title>') && str_contains($body,'<main') && str_contains($body,'<h1>Acceso denegado.</h1>'), "$path accessible page");
        check(str_contains($body,'href="/app/"') && str_contains($body,'Inicio') && !str_contains($body,$root) && !str_contains($body,'Exception'), "$path safe return");
    }
    foreach (['/app/blocked?actor=preview','/app/denied','/app/effective?actor=preview'] as $path) {
        [$status,$body]=request($path,'application/json'); check($status===403 && $body==='Acceso denegado.', "$path JSON client unchanged");
        [$status,$body]=request($path,'*/*'); check($status===403 && $body==='Acceso denegado.', "$path generic client unchanged");
    }
    [$status,$body]=request('/app/allowed','text/html'); check($status===200 && $body==='OK:SuperAdmin:-','authorized user unchanged');
    [$status,$body]=request('/app/asistencia?actor=preview','text/html'); check($status===200 && $body==='OK:Personal Pedagogico:SuperAdmin','preview effective user unchanged');
    [$status,$body,$headers]=request('/app/allowed?actor=guest','text/html'); check($status===303 && $body==='' && in_array('Location: /app/login',$headers,true),'guest redirect unchanged');
    [$status,$body]=request('/app/','text/html'); check($status===200 && $body==='OK:SuperAdmin:-','return destination works');
} finally {
    proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process);
}
echo ($failures ? 'FAIL' : 'PASS'). ' '.($checks-$failures)."/$checks checks\n";
exit($failures ? 1 : 0);
