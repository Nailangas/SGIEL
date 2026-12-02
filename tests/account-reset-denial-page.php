<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    define('BASE_PATH', '/app');
    final class DirectorPolicy {
        public function isDirector(int $id): bool { return $id === 3; }
    }
    final class PersonnelWebAccountReset {
        public int $finds = 0;
        public int $resets = 0;
        public array $accounts = ['fixture' => 'unchanged'];
        public int $counter = 7;
        public function find(int $id): ?array {
            $this->finds++;
            return ['id_voluntario'=>1, 'activo'=>1, 'funcion_operativa'=>'Directora', 'id_usuario'=>1, 'usuario_activo'=>1, 'username'=>'fixture', 'nombre'=>'Fixture', 'apellido'=>'Test'];
        }
        public function reset(...$args): int { $this->resets++; $this->accounts['fixture']='changed'; $this->counter++; return 1; }
    }
    function validCsrf(): bool { return false; }
    function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
    function csrfToken(): string { return 'stub-token'; }
    function renderView(string $view, array $data): void { extract($data); require dirname(__DIR__).'/views/'.$view.'.php'; }
    require $root.'/middleware/AuthMiddleware.php';
    require $root.'/controllers/PersonnelWebAccountResetController.php';
    $reset = new PersonnelWebAccountReset();
    ob_start();
    (new PersonnelWebAccountResetController($reset, new DirectorPolicy()))->handle(['id_usuario'=>(int)($_GET['actor'] ?? 1)], $_SERVER['REQUEST_METHOD']==='POST');
    $body = ob_get_clean();
    header('X-Finds: '.$reset->finds);
    header('X-Resets: '.$reset->resets);
    header('X-State: '.($reset->accounts === ['fixture'=>'unchanged'] && $reset->counter === 7 ? 'unchanged' : 'changed'));
    echo $body;
    return;
}
$socket=stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!$socket) throw new RuntimeException($error);
$address=stream_socket_get_name($socket, false); fclose($socket);
$process=proc_open([PHP_BINARY,'-S',$address,__FILE__], [['pipe','r'],['file',PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null','a'],['file',PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null','a']], $pipes, $root);
if (!is_resource($process)) throw new RuntimeException('server start');
function request(string $path, string $accept, string $method='GET'): array {
    global $address;
    $options=['ignore_errors'=>true,'follow_location'=>0,'timeout'=>2,'method'=>$method,'header'=>"Accept: $accept\r\n"];
    if ($method==='POST') { $options['header'].="Content-Type: application/x-www-form-urlencoded\r\n"; $options['content']='id=1&confirmar=1'; }
    $body=file_get_contents('http://'.$address.$path,false,stream_context_create(['http'=>$options]));
    $headers=function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : eval('return $http_response_header;');
    preg_match('/\s(\d{3})\s/',$headers[0],$m);
    return [(int)$m[1],$body,$headers];
}
function check(bool $ok, string $label): void { global $checks,$failures; $checks++; if (!$ok) { $failures++; fwrite(STDERR,"FAIL $label\n"); } else echo "PASS $label\n"; }
$checks=0; $failures=0;
try {
    $ready=false; for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); $ready=true; break; } usleep(20000); }
    if (!$ready) throw new RuntimeException('server startup');
    $message='Solo la Directora activa puede restablecer cuentas.';
    foreach ([1=>'admin',2=>'auxiliary',4=>'inactive director'] as $actor=>$role) {
        foreach (['GET','POST'] as $method) {
            foreach (['text/html','application/json','*/*'] as $accept) {
                [$status,$body,$headers]=request('/personal/restablecer-cuenta?actor='.$actor.'&id=1',$accept,$method);
                $label="$role $method $accept";
                check($status===403 && in_array('X-Finds: 0',$headers,true) && in_array('X-Resets: 0',$headers,true) && in_array('X-State: unchanged',$headers,true), "$label guard and state");
                if ($accept==='text/html') {
                    check(str_contains($body,'<title>Acceso denegado — S.G.I.E.L.</title>') && str_contains($body,'<main') && str_contains($body,$message) && str_contains($body,'href="/app/"'), "$label page");
                } else check($body===$message, "$label exact body");
            }
        }
    }
    [$status,$body,$headers]=request('/personal/restablecer-cuenta?actor=3&id=1','text/html');
    check($status===200 && str_contains($body,'<form method="post" action="/app/personal/restablecer-cuenta">') && str_contains($body,'name="csrf"') && str_contains($body,'name="id"') && str_contains($body,'name="confirmar"') && !str_contains($body,'id="temp-web-password"') && in_array('X-Finds: 1',$headers,true) && in_array('X-Resets: 0',$headers,true) && in_array('X-State: unchanged',$headers,true), 'active director GET form metadata');
    [$status,$body,$headers]=request('/personal/restablecer-cuenta?actor=3&id=1','text/html','POST');
    check($status===403 && $body==='Solicitud inválida.' && in_array('X-Finds: 0',$headers,true) && in_array('X-Resets: 0',$headers,true) && in_array('X-State: unchanged',$headers,true), 'active director CSRF rejection precedes lookup');
} finally { proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process); }
echo ($failures ? 'FAIL' : 'PASS').' '.($checks-$failures)."/$checks checks\n";
exit($failures ? 1 : 0);
