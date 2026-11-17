<?php
declare(strict_types=1);
// PRESERVE probe only: no bootstrap, live database, credentials or old suites.
const BASELINE = 'a929961d21b350a96c0ee6993f11e1a26ea78392';
function demand(bool $ok, string $label): void {
    global $checks;
    ++$checks;
    if (!$ok) throw new RuntimeException($label);
}
function process(array $command, string $input = ''): array {
    $p = proc_open($command, [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, dirname(__DIR__), null, ['bypass_shell'=>true]);
    if (!is_resource($p)) throw new RuntimeException('Cannot start isolated process.');
    fwrite($pipes[0], $input); fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    return [proc_close($p), $out, $err];
}
final class DiscardRedirect extends RuntimeException {}
function redirectTo(string $path): never { throw new DiscardRedirect($path); }
function validCsrf(): bool { return ($_POST['csrf'] ?? null) === 'fixture-token'; }
function fixture(): PDO {
    // Minimal copy of the new CU53 fixture; never execute that suite.
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
        CREATE TABLE memoria_anual_ia (id_memoria INTEGER PRIMARY KEY AUTOINCREMENT, anio_ejercicio INTEGER, prompt_metricas_anonimas TEXT, borrador_generado_ollama TEXT, texto_final_editado TEXT, estado_documento TEXT, declaracion_revision_humana INTEGER, aprobado_por_directora INTEGER, fecha_hora_aprobacion TEXT, ruta_memoria_pdf TEXT, fecha_hora_descarte TEXT, descartado_por_directora INTEGER, motivo_descarte TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
        INSERT INTO rol VALUES (1,'Directora'),(2,'Personal Pedagogico'),(3,'SuperAdmin');
        INSERT INTO usuario VALUES (1,1,1),(2,2,1),(3,1,0),(4,3,1),(5,1,1),(6,1,1);
        INSERT INTO personal_voluntario VALUES (1,1,'Directora',1),(2,2,'Auxiliar',1),(3,3,'Directora',1),(4,4,'Auxiliar',1),(5,5,'Directora',0);
        INSERT INTO memoria_anual_ia VALUES (7,2026,'prompt original','IA original','edición anterior','Borrador Preliminar',0,42,'2025-01-01','ruta original','fecha previa',43,'motivo previo')");
    return $db;
}
function stored(PDO $db): array {
    $rows=[];
    foreach (['rol','usuario','personal_voluntario','memoria_anual_ia','log_auditoria','sqlite_sequence'] as $table) {
        $rows[$table]=$db->query("SELECT * FROM $table ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    }
    return $rows;
}
function worker(string $version, string $scratch, string $nonce): void {
    $root=dirname(__DIR__);
    demand(preg_match('/^[a-f0-9]{32}$/D', $nonce)===1, 'nonce format');
    demand(realpath($scratch)===realpath(sys_get_temp_dir().'/sgiel-discard-'.$nonce)
        && !is_link($scratch) && file_get_contents($scratch.'/owner')===$nonce, 'owned scratch guard');
    demand(in_array($version,['baseline','candidate'],true), 'known version');
    require "$root/models/DirectorPolicy.php";
    require "$root/models/Usuario.php";
    require $version==='baseline' ? "$scratch/AnnualReportAI.php" : "$root/models/AnnualReportAI.php";
    require $version==='baseline' ? "$scratch/AnnualReportController.php" : "$root/controllers/AnnualReportController.php";
    $_SERVER['REMOTE_ADDR']='127.0.0.1';
    $results=[];
    $cases=['active'=>1,'inactive-user'=>3,'inactive-person'=>5,'unlinked'=>6,'non-director'=>4,'wrong-role'=>2,'missing-user'=>0,'audit-rollback'=>1,'csrf'=>1,'stale'=>1,'approved'=>1];
    foreach ($cases as $name=>$actor) {
        $db=fixture();
        if ($name==='approved') $db->exec("UPDATE memoria_anual_ia SET estado_documento='Aprobado Oficial'");
        if ($name==='audit-rollback') $db->exec("CREATE TRIGGER fail BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'synthetic audit failure'); END");
        $model=new AnnualReportAI($db); $before=stored($db);
        $_SESSION=[];
        $_POST=['csrf'=>'fixture-token','anio'=>'2026','id_memoria'=>'7','snapshot'=>AnnualReportAI::discardSnapshot($model->getReport(2026)), 'motivo'=>"  revisión institucional  "];
        if ($name==='csrf') $_POST['csrf']='bad';
        if ($name==='stale') $_POST['snapshot']='obsolete';
        $start=time(); http_response_code(200); ob_start(); $redirect='';
        try { (new AnnualReportController($model,$db))->discard(['id_usuario'=>$actor,'role'=>'SuperAdmin','activo'=>1]); }
        catch (DiscardRedirect $e) { $redirect=$e->getMessage(); }
        finally { $body=ob_get_clean(); }
        $end=time(); $after=stored($db);
        $response=[http_response_code(),$body,$redirect,$_SESSION];
        $error=match($name) {
            'audit-rollback'=>'No se pudo descartar el borrador. Intentá nuevamente.',
            'stale','approved'=>'El borrador cambió o no está disponible para descarte.',
            default=>'Solo Dirección activa puede descartar borradores.'
        };
        $expectedResponse=match($name) {
            'active'=>[200,'','/memoria-anual?anio=2026',['rep_success'=>'Borrador de memoria anual 2026 descartado.']],
            'csrf'=>[403,'Solicitud inválida.','',[]],
            default=>[200,'','/memoria-anual?anio=2026',['rep_error'=>$error]]
        };
        demand($response===$expectedResponse, "$version $name exact response");
        $expected=$before;
        if ($name==='active') {
            $timestamp=$after['memoria_anual_ia'][0]['fecha_hora_descarte'];
            $parsed=is_string($timestamp) ? DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$timestamp) : false;
            demand($parsed!==false && $parsed->format('Y-m-d H:i:s')===$timestamp
                && $parsed->getTimestamp()>=$start && $parsed->getTimestamp()<=$end, "$version generated timestamp format/range");
            $expected['memoria_anual_ia'][0]=array_replace($before['memoria_anual_ia'][0],['estado_documento'=>'Descartado','fecha_hora_descarte'=>$timestamp,'descartado_por_directora'=>1,'motivo_descarte'=>'revisión institucional']);
            $expected['log_auditoria']=[['id_log'=>1,'id_usuario'=>1,'accion'=>'Descartar Memoria Anual','tabla_afectada'=>'memoria_anual_ia','id_registro_afectado'=>7,'detalle_cambio'=>'Memoria anual 2026 descartada. Motivo: revisión institucional','ip_origen'=>'127.0.0.1']];
            $expected['sqlite_sequence'][]=['name'=>'log_auditoria','seq'=>1];
            usort($expected['sqlite_sequence'], static fn(array $a, array $b): int => strcmp($a['name'], $b['name']));
        }
        demand($after===$expected && !$db->inTransaction(), "$version $name complete rows/audit/counters and transaction");
        // Only the validated, generated success timestamp may differ across processes.
        if ($name==='active') $after['memoria_anual_ia'][0]['fecha_hora_descarte']='<generated timestamp: validated>';
        $results[$name]=['response'=>$response,'before'=>$before,'after'=>$after,'inTransaction'=>$db->inTransaction()];
    }
    global $checks;
    echo json_encode(['checks'=>$checks,'cases'=>$results],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
}
$checks=0; $scratch=null; $nonce=null; $exitCode=0;
try {
    if (($argv[1]??'')==='--worker') {
        worker($argv[2]??'', $argv[3]??'', $argv[4]??'');
    } else {
        demand(count($argv)===1,'no caller-supplied source or commands');
        [$code,$hash,$err]=process(['git','rev-parse','--verify',BASELINE.'^{commit}']);
        demand($code===0 && $err==='' && trim($hash)===BASELINE,'full baseline commit resolved');
        $nonce=bin2hex(random_bytes(16));
        $scratch=sys_get_temp_dir().'/sgiel-discard-'.$nonce;
        if (!mkdir($scratch,0700)) throw new RuntimeException('Cannot create owned OS temporary directory.');
        file_put_contents($scratch.'/owner',$nonce);
        foreach (['models/AnnualReportAI.php','controllers/AnnualReportController.php'] as $path) {
            [$code,$source,$err]=process(['git','show',BASELINE.':'.$path]);
            demand($code===0 && $err==='' && str_starts_with($source,'<?php'),'tracked public baseline source');
            demand(file_put_contents($scratch.'/'.basename($path),$source)===strlen($source),'materialize public source');
        }
        $versions=[];
        foreach (['baseline','candidate'] as $version) {
            [$code,$out,$err]=process([PHP_BINARY,'-d','max_execution_time=30',__FILE__,'--worker',$version,$scratch,$nonce]);
            demand($code===0 && $err==='',"$version child exit=$code stderr=$err");
            $versions[$version]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
            demand(count($versions[$version]['cases'])===11,"$version complete cases");
        }
        demand($versions['baseline']===$versions['candidate'],'baseline/candidate exact public discard differential');
        echo 'OK '.($checks+$versions['baseline']['checks']+$versions['candidate']['checks'])." assertions; 11 discard cases; baseline ".BASELINE." equals candidate; isolated PHP processes.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n");
    $exitCode=1;
} finally {
    // Exact allowlist, nonce ownership and no recursion: never touch unrelated temp files.
    if ($scratch!==null && $nonce!==null && !is_link($scratch) && is_file($scratch.'/owner') && file_get_contents($scratch.'/owner')===$nonce) {
        foreach (['AnnualReportAI.php','AnnualReportController.php','owner'] as $file) {
            if (is_file($scratch.'/'.$file) && !is_link($scratch.'/'.$file)) unlink($scratch.'/'.$file);
        }
        rmdir($scratch);
    }
}
exit($exitCode);
