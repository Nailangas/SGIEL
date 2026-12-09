<?php
declare(strict_types=1);
/** Contract probe, not a product change. Run: php -d max_execution_time=30 tests/access-module-acceptance.php */
require_once __DIR__.'/../lib/Seed/NativeMysqlFactory.php';
$checks=0; $phase='native';
function checkAccess(bool $ok, string $label): void {
    global $checks, $phase; $phase=$label;
    if (!$ok) throw new RuntimeException($label);
    ++$checks;
}
function accessState(PDO $db): array {
    $state=[];
    foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if ($table==='access_fixture_session') continue;
        $rows=$db->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC);
        $rows=array_map(static fn($row)=>json_encode($row, JSON_THROW_ON_ERROR),$rows); sort($rows);
        $state[$table]=$rows;
    }
    $state['counters']=$db->query("SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA='seed_fixture' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
    return $state;
}
function accessHttp(int $port, array &$jar, string $path, ?array $post=null): array {
    $headers=['Connection: close'];
    if ($jar) $headers[]='Cookie: SGIELSESSID='.$jar['id'];
    $body=$post===null?'':http_build_query($post);
    if ($post!==null) $headers[]='Content-Type: application/x-www-form-urlencoded';
    $context=stream_context_create(['http'=>['method'=>$post===null?'GET':'POST','header'=>implode("\r\n",$headers),
        'content'=>$body,'ignore_errors'=>true,'follow_location'=>0,'timeout'=>2]]);
    $http_response_header=[];
    $result=@file_get_contents('http://127.0.0.1:'.$port.$path,false,$context);
    if ($result===false) throw new RuntimeException('http_transport');
    preg_match('/^HTTP\/\S+ (\d+)/',$http_response_header[0]??'',$status);
    $map=[];
    foreach (array_slice($http_response_header,1) as $line) {
        [$key,$value]=explode(':',$line,2); $map[strtolower($key)][]=trim($value);
        if (strtolower($key)==='set-cookie' && preg_match('/^SGIELSESSID=([^;]*)/',$value=trim($value),$cookie)) {
            $jar=$cookie[1]==='' || preg_match('/expires=/i',$value) && preg_match('/Max-Age=0/i',$value)?[]:['id'=>$cookie[1]];
        }
    }
    checkAccess(($map['cache-control'][0]??'')==='no-store' && ($map['x-frame-options'][0]??'')==='DENY'
        && ($map['x-content-type-options'][0]??'')==='nosniff' && isset($map['content-security-policy']), 'http_security_headers');
    checkAccess(!preg_match('/Fatal error|Warning:|Notice:|Stack trace|SQLSTATE/',$result),'no_runtime_disclosure');
    return ['status'=>(int)($status[1]??0),'body'=>$result,'headers'=>$map];
}
function accessCsrf(array $response): string {
    if (!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$response['body'],$m)) throw new RuntimeException('form_csrf');
    return $m[1];
}
function accessRedirect(array $r, string $to): void {
    checkAccess($r['status']===303 && $r['body']==='' && ($r['headers']['location']??[])===[$to],'exact_redirect');
}
function accessAudit(PDO $db, int $actor, string $action, string $detail='Evento de sesión web.', ?int $target=null): void {
    $row=$db->query('SELECT * FROM log_auditoria ORDER BY id_log DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    checkAccess($row && (int)$row['id_usuario']===$actor && $row['accion']===$action && $row['tabla_afectada']==='usuario'
        && (int)$row['id_registro_afectado']===($target??$actor) && $row['detalle_cambio']===$detail && $row['ip_origen']==='127.0.0.1'
        && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/',$row['fecha_hora'])===1,'exact_audit_fields');
}
try {
    NativeMysqlFactory::run(function(NativeMysqlFactory $factory): void {
        global $phase;
        $db=$factory->connection(); $db->exec('SET SESSION information_schema_stats_expiry=0');
        $db->exec('CREATE TABLE access_fixture_session (sid VARCHAR(128) PRIMARY KEY,payload TEXT NOT NULL) ENGINE=InnoDB');
        $db->exec("INSERT INTO rol (id_rol,nombre_rol,descripcion) VALUES (1,'Directora','Synthetic'),(2,'Auxiliar de Sala','Synthetic'),(3,'Unknown fixture','Synthetic')");
        $password='Synthetic-Access-Only-42'; $hash=password_hash($password,PASSWORD_DEFAULT);
        $q=$db->prepare('INSERT INTO usuario (id_usuario,id_rol,username,email,password_hash,activo) VALUES (?,?,?,?,?,?)');
        foreach ([[1,1,'director',1],[2,2,'aux',1],[3,1,'inactive',0],[4,3,'unknown',1],[5,2,'revoked',1]] as [$id,$role,$name,$active])
            $q->execute([$id,$role,$name,$name.'@example.test',$hash,$active]);
        $q=$db->prepare('INSERT INTO personal_voluntario (id_voluntario,id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje) VALUES (?,?,?,?,?,?,?,?)');
        foreach ([[1,1,'Directora'],[2,2,'Auxiliar de Sala']] as [$id,$user,$role])
            $q->execute([$id,$user,'8800000'.$id,'Synthetic','Fixture','+5491100000000',$role,$hash]);
        $db->exec('UPDATE parametro_sistema SET paginacion_filas=5 WHERE id=1');
        $identity=$db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC);
        $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
        if (!$socket) throw new RuntimeException('http_port');
        $address=stream_socket_get_name($socket,false); $port=(int)substr($address,strrpos($address,':')+1); fclose($socket);
        $env=NativeMysqlFactory::environment(static fn($key)=>getenv($key));
        $env['ACCESS_MYSQL_IDENTITY']=json_encode($identity,JSON_THROW_ON_ERROR);
        $server=proc_open([PHP_BINARY,'-d','display_errors=0','-d','log_errors=1','-d','error_log=','-S','127.0.0.1:'.$port,__DIR__.'/fixtures/access-module-router.php'],
            [['pipe','r'],['pipe','w'],['pipe','w']],$pipes,dirname(__DIR__),$env,['bypass_shell'=>true]);
        if (!is_resource($server)) throw new RuntimeException('http_spawn');
        fclose($pipes[0]); stream_set_blocking($pipes[1],false); stream_set_blocking($pipes[2],false);
        try {
            $deadline=microtime(true)+3;
            do { $ready=@stream_socket_client('tcp://127.0.0.1:'.$port,$errno,$error,0.1); if ($ready) { fclose($ready); break; } usleep(20000); } while(microtime(true)<$deadline);
            checkAccess((bool)$ready,'http_ready');
            $jar=[]; $r=accessHttp($port,$jar,'/login');
            checkAccess($r['status']===200 && str_contains($r['body'],'action="/login"'),'real_login_form'); $csrf=accessCsrf($r);
            checkAccess(str_contains(implode(' ',$r['headers']['set-cookie']??[]),'HttpOnly') && str_contains(implode(' ',$r['headers']['set-cookie']??[]),'SameSite=Lax'),'session_cookie_flags');
            $before=accessState($db);
            $r=accessHttp($port,$jar,'/login',['csrf'=>'bad','username'=>'director','password'=>$password]);
            checkAccess($r['status']===403 && $r['body']==='Solicitud inválida.' && !isset($r['headers']['location']),'login_csrf_rejected');
            checkAccess(accessState($db)===$before,'login_csrf_no_effects');
            foreach ([['director','wrong'],['missing',$password],['inactive',$password],['unknown',$password]] as [$name,$pass]) {
                $r=accessHttp($port,$jar,'/login',['csrf'=>$csrf,'username'=>$name,'password'=>$pass]);
                checkAccess($r['status']===422 && preg_match('/<p\b[^>]*role="alert"[^>]*>Credenciales inválidas\.<\/p>/', $r['body']) === 1 && !isset($r['headers']['location']) && accessCsrf($r)===$csrf,'invalid_login_contract');
                checkAccess(accessState($db)===$before,'invalid_login_no_rows_or_counters');
                accessRedirect(accessHttp($port,$jar,'/auditoria'),'/login?next=%2Fauditoria');
            }
            $login=static function(string $name) use($port,$password,$db): array {
                $jar=[]; $r=accessHttp($port,$jar,'/login'); $old=$jar['id'];
                $n=(int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
                accessRedirect(accessHttp($port,$jar,'/login',['csrf'=>accessCsrf($r),'username'=>$name,'password'=>$password]),'/');
                checkAccess(!hash_equals(hash('sha256',$old),hash('sha256',$jar['id'])),'session_id_regenerated_safe_comparison');
                $q=$db->prepare('SELECT COUNT(*) FROM access_fixture_session WHERE sid=?'); $q->execute([$old]);
                checkAccess((int)$q->fetchColumn()===0,'old_session_destroyed');
                checkAccess((int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===$n+1,'single_login_audit');
                return $jar;
            };
            $director=$login('director'); accessAudit($db,1,'Inicio de Sesion');
            $aux=$login('aux'); accessAudit($db,2,'Inicio de Sesion');
            $before=accessState($db);
            foreach (['/auditoria','/configuracion'] as $path) {
                $r=accessHttp($port,$aux,$path);
                checkAccess($r['status']===403 && $r['body']==='Acceso denegado.' && !isset($r['headers']['location']),'aux_rbac_exact');
                checkAccess(accessState($db)===$before,'aux_rbac_no_effects');
            }
            // Real records via the existing audit creator, not direct audit row fabrication.
            require_once __DIR__.'/../models/LogAuditoria.php';
            $today = (new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d');
            for ($i=0;$i<7;$i++) (new LogAuditoria($db))->record(1,'Fixture pagination');
            $before=accessState($db); $csrfDirector='';
            foreach ([1=>7,2=>0] as $page=>$count) {
                $r=accessHttp($port,$director,'/auditoria?'.http_build_query(['usuario'=>'director','accion'=>'Fixture pagination','desde'=>$today,'hasta'=>$today,'pagina'=>$page]));
                $document=new DOMDocument();
                $document->loadHTML($r['body'], LIBXML_NOERROR | LIBXML_NOWARNING);
                $xpath=new DOMXPath($document);
                $rows=$xpath->query('//tr[@data-audit-row]');
                checkAccess($r['status']===200 && str_contains($r['body'],'Total: 7 · Página '.$page) && $rows->length===$count,'audit_filters_pagination');
                $matchingRows=$xpath->query('//tr[@data-audit-row][td[2][contains(normalize-space(.),"director")] and td[3][contains(normalize-space(.),"Fixture pagination")]]');
                checkAccess($matchingRows->length===$count,'audit_actual_records');
                checkAccess(!preg_match('/method="post"[^>]*action="\/auditoria|\/auditoria\/(editar|eliminar)/i',$r['body']),'audit_read_only_ui');
                checkAccess(!str_contains($r['body'],$hash) && !str_contains($r['body'],$password),'audit_credential_privacy');
                $csrfDirector=accessCsrf($r);
            }
            $r=accessHttp($port,$director,'/auditoria?desde=2026-02-30');
            checkAccess($r['status']===400 && $r['body']==='Filtros de auditoría inválidos.','audit_invalid_filter');
            $r=accessHttp($port,$director,'/auditoria',[]);
            checkAccess($r['status']===405 && $r['body']==='Método no permitido.' && ($r['headers']['allow']??[])===['GET'],'audit_no_write_method');
            checkAccess(accessState($db)===$before,'audit_reads_rejections_no_effects');
            $r=accessHttp($port,$director,'/logout',['csrf'=>'bad']);
            checkAccess($r['status']===403 && $r['body']==='Solicitud inválida.','logout_csrf_exact');
            checkAccess(accessState($db)===$before,'logout_csrf_no_effects');
            checkAccess(accessHttp($port,$director,'/auditoria')['status']===200,'logout_csrf_session_intact');
            $old=$director['id']; accessRedirect(accessHttp($port,$director,'/logout',['csrf'=>$csrfDirector]),'/login');
            accessAudit($db,1,'Cierre de Sesion');
            checkAccess((int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===count($before['log_auditoria'])+1,'single_logout_audit');
            $q=$db->prepare('SELECT COUNT(*) FROM access_fixture_session WHERE sid=?'); $q->execute([$old]);
            checkAccess(!$director && (int)$q->fetchColumn()===0,'logout_session_destroyed');
            accessRedirect(accessHttp($port,$director,'/auditoria'),'/login?next=%2Fauditoria');
            // Public CU56 reset of a different account: old target session denied next request.
            $director=$login('director'); $r=accessHttp($port,$director,'/personal/restablecer-cuenta?id=2');
            checkAccess($r['status']===200,'reset_public_form'); $before=accessState($db);
            $r=accessHttp($port,$director,'/personal/restablecer-cuenta',['csrf'=>accessCsrf($r),'id'=>'2','confirmar'=>'1']);
            checkAccess($r['status']===200 && preg_match('/<strong\b[^>]*>([0-9]{8})<\/strong>/',$r['body'],$temporary)===1 && substr_count($r['body'],$temporary[1])===1 && !str_contains(json_encode($r['headers']),$temporary[1]),'reset_public_success');
            $target=$db->query('SELECT * FROM usuario WHERE id_usuario=2')->fetch(PDO::FETCH_ASSOC);
            checkAccess($target['password_hash']!==$hash && password_verify($temporary[1],$target['password_hash']) && (int)$target['debe_cambiar_password']===1,'reset_hash_and_required_change');
            accessAudit($db,1,'Restablecer cuenta web','Credencial temporal emitida; cambio obligatorio.',2);
            checkAccess((int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===count($before['log_auditoria'])+1,'single_reset_audit');
            $audits=json_encode($db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC));
            checkAccess(!str_contains($audits,$temporary[1]) && !str_contains($audits,$hash) && !str_contains($audits,$password) && !str_contains($r['body'],$target['password_hash']),'reset_credential_nondisclosure');
            $before=accessState($db); accessRedirect(accessHttp($port,$aux,'/auditoria'),'/login?next=%2Fauditoria');
            checkAccess(!$aux && accessState($db)===$before,'old_target_session_revoked_no_writes');
            $revoked=$login('revoked'); accessAudit($db,5,'Inicio de Sesion');
            $db->exec('UPDATE usuario SET activo=0 WHERE id_usuario=5'); // External deactivation simulation only.
            $before=accessState($db); accessRedirect(accessHttp($port,$revoked,'/auditoria'),'/login?next=%2Fauditoria');
            checkAccess(!$revoked && accessState($db)===$before,'external_inactive_session_revoked');
        } catch (Throwable $failure) {
            echo 'PROBE_FAILURE phase='.$phase.' class='.get_class($failure)."\n";
            throw $failure;
        } finally {
            $status=proc_get_status($server);
            if ($status['running']) proc_terminate($server);
            $deadline=microtime(true)+2;
            do { $status=proc_get_status($server); if (!$status['running']) break; usleep(20000); } while(microtime(true)<$deadline);
            $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
            checkAccess(!$status['running'],'http_owned_process_stopped'); proc_close($server);
            $diagnostics=$out.$err;
            echo 'HTTP_SERVER_CHANNELS stdout_bytes='.strlen($out).' stderr_bytes='.strlen($err)."\n";
            if (preg_match('/PHP (Warning|Fatal|Notice|Deprecated)|SQLSTATE|Stack trace/',$diagnostics)) {
                foreach (['headers_sent'=>'/headers already sent/i','session_active'=>'/session.*active/i','session_destroy'=>'/session_destroy/i','session_id'=>'/session ID/i','pdo'=>'/SQLSTATE/i','undefined'=>'/Undefined/i','connection'=>'/Connection refused/i'] as $code=>$pattern)
                    echo 'HTTP_DIAGNOSTIC '.$code.'='.preg_match_all($pattern,$diagnostics)."\n";
            }
            checkAccess(!preg_match('/PHP (Warning|Fatal|Notice|Deprecated)|SQLSTATE|Stack trace/',$diagnostics),'http_server_no_php_diagnostics');
            echo "HTTP_OWNED_STOPPED yes\n";
        }
    });
    echo "PASS access_module CHECKS=$checks FAILURES=0\n";
} catch (Throwable $e) {
    fwrite(STDERR,"FAIL access_module phase=$phase CHECKS=$checks FAILURES=1 class=".get_class($e)."\n"); exit(1);
}
