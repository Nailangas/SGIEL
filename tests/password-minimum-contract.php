<?php
declare(strict_types=1);
$root=dirname(__DIR__);
if (PHP_SAPI==='cli-server') {
    require $root.'/models/Usuario.php'; require $root.'/middleware/AuthMiddleware.php'; require $root.'/controllers/AuthController.php';
    class LogAuditoria { public function record(?int $id,string $action,string $entity='usuario',?int $recordId=null,?string $detail=null): void {} }
    define('BASE_PATH','');
    function escape(string $s): string { return htmlspecialchars($s,ENT_QUOTES,'UTF-8'); }
    function csrfToken(): string { return $_SESSION['csrf']; }
    function validCsrf(): bool { return ($_POST['csrf']??null)===$_SESSION['csrf']; }
    function redirectTo(string $path): never { header('Location: '.$path,true,303); exit; }
    function destroyWebSession(): void { $_SESSION=[]; session_destroy(); }
    function renderView(string $view,array $data): void { extract($data); require dirname(__DIR__).'/views/'.$view.'.php'; }
    session_save_path(getenv('PASSWORD_TEST_DIR')); session_start();
    $db=new PDO('sqlite:'.getenv('PASSWORD_TEST_DIR').'/fixture.sqlite'); $users=new Usuario($db);
    $path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
    if ($path==='/fixture') {
        $hash=password_hash('old synthetic value',PASSWORD_DEFAULT);
        $db->prepare('UPDATE usuario SET password_hash=?, debe_cambiar_password=1, activo=1')->execute([$hash]);
        $_SESSION=['user_id'=>1,'csrf'=>'fixture','password_binding'=>hash('sha256',$hash)]; echo 'OK'; return;
    }
    if ($path==='/state') { $u=$users->byId(1); echo json_encode(['forced'=>(int)$u['debe_cambiar_password'],'old'=>password_verify('old synthetic value',$u['password_hash']),'candidate'=>is_string($_POST['candidate']??null)&&password_verify($_POST['candidate'],$u['password_hash'])]); return; }
    if ($path==='/guest') { $_SESSION=['csrf'=>'fixture']; echo 'OK'; return; }
    if ($path==='/inactive') { $db->exec('UPDATE usuario SET activo=0'); echo 'OK'; return; }
    if ($path==='/session') { echo json_encode(['user_id'=>$_SESSION['user_id']??null,'csrf'=>$_SESSION['csrf']??null]); return; }
    $auth=new AuthController($users,new LogAuditoria());
    if ($path==='/login') { $auth->login(); return; }
    $user=(new AuthMiddleware($users))->requireUser(['SuperAdmin'],true);
    $auth->changePassword($user,$_SERVER['REQUEST_METHOD']==='POST'); return;
}
$dir=sys_get_temp_dir().'/sgiel-password-'.bin2hex(random_bytes(8)); mkdir($dir,0700); $server=null; $pipes=[]; $failed=0; $passed=0;
try {
    $db=new PDO('sqlite:'.$dir.'/fixture.sqlite');
    $db->exec("CREATE TABLE rol(id_rol INTEGER,nombre_rol TEXT); INSERT INTO rol VALUES(1,'Directora'); CREATE TABLE usuario(id_usuario INTEGER,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER,username TEXT); INSERT INTO usuario VALUES(1,1,1,'',1,'synthetic');"); $db=null;
    $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); $address=stream_socket_get_name($socket,false); fclose($socket);
    $env=getenv(); $env['PASSWORD_TEST_DIR']=$dir;
    $server=proc_open([PHP_BINARY,'-S',$address,__FILE__],[['pipe','r'],['file',$dir.'/stdout','a'],['file',$dir.'/stderr','a']],$pipes,$root,$env); fclose($pipes[0]);
    $ready=false; for($i=0;$i<100;$i++){ $p=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if($p){fclose($p);$ready=true;break;} usleep(20000); } if(!$ready) throw new RuntimeException('server startup');
    $cookie='';
    $request=function(string $path,?array $post=null)use($address,&$cookie):array {
        $ctx=stream_context_create(['http'=>['method'=>$post===null?'GET':'POST','ignore_errors'=>true,'follow_location'=>0,'timeout'=>2,'header'=>"Cookie: $cookie\r\nContent-Type: application/x-www-form-urlencoded\r\n",'content'=>$post===null?'':http_build_query($post)]]);
        $body=@file_get_contents('http://'.$address.$path,false,$ctx);
        if ($body===false) throw new RuntimeException('HTTP transport failure at '.$path);
        $headers=function_exists('http_get_last_response_headers')?http_get_last_response_headers():get_defined_vars()['http_response_header'];
        foreach($headers as $h) if(preg_match('/^Set-Cookie: (PHPSESSID=[^;]+)/i',$h,$m)) $cookie=$m[1];
        preg_match('/\s(\d{3})\s/',$headers[0],$m); return [(int)$m[1],$body,$headers];
    };
    $check=function(bool $ok,string $name)use(&$failed,&$passed):void { if($ok){$passed++; echo "PASS $name\n";} else {$failed++; echo "FAIL $name\n";} };
    $cases=[
        ['empty','',false],['one','a',false],['seven','aaaaaaa',false],['eight','aaaaaaaa',true],
        ['72 bytes',str_repeat('a',72),true],['73 bytes',str_repeat('a',73),false],
        ['seven unicode',str_repeat('é',7),false],['eight unicode',str_repeat('é',8),true],
        ['36 unicode 72 bytes',str_repeat('é',36),true],['unicode 73 bytes',str_repeat('é',36).'a',false],
        ['eight four-byte characters',str_repeat('😀',8),true],
    ];
    foreach($cases as [$name,$candidate,$valid]) {
        $request('/fixture'); $form=$request('/change')[1];
        $r=$request('/change',['csrf'=>'fixture','actual'=>'old synthetic value','nueva'=>$candidate,'confirmar'=>$candidate]);
        $state=json_decode($request('/state',['candidate'=>$candidate])[1],true);
        $message=$candidate===''?'Contraseña inválida o confirmación incorrecta.':'La nueva contraseña debe tener al menos 8 caracteres y no superar los 72 bytes.';
        $expected=str_replace('<form method="post" action="/cambiar-contrasena">','<p role="alert">'.$message.'</p><form method="post" action="/cambiar-contrasena">',$form);
        $ok=$valid ? ($r[0]===303 && $r[1]==='' && in_array('Location: /',$r[2],true) && $state===['forced'=>0,'old'=>false,'candidate'=>true]) : ($r[0]===422 && $r[1]===$expected && $state===['forced'=>1,'old'=>true,'candidate'=>false]);
        $check($ok,$name);
    }
    foreach(['wrong current'=>['actual'=>'wrong'],'mismatch'=>['confirmar'=>'different'],'array new'=>['nueva'=>['x']],'array confirm'=>['confirmar'=>['x']],'same password'=>['nueva'=>'old synthetic value','confirmar'=>'old synthetic value'],'csrf'=>['csrf'=>'wrong']] as $name=>$override) {
        $request('/fixture'); $form=$request('/change')[1]; $r=$request('/change',array_replace(['csrf'=>'fixture','actual'=>'old synthetic value','nueva'=>'new synthetic value','confirmar'=>'new synthetic value'],$override));
        $state=json_decode($request('/state',['candidate'=>'new synthetic value'])[1],true);
        $expected=str_replace('<form method="post" action="/cambiar-contrasena">','<p role="alert">Contraseña inválida o confirmación incorrecta.</p><form method="post" action="/cambiar-contrasena">',$form);
        $check(($name==='csrf'?($r[0]===403 && $r[1]==='Solicitud inválida.'):($r[0]===422 && $r[1]===$expected)) && $state===['forced'=>1,'old'=>true,'candidate'=>false],$name);
    }
    $login=function(string $password)use($request):array { $request('/guest'); return $request('/login',['csrf'=>'fixture','username'=>'synthetic','password'=>$password]); };
    $redirect=static fn(array $r,string $path):bool => $r[0]===303 && $r[1]==='' && in_array('Location: '.$path,$r[2],true);
    foreach(['short'=>'aaaaaaa','overlong'=>str_repeat('a',73)] as $name=>$candidate) {
        $request('/fixture'); $before=$request('/session')[1]; $form=$request('/change')[1];
        $r=$request('/change',['csrf'=>'fixture','actual'=>'old synthetic value','nueva'=>$candidate,'confirmar'=>$candidate]);
        $after=$request('/session')[1];
        $old=$login('old synthetic value'); $new=$login($candidate);
        if ($name==='overlong') {
            $expected=str_replace('<form method="post" action="/cambiar-contrasena">','<p role="alert">La nueva contraseña debe tener al menos 8 caracteres y no superar los 72 bytes.</p><form method="post" action="/cambiar-contrasena">',$form);
            $describe=static function(array $response):string {
                $location='none'; $cookie=false;
                foreach($response[2] as $header) { if(str_starts_with($header,'Location: ')) $location=substr($header,10); if(str_starts_with(strtolower($header),'set-cookie:')) $cookie=true; }
                return 'status='.$response[0].' redirect='.$location.' cookie='.($cookie?'yes':'no');
            };
            echo 'DIAG post '.$describe($r).'; old '.$describe($old).'; candidate '.$describe($new)."\n";
            $check($r[0]===422,'overlong POST status');
            $check($r[1]===$expected,'overlong POST exact body');
            $check($before===$after,'overlong session unchanged');
            $check($redirect($old,'/cambiar-contrasena'),'overlong original login redirect');
            $check($new[0]===422,'overlong candidate login status');
            $check(str_contains($new[1],'Credenciales inválidas.'),'overlong candidate login body');
        } else {
            $check($r[0]===422 && $before===$after && $redirect($old,'/cambiar-contrasena') && $new[0]===422 && str_contains($new[1],'Credenciales inválidas.'),$name.' rejected: session and public login');
        }
    }
    $request('/fixture');
    $r=$request('/change',['csrf'=>'fixture','actual'=>'old synthetic value','nueva'=>'abcdefgh','confirmar'=>'abcdefgh']);
    $old=$login('old synthetic value'); $new=$login('abcdefgh');
    $check($redirect($r,'/') && $old[0]===422 && str_contains($old[1],'Credenciales inválidas.') && $redirect($new,'/'),'successful forced change: public login');
    $request('/fixture'); $request('/inactive'); $inactive=$login('old synthetic value');
    $check($inactive[0]===422 && str_contains($inactive[1],'Credenciales inválidas.'),'inactive account login rejected');
    $request('/guest'); $guest=$request('/change',['csrf'=>'fixture','actual'=>'old synthetic value','nueva'=>'abcdefgh','confirmar'=>'abcdefgh']);
    $check($redirect($guest,'/login'),'guest protected post rejected');
    proc_terminate($server); proc_close($server); $server=null;
    $out=file_get_contents($dir.'/stdout'); $err=file_get_contents($dir.'/stderr');
    $lines=preg_split('/\R/',trim($err),-1,PREG_SPLIT_NO_EMPTY); $transport=true;
    foreach($lines as $line) if(!preg_match('/^\[[^\]]+\] (?:PHP .* Development Server .* started|[^ ]+ (?:Accepted|Closing|Closed without sending a request; it was probably just an unused speculative preconnection))$/',$line)) $transport=false;
    $check($out==='' && $transport,'server output contains transport only');
    echo "$passed passed, $failed failed\n";
} finally {
    if(is_resource($server)){proc_terminate($server);proc_close($server);} foreach(glob($dir.'/*')?:[] as $file) unlink($file); rmdir($dir);
}
exit($failed?1:0);
