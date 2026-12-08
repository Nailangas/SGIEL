<?php
declare(strict_types=1);
$dir = sys_get_temp_dir() . '/sgiel-parity-' . bin2hex(random_bytes(6));
mkdir($dir);
$db = new PDO('sqlite:' . $dir . '/test.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER, nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER,id_rol INTEGER,activo INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO rol VALUES(1,'Directora'),(2,'SuperAdmin'),(3,'Admin'),(4,'Auxiliar de Sala'),(5,'Personal Pedagogico'); INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,1,0),(4,2,0),(5,3,1),(6,4,1),(7,5,1); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,3,'Directora',0)");
$db->exec("INSERT INTO usuario VALUES(8,1,1)");
define('BASE_PATH', '');
require dirname(__DIR__).'/models/DirectorPolicy.php';
class Database { public static function getConexion(): PDO { global $db; return $db; } }
function escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function navLinksParity(array $user): array {
    ob_start(); require dirname(__DIR__).'/views/layout/nav.php'; $html = ob_get_clean();
    preg_match_all('~<a\s+[^>]*href="([^"]+)"~', $html, $matches);
    return $matches[1];
}
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error); $address = stream_socket_get_name($socket, false); fclose($socket); $port = (int)substr(strrchr($address, ':'), 1);
$process = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__.'/fixtures/admin-role-parity-router.php'], [0=>['pipe','r'],1=>['file',"$dir/out",'w'],2=>['file',"$dir/err",'w']], $pipes, dirname(__DIR__), array_merge(getenv(), ['PARITY_DB'=>"$dir/test.sqlite"]));
$checks = 0; $failures = 0;
function checkParity(bool $ok, string $label): void { global $checks, $failures; ++$checks; if (!$ok) ++$failures; echo ($ok ? 'PASS ' : 'FAIL ').$label."\n"; }
function requestParity(string $query): array { global $port; $ctx = stream_context_create(['http'=>['ignore_errors'=>true,'follow_location'=>0,'timeout'=>3]]); $stream = fopen("http://127.0.0.1:$port/?$query", 'r', false, $ctx); $headers = stream_get_meta_data($stream)['wrapper_data']; $body = stream_get_contents($stream); fclose($stream); preg_match('~HTTP/\S+ (\d+)~', $headers[0], $m); return [(int)$m[1], $body, $headers]; }
try {
    $ready = false; for ($i=0; $i<50; ++$i) { $s = @fsockopen('127.0.0.1', $port, $e, $m, 0.1); if ($s) { fclose($s); $ready=true; break; } usleep(100000); } if (!$ready) throw new RuntimeException('server unavailable');
    foreach ([['Directora','SuperAdmin',200],['SuperAdmin','Directora',200],['SuperAdmin','SuperAdmin',200],['Personal Pedagogico','Personal Pedagogico',200],['Admin','SuperAdmin',403],['Auxiliar de Sala','SuperAdmin',403],['Personal Pedagogico','SuperAdmin',403],['Directora','Personal Pedagogico',403]] as [$role,$allow,$expected]) {
        [$status,$body] = requestParity(http_build_query(compact('role','allow'))); checkParity($status===$expected && $body===($expected===200?'allowed':'Acceso denegado.'), "$role allowed by $allow: $expected");
    }
    foreach (['anonymous=1','active=0&role=Directora','active=0&role=SuperAdmin'] as $query) { [$status,$body,$headers]=requestParity($query); checkParity($status===302 && in_array('Location: /login',$headers,true) && $body==='', "$query redirects"); }
    foreach ([['Directora',8,1],['SuperAdmin',2,1],['Admin',5,1],['Auxiliar de Sala',6,1],['Personal Pedagogico',7,1],['Directora',3,0],['SuperAdmin',4,0]] as [$role,$id,$active]) {
        $links = navLinksParity(['role'=>$role,'id_usuario'=>$id,'activo'=>$active]);
        $allowed = $active === 1 && in_array($role, ['Directora','SuperAdmin'], true);
        foreach (['/comedor','/jornadas/historial','/presencias'] as $link) checkParity(in_array($link, $links, true) === $allowed, "$role active=$active link $link");
    }
    $director = new DirectorPolicy($db);
    checkParity(!$director->isDirector(2) && $director->isDirector(1) && !$director->isDirector(3), 'operational director remains personnel based');
    $policyFile = dirname(__DIR__).'/models/AdminAccessPolicy.php';
    if (!is_file($policyFile)) { checkParity(false, 'administrative policy exists'); } else {
        require_once $policyFile;
        foreach (['Directora'=>true,'SuperAdmin'=>true,'Admin'=>false,'Auxiliar de Sala'=>false,'Personal Pedagogico'=>false,'directora'=>false] as $role=>$expected) checkParity(AdminAccessPolicy::isAdministrativeRole($role)===$expected, "role $role");
        $policy = new AdminAccessPolicy($db);
        foreach ([1=>true,2=>true,3=>false,4=>false,5=>false,6=>false,7=>false,99=>false] as $id=>$expected) checkParity($policy->actorCanAdmin($id)===$expected, "actor $id");
    }
    echo "$checks checks, $failures failures\n";
} finally {
    proc_terminate($process); foreach ($pipes as $pipe) fclose($pipe); proc_close($process); unset($director, $policy); $db=null;
    foreach (scandir($dir) as $file) if ($file!=='.' && $file!=='..') unlink("$dir/$file"); rmdir($dir);
}
exit($failures ? 1 : 0);
