<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    require $root.'/models/Usuario.php'; require $root.'/models/DirectorPolicy.php';
    require $root.'/middleware/RolePreview.php'; require $root.'/middleware/AuthMiddleware.php';
    require $root.'/controllers/RolePreviewController.php';
    define('BASE_PATH', '');
    function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
    function redirectTo(string $path): never { header('Location: '.$path, true, 303); exit; }
    function destroyWebSession(): void { $_SESSION=[]; session_destroy(); }
    function validCsrf(): bool { return ($_POST['csrf'] ?? null) === ($_SESSION['csrf'] ?? null); }
    session_save_path(getenv('NAV_TMP')); session_start();
    $db=new PDO('sqlite:'.getenv('NAV_TMP').'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    final class Database { public static function getConexion(): PDO { return $GLOBALS['db']; } }
    $path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
    if ($path==='/fixture/session') {
        $actor=$_GET['actor'] ?? 'guest'; $_SESSION=[];
        if ($actor!=='guest') {
            $id=match($actor) {'director','preview'=>1,'aux'=>2,'inactive'=>3,default=>0};
            $_SESSION=['user_id'=>$id,'password_binding'=>hash('sha256','synthetic-hash'),'csrf'=>'fixture'];
            if ($actor==='preview') $_SESSION['role_preview']=['id'=>1,'binding'=>hash('sha256','synthetic-hash')];
        }
        echo 'OK'; return;
    }
    $routes=require $root.'/config/routes.php'; $method=$_SERVER['REQUEST_METHOD'];
    if (!isset($routes[$path][$method])) { http_response_code(404); return; }
    $preview=new RolePreview(new DirectorPolicy($db));
    $user=(new AuthMiddleware(new Usuario($db),$preview))->requireUser($routes[$path][$method][1]);
    if ($path==='/') { require $root.'/views/layout/nav.php'; return; }
    if ($path==='/vista-rol') { (new RolePreviewController($preview))->handle($user); return; }
    echo 'OK'; return;
}
$dir=sys_get_temp_dir().'/sgiel-nav-'.bin2hex(random_bytes(8)); mkdir($dir,0700);
$db=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER,nombre_rol TEXT); INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala');
CREATE TABLE usuario(id_usuario INTEGER,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER,username TEXT);
INSERT INTO usuario VALUES(1,1,1,'synthetic-hash',0,'director'),(2,2,1,'synthetic-hash',0,'aux'),(3,2,0,'synthetic-hash',0,'inactive');
CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1);");
$db=null; $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); $address=stream_socket_get_name($socket,false); fclose($socket);
$env=getenv(); $env['NAV_TMP']=$dir;
$process=proc_open([PHP_BINARY,'-S',$address,__FILE__],[['pipe','r'],['file',$dir.'/out','a'],['file',$dir.'/err','a']],$pipes,$root,$env);
function req(string $path, ?array $post=null): array {
    global $address; $opts=['method'=>$post===null?'GET':'POST','ignore_errors'=>true,'follow_location'=>0,'timeout'=>2,
        'header'=>"Cookie: PHPSESSID=navfixture\r\n".($post===null?'':"Content-Type: application/x-www-form-urlencoded\r\n")];
    if ($post!==null) $opts['content']=http_build_query($post);
    $body=file_get_contents('http://'.$address.$path,false,stream_context_create(['http'=>$opts]));
    $headers=function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : eval('return $http_response_header;');
    preg_match('/\s(\d{3})\s/',$headers[0],$m); return [(int)$m[1],$body,$headers];
}
function check(bool $ok,string $label): void { if (!$ok) throw new RuntimeException($label); echo "PASS $label\n"; }
function actor(string $name): void { if (req('/fixture/session?actor='.$name)[1]!=='OK') throw new RuntimeException('fixture session'); }
function anchors(string $html): array {
    $dom=new DOMDocument(); @$dom->loadHTML($html); $out=[];
    foreach ($dom->getElementsByTagName('a') as $a) $out[]=$a->getAttribute('href'); return $out;
}
function denied(array $r): bool { return $r[0]===403 && $r[1]==='Acceso denegado.'; }
function redirectLogin(array $r): bool { return $r[0]===303 && $r[1]==='' && in_array('Location: /login',$r[2],true); }
try {
    $ready=false; for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); $ready=true; break; } usleep(20000); }
    if (!$ready) throw new RuntimeException('server startup');
    actor('guest'); check(redirectLogin(req('/')), 'guest protected route redirects to login');
    actor('inactive'); check(redirectLogin(req('/')), 'inactive stored session redirects to login');
    actor('director'); $nav=anchors(req('/')[1]); $ok=true;
    foreach (['/configuracion','/auditoria','/personal','/infantes?contexto=medica','/comedor','/asistencia'] as $link) $ok=$ok && in_array($link,$nav,true);
    foreach (['/configuracion','/auditoria','/personal','/infantes/medica','/comedor','/asistencia'] as $path) { $r=req($path); $ok=$ok && $r[0]===200 && $r[1]==='OK'; }
    check($ok,'director navigation and corresponding route guards');
    actor('aux'); $nav=anchors(req('/')[1]); $ok=true;
    foreach (['/configuracion','/auditoria','/personal','/infantes?contexto=medica','/comedor'] as $link) $ok=$ok && !in_array($link,$nav,true);
    foreach (['/configuracion','/auditoria','/personal'] as $path) $ok=$ok && denied(req($path));
    foreach (['/asistencia','/salud-preventiva'] as $path) { $r=req($path); $ok=$ok && in_array($path,$nav,true) && $r[0]===200 && $r[1]==='OK'; }
    check($ok,'actual auxiliary navigation and route guards');
    actor('preview'); $nav=anchors(req('/')[1]); $ok=true;
    foreach (['/configuracion','/auditoria','/personal','/infantes?contexto=medica','/comedor'] as $link) $ok=$ok && !in_array($link,$nav,true);
    foreach (['/configuracion','/auditoria','/personal','/infantes/medica','/comedor'] as $path) $ok=$ok && denied(req($path));
    foreach (['/asistencia','/salud-preventiva'] as $path) { $r=req($path); $ok=$ok && in_array($path,$nav,true) && $r[0]===200 && $r[1]==='OK'; }
    check($ok,'preview navigation and direct route guard pairing');
    $r=req('/vista-rol',['csrf'=>'wrong','role'=>'Directora']); $still=denied(req('/comedor'));
    check($r[0]===403 && $r[1]==='Solicitud inválida.' && $still,'preview return rejects invalid CSRF and remains restricted');
    $r=req('/vista-rol',['csrf'=>'fixture','role'=>'Directora']); $after=req('/comedor');
    check($r[0]===303 && $r[1]==='' && in_array('Location: /',$r[2],true) && $after[0]===200 && $after[1]==='OK','preview return restores director guard');
} finally {
    proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process);
    foreach (glob($dir.'/*') as $file) unlink($file); rmdir($dir);
}
