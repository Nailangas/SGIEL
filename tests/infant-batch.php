<?php
declare(strict_types=1);
// Opt-in isolated native verification; never loads application configuration.
if (in_array($argv[1] ?? '',['--native','--native-existing','--native-worker'],true)) {
    require_once dirname(__DIR__) . '/models/InfantBatch.php';
    $connect = static function (string $name = ''): PDO {
        if ($name !== '' && !preg_match('/^sgiel_cu27_verify_[a-f0-9]{16}$/D',$name)) throw new RuntimeException('Unsafe fixture database.');
        $db=new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4' . ($name ? ';dbname='.$name : ''),'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
        $db->exec('SET SESSION information_schema_stats_expiry=0');
        return $db;
    };
    $assert=static function(bool $ok,string $label): void { if (!$ok) throw new RuntimeException('FAIL '.$label); echo 'PASS '.$label."\n"; };
    if (($argv[1] ?? '')==='--native-worker') {
        $db=$connect($argv[2] ?? 'invalid');
        echo 'READY '.$db->query('SELECT CONNECTION_ID()')->fetchColumn()."\n"; fflush(STDOUT);
        if (trim((string)fgets(STDIN))!=='GO') exit(2);
        $operation=$argv[3] ?? '';
        $member=$argv[4] ?? ($operation==='transfer2' ? '2:2' : '1:1');
        if (!preg_match('/^[1-9][0-9]*:[1-9][0-9]*$/D',$member)) throw new RuntimeException('Invalid worker identity.');
        $input=['accion'=>$operation==='transfer1' || $operation==='transfer2' ? 'trasladar' : 'baja','miembros'=>[$member],'id_espacio'=>'2','turno'=>'Tarde','motivo'=>str_repeat('á',255),'confirmar'=>'1'];
        try { $result=(new InfantBatch($db))->apply($input,1); echo json_encode(['outcome'=>'ok','count'=>$result])."\n"; }
        catch (DomainException $e) { echo json_encode(['outcome'=>'denied','message'=>$e->getMessage()],JSON_UNESCAPED_UNICODE)."\n"; }
        exit;
    }
    $admin=$connect();
    $aggregate=static function(PDO $db): string {
        $counts=[];
        foreach (['matricula','espacio_formativo','lista_espera','log_auditoria'] as $table) $counts[$table]=$db->query('SELECT COUNT(*) FROM sgiel.`'.$table.'`')->fetchColumn();
        return hash('sha256',json_encode($counts,JSON_THROW_ON_ERROR));
    };
    $beforeLive=$aggregate($admin);
    $existing=($argv[1] ?? '')==='--native-existing';
    $name=$existing ? ($argv[2] ?? 'invalid') : 'sgiel_cu27_verify_'.bin2hex(random_bytes(8));
    if (!preg_match('/^sgiel_cu27_verify_[a-f0-9]{16}$/D',$name)) throw new RuntimeException('Unsafe fixture name.');
    $q=$admin->prepare('SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name=?'); $q->execute([$name]);
    $assert((int)$q->fetchColumn()===($existing ? 1 : 0),'unique fixture collision check');
    if (!$existing) $admin->exec('CREATE DATABASE `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');
    echo 'FIXTURE_DATABASE '.$name."\n";
    $db=$connect($name);
    try {
        if (!$existing) {
        $schema=file_get_contents(dirname(__DIR__).'/database/schema.sql');
        $db->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach (['rol','usuario','personal_voluntario','tutor_responsable','infante','espacio_formativo','matricula','lista_espera','log_auditoria','parametro_sistema'] as $table) {
            if (!preg_match('/CREATE TABLE `'.$table.'` \\(.*?ENGINE=InnoDB[^;]*;/s',$schema,$match)) throw new RuntimeException('Missing canonical table '.$table);
            $ddl=$match[0];
            if ($table==='matricula') $ddl=preg_replace('/^[^\\r\\n]*`motivo_baja`[^\\r\\n]*\\R/m','',$ddl);
            $db->exec($ddl);
        }
        $db->exec('SET FOREIGN_KEY_CHECKS=1');
        $db->exec("INSERT INTO tutor_responsable (id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES (1,'10','Tutor','Fixture','Tutor','0','Fixture');
            INSERT INTO infante (id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento,estado_expediente) VALUES (1,1,'1','A','Fixture','2020-01-01','Activo');
            INSERT INTO espacio_formativo (id_espacio,nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible) VALUES (1,'Fixture','Salita Maternal','Manana',2,1);
            INSERT INTO matricula (id_infante,id_espacio,ciclo_lectivo,fecha_alta,estado_matricula) VALUES (1,1,2026,'2026-01-01','Vigente')");
        $oldRows=$db->query('SELECT * FROM matricula ORDER BY id_matricula')->fetchAll(PDO::FETCH_ASSOC);
        $metadata=static function(PDO $db): array {
            return [
                $db->query("SELECT index_name,non_unique,seq_in_index,column_name FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='matricula' ORDER BY index_name,seq_in_index")->fetchAll(PDO::FETCH_ASSOC),
                $db->query("SELECT constraint_name,column_name,referenced_table_name,referenced_column_name FROM information_schema.key_column_usage WHERE table_schema=DATABASE() AND table_name='matricula' ORDER BY constraint_name,ordinal_position")->fetchAll(PDO::FETCH_ASSOC),
                $db->query("SELECT constraint_name,constraint_type FROM information_schema.table_constraints WHERE table_schema=DATABASE() AND table_name='matricula' ORDER BY constraint_name")->fetchAll(PDO::FETCH_ASSOC)
            ];
        };
        $priorMetadata=$metadata($db);
        $migration=dirname(__DIR__).'/database/migrations/018_matricula_motivo_baja.sql';
        echo 'MIGRATION_SHA256 '.hash_file('sha256',$migration)."\n";
        $process=proc_open(['C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe','--protocol=TCP','--host=127.0.0.1','--port=3306','--user=root','--default-character-set=utf8mb4','--database='.$name],[['file',$migration,'r'],['pipe','w'],['pipe','w']],$pipes);
        $stdout=stream_get_contents($pipes[1]); $stderr=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit=proc_close($process);
        echo 'MIGRATION_EXIT '.$exit.' STDOUT '.json_encode($stdout).' STDERR '.json_encode($stderr)."\n";
        $assert($exit===0 && $stderr==='','exact migration bytes executed once in fixture');
        $rows=$db->query('SELECT * FROM matricula ORDER BY id_matricula')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) { $assert(array_key_exists('motivo_baja',$row) && $row['motivo_baja']===null,'prior reason nullable'); unset($row['motivo_baja']); } unset($row);
        $assert($rows===$oldRows && $metadata($db)===$priorMetadata,'all prior rows PK FK indexes constraints preserved');
        $column=$db->query("SELECT column_type,is_nullable,column_default FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='matricula' AND column_name='motivo_baja'")->fetch(PDO::FETCH_ASSOC);
        $assert($column===['COLUMN_TYPE'=>'varchar(255)','IS_NULLABLE'=>'YES','COLUMN_DEFAULT'=>null],'canonical nullable reason metadata');
        }
        if (!$existing) { echo "NATIVE_MIGRATION_COMPLETE retained for batch continuation\n"; }
        else {
            if (($argv[3] ?? '')==='complete') {
                $snapshot=static function(PDO $db): array {
                    $state=[];
                    foreach (['matricula','infante','espacio_formativo','lista_espera','log_auditoria'] as $table) $state[$table]=$db->query('SELECT * FROM `'.$table.'` ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
                    return $state;
                };
                $counters=static fn(PDO $db): array => $db->query("SELECT table_name,auto_increment FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('matricula','log_auditoria') ORDER BY table_name")->fetchAll(PDO::FETCH_ASSOC);
                $model=new InfantBatch($db);
                $active=$db->query("SELECT id_infante,id_matricula,id_espacio FROM matricula WHERE estado_matricula='Vigente' AND id_espacio=1 ORDER BY id_matricula LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                if (!$active) throw new RuntimeException('Expected retained active origin before completion.');
                $member=$active['id_infante'].':'.$active['id_matricula'];
                $input=['accion'=>'baja','miembros'=>[$member],'motivo'=>str_repeat('á',255),'confirmar'=>'1'];
                $trigger=(int)$db->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema=DATABASE() AND trigger_name='fixture_audit_failure'")->fetchColumn();
                $before=$snapshot($db); $counterBefore=$counters($db);
                $bad=$input; $bad['motivo']=str_repeat('á',256); $denied=false;
                try { $model->apply($bad,1); } catch (InvalidArgumentException $e) { $denied=true; }
                $assert($denied && $snapshot($db)===$before && $counters($db)===$counterBefore,'native Unicode256 rejected with unchanged rows and counters');
                // Evaluate the exact inventory predicate extracted from 018, read-only.
                $migration=file_get_contents(dirname(__DIR__).'/database/migrations/018_matricula_motivo_baja.sql');
                if (!preg_match('/IF n<>([0-9]+) THEN SIGNAL SQLSTATE \'45000\' SET MESSAGE_TEXT=\'018: unknown or already migrated column inventory; inspect first\'; END IF;/',$migration,$guard)) throw new RuntimeException('018 inventory guard not found');
                $expectedInventory=(int)$guard[1];
                $actualInventory=(int)$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='matricula'")->fetchColumn();
                $q=$db->prepare('SELECT (? <> ?) AS rejects');
                $q->execute([$actualInventory,$expectedInventory]);
                $assert((int)$q->fetchColumn()===1,'extracted018 inventory predicate rejects already applied metadata read-only');
                $q->execute([$actualInventory+1,$expectedInventory]);
                $assert((int)$q->fetchColumn()===1,'extracted018 inventory predicate rejects derived unknown column inventory read-only');
                $q->execute([$expectedInventory,$expectedInventory]);
                $assert((int)$q->fetchColumn()===0,'extracted018 inventory predicate accepts baseline inventory only (not full guard proof)');
                if ($trigger===1) {
                    $failed=false;
                    try { $model->apply($input,1); } catch (PDOException $e) {
                        if (!str_contains($e->getMessage(),'fixture audit failure')) throw $e;
                        $failed=true;
                    }
                    $assert($failed && $snapshot($db)===$before,'native Unicode255 reaches audit failure and rolls back reason capacity FIFO state and audit');
                    echo 'AUTO_INCREMENT_RANGE '.json_encode(['before'=>$counterBefore,'after'=>$counters($db)],JSON_THROW_ON_ERROR)."\n";
                    echo "PARENT_ACTION DROP TRIGGER `sgiel_cu27_verify_871cc3ca4a57a161`.`fixture_audit_failure`; then rerun same --native-existing NAME complete\n";
                    echo "NATIVE_PENDING successful Unicode255 archival concurrency requires parent trigger removal; no worker DROP performed\n";
                    return;
                }
                $assert($trigger===0,'parent removed retained trigger before success phase');
                $children=[]; $db->beginTransaction();
                $db->query('SELECT id_voluntario FROM personal_voluntario WHERE id_usuario=1 FOR UPDATE')->fetchAll();
                try {
                    $ids=[];
                    for ($i=0;$i<2;$i++) {
                        $p=proc_open([PHP_BINARY,__FILE__,'--native-worker',$name,'archive',$member],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
                        $children[]=[$p,$pipes]; stream_set_timeout($pipes[1],15);
                        if (!preg_match('/^READY ([0-9]+)$/D',trim((string)fgets($pipes[1])),$ready)) throw new RuntimeException('Worker readiness failed');
                        $ids[]=(int)$ready[1];
                    }
                    foreach ($children as [$p,$pipes]) { fwrite($pipes[0],"GO\n"); fflush($pipes[0]); }
                    $deadline=microtime(true)+6;
                    do {
                        $waiting=(int)$admin->query('SELECT COUNT(DISTINCT t.PROCESSLIST_ID) FROM performance_schema.data_lock_waits w JOIN performance_schema.threads t ON t.THREAD_ID=w.REQUESTING_THREAD_ID WHERE t.PROCESSLIST_ID IN ('.implode(',',$ids).')')->fetchColumn();
                        if ($waiting===2) break;
                        usleep(10000);
                    } while (microtime(true)<$deadline);
                    $db->commit(); $assert($waiting===2,'both explicit identity archives overlap on InnoDB barrier');
                    $results=[];
                    foreach ($children as [$p,$pipes]) {
                        fclose($pipes[0]); $stdout=stream_get_contents($pipes[1]); $stderr=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit=proc_close($p);
                        echo 'WORKER exit='.$exit.' stderr='.json_encode($stderr).' stdout='.trim($stdout)."\n";
                        $assert($exit===0 && $stderr==='','archive worker transport clean');
                        $results[]=json_decode(trim($stdout),true,512,JSON_THROW_ON_ERROR);
                    }
                    $children=[];
                } finally {
                    if ($db->inTransaction()) $db->rollBack();
                    foreach ($children as [$p,$pipes]) { proc_terminate($p); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($p); }
                }
                $outcomes=array_column($results,'outcome'); sort($outcomes); $after=$snapshot($db);
                $assert($outcomes===['denied','ok'],'two archive attempts same actual active enrollment one success one denial');
                $expected=$before;
                foreach ($expected['matricula'] as &$row) if ((int)$row['id_matricula']===(int)$active['id_matricula']) { $row['estado_matricula']='Inactiva'; $row['motivo_baja']=str_repeat('á',255); } unset($row);
                foreach ($expected['infante'] as &$row) if ((int)$row['id_infante']===(int)$active['id_infante']) $row['estado_expediente']='Baja Logica'; unset($row);
                foreach ($expected['espacio_formativo'] as &$row) if ((int)$row['id_espacio']===1) $row['cupo_disponible']++; unset($row);
                $assert(count($after['log_auditoria'])===count($before['log_auditoria'])+1,'archive one audit only');
                $expected['log_auditoria']=$after['log_auditoria'];
                $assert($after===$expected,'archive exact other rows history FIFO single release Unicode255 stored unchanged');
                $audit=end($after['log_auditoria']);
                $detail=json_decode($audit['detalle_cambio'],true,512,JSON_THROW_ON_ERROR);
                $assert($detail['accion']==='baja' && count($detail['miembros'])===1 && $detail['miembros'][0]['origen']===(int)$active['id_matricula'] && !str_contains($audit['detalle_cambio'],'á'),'minimal audit membership no reason payload');
                echo 'AUTO_INCREMENT_RANGE '.json_encode(['before'=>$counterBefore,'after'=>$counters($db)],JSON_THROW_ON_ERROR)."\n";
                return;
            }
            $assert((int)$db->query("SELECT COUNT(*) FROM matricula")->fetchColumn()===1 && (int)$db->query("SELECT COUNT(*) FROM usuario")->fetchColumn()===0,'retained migration fixture pristine before batch continuation');
            $db->exec("SET SESSION innodb_lock_wait_timeout=10;
                INSERT INTO rol (id_rol,nombre_rol,descripcion) VALUES (1,'Directora','Fixture');
                INSERT INTO usuario (id_usuario,id_rol,username,email,password_hash) VALUES (1,1,'fixture','fixture@example.invalid','not-a-login');
                INSERT INTO personal_voluntario (id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje) VALUES (1,'100','Fixture','Director','0','Directora','unused');
                INSERT INTO parametro_sistema (id) VALUES (1);
                INSERT INTO infante (id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento,estado_expediente) VALUES (2,1,'2','B','Fixture','2020-01-01','Activo'),(3,1,'3','C','Fixture','2020-01-01','Aspirante');
                UPDATE espacio_formativo SET cupo_disponible=0 WHERE id_espacio=1;
                INSERT INTO espacio_formativo (id_espacio,nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible) VALUES (2,'Destino','Salita Maternal','Tarde',1,1);
                INSERT INTO matricula (id_matricula,id_infante,id_espacio,ciclo_lectivo,fecha_alta,estado_matricula) VALUES (2,2,1,2026,'2026-01-02','Vigente');
                INSERT INTO lista_espera (id_infante,id_espacio_solicitado,estado_espera) VALUES (3,1,'En Cola FIFO')");
            $snapshot=static function(PDO $db): array {
                $state=[];
                foreach (['matricula','infante','espacio_formativo','lista_espera','log_auditoria'] as $table) $state[$table]=$db->query('SELECT * FROM `'.$table.'` ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
                return $state;
            };
            $pair=static function(array $operations) use ($db,$admin,$name,$assert): array {
                $children=[];
                $db->beginTransaction();
                $db->query('SELECT id_voluntario FROM personal_voluntario WHERE id_usuario=1 FOR UPDATE')->fetchAll();
                try {
                    $ids=[];
                    foreach ($operations as $operation) {
                        $p=proc_open([PHP_BINARY,__FILE__,'--native-worker',$name,$operation],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
                        $children[]=[$p,$pipes]; stream_set_timeout($pipes[1],15);
                        $ready=trim((string)fgets($pipes[1]));
                        if (!preg_match('/^READY ([0-9]+)$/D',$ready,$m)) throw new RuntimeException('Worker not ready');
                        $ids[]=(int)$m[1];
                    }
                    foreach ($children as [$p,$pipes]) { fwrite($pipes[0],"GO\n"); fflush($pipes[0]); }
                    $deadline=microtime(true)+6;
                    do {
                        $waiting=(int)$admin->query('SELECT COUNT(DISTINCT t.PROCESSLIST_ID) FROM performance_schema.data_lock_waits w JOIN performance_schema.threads t ON t.THREAD_ID=w.REQUESTING_THREAD_ID WHERE t.PROCESSLIST_ID IN ('.implode(',',$ids).')')->fetchColumn();
                        if ($waiting===2) break;
                        usleep(10000);
                    } while (microtime(true)<$deadline);
                    $db->commit(); $assert($waiting===2,'two workers overlap on InnoDB barrier locks');
                    $results=[];
                    foreach ($children as [$p,$pipes]) {
                        fclose($pipes[0]); $stdout=stream_get_contents($pipes[1]); $stderr=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit=proc_close($p);
                        echo 'WORKER exit='.$exit.' stderr='.json_encode($stderr).' stdout='.trim($stdout)."\n";
                        $assert($exit===0 && $stderr==='','worker transport clean');
                        $results[]=json_decode(trim($stdout),true,512,JSON_THROW_ON_ERROR);
                    }
                    $children=[]; return $results;
                } finally {
                    if ($db->inTransaction()) $db->rollBack();
                    foreach ($children as [$p,$pipes]) { proc_terminate($p); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($p); }
                }
            };
            $results=$pair(['transfer1','transfer2']); $after=$snapshot($db);
            $outcomes=array_column($results,'outcome'); sort($outcomes);
            $assert($outcomes===['denied','ok'] && count($after['matricula'])===3 && (int)$after['espacio_formativo'][1]['cupo_disponible']===0 && count($after['log_auditoria'])===1,'competing transfers one success one capacity denial one enrollment debit audit');
            $assert((int)$after['espacio_formativo'][0]['cupo_disponible']===1 && $after['lista_espera'][0]['estado_espera']==='Vacante Notificada' && $after['matricula'][0]['fecha_alta']==='2026-01-01' && $after['matricula'][1]['fecha_alta']==='2026-01-02','release FIFO reservation no physical double debit preserves dates');
            // Both workers select the same still-active origin, determined by outcome.
            $remaining=$after['matricula'][0]['estado_matricula']==='Vigente' ? 1 : 2;
            if ($remaining!==1) {
                echo "NATIVE_LIMIT duplicate archival pair requires worker for origin2; not executed\n";
            } else {
                $results=$pair(['archive','archive']); $after=$snapshot($db);
                $outcomes=array_column($results,'outcome'); sort($outcomes);
                $assert($outcomes===['denied','ok'] && count($after['log_auditoria'])===2 && (int)$after['espacio_formativo'][0]['cupo_disponible']===2,'duplicate archives single release and audit');
            }
            $model=new InfantBatch($db);
            $before=$snapshot($db); $db->beginTransaction(); $creator=new InfantMatriculation($db); $denied=false;
            try { $creator->createInTransaction(3,2,2026,date('Y-m-d'),[],0); } catch (UnexpectedValueException $e) { $denied=true; }
            $assert($denied && $db->inTransaction(),'native new core actor denied retains caller transaction'); $db->rollBack();
            $assert($snapshot($db)===$before,'native core rejection no row effects');
            $db->exec("CREATE TRIGGER fixture_audit_failure BEFORE INSERT ON log_auditoria FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture audit failure'");
            $inactive=(int)$db->query("SELECT id_matricula FROM matricula WHERE estado_matricula='Inactiva' ORDER BY id_matricula LIMIT 1")->fetchColumn();
            $infant=(int)$db->query('SELECT id_infante FROM matricula WHERE id_matricula='.$inactive)->fetchColumn();
            // Destination origin has released seats; no other Vigente for archived child only.
            $eligible=$db->query("SELECT id_infante,MIN(id_matricula) AS id_matricula FROM matricula WHERE estado_matricula='Inactiva' AND id_infante NOT IN (SELECT id_infante FROM matricula WHERE estado_matricula='Vigente') GROUP BY id_infante LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($eligible) {
                $before=$snapshot($db); $failed=false;
                try { $model->apply(['accion'=>'reactivar','miembros'=>[$eligible['id_infante'].':'.$eligible['id_matricula']],'id_espacio'=>'1','turno'=>'Manana','ciclo'=>'2026','confirmar'=>'1'],1); } catch (PDOException $e) { $failed=true; }
                $assert($failed && $snapshot($db)===$before,'native reactivation audit failure rolls back all row effects');
            } else echo "NATIVE_LIMIT audit rollback no eligible archived child\n";
            echo 'AUTO_INCREMENT_OBSERVED '.json_encode($db->query("SELECT table_name,auto_increment FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('matricula','log_auditoria') ORDER BY table_name")->fetchAll(PDO::FETCH_ASSOC))."\n";
            echo "NATIVE_LIMIT Unicode255/256 and extracted guard synthetic rejection not executed; trigger retained\n";
        }
    } finally {
        echo 'LIVE_COUNT_HASH before='.$beforeLive.' after='.$aggregate($admin)."\n";
        echo 'PARENT_RETAINED_DATABASE '.$name."\n";
    }
    exit;
}
require __DIR__ . '/fixtures/infant-batch-router.php';
$count = 0;
function check(bool $ok, string $label): void { global $count; if (!$ok) throw new RuntimeException('FAIL ' . $label); $count++; echo 'PASS ' . $label . "\n"; }
$dir = sys_get_temp_dir() . '/sgiel-batch-' . bin2hex(random_bytes(8)); mkdir($dir);
$db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
batchFixture($db);
$db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Directora'),(3,'Admin'),(4,'Personal Pedagogico'); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER); INSERT INTO usuario VALUES (1,1,1),(2,4,1),(3,1,0),(4,3,1),(5,1,1),(6,2,1),(7,1,1); INSERT INTO personal_voluntario VALUES (7,7,'Directora',0)");
require_once dirname(__DIR__) . '/models/InfantBatch.php';
$router = file_get_contents(__DIR__ . '/fixtures/infant-batch-router.php');
$router = str_replace("\$root = dirname(__DIR__, 2);", '$root = ' . var_export(dirname(__DIR__),true) . ';', $router);
$router = str_replace('new DirectorPolicy($db)', 'new AdminAccessPolicy($db)', $router);
file_put_contents($dir . '/router.php', $router);
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error); $address = stream_socket_get_name($socket,false); fclose($socket);
$process = proc_open([PHP_BINARY,'-S',$address,$dir . '/router.php'], [['pipe','r'],['file',$dir . '/stdout','a'],['file',$dir . '/stderr','a']],$pipes,dirname(__DIR__), ['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(),'TMP'=>sys_get_temp_dir(),'BATCH_FIXTURE_DB'=>$dir . '/fixture.sqlite']);
function request(string $path, ?array $post = null, int $actor = 1): array {
    global $address;
    $c = curl_init('http://' . $address . $path);
    global $dir, $lastLocation;
    $lastLocation = '';
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_HTTPHEADER=>['X-Actor: ' . $actor], CURLOPT_COOKIEFILE=>$dir . '/cookies', CURLOPT_COOKIEJAR=>$dir . '/cookies', CURLOPT_HEADERFUNCTION=>static function ($ch, $header) use (&$lastLocation) { if (stripos($header, 'Location:') === 0) $lastLocation = trim(substr($header, 9)); return strlen($header); }]);
    if ($post !== null) curl_setopt($c,CURLOPT_POSTFIELDS,http_build_query($post));
    $body = curl_exec($c); if ($body === false) throw new RuntimeException(curl_error($c));
    return [curl_getinfo($c,CURLINFO_HTTP_CODE),$body];
}
function success(array $post, string $message, string $location = '/infantes'): bool {
    global $lastLocation;
    $response = request('/infantes/lote', $post);
    if ($response !== [303, ''] || $lastLocation !== $location) return false;
    [$code, $html] = request($location);
    [$againCode, $again] = request('/infantes');
    return $code === 200 && str_contains($html, '<p role="status" class="alert alert-success" style="font-weight: 700;">' . $message . '</p>') && $againCode === 200 && !str_contains($again, $message);
}
function state(): array { [$code,$body] = request('/fixture/state'); if ($code !== 200) throw new RuntimeException('Observation failed'); return json_decode($body,true,512,JSON_THROW_ON_ERROR); }
function rejected(array $post, int $code, string $message, string $label, int $actor = 1): void {
    $before = state(); check(request('/infantes/lote',$post,$actor) === [$code,$message] && state() === $before,$label . ' exact response / no rows or counters changed');
}
function postFor(string $action, array $members): array { return ['csrf'=>'fixture-csrf','accion'=>$action,'miembros'=>$members,'id_espacio'=>'2','turno'=>'Tarde','ciclo'=>'2027','motivo'=>'Egreso de cohorte','confirmar'=>'1']; }
try {
    for ($i=0;$i<100;$i++) { $s = @stream_socket_client('tcp://' . $address,$errno,$error,0.05); if ($s) { fclose($s); break; } usleep(20000); }
    $before = state(); [$code,$html] = request('/infantes/lote');
    check($code === 200 && str_contains($html,'Gestión Múltiple de Infantes en Lote') && state() === $before,'public missing batch GET flow / read-only');
    $dom = new DOMDocument(); @$dom->loadHTML($html); $xp = new DOMXPath($dom);
    check($xp->query('//input[@type="checkbox" and @name="miembros[]"]')->length === 2 && $xp->query('//input[@type="checkbox" and @name="miembros[]" and @value="1:1"]')->length === 1 && $xp->query('//input[@type="checkbox" and @name="miembros[]" and @value="2:2"]')->length === 1 && $xp->query('//input[@name="miembros[]" and @value="3:3"]')->length === 0 && $xp->query('//input[@name="csrf" and @value="fixture-csrf"]')->length === 1 && str_contains($html,'Seleccionar todos') && str_contains($html,'Resumen'),'default selection exactly two Vigente identities excludes Inactiva / action destination summary CSRF view');
    [$code,$filtered] = request('/infantes/lote?dni=00000101'); check($code === 200 && str_contains($filtered,'00000101') && !str_contains($filtered,'00000102'),'CU18 DNI filtering');
    $before=state(); [$code,$shiftHtml]=request('/infantes/lote?turno=Manana');
    $dom=new DOMDocument(); @$dom->loadHTML($shiftHtml); $xp=new DOMXPath($dom);
    check($code===200 && state()===$before && $xp->query('//input[@name="miembros[]" and @value="1:1"]')->length===1,'turno filter canonical schema without matricula.turno works before correction');
    foreach ([2,3,4] as $actor) {
        $before = state(); $denied = false;
        try { (new InfantBatch($db))->apply(postFor('baja',['1:1']),$actor); } catch (UnexpectedValueException $e) { $denied = $e->getMessage()==='Acceso denegado.'; }
        check($denied && state()===$before,'model denies non-admin or inactive actor without effects '.$actor);
    }
    foreach ([5,6,7] as $actor) {
        $probe = new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); batchFixture($probe);
        $probe->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Directora'); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER); INSERT INTO usuario VALUES (5,1,1),(6,2,1),(7,1,1); INSERT INTO personal_voluntario VALUES (7,7,'Directora',0)");
        $batch = new InfantBatch($probe, new DateTimeImmutable('2026-06-01 10:00:00'));
        check($batch->apply(postFor('trasladar',['1:1']),$actor)===1 && $batch->apply(postFor('baja',['1:4']),$actor)===1 && $batch->apply(postFor('reactivar',['1:4']),$actor)===1,'admin batch transfer archive reactivation '.$actor);
    }
    $transfer = postFor('trasladar',['1:1','2:2']);
    foreach ([2,3,4,99] as $actor) rejected($transfer,403,'Acceso denegado.','strict active Director ' . $actor,$actor);
    rejected(array_replace($transfer,['csrf'=>'wrong']),403,'Solicitud inválida.','CSRF');
    foreach ([['miembros'=>[]],['miembros'=>['1:1','1:1']],['miembros'=>['0:1']],['miembros'=>['1:2']],['accion'=>'unknown'],['turno'=>'Noche'],['id_espacio'=>'0'],['confirmar'=>'0'],['miembros'=>array_fill(0,101,'1:1')]] as $invalid) {
        rejected(array_replace($transfer,$invalid),400,'Datos de lote inválidos.','invalid selection or action');
    }
    rejected(postFor('trasladar',['1:1','3:3']),409,'El lote contiene matrículas no elegibles.','mixed inactive batch');
    rejected(array_replace($transfer,['id_espacio'=>'3','turno'=>'Manana']),409,'La salita destino solo posee 0 vacantes disponibles y usted ha seleccionado 2 infantes. Ajuste la selección o el cupo antes de continuar','insufficient zero capacity');
    rejected(array_replace($transfer,['turno'=>'Manana']),409,'El turno no corresponde a la salita destino.','foreign destination shift');
    $db->exec("INSERT INTO lista_espera VALUES (20,4,2,'Confirmada','2020-01-01',NULL,NULL,NULL),(21,5,2,'Confirmada','2020-01-01',NULL,NULL,NULL),(22,6,2,'Confirmada','2020-01-01',NULL,NULL,NULL)");
    rejected($transfer,409,'La salita destino solo posee 1 vacantes disponibles y usted ha seleccionado 2 infantes. Ajuste la selección o el cupo antes de continuar','existing destination reservations protected');
    // Fixture mutation only: expire these reservations without deleting history.
    $db->exec("UPDATE lista_espera SET estado_espera='Expirada' WHERE id_espera>=20");
    foreach (['audit','promotion'] as $failure) {
        $db->exec($failure === 'audit' ? "CREATE TRIGGER fixture_failure BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit'); END" : "CREATE TRIGGER fixture_failure BEFORE UPDATE ON lista_espera WHEN NEW.estado_espera='Vacante Notificada' BEGIN SELECT RAISE(ABORT,'promotion'); END");
        rejected($transfer,503,'Servicio temporalmente no disponible. Intentá nuevamente más tarde.',$failure . ' atomic rollback');
        $db->exec('DROP TRIGGER fixture_failure');
    }
    $transfer['return_filters'] = ['dni'=>'00000101','nombre'=>'Ana & Sol','url'=>'https://evil.invalid/'];
    $before = state(); check(success($transfer,'Se actualizaron 2 expedientes exitosamente.','/infantes?dni=00000101&nombre=Ana+%26+Sol'),'transfer exact success / local encoded return filters'); $after = state();
    $expected = $before;
    foreach ([0,1] as $i) $expected['matricula'][$i]['estado_matricula'] = 'Inactiva';
    $expected['matricula'][] = ['id_matricula'=>4,'id_infante'=>1,'id_espacio'=>2,'ciclo_lectivo'=>2026,'fecha_alta'=>'2026-06-01','estado_matricula'=>'Vigente','motivo_baja'=>null];
    $expected['matricula'][] = ['id_matricula'=>5,'id_infante'=>2,'id_espacio'=>2,'ciclo_lectivo'=>2026,'fecha_alta'=>'2026-06-01','estado_matricula'=>'Vigente','motivo_baja'=>null];
    $expected['espacio_formativo'][0]['cupo_disponible'] = 2; $expected['espacio_formativo'][1]['cupo_disponible'] = 2;
    foreach ($expected['lista_espera'] as &$row) if ($row['id_espera'] === 11) {
        $row['estado_espera']='Vacante Notificada'; $row['fecha_hora_notificacion']='2026-06-01 10:00:00'; $row['fecha_hora_vencimiento']='2026-06-03 10:00:00';
        $token = array_column($after['lista_espera'],null,'id_espera')[11]['token_confirmacion_tutor']; check(is_string($token) && preg_match('/^[a-f0-9]{32}$/D',$token) === 1,'fresh FIFO token'); $row['token_confirmacion_tutor']=$token;
    } unset($row);
    $audit = ['id'=>2,'id_usuario'=>1,'accion'=>'Lote de infantes','tabla_afectada'=>'matricula','id_registro_afectado'=>null,'detalle_cambio'=>json_encode(['accion'=>'trasladar','fecha'=>'2026-06-01 10:00:00','miembros'=>[['id_infante'=>1,'origen'=>1,'nueva'=>4],['id_infante'=>2,'origen'=>2,'nueva'=>5]],'destino'=>2,'ciclo'=>null],JSON_THROW_ON_ERROR),'ip_origen'=>'127.0.0.1'];
    $expected['log_auditoria'][]=$audit;
    foreach ($expected['sqlite_sequence'] as &$row) { if ($row['name']==='matricula') $row['seq']=5; if ($row['name']==='log_auditoria') $row['seq']=2; } unset($row);
    check($after === $expected,'transfer complete exact state / old identities dates custody / consolidated release reservation FIFO timestamp-ID tie');
    rejected($transfer,409,'El lote contiene matrículas no elegibles.','repeated transfer stale source');
    $archive = postFor('baja',['1:4','2:5']);
    rejected(postFor('baja',['1:4','3:3']),409,'El lote contiene matrículas no elegibles.','mixed archive preserves complete history');
    $db->exec("CREATE TRIGGER fixture_failure BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit'); END");
    rejected($archive,503,'Servicio temporalmente no disponible. Intentá nuevamente más tarde.','archive audit rollback');
    $db->exec('DROP TRIGGER fixture_failure');
    $before=state(); check(success($archive,'Se actualizaron 2 expedientes exitosamente.'),'archive exact success'); $after=state();
    $expected=$before; foreach ([3,4] as $i) { $expected['matricula'][$i]['estado_matricula']='Inactiva'; $expected['matricula'][$i]['motivo_baja']='Egreso de cohorte'; } foreach ([0,1] as $i) $expected['infante'][$i]['estado_expediente']='Baja Logica'; $expected['espacio_formativo'][1]['cupo_disponible']=4;
    $audit['id']=3; $audit['detalle_cambio']=json_encode(['accion'=>'baja','fecha'=>'2026-06-01 10:00:00','miembros'=>[['id_infante'=>1,'origen'=>4,'nueva'=>null],['id_infante'=>2,'origen'=>5,'nueva'=>null]],'destino'=>null,'ciclo'=>null],JSON_THROW_ON_ERROR); $expected['log_auditoria'][]=$audit;
    foreach ($expected['sqlite_sequence'] as &$row) if ($row['name']==='log_auditoria') $row['seq']=3; unset($row);
    check($after===$expected,'archive exact state / release once / no history loss'); rejected($archive,409,'El lote contiene matrículas no elegibles.','repeated archive');
    $reactivate=postFor('reactivar',['1:4','2:5']);
    $reactivate['ciclo']='2026';
    rejected(postFor('reactivar',['1:4','4:999']),400,'Datos de lote inválidos.','mixed foreign reactivation preserves complete history');
    $db->exec("CREATE TRIGGER fixture_failure BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit'); END");
    rejected(array_replace($reactivate,['ciclo'=>'2027']),503,'Servicio temporalmente no disponible. Intentá nuevamente más tarde.','reactivation audit rollback');
    $db->exec('DROP TRIGGER fixture_failure');
    rejected(array_replace($reactivate,['ciclo'=>'bad']),400,'Datos de lote inválidos.','reactivation malformed cycle');
    $before=state(); check(success($reactivate,'Se actualizaron 2 expedientes exitosamente.'),'reactivation current cycle exact success without invented future-year rule'); $after=state(); $expected=$before;
    foreach ([0,1] as $i) { $expected['infante'][$i]['estado_expediente']='Activo'; $expected['matricula'][]=['id_matricula'=>6+$i,'id_infante'=>1+$i,'id_espacio'=>2,'ciclo_lectivo'=>2026,'fecha_alta'=>'2026-06-01','estado_matricula'=>'Vigente','motivo_baja'=>null]; }
    $expected['espacio_formativo'][1]['cupo_disponible']=2;
    $audit['id']=4; $audit['detalle_cambio']=json_encode(['accion'=>'reactivar','fecha'=>'2026-06-01 10:00:00','miembros'=>[['id_infante'=>1,'origen'=>4,'nueva'=>6],['id_infante'=>2,'origen'=>5,'nueva'=>7]],'destino'=>2,'ciclo'=>2026],JSON_THROW_ON_ERROR); $expected['log_auditoria'][]=$audit;
    foreach ($expected['sqlite_sequence'] as &$row) { if ($row['name']==='matricula') $row['seq']=7; if ($row['name']==='log_auditoria') $row['seq']=4; } unset($row);
    check($after===$expected,'reactivation full state new IDs new cycle inactive history unchanged'); rejected($reactivate,409,'El lote contiene matrículas no elegibles.','no other Vigente / duplicate reactivation');
    foreach (['',str_repeat('x',256),['Egreso'],"\xFF"] as $reason) rejected(array_replace(postFor('baja',['1:6']),['motivo'=>$reason]),400,'Datos de lote inválidos.','invalid reason rejected before writes');
    require_once dirname(__DIR__) . '/models/DirectorPolicy.php';
    require_once dirname(__DIR__) . '/models/InfantMatriculation.php';
    require_once dirname(__DIR__) . '/models/VacancyReservations.php';
    $creator = new InfantMatriculation($db);
    $before = state(); $failed = false;
    try { $creator->createInTransaction(3,2,2027,'2026-06-01',[],1); } catch (LogicException $e) { $failed = true; }
    check($failed && state() === $before, 'shared core rejects absent caller transaction without effects');
    $db->beginTransaction();
    foreach ([null,0,2,3,4] as $actor) {
        $failed=false;
        try { $creator->createInTransaction(3,2,2027,'2026-06-01',[],$actor); } catch (TypeError|UnexpectedValueException $e) { $failed=true; }
        check($failed && $db->inTransaction() && state()===$before,'new core denies null or unauthorized actor without effects');
    }
    $new = $creator->createInTransaction(3,2,2027,'2026-06-01',[],1);
    check($db->inTransaction() && $new === 8, 'shared core retains caller transaction ownership');
    $db->rollBack(); check(state() === $before, 'caller rollback restores core rows and SQLite counters');
    $db->beginTransaction(); $failed = false;
    try { $creator->matriculate(3,2,2027,1); } catch (PDOException $e) { $failed = true; }
    check($failed && $db->inTransaction(), 'legacy public method rejects nesting without taking transaction ownership');
    $db->rollBack(); check(state() === $before, 'nested public rejection leaves state unchanged');
    $db->exec("INSERT INTO lista_espera VALUES (30,1,1,'Confirmada','2026-01-01',NULL,NULL,'own'); UPDATE espacio_formativo SET cupo_maximo=4,cupo_disponible=4 WHERE id_espacio=1");
    $ownTransfer=array_replace(postFor('trasladar',['1:6','2:7']),['id_espacio'=>'1','turno'=>'Manana']);
    $before=state();
    check(success($ownTransfer,'Se actualizaron 2 expedientes exitosamente.'),'own confirmed reservation batch succeeds with foreign reservations protected');
    $after=state(); $expected=$before;
    foreach ([5,6] as $i) $expected['matricula'][$i]['estado_matricula']='Inactiva';
    foreach ([1,2] as $i) $expected['matricula'][]=['id_matricula'=>7+$i,'id_infante'=>$i,'id_espacio'=>1,'ciclo_lectivo'=>2026,'fecha_alta'=>'2026-06-01','estado_matricula'=>'Vigente','motivo_baja'=>null];
    $expected['espacio_formativo'][0]['cupo_disponible']=2; $expected['espacio_formativo'][1]['cupo_disponible']=4;
    $audit['id']=5; $audit['detalle_cambio']=json_encode(['accion'=>'trasladar','fecha'=>'2026-06-01 10:00:00','miembros'=>[['id_infante'=>1,'origen'=>6,'nueva'=>8],['id_infante'=>2,'origen'=>7,'nueva'=>9]],'destino'=>1,'ciclo'=>null],JSON_THROW_ON_ERROR); $expected['log_auditoria'][]=$audit;
    foreach ($expected['sqlite_sequence'] as &$row) { if ($row['name']==='matricula') $row['seq']=9; if ($row['name']==='log_auditoria') $row['seq']=5; } unset($row);
    check($after===$expected,'own confirmed offer no double debit exact full state history and counters');
    $db->exec("INSERT INTO matricula VALUES (10,1,3,2025,'2025-01-01','Vigente',NULL)");
    $before=state(); [$code,$multiple]=request('/infantes/lote?dni=00000101');
    $dom=new DOMDocument(); @$dom->loadHTML($multiple); $xp=new DOMXPath($dom);
    check($code===200 && state()===$before && $xp->query('//input[@name="miembros[]" and @value="1:8"]')->length===1 && $xp->query('//input[@name="miembros[]" and @value="1:10"]')->length===1,'multiple active enrollments rendered once per explicit identity without duplicate search rows');
    rejected(postFor('baja',['1:8','1:10']),400,'Datos de lote inválidos.','two identities for same infant rejected atomically');
    rejected(postFor('reactivar',['1:1','3:3']),409,'El lote contiene matrículas no elegibles.','mixed reactivation with another Vigente rejected atomically');
    $before=state(); check(success(postFor('baja',['1:10']),'Se actualizaron 1 expedientes exitosamente.'),'explicit alternate active enrollment archive');
    $after=state(); $expected=$before; $expected['matricula'][9]['estado_matricula']='Inactiva'; $expected['matricula'][9]['motivo_baja']='Egreso de cohorte'; $expected['espacio_formativo'][2]['cupo_disponible']=1;
    $audit['id']=6; $audit['detalle_cambio']=json_encode(['accion'=>'baja','fecha'=>'2026-06-01 10:00:00','miembros'=>[['id_infante'=>1,'origen'=>10,'nueva'=>null]],'destino'=>null,'ciclo'=>null],JSON_THROW_ON_ERROR); $expected['log_auditoria'][]=$audit;
    foreach ($expected['sqlite_sequence'] as &$row) if ($row['name']==='log_auditoria') $row['seq']=6; unset($row);
    check($after===$expected,'only explicit enrollment archived other active identity dossier custody and histories unchanged');
    $index=file_get_contents(dirname(__DIR__) . '/index.php'); check(str_contains($index,"'infantBatch' =>") && str_contains($index,"'infantBatchSave' =>") && str_contains($index,"/models/InfantBatch.php"),'actual index loads and dispatches');
    check(file_get_contents($dir . '/stdout')==='', 'server stdout empty'); check(!preg_match('/PHP (Warning|Fatal|Notice|Parse)|Stack trace|Uncaught/',file_get_contents($dir . '/stderr')),'server stderr transport only'); echo 'CHECKS ' . $count . "\n";
} finally {
    proc_terminate($process); foreach ($pipes as $p) if (is_resource($p)) fclose($p); proc_close($process); unset($creator); $db=null;
    foreach (scandir($dir) as $f) if ($f!=='.' && $f!=='..') unlink($dir . '/' . $f); rmdir($dir);
}
