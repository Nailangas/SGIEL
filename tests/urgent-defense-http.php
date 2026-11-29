<?php
declare(strict_types=1);
// Synthetic SQLite only; fixture injects it into the real front controller.
$root=dirname(__DIR__); $dir=sys_get_temp_dir().'/sgiel-urgent-http-'.bin2hex(random_bytes(8)); mkdir($dir,0700);
$argv = [__FILE__, '--seed'];
putenv('URGENT_HTTP_DIR='.$dir);
require $root.'/tests/fixtures/urgent-defense-ui.php';
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); $address=stream_socket_get_name($socket,false); fclose($socket);
$env=getenv(); $env['URGENT_HTTP_DIR']=$dir;
$process=proc_open([PHP_BINARY,'-S',$address,$root.'/tests/fixtures/urgent-defense-http.php'],[['pipe','r'],['file',$dir.'/out','a'],['file',$dir.'/err','a']],$pipes,$root,$env);
function requestHttp(string $path,string &$cookie,?array $post=null): array {
    global $address;
    $header=($cookie!=='' ? 'Cookie: SGIELSESSID='.$cookie."\r\n" : '').($post!==null ? "Content-Type: application/x-www-form-urlencoded\r\n" : '');
    $options=['method'=>$post===null?'GET':'POST','ignore_errors'=>true,'follow_location'=>0,'timeout'=>3,'header'=>$header];
    if ($post!==null) $options['content']=http_build_query($post);
    $body=file_get_contents('http://'.$address.$path,false,stream_context_create(['http'=>$options])); $headers=$http_response_header ?? [];
    foreach ($headers as $line) if (preg_match('/^Set-Cookie: SGIELSESSID=([^;]+)/i',$line,$m)) $cookie=$m[1];
    preg_match('/\s(\d{3})\s/',$headers[0] ?? '',$m); return [(int)($m[1] ?? 0),$body,$headers];
}
$passed=0; $failed=0;
function checkHttp(bool $ok,string $label,string $detail=''): void { global $passed,$failed; if ($ok) { $passed++; echo "PASS $label\n"; } else { $failed++; fwrite(STDERR,"FAIL $label $detail\n"); } }
function loginHttp(string $name): array {
    $cookie=''; $r=requestHttp('/login',$cookie); preg_match('/name="csrf" value="([^"]+)"/',$r[1],$m);
    checkHttp($r[0]===200 && isset($m[1]) && $cookie!=='', "$name GET /login 200");
    $r=requestHttp('/login',$cookie,['csrf'=>$m[1] ?? '', 'username'=>$name,'password'=>'synthetic-password']);
    checkHttp($r[0]===303 && $r[1]==='' && in_array('Location: /',$r[2],true), "$name POST /login 303",'status='.$r[0].' body='.$r[1]);
    return [$cookie];
}
try {
    $ready=false; for($i=0;$i<100;$i++){ $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if($probe){fclose($probe);$ready=true;break;} usleep(20000); }
    if(!$ready) throw new RuntimeException('server startup');
    [$aux]=loginHttp('aux'); [$director]=loginHttp('director');
    foreach(['/','/asistencia','/disponibilidad','/ausencias','/salud-preventiva','/infantes','/cambiar-contrasena'] as $path){
        $r=requestHttp($path,$aux); checkHttp($r[0]===200,"Auxiliar GET $path 200",'status='.$r[0].' body='.substr((string)$r[1],0,200));
    }
    $before=requestHttp('/infantes',$aux); $r=$before;
    checkHttp($r[0]===200 && str_contains($r[1],'Infante') && str_contains($r[1],'555987') && str_contains($r[1],'Prueba, Contacto') && !str_contains($r[1],'99887766') && !str_contains($r[1],'DOMICILIO_SECRETO'),'Auxiliar redacted HTML and quick payload');
    foreach(['/configuracion','/auditoria','/personal','/liquidacion','/seguros','/memoria-anual','/comedor','/infantes/editar'] as $path){
        $r=requestHttp($path,$aux); checkHttp($r[0]===403 && $r[1]==='Acceso denegado.',"Auxiliar GET $path 403",'status='.$r[0].' body='.$r[1]);
    }
    foreach(['/infantes/medica/basica','/infantes/medica/componente'] as $path){
        $r=requestHttp($path,$aux,['id'=>1,'csrf'=>'invalid']); checkHttp($r[0]===403 && $r[1]==='Acceso denegado.',"Auxiliar POST $path 403",'status='.$r[0].' body='.$r[1]);
    }
    $after=requestHttp('/infantes',$aux); checkHttp($before[0]===200 && $after[0]===200 && $before[1]===$after[1],'Auxiliar public infant view unchanged after denials');
    $r=requestHttp('/infantes',$director); checkHttp($r[0]===200 && str_contains($r[1],'Prueba, Contacto') && str_contains($r[1],'555987') && str_contains($r[1],'99887766') && str_contains($r[1],'DOMICILIO_SECRETO') && str_contains($r[1],'Madre'),'Directora GET /infantes retains tutor details','status='.$r[0]);
    $r=requestHttp('/infantes/legajo?id=1',$director); checkHttp($r[0]===200 && str_contains($r[1],'Infante') && str_contains($r[1],'Prueba, Contacto') && str_contains($r[1],'555987') && str_contains($r[1],'99887766') && str_contains($r[1],'DOMICILIO_SECRETO') && str_contains($r[1],'Madre'),'Directora GET legajo retains tutor details','status='.$r[0]);
    $r=requestHttp('/infantes/legajo?id=1',$aux); checkHttp($r[0]===200 && str_contains($r[1],'Infante') && str_contains($r[1],'Prueba, Contacto') && str_contains($r[1],'555987') && !str_contains($r[1],'99887766') && !str_contains($r[1],'DOMICILIO_SECRETO') && !str_contains($r[1],'Madre'),'Auxiliar GET legajo minimized tutor details','status='.$r[0]);
    $r=requestHttp('/cambiar-contrasena',$director); preg_match('/name="csrf" value="([^"]+)"/',$r[1],$m);
    $r=requestHttp('/vista-rol',$director,['csrf'=>$m[1] ?? '', 'role'=>'Auxiliar de Sala']); checkHttp($r[0]===303,'Directora enters preview','status='.$r[0].' body='.$r[1]);
    $r=requestHttp('/infantes',$director); checkHttp($r[0]===200 && str_contains($r[1],'555987') && !str_contains($r[1],'99887766') && !str_contains($r[1],'DOMICILIO_SECRETO'),'Preview GET /infantes redacted','status='.$r[0]);
    $previewBefore=$r;
    foreach(['/infantes/medica/basica','/infantes/medica/componente'] as $path){ $r=requestHttp($path,$director,['id'=>1,'csrf'=>'invalid']); checkHttp($r[0]===403 && $r[1]==='Acceso denegado.',"Preview POST $path 403",'status='.$r[0].' body='.$r[1]); }
    $r=requestHttp('/infantes',$director); checkHttp($r[0]===200 && $r[1]===$previewBefore[1],'Preview public infant view unchanged after denials');
    echo "RESULT $passed passed, $failed failed\n";
    if($failed) { $log=file_get_contents($dir.'/err'); fwrite(STDERR,"Server log:\n".$log); }
} finally {
    proc_terminate($process); foreach($pipes as $pipe) if(is_resource($pipe)) fclose($pipe); proc_close($process);
    foreach(glob($dir.'/*') as $file) unlink($file); rmdir($dir);
}
exit($failed ? 1 : 0);
