<?php
declare(strict_types=1);
// Real front controller and authentication; isolated SQLite and annual controller sentinel.
$manifest = ['index.php','config/routes.php','models/Usuario.php','models/DirectorPolicy.php','models/AdminAccessPolicy.php','models/LogAuditoria.php','models/AnnualReportAI.php','middleware/AuthMiddleware.php','middleware/RolePreview.php','controllers/AuthController.php','controllers/RolePreviewController.php','tests/fixtures/microphone-policy.php'];
$tmp = sys_get_temp_dir() . '/sgiel-microphone-' . bin2hex(random_bytes(8)); mkdir($tmp, 0700);
$process = null; $failures = []; $checks = 0;
function check(bool $ok, string $label): void { global $checks, $failures; ++$checks; echo ($ok ? 'PASS: ' : 'FAIL: ') . $label . "\n"; if (!$ok) $failures[] = $label; }
function request(string $path, string $method = 'GET', string $cookie = ''): array {
    global $port; $headers = [];
    $c = curl_init('http://127.0.0.1:' . $port . $path);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>3,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_COOKIE=>$cookie,CURLOPT_HEADERFUNCTION=>static function($c,string $line) use (&$headers): int { if (str_contains($line, ':')) { [$k,$v]=explode(':',$line,2); $headers[strtolower($k)] = trim($v); } return strlen($line); }]);
    $body = curl_exec($c); if ($body === false) throw new RuntimeException(curl_error($c));
    return [curl_getinfo($c,CURLINFO_HTTP_CODE),$headers,$body];
}
function identity(int $id): string { $r=request('/__session?id='.$id); if ($r[0] !== 200 || $r[2] !== 'SESSION-SENTINEL' || !preg_match('/SGIELSESSID=([^;]+)/',$r[1]['set-cookie'] ?? '',$m)) throw new RuntimeException('session fixture failed'); return 'SGIELSESSID='.$m[1]; }
function snapshot(PDO $db): array { return [$db->query('SELECT * FROM rol ORDER BY id_rol')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM sqlite_sequence ORDER BY name')->fetchAll(PDO::FETCH_ASSOC)]; }
try {
    foreach ($manifest as $file) { $source=dirname(__DIR__); foreach (explode('/',$file) as $part) { $source.='/'.$part; if (is_link($source)) throw new RuntimeException('Symlink forbidden: '.$file); } if (!is_file($source)) throw new RuntimeException('Missing manifest file: '.$file); $target=$tmp.'/'.$file; if (!is_dir(dirname($target))) mkdir(dirname($target),0700,true); if (!copy($source,$target)) throw new RuntimeException('Copy failed: '.$file); }
    copy($tmp.'/tests/fixtures/microphone-policy.php',$tmp.'/config/bootstrap.php'); copy($tmp.'/tests/fixtures/microphone-policy.php',$tmp.'/router.php');
    $db=new PDO('sqlite:'.$tmp.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,id_rol INTEGER,password_hash TEXT,activo INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico'); INSERT INTO usuario VALUES(1,1,'synthetic-binding',1),(2,2,'synthetic-binding',1),(3,1,'synthetic-binding',0); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1);");
    $baseline=snapshot($db); $socket=stream_socket_server('tcp://127.0.0.1:0'); $port=(int)substr(strrchr(stream_socket_get_name($socket,false),':'),1); fclose($socket);
    $process=proc_open([PHP_BINARY,'-S','127.0.0.1:'.$port,'-t',$tmp,$tmp.'/router.php'],[0=>['pipe','r'],1=>['file',$tmp.'/stdout','w'],2=>['file',$tmp.'/stderr','w']],$pipes,$tmp);
    for($i=0;$i<30;$i++){ $ready=@fsockopen('127.0.0.1',$port,$e,$s,.05); if($ready){fclose($ready);break;} usleep(30000); }
    $admin=identity(1); $wrong=identity(2); $inactive=identity(3);
    $csp="default-src 'self'; img-src 'self' data:; font-src 'self' https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com; form-action 'self'; frame-ancestors 'none'; base-uri 'none'";
    foreach ([['/memoria-anual','GET',$admin,200,'ANNUAL-SENTINEL',"geolocation=(), camera=(), microphone=(self), payment=()"],['/secretario-redactor','GET',$admin,200,'ANNUAL-SENTINEL',"geolocation=(), camera=(), microphone=(), payment=()"],['/login','GET','',200,'LOGIN-SENTINEL','geolocation=(), camera=(), microphone=(), payment=()'],['/memoria-anual','GET','',303,'','geolocation=(), camera=(), microphone=(), payment=()'],['/memoria-anual','GET',$wrong,403,'Acceso denegado.','geolocation=(), camera=(), microphone=(), payment=()'],['/memoria-anual','GET',$inactive,303,'','geolocation=(), camera=(), microphone=(), payment=()'],['/secretario-redactor','POST',$admin,405,'Método no permitido.','geolocation=(), camera=(), microphone=(), payment=()']] as [$path,$method,$cookie,$status,$body,$policy]) {
        $r=request($path,$method,$cookie); $label=$method.' '.$path.' expected '.$status;
        check($r[0]===$status && $r[2]===$body,$label.' response (actual '.$r[0].' '.substr($r[2],0,80).')');
        check(($r[1]['permissions-policy']??'')===$policy,$label.' permissions policy (actual '.($r[1]['permissions-policy']??'<missing>').')');
        check(($r[1]['content-security-policy']??'')===$csp && ($r[1]['x-content-type-options']??'')==='nosniff' && ($r[1]['x-frame-options']??'')==='DENY' && ($r[1]['referrer-policy']??'')==='strict-origin-when-cross-origin' && ($r[1]['cross-origin-opener-policy']??'')==='same-origin' && ($r[1]['cache-control']??'')==='no-store',$label.' other security headers unchanged');
        check(snapshot($db)===$baseline,$label.' synthetic data and counters unchanged');
    }
    echo 'CHECKS: '.$checks.'; FAILURES: '.count($failures)."\n";
} finally {
    $db=null; if(is_resource($process)){proc_terminate($process);proc_close($process);} $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST); foreach($it as $entry){if($entry->isDir()) rmdir($entry->getPathname()); else unlink($entry->getPathname());} rmdir($tmp);
}
exit($failures ? 1 : 0);
