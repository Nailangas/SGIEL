<?php
declare(strict_types=1);
/** Integrated liquidation acceptance; use --help for test-only retention usage. */
require_once __DIR__.'/../lib/Seed/NativeMysqlFactory.php';
/** Exact allowlist: no normalization, alternate names, symlinks or directory creation. */
function liqRetentionTarget(array $args): ?string {
    if ($args===[]) return null;
    $relative='storage/receipt-presentation-diagnostic/synthetic-eb5bb10ac653bddb.pdf';
    if ($args!==['--retain-pdf='.$relative]) throw new InvalidArgumentException('retention_option');
    $root=str_replace('\\','/',(string)realpath(dirname(__DIR__)));
    foreach (['storage','storage/receipt-presentation-diagnostic',$relative] as $part) {
        $path=$root.'/'.$part;
        if (is_link($path) || str_replace('\\','/',(string)realpath($path))!==$path) throw new InvalidArgumentException('retention_target');
    }
    $target=$root.'/'.$relative;
    if (!is_file($target) || !is_writable($target)) throw new InvalidArgumentException('retention_target');
    return $target;
}
$args=array_slice($argv,1);
if ($args===['--help']) {
    echo "Usage: php tests/liquidation-module-acceptance.php [--retain-pdf=storage/receipt-presentation-diagnostic/synthetic-eb5bb10ac653bddb.pdf]\nDefault: cleanup only; no PDF retained. The exact existing repository-local target is the only allowed path.\nRetention copies one authenticated PDF response only after all checks and owned cleanup succeed; never production persistence.\n";
    exit(0);
}
try { $retentionTarget=liqRetentionTarget($args); }
catch (InvalidArgumentException) {
    fwrite(STDERR,"Invalid retention option or unsafe target. Use --help.\n"); exit(2);
}
$checks=0; $phase='native'; $retainedBytes=null;
function liqCheck(bool $ok,string $label): void {
    global $checks,$phase; $phase=$label;
    if (!$ok) {
        fwrite(STDERR,'FAILED_CHECK '.$label."\n");
        throw new RuntimeException($label);
    }
    ++$checks;
}
function liqState(PDO $db): array {
    $state=[];
    foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if ($table==='access_fixture_session') continue; // Transport state, not business data.
        $rows=array_map(static fn($r)=>json_encode($r,JSON_THROW_ON_ERROR),$db->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC));
        sort($rows); $state[$table]=$rows;
    }
    $state['counters']=$db->query("SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA='seed_fixture' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
    return $state;
}
function liqHttp(int $port,array &$jar,string $path,?array $post=null): array {
    $headers=['Connection: close'];
    if ($jar) $headers[]='Cookie: SGIELSESSID='.$jar['id'];
    if ($post!==null) $headers[]='Content-Type: application/x-www-form-urlencoded';
    $ctx=stream_context_create(['http'=>['method'=>$post===null?'GET':'POST','header'=>implode("\r\n",$headers),
        'content'=>$post===null?'':http_build_query($post),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>3]]);
    $http_response_header=[]; $body=@file_get_contents('http://127.0.0.1:'.$port.$path,false,$ctx);
    if ($body===false) throw new RuntimeException('http_transport');
    preg_match('/^HTTP\/\S+ (\d+)/',$http_response_header[0]??'',$status); $map=[];
    foreach (array_slice($http_response_header,1) as $line) {
        [$key,$value]=explode(':',$line,2); $map[strtolower($key)][]=trim($value);
        if (strtolower($key)==='set-cookie' && preg_match('/^SGIELSESSID=([^;]+)/',trim($value),$m)) $jar=['id'=>$m[1]];
    }
    liqCheck(($map['x-frame-options']??[])===['DENY'] && ($map['x-content-type-options']??[])===['nosniff'] && isset($map['content-security-policy']),'security_headers');
    liqCheck(!preg_match('/Fatal error|Warning:|Notice:|Stack trace|SQLSTATE/',$body),'no_runtime_disclosure');
    return ['status'=>(int)($status[1]??0),'body'=>$body,'headers'=>$map];
}
function liqCsrf(array $r): string {
    if (!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$r['body'],$m)) throw new RuntimeException('csrf_form');
    return $m[1];
}
function liqRedirect(array $r,string $target): void {
    liqCheck($r['status']===303 && $r['body']==='' && ($r['headers']['location']??[])===[$target],'exact_redirect');
}
function liqReject(PDO $db,int $port,array &$jar,string $path,?array $post,int $code,string $body): void {
    $before=liqState($db); $r=liqHttp($port,$jar,$path,$post);
    liqCheck($r['status']===$code && $r['body']===$body && !isset($r['headers']['location']),'exact_rejection_'.$code);
    liqCheck(liqState($db)===$before,'rejection_all_rows_audits_counters_unchanged');
}
try {
    NativeMysqlFactory::run(function(NativeMysqlFactory $factory) use (&$retainedBytes,$retentionTarget): void {
        $db=$factory->connection(); $db->exec('SET SESSION information_schema_stats_expiry=0');
        $migration=file_get_contents(__DIR__.'/../database/migrations/022_liquidacion_jornadas.sql');
        $ddl=substr($migration,strpos($migration,'CREATE TABLE'));
        liqCheck(str_contains(file_get_contents(__DIR__.'/../database/schema.sql'),$ddl),'canonical_schema_contains_actual022');
        liqCheck((int)$db->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema='seed_fixture' AND trigger_name IN ('liquidacion_jornada_no_update','liquidacion_jornada_no_delete')")->fetchColumn()===2,'actual022_already_applied_not_reapplied');
        $db->exec('CREATE TABLE access_fixture_session (sid VARCHAR(128) PRIMARY KEY,payload TEXT NOT NULL) ENGINE=InnoDB');
        $db->exec("INSERT INTO rol (id_rol,nombre_rol,descripcion) VALUES (1,'Directora','Synthetic'),(2,'Auxiliar de Sala','Synthetic')");
        $password='Synthetic-Liquidation-Only-42'; $hash=password_hash($password,PASSWORD_DEFAULT);
        $q=$db->prepare('INSERT INTO usuario (id_usuario,id_rol,username,email,password_hash) VALUES (?,?,?,?,?)');
        foreach ([[1,1,'director'],[2,2,'aux']] as [$id,$role,$name]) $q->execute([$id,$role,$name,$name.'@example.test',$hash]);
        $q=$db->prepare('INSERT INTO personal_voluntario (id_voluntario,id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,valor_hora) VALUES (?,?,?,?,?,?,?,?,?)');
        foreach ([[1,1,'Directora'],[2,2,'Auxiliar de Sala'],[3,null,'Cocina y Comedor']] as [$id,$user,$role])
            $q->execute([$id,$user,'SYN'.$id,'Synthetic'.$id,'Fixture','000',$role,$hash,'12.50']);
        $db->exec("INSERT INTO jornada (id_jornada,id_voluntario,fecha,hora_entrada,hora_salida,horas_trabajadas,estado_jornada) VALUES
            (1,2,'2030-01-01','08:00','10:00',2,'Cerrada'),(2,2,'2030-01-02','08:00','09:30',1.5,'Regularizada'),
            (3,3,'2030-02-01','08:00','10:00',2,'Cerrada'),(4,3,'2030-02-02','08:00',NULL,0,'Inconclusa')");
        // A coherent aggregate-only historical record, never reconstructed from source journeys.
        $db->exec("INSERT INTO liquidacion (id_voluntario,fecha_desde,fecha_hasta,total_horas_liquidadas,tarifa_hora_congelada,monto_total) VALUES (3,'2029-12-01','2029-12-07',1,12.50,12.50)");
        $legacy=(int)$db->lastInsertId();
        $identity=$db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC);
        $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
        if (!$socket) throw new RuntimeException('http_port');
        $address=stream_socket_get_name($socket,false); $port=(int)substr($address,strrpos($address,':')+1); fclose($socket);
        $env=NativeMysqlFactory::environment(static fn($k)=>getenv($k)); $env['ACCESS_MYSQL_IDENTITY']=json_encode($identity,JSON_THROW_ON_ERROR);
        $server=proc_open([PHP_BINARY,'-d','display_errors=0','-d','log_errors=1','-d','error_log=','-S','127.0.0.1:'.$port,__DIR__.'/fixtures/liquidation-module-router.php'],
            [['pipe','r'],['pipe','w'],['pipe','w']],$pipes,dirname(__DIR__),$env,['bypass_shell'=>true]);
        if (!is_resource($server)) throw new RuntimeException('http_spawn');
        fclose($pipes[0]); stream_set_blocking($pipes[1],false); stream_set_blocking($pipes[2],false);
        try {
            $deadline=microtime(true)+2;
            do { $ready=@stream_socket_client('tcp://127.0.0.1:'.$port,$errno,$error,0.1); if ($ready) { fclose($ready); break; } usleep(20000); } while(microtime(true)<$deadline);
            liqCheck((bool)$ready,'http_ready');
            $login=static function(string $name) use($port,$password): array {
                $jar=[]; $form=liqHttp($port,$jar,'/login'); liqCheck($form['status']===200,'real_login_form');
                $old=$jar['id']; liqRedirect(liqHttp($port,$jar,'/login',['csrf'=>liqCsrf($form),'username'=>$name,'password'=>$password]),'/');
                liqCheck($old!==$jar['id'],'real_login_session_regenerated'); return $jar;
            };
            $director=$login('director'); $aux=$login('aux'); $guest=[];
            $post=['id_voluntario'=>'2','desde'=>'2030-01-01','hasta'=>'2030-01-07'];
            foreach ([['/liquidacion',null],['/liquidacion/emitir',$post],['/liquidacion/recibo?id='.$legacy,null],['/liquidacion/recibo?id='.$legacy.'&pdf=1',null]] as [$path,$data]) {
                $before=liqState($db); liqRedirect(liqHttp($port,$guest,$path,$data),$data===null?'/login?next='.rawurlencode($path):'/login');
                liqCheck(liqState($db)===$before,'guest_no_business_effects');
                liqReject($db,$port,$aux,$path,$data,403,'Acceso denegado.');
            }
            $before=liqState($db); $r=liqHttp($port,$director,'/liquidacion?'.http_build_query($post)); $csrf=liqCsrf($r);
            liqCheck($r['status']===200 && str_contains($r['body'],'Confirmar y Emitir Liquidación') && str_contains($r['body'],'3.50 hs') && str_contains($r['body'],'$43.75') && str_contains($r['body'],'Regularizada'),'preview_closed_regularized_positive_hours');
            liqCheck(liqState($db)===$before,'preview_read_only');
            liqReject($db,$port,$director,'/liquidacion/emitir',$post+['csrf'=>'bad'],403,'Solicitud inválida.');
            $blocked=['id_voluntario'=>'3','desde'=>'2030-02-01','hasta'=>'2030-02-07','csrf'=>$csrf];
            $inconclusive='No es posible liquidar el período porque existen fichajes inconclusos sin resolver. Diríjase primero a la sección de Regularización de Jornadas (CU-15).';
            $before=liqState($db); $r=liqHttp($port,$director,'/liquidacion?'.http_build_query($blocked));
            liqCheck($r['status']===200 && str_contains($r['body'],'<p role="alert">'.$inconclusive.'</p>') && !str_contains($r['body'],'Confirmar y Emitir Liquidación'),'inconclusive_preview_blocked');
            liqCheck(liqState($db)===$before,'inconclusive_preview_read_only');
            liqReject($db,$port,$director,'/liquidacion/emitir',$blocked,409,$inconclusive);
            // Stale preview: eligibility is changed after a valid preview, before confirmation.
            $db->exec("UPDATE jornada SET estado_jornada='Inconclusa' WHERE id_jornada=2");
            liqReject($db,$port,$director,'/liquidacion/emitir',$post+['csrf'=>$csrf],409,$inconclusive);
            $db->exec("UPDATE jornada SET estado_jornada='Regularizada' WHERE id_jornada=2");
            $before=liqState($db); $r=liqHttp($port,$director,'/liquidacion/emitir',$post+['csrf'=>$csrf]);
            $id=(int)$db->query('SELECT MAX(id_liquidacion) FROM liquidacion')->fetchColumn();
            // One behavior unit: confirmation includes CU17 and receipt-only canonical labels.
            $receiptProbe=liqHttp($port,$director,'/liquidacion/recibo?id='.$id);
            $redirectOk=$r['status']===303 && $r['body']==='' && ($r['headers']['location']??[])===['/liquidacion/recibo?id='.$id.'&pdf=1'];
            $labelsOk=$receiptProbe['status']===200 && str_contains($receiptProbe['body'],'<td>Cerrada Válida</td>') && str_contains($receiptProbe['body'],'<td>Regularizada por Dirección</td>');
            liqCheck($redirectOk && $labelsOk,'auto_pdf_redirect_'.($redirectOk?'PASS':'FAIL').'_canonical_labels_'.($labelsOk?'PASS':'FAIL'));
            liqRedirect($r,'/liquidacion/recibo?id='.$id.'&pdf=1');
            $pdfTarget=$r['headers']['location'][0];
            $after=liqState($db);
            foreach (array_keys($before) as $table) if (!in_array($table,['liquidacion','liquidacion_jornada','log_auditoria','counters'],true)) liqCheck($before[$table]===$after[$table],'emit_preserves_'.$table);
            foreach (['liquidacion'=>1,'liquidacion_jornada'=>2,'log_auditoria'=>1] as $table=>$delta) {
                liqCheck(count($after[$table])===count($before[$table])+$delta && array_diff($before[$table],$after[$table])===[],'emit_exact_delta_'.$table);
            }
            $row=$db->query('SELECT * FROM liquidacion WHERE id_liquidacion='.$id)->fetch(PDO::FETCH_ASSOC);
            liqCheck((int)$row['id_voluntario']===2 && $row['fecha_desde']==='2030-01-01' && $row['fecha_hasta']==='2030-01-07' && $row['total_horas_liquidadas']==='3.50' && $row['tarifa_hora_congelada']==='12.50' && $row['monto_total']==='43.75','exact_frozen_aggregate');
            $snap=$db->query('SELECT id_jornada,fecha,hora_entrada,hora_salida,horas_trabajadas,estado_jornada FROM liquidacion_jornada WHERE id_liquidacion='.$id.' ORDER BY id_jornada')->fetchAll(PDO::FETCH_ASSOC);
            $source=$db->query('SELECT id_jornada,fecha,hora_entrada,hora_salida,horas_trabajadas,estado_jornada FROM jornada WHERE id_jornada IN (1,2) ORDER BY id_jornada')->fetchAll(PDO::FETCH_ASSOC);
            liqCheck($snap===$source && array_map('intval',array_column($snap,'id_jornada'))===[1,2],'exact_membership_snapshots');
            $audit=$db->query('SELECT * FROM log_auditoria ORDER BY id_log DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
            liqCheck((int)$audit['id_usuario']===1 && $audit['accion']==='Emitir Liquidacion' && $audit['tabla_afectada']==='liquidacion' && (int)$audit['id_registro_afectado']===$id && $audit['ip_origen']==='127.0.0.1' && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/',$audit['fecha_hora'])===1 && json_decode($audit['detalle_cambio'],true)===['id_voluntario'=>2,'periodo'=>'2030-01-01 al 2030-01-07','total_horas'=>3.5,'tarifa_congelada'=>12.5,'monto_total'=>43.75],'exact_transaction_audit');
            liqReject($db,$port,$director,'/liquidacion/emitir',$post+['csrf'=>$csrf],409,'El colaborador no registra horas pendientes de liquidación en el período seleccionado.');
            $path='/liquidacion/recibo?id='.$id; $before=liqState($db); $html=liqHttp($port,$director,$path);
            liqCheck($html['status']===200 && ($html['headers']['cache-control']??[])===['no-store'],'receipt_status_privacy');
            foreach (['2030-01-01','2030-01-02','08:00 hs','10:00 hs','09:30 hs','<td>Cerrada Válida</td>','<td>Regularizada por Dirección</td>','2.00 hs','1.50 hs','3.50 hs','$12.50','$43.75','FUNDACIÓN "ESPERANZA DE LUZ"','no fiscal','Firma del Colaborador/a','Firma Dirección','pdf=1'] as $text) liqCheck(str_contains($html['body'],$text),'receipt_content_'.$text);
            liqCheck(!str_contains($html['body'],'Detalle histórico no disponible.'),'new_receipt_has_detail');
            // Actual source rate + global parameter changes must not rewrite history.
            $db->exec('UPDATE personal_voluntario SET valor_hora=99 WHERE id_voluntario=2');
            $db->exec('UPDATE parametro_sistema SET tarifa_hora=88,version=version+1 WHERE id=1');
            $db->exec('UPDATE jornada SET horas_trabajadas=9 WHERE id_jornada=1');
            liqCheck(liqHttp($port,$director,$path)['body']===$html['body'],'historical_html_unchanged_after_source_and_parameter_change');
            $before=liqState($db); $r=liqHttp($port,$director,'/liquidacion?'.http_build_query($post));
            liqCheck($r['status']===200 && str_contains($r['body'],'El colaborador no registra horas pendientes de liquidación en el período seleccionado.') && !str_contains($r['body'],'Confirmar y Emitir Liquidación'),'paid_memberships_not_reoffered');
            $r=liqHttp($port,$director,'/liquidacion/recibo?id='.$legacy);
            liqCheck($r['status']===200 && str_contains($r['body'],'Detalle histórico no disponible.') && !str_contains($r['body'],'<table class="receipt-table">') && !str_contains($r['body'],'Cerrada Válida') && !str_contains($r['body'],'Regularizada por Dirección') && str_contains($r['body'],'$12.50'),'director_other_volunteer_legacy_aggregate_only');
            liqReject($db,$port,$director,'/liquidacion/recibo?id=999999',null,404,'Liquidación no encontrada.');
            // Follow the exact confirmation Location with the authenticated session.
            $pdf=liqHttp($port,$director,$pdfTarget); $bytes=$pdf['body'];
            liqCheck($pdf['status']===200 && ($pdf['headers']['content-type']??[])===['application/pdf'] && ($pdf['headers']['content-disposition']??[])===['attachment; filename="'.sprintf('recibo_liquidacion_%06d.pdf',$id).'"'],'pdf_binary_status_type_safe_filename');
            liqCheck(($pdf['headers']['cache-control']??[])===['private, no-store, no-cache, must-revalidate, max-age=0'] && ($pdf['headers']['pragma']??[])===['no-cache'] && ($pdf['headers']['expires']??[])===['Sat, 26 Jul 1997 05:00:00 GMT'],'pdf_privacy_headers');
            liqCheck(str_starts_with($bytes,'%PDF-') && preg_match('/%%EOF\s*$/',$bytes)===1 && !preg_match('/<!doctype|<html|Servicio temporalmente|Error generando/i',$bytes) && (int)($pdf['headers']['content-length'][0]??0)===strlen($bytes),'pdf_complete_not_html');
            preg_match_all('/\b\d+\s+\d+\s+obj\b(.*?)endobj/s',$bytes,$objects); $pages=0;
            foreach ($objects[1] as $object) if (preg_match('~/Type\s*/Page\b~',$object)) {
                ++$pages; liqCheck(preg_match('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([\d.]+)\s+([\d.]+)\s*\]~',$object,$box)===1 && abs((float)$box[1]-595.28)<0.1 && abs((float)$box[2]-841.89)<0.1,'actual_page_a4_portrait');
            }
            liqCheck($pages>0,'pdf_real_page_objects');
            liqCheck(liqState($db)===$before,'receipt_preview_pdf_reads_no_writes');
            echo 'PDF bytes='.strlen($bytes).' pages='.$pages." format=A4_portrait visual_acceptance=NOT_CLAIMED\n";
            echo "CU17 confirmation=303_to_authenticated_pdf auto_pdf_redirect=PASS persisted_pdf=NOT_USED\n";
            if ($retentionTarget!==null) $retainedBytes=$bytes; // Memory only until teardown and factory cleanup pass.
        } finally {
            $status=proc_get_status($server); if ($status['running']) proc_terminate($server);
            $deadline=microtime(true)+1;
            do { $status=proc_get_status($server); if (!$status['running']) break; usleep(20000); } while(microtime(true)<$deadline);
            $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
            liqCheck(!$status['running'],'http_owned_stopped'); proc_close($server);
            echo 'HTTP_SERVER_CHANNELS stdout_bytes='.strlen($out).' stderr_bytes='.strlen($err)."\n";
            liqCheck(!preg_match('/PHP (Warning|Fatal|Notice|Deprecated)|SGIEL: request failed|SQLSTATE|Stack trace/',$out.$err),'http_no_php_diagnostics');
        }
    });
    if ($retentionTarget!==null) {
        $phase='test_only_retention';
        // Recheck the allowlist/real paths after cleanup, immediately before the only disk write.
        if (liqRetentionTarget($args)!==$retentionTarget || !is_string($retainedBytes)
            || file_put_contents($retentionTarget,$retainedBytes,LOCK_EX)!==strlen($retainedBytes)
            || hash_file('sha256',$retentionTarget)!==hash('sha256',$retainedBytes)) throw new RuntimeException('retention_write');
        echo 'RETAINED_PDF path=storage/receipt-presentation-diagnostic/synthetic-eb5bb10ac653bddb.pdf bytes='.strlen($retainedBytes).' sha256='.hash('sha256',$retainedBytes)." source=authenticated_confirmation_location visual_acceptance=NOT_CLAIMED\n";
    }
    echo "PASS liquidation_module CHECKS=$checks FAILURES=0\n";
} catch (Throwable $e) {
    fwrite(STDERR,"FAIL liquidation_module phase=$phase CHECKS=$checks FAILURES=1 class=".get_class($e)."\n"); exit(1);
}
