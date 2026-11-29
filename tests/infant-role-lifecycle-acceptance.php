<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || $argc !== 2 || !in_array($argv[1], ['--isolated-only','--browser-fixture'], true)) {
    fwrite(STDERR,"Usage: php tests/infant-role-lifecycle-acceptance.php --isolated-only|--browser-fixture\n"); exit(2);
}
$dir=sys_get_temp_dir().'/sgiel-lifecycle-'.bin2hex(random_bytes(12));
mkdir($dir,0700); mkdir($dir.'/sessions',0700); $nonce=bin2hex(random_bytes(24)); file_put_contents($dir.'/owner',$nonce);
$process=null; $pipes=[]; $db=null; $clients=[];
try {
    $db=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    require_once __DIR__.'/fixtures/infant-role-lifecycle-seed.php';
    seedInfantLifecycle($db);
    $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if (!$socket) throw new RuntimeException('Cannot reserve loopback port');
    $address=stream_socket_get_name($socket,false); fclose($socket);
    $env=['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(),'TMP'=>sys_get_temp_dir(),'LIFECYCLE_ROOT'=>$dir,'LIFECYCLE_NONCE'=>$nonce];
    $process=proc_open([PHP_BINARY,'-S',$address,__DIR__.'/fixtures/infant-role-lifecycle-router.php'],[['pipe','r'],['file',$dir.'/stdout','a'],['file',$dir.'/stderr','a']],$pipes,dirname(__DIR__),$env);
    if (!is_resource($process)) throw new RuntimeException('Cannot start server');
    for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); break; } usleep(20000); }
    if ($argv[1]==='--browser-fixture') { echo "READY $address\n"; fflush(STDOUT); fgets(STDIN); return; }
    $request=static function($client,string $path,?array $post=null) use ($address): array {
        curl_setopt_array($client,[CURLOPT_URL=>'http://'.$address.$path,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false]);
        if ($post===null) curl_setopt($client,CURLOPT_HTTPGET,true); else curl_setopt($client,CURLOPT_POSTFIELDS,http_build_query($post));
        $raw=curl_exec($client); if ($raw===false) throw new RuntimeException('HTTP transport failure');
        $size=curl_getinfo($client,CURLINFO_HEADER_SIZE); $headers=substr($raw,0,$size);
        preg_match('/^Location: (.+)\r?$/mi',$headers,$m);
        return [curl_getinfo($client,CURLINFO_HTTP_CODE),trim($m[1]??''),substr($raw,$size)];
    };
    $count=0; $assert=static function(bool $ok,string $label) use (&$count): void { if (!$ok) throw new RuntimeException('FAIL '.$label); $count++; echo "PASS $label\n"; };
    $token=static function(string $html): string { if (!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$html,$m)) throw new RuntimeException('Missing CSRF'); return $m[1]; };
    $record=static function(string $html,string $state): bool {
        $dom=new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">'.$html); $xpath=new DOMXPath($dom);
        return $xpath->query('//tr[td[contains(normalize-space(.), "Prueba, Uno")] and td[normalize-space(.)="'.$state.'"]]')->length===1;
    };
    foreach ([0,1] as $i) { $clients[$i]=curl_init(); curl_setopt($clients[$i],CURLOPT_COOKIEFILE,''); }
    foreach ([['fixture.admin','FixtureAdmin42!'],['fixture.aux','FixtureAux42!']] as $i=>[$name,$password]) {
        [$code,,$html]=$request($clients[$i],'/login'); $assert($code===200,'login form '.$i);
        [$code,$location]=$request($clients[$i],'/login',['csrf'=>$token($html),'username'=>$name,'password'=>$password]);
        $assert($code===303 && $location==='/','real login '.$i);
    }
    $admin=$clients[0]; $aux=$clients[1]; $query='?nombre=Uno&dni=00000101';
    [$code,,$html]=$request($admin,'/infantes'.$query); $assert($code===200 && $record($html,'Activo'),'filtered public active record');
    [$code,,$form]=$request($admin,'/infantes/lote'.$query);
    $assert($code===200 && str_contains($form,'method="post" action="/infantes/lote"') && str_contains($form,'name="miembros[]" value="1:1"'),'actual batch POST form and member');
    $csrf=$token($form); $filters=['nombre'=>'Uno','dni'=>'00000101'];
    $post=['csrf'=>$csrf,'miembros'=>['1:1'],'accion'=>'baja','motivo'=>'Motivo ficticio','confirmar'=>'1','return_filters'=>$filters];
    [$code,,$auxHtml]=$request($aux,'/infantes'.$query); $assert($code===200 && str_contains($auxHtml,'Prueba, Uno'),'auxiliary public record');
    [$code,,$body]=$request($aux,'/infantes/lote',array_replace($post,['csrf'=>$token($auxHtml)]));
    $assert($code===403 && $body==='Acceso denegado.','auxiliary denied archive');
    [$code,,$body]=$request($admin,'/infantes/lote',array_replace($post,['csrf'=>'invalid'])); $assert($code===403 && $body==='Solicitud inválida.','archive invalid CSRF denied');
    [$code,,$html]=$request($admin,'/infantes'.$query); $assert($code===200 && $record($html,'Activo'),'denied attempts preserve public record');
    [$code,,$body]=$request($admin,'/vista-rol',['csrf'=>'invalid','role'=>'Auxiliar de Sala']); $assert($code===403 && $body==='Solicitud inválida.','preview invalid CSRF denied');
    [$code,$location]=$request($admin,'/vista-rol',['csrf'=>$csrf,'role'=>'Auxiliar de Sala']); $assert($code===303 && $location==='/','enter preview');
    [$code,,$body]=$request($admin,'/infantes/lote',$post); $assert($code===403 && $body==='Acceso denegado.','preview denied archive');
    [$code,,$html]=$request($admin,'/infantes'.$query); $assert($code===200 && $record($html,'Activo'),'preview denial preserves public record');
    [$code,,$body]=$request($admin,'/vista-rol',['csrf'=>'invalid','role'=>'Directora']); $assert($code===403 && $body==='Solicitud inválida.','preview exit requires CSRF');
    [$code,$location]=$request($admin,'/vista-rol',['csrf'=>$csrf,'role'=>'Directora']); $assert($code===303 && $location==='/','exit preview via actual route');
    $redirectPreservesFilters=static function(string $location): bool {
        $url=parse_url($location);
        if ($url===false || array_diff(array_keys($url),['path','query']) || ($url['path']??'')!=='/infantes' || !isset($url['query'])) return false;
        $pairs=explode('&',$url['query']); if (count($pairs)!==2) return false;
        $actual=[];
        foreach ($pairs as $pair) {
            $parts=explode('=',$pair,2); if (count($parts)!==2) return false;
            $key=urldecode($parts[0]); if (array_key_exists($key,$actual)) return false;
            $actual[$key]=urldecode($parts[1]);
        }
        $expected=['dni'=>'00000101','nombre'=>'Uno']; ksort($actual);
        return $actual===$expected;
    };
    $message='Se actualizaron 1 expedientes exitosamente.';
    foreach (['baja','reactivar'] as $action) {
        if ($action==='reactivar') $post=array_replace($post,['accion'=>'reactivar','id_espacio'=>'1','turno'=>'Manana','ciclo'=>'2027']);
        [$code,$location,$body]=$request($admin,'/infantes/lote',$post);
        if ($code!==303 || !$redirectPreservesFilters($location)) {
            // Only expose fixture-safe redirect and recognized fixed controller messages.
            $safeLocation=preg_match('~^/infantes(?:\?(?:dni=00000101|nombre=Uno)(?:&(?:dni=00000101|nombre=Uno))?)?$~D',$location) ? $location : ($location==='' ? '(empty)' : '(redacted)');
            $safeMessage=in_array($body,['Datos de lote inválidos.','Acceso denegado.','Solicitud inválida.'],true) ? $body : '(unrecognized or empty)';
            $log=(string)@file_get_contents($dir.'/stderr');
            preg_match_all('/(?:no such (?:column|table): [a-zA-Z_][a-zA-Z_0-9]*|Undefined (?:array key|variable) [^\r\n:]+|Uncaught [a-zA-Z_\\\\]+(?:Exception|Error))/', $log,$matches);
            fwrite(STDERR,"DIAGNOSTIC phase=$action status=$code location=$safeLocation message=$safeMessage server=".implode('; ',array_slice($matches[0],-5))."\n");
        }
        $assert($code===303,$action.' redirect status');
        $assert($redirectPreservesFilters($location),$action.' preserves exact filters in redirect');
        [$code,,$html]=$request($admin,$location); $state=$action==='baja' ? 'Baja Logica' : 'Activo';
        $assert($code===200 && $record($html,$state) && substr_count($html,$message)===1 && str_contains($html,'name="nombre" value="Uno"') && str_contains($html,'name="dni" value="00000101"'),$action.' public state filters and flash');
        [$code,,$html]=$request($admin,$location); $assert($code===200 && !str_contains($html,$message),$action.' flash single use');
    }
    echo "CHECKS $count FAILURES 0\n";
} finally {
    if (is_resource($process)) { proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process); }
    unset($q,$admin,$aux); $clients=[]; $db=null;
    if (!is_link($dir) && !is_link($dir.'/owner') && is_file($dir.'/owner') && hash_equals($nonce,(string)file_get_contents($dir.'/owner'))) {
        $errors=[]; $delete=static function(string $path) use (&$errors): void { if (is_link($path) || (file_exists($path) && (!is_file($path) || !@unlink($path)))) $errors[]=$path; };
        $sessions=$dir.'/sessions';
        if (is_dir($sessions) && !is_link($sessions)) { foreach (scandir($sessions) ?: [] as $item) if (preg_match('/^sess_[a-zA-Z0-9,-]+$/D',$item)) $delete($sessions.'/'.$item); if (!@rmdir($sessions)) $errors[]=$sessions; } else $errors[]=$sessions;
        foreach (['fixture.sqlite','fixture.sqlite-journal','fixture.sqlite-wal','fixture.sqlite-shm','stdout','stderr'] as $name) $delete($dir.'/'.$name);
        if (!$errors) { $delete($dir.'/owner'); if (!$errors && !@rmdir($dir)) $errors[]=$dir; }
        if ($errors) fwrite(STDERR,'Cleanup incomplete: '.implode(', ',$errors)."\n");
    } else fwrite(STDERR,"Cleanup skipped: ownership marker invalid for $dir\n");
}
