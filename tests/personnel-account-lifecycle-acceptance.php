<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || $argc !== 2 || $argv[1] !== '--isolated-only') {
    fwrite(STDERR, "Usage: php tests/personnel-account-lifecycle-acceptance.php --isolated-only\n"); exit(2);
}
$dir = sys_get_temp_dir() . '/sgiel-lifecycle-' . bin2hex(random_bytes(12));
mkdir($dir, 0700); mkdir($dir . '/sessions', 0700);
$nonce = bin2hex(random_bytes(24)); file_put_contents($dir . '/owner', $nonce);
$process = null; $pipes = []; $db = null; $clients = [];
try {
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
        CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,id_rol INTEGER,username TEXT UNIQUE,email TEXT UNIQUE,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER);
        CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT,funcion_operativa TEXT,pin_fichaje TEXT,valor_hora TEXT,activo INTEGER,id_usuario INTEGER);
        CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY AUTOINCREMENT,id_voluntario INTEGER UNIQUE);
        CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
        INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico');");
    $q = $db->prepare('INSERT INTO usuario(id_rol,username,email,password_hash,activo,debe_cambiar_password) VALUES(1,?,?,?,1,0)');
    $q->execute(['fixture.admin','admin@example.test',password_hash('FixtureAdmin42!', PASSWORD_DEFAULT)]);
    $db->exec("INSERT INTO personal_voluntario(dni,nombre,apellido,funcion_operativa,activo,id_usuario) VALUES('30000008','Directora','Ficticia','Directora',1,1)");
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException('Cannot reserve loopback port');
    $address = stream_socket_get_name($socket, false); fclose($socket);
    $env = ['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(), 'LIFECYCLE_ROOT'=>$dir, 'LIFECYCLE_NONCE'=>$nonce];
    $process = proc_open([PHP_BINARY,'-S',$address,__DIR__.'/fixtures/personnel-account-lifecycle-router.php'], [['pipe','r'],['file',$dir.'/stdout','a'],['file',$dir.'/stderr','a']], $pipes, dirname(__DIR__), $env);
    if (!is_resource($process)) throw new RuntimeException('Cannot start server');
    for ($i=0; $i<100; $i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); break; } usleep(20000); }
    $request = static function ($client, string $path, ?array $post=null) use ($address): array {
        curl_setopt_array($client,[CURLOPT_URL=>'http://'.$address.$path,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false]);
        if ($post === null) curl_setopt($client,CURLOPT_HTTPGET,true); else curl_setopt($client,CURLOPT_POSTFIELDS,http_build_query($post));
        $raw=curl_exec($client); if ($raw===false) throw new RuntimeException('HTTP transport failure');
        $size=curl_getinfo($client,CURLINFO_HEADER_SIZE);
        return [curl_getinfo($client,CURLINFO_HTTP_CODE),substr($raw,0,$size),substr($raw,$size)];
    };
    $assert=static function(bool $ok,string $label): void { if (!$ok) throw new RuntimeException('FAIL '.$label); echo "PASS $label\n"; };
    $token=static function(string $html): string { if (!preg_match('/name="csrf" value="([a-f0-9]{64})"/', $html,$m)) throw new RuntimeException('Missing CSRF'); return $m[1]; };
    foreach ([0,1] as $i) { $clients[$i]=curl_init(); curl_setopt($clients[$i],CURLOPT_COOKIEFILE,''); }
    [$code,,$html]=$request($clients[0],'/login'); $assert($code===200,'admin login form');
    [$code,$headers]=$request($clients[0],'/login',['csrf'=>$token($html),'username'=>'fixture.admin','password'=>'FixtureAdmin42!']);
    $assert($code===303 && str_contains($headers,'Location: /'),'admin login');
    [$code,,$html]=$request($clients[0],'/personal/alta'); $assert($code===200,'registration form');
    [$code,$headers,$html]=$request($clients[0],'/personal/alta',['csrf'=>$token($html),'dni'=>'30000009','nombre'=>'Ficticia','apellido'=>'Nebulosa','telefono_whatsapp'=>'+5491123456789','funcion_operativa'=>'Auxiliar de Sala','valor_hora'=>'25.00','pin'=>'7391','username'=>'fixture.staff','email'=>'staff@example.test','password'=>'FixtureInitial42!']);
    if ($code!==303 || !str_contains($headers,'Location: /personal/ficha?id=')) {
        $message='Datos inválidos o DNI ya registrado. Revisá los campos.';
        $diagnostic=str_contains($html,$message) ? $message : 'no recognized validation message';
        throw new RuntimeException('FAIL staff registration: HTTP '.$code.'; '.$diagnostic);
    }
    $assert(true,'staff registration');
    if (!preg_match('~Location: /personal/ficha\?id=([1-9][0-9]*)~i',$headers,$match)) throw new RuntimeException('Missing registered personnel ID');
    $id=$match[1];
    [$code,,$html]=$request($clients[1],'/login'); $assert($code===200,'staff login form');
    [$code,$headers]=$request($clients[1],'/login',['csrf'=>$token($html),'username'=>'fixture.staff','password'=>'FixtureInitial42!']);
    $assert($code===303 && str_contains($headers,'Location: /cambiar-contrasena'),'forced password change redirect');
    [$code,,$html]=$request($clients[1],'/cambiar-contrasena'); $assert($code===200,'password change form');
    [$code,$headers]=$request($clients[1],'/cambiar-contrasena',['csrf'=>$token($html),'actual'=>'FixtureInitial42!','nueva'=>'FixtureChanged42!','confirmar'=>'FixtureChanged42!']);
    $assert($code===303 && str_contains($headers,'Location: /'),'password change');
    $fresh=curl_init(); $clients[]=$fresh; curl_setopt($fresh,CURLOPT_COOKIEFILE,'');
    [$code,,$html]=$request($fresh,'/login'); $assert($code===200,'fresh login form');
    [$code,$headers]=$request($fresh,'/login',['csrf'=>$token($html),'username'=>'fixture.staff','password'=>'FixtureChanged42!']);
    $assert($code===303 && preg_match('/Location: \/\r?\n/i',$headers)===1,'changed password login');
    // S2 follows the same account and database through the real authenticated routes.
    [$code,,$html]=$request($clients[0],'/personal/editar?id='.$id);
    $assert($code===200,'edit form');
    if (!preg_match('/name="snapshot" value="([a-f0-9]{64})"/',$html,$match)) throw new RuntimeException('Missing edit snapshot');
    [$code,$headers]=$request($clients[0],'/personal/editar',[
        'csrf'=>$token($html),'id'=>$id,'snapshot'=>$match[1],'dni'=>'30000009','nombre'=>'Ficticia',
        'apellido'=>'Nebulosa','telefono_whatsapp'=>'+5491123456789','funcion_operativa'=>'Auxiliar de Sala',
        'valor_hora'=>'30.00','web_credentials'=>['username'=>'fixture.staff','email'=>'staff@example.test','password'=>'']]);
    $assert($code===303 && str_contains($headers,'Location: /personal/ficha?id='.$id),'blank password edit');
    [$code,,$html]=$request($clients[0],'/personal/editar?id='.$id);
    $assert($code===200 && str_contains($html,'value="30.00"') && str_contains($html,'value="Ficticia"') && str_contains($html,'value="fixture.staff"'),'edited public profile');
    $login=static function(string $password) use (&$clients,$request,$token): array {
        $c=curl_init(); $clients[]=$c; curl_setopt($c,CURLOPT_COOKIEFILE,'');
        [$code,,$html]=$request($c,'/login'); if ($code!==200) throw new RuntimeException('Missing fresh login form');
        return [$c,...$request($c,'/login',['csrf'=>$token($html),'username'=>'fixture.staff','password'=>$password])];
    };
    [, $code,$headers]=$login('FixtureChanged42!');
    $assert($code===303 && preg_match('/Location: \/\r?\n/i',$headers)===1,'password preserved after edit');
    [$code,,$html]=$request($clients[0],'/personal/restablecer-cuenta?id='.$id);
    $assert($code===200,'reset form'); $csrf=$token($html);
    [$code,,$body]=$request($clients[0],'/personal/restablecer-cuenta',['csrf'=>'invalid','id'=>$id,'confirmar'=>'1']);
    $assert($code===403 && $body==='Solicitud inválida.','reset rejects invalid CSRF');
    [, $code,$headers]=$login('FixtureChanged42!');
    $assert($code===303 && preg_match('/Location: \/\r?\n/i',$headers)===1,'rejected reset preserves login');
    [$code,,$html]=$request($clients[0],'/personal/restablecer-cuenta',['csrf'=>$csrf,'id'=>$id,'confirmar'=>'1']);
    $assert($code===200 && preg_match('/<strong id="temp-web-password">([0-9]{8})<\/strong>/',$html,$match)===1,'reset issues temporary credential');
    $temporary=$match[1];
    $audit=json_encode($db->query("SELECT * FROM log_auditoria WHERE accion='Restablecer cuenta web'")->fetchAll(PDO::FETCH_ASSOC),JSON_THROW_ON_ERROR);
    $assert($audit!=='[]' && !str_contains($audit,$temporary) && !str_contains($audit,'FixtureChanged42!'),'reset audit excludes plaintext credentials');
    [, $code,,$html]=$login('FixtureChanged42!');
    $assert($code===422 && str_contains($html,'Credenciales inválidas.'),'old password denied');
    [$resetClient,$code,$headers]=$login($temporary);
    $assert($code===303 && str_contains($headers,'Location: /cambiar-contrasena'),'temporary password forces change');
    [$code,,$html]=$request($resetClient,'/cambiar-contrasena'); $assert($code===200,'reset password change form');
    [$code,$headers]=$request($resetClient,'/cambiar-contrasena',['csrf'=>$token($html),'actual'=>$temporary,'nueva'=>'FixtureFinal42!','confirmar'=>'FixtureFinal42!']);
    $assert($code===303 && preg_match('/Location: \/\r?\n/i',$headers)===1,'final password change');
    [, $code,$headers]=$login('FixtureFinal42!');
    $assert($code===303 && preg_match('/Location: \/\r?\n/i',$headers)===1,'final password fresh login');
    echo "CHECKS 24 FAILURES 0\n";
} finally {
    if (is_resource($process)) { proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process); }
    unset($q, $client, $fresh); $clients=[]; $db=null;
    // Remove only files created by this run, after confirming the ownership marker.
    if (!is_link($dir) && !is_link($dir.'/owner') && is_file($dir.'/owner') && hash_equals($nonce,(string)file_get_contents($dir.'/owner'))) {
        $cleanupErrors=[];
        $delete=static function(string $path) use (&$cleanupErrors): void {
            if (is_link($path) || (file_exists($path) && (!is_file($path) || !@unlink($path)))) $cleanupErrors[]=$path;
        };
        $sessions=$dir.'/sessions';
        if (is_dir($sessions) && !is_link($sessions)) {
            foreach (scandir($sessions) ?: [] as $item) {
                if (preg_match('/^sess_[a-zA-Z0-9,-]+$/D',$item)) $delete($sessions.'/'.$item);
            }
            if (!@rmdir($sessions)) $cleanupErrors[]=$sessions;
        } else $cleanupErrors[]=$sessions;
        foreach (['fixture.sqlite','fixture.sqlite-journal','fixture.sqlite-wal','fixture.sqlite-shm','stdout','stderr'] as $name) $delete($dir.'/'.$name);
        if (!$cleanupErrors) { $delete($dir.'/owner'); if (!$cleanupErrors && !@rmdir($dir)) $cleanupErrors[]=$dir; }
        if ($cleanupErrors) fwrite(STDERR,'Cleanup incomplete: '.implode(', ',$cleanupErrors)."\n");
    } else fwrite(STDERR,"Cleanup skipped: ownership marker invalid for $dir\n");
}
