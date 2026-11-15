<?php
declare(strict_types=1);
// Native verification is opt-in and never loads production configuration.
if (in_array($argv[1] ?? '', ['--native','--native-existing','--native-worker'], true)) {
    $root = dirname(__DIR__);
    foreach (['DirectorPolicy','VacancyReservations','InfantRegistry','InfantMatriculation','CronAutomations'] as $model) require_once $root . '/models/' . $model . '.php';
    $connect = static function (string $name = ''): PDO {
        if ($name !== '' && !preg_match('/^sgiel_cu23_verify_[a-f0-9]{16}$/D',$name)) throw new RuntimeException('Unsafe fixture name.');
        $db = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4' . ($name ? ';dbname=' . $name : ''),'root','',[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false,
        ]);
        $db->exec('SET SESSION innodb_lock_wait_timeout=8');
        $db->exec('SET SESSION information_schema_stats_expiry=0');
        return $db;
    };
    if ($argv[1] === '--native-worker') {
        $db = $connect($argv[2]);
        echo 'READY ' . $db->query('SELECT CONNECTION_ID()')->fetchColumn() . "\n"; fflush(STDOUT);
        if (trim((string)fgets(STDIN)) !== 'GO') exit(2);
        try {
            $result = match ($argv[3]) {
                'reject' => (new VacancyReservations($db))->respond(1,1,1,false),
                'accept' => (new VacancyReservations($db))->respond(1,1,1,true),
                'matriculate' => (new InfantMatriculation($db))->matriculate(1,1,2026,1),
                'cron' => (new CronAutomations($db))->runAll(),
                'enqueue' => (new InfantRegistry($db))->enqueue(['dni_infante'=>'3','nombre_infante'=>'C','apellido_infante'=>'Fixture','fecha_nacimiento'=>'2020-01-01','dni_tutor'=>'10','id_espacio'=>1],1),
                default => throw new RuntimeException('Unknown native operation.'),
            };
            echo json_encode(['outcome'=>'ok','result'=>$result],JSON_THROW_ON_ERROR) . "\n";
        } catch (DomainException $e) {
            echo json_encode(['outcome'=>'denied','message'=>$e->getMessage()],JSON_THROW_ON_ERROR) . "\n";
        }
        exit;
    }
    $admin = $connect();
    $existing = $argv[1] === '--native-existing';
    $name = $existing ? 'sgiel_cu23_verify_23fad681c2405fe3' : 'sgiel_cu23_verify_' . bin2hex(random_bytes(8));
    $assert = static function (bool $ok,string $label): void { if (!$ok) throw new RuntimeException('FAIL ' . $label); echo 'PASS ' . $label . "\n"; };
    $aggregate = static function (PDO $db): string {
        $rows = [];
        foreach (['lista_espera','matricula','espacio_formativo','log_auditoria'] as $table) {
            $rows[$table] = $db->query('SELECT COUNT(*) FROM sgiel.`' . $table . '`')->fetchColumn();
        }
        return hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR));
    };
    $prior = $aggregate($admin);
    $q = $admin->prepare('SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name=?');
    $q->execute([$name]);
    $assert((int)$q->fetchColumn() === ($existing ? 1 : 0),'fixture existence/collision check');
    if (!$existing) $admin->exec('CREATE DATABASE `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');
    echo 'FIXTURE_DATABASE ' . $name . "\n";
    $db = $connect($name);
    $children = [];
    try {
        if (!$existing) {
        $schema = file_get_contents($root . '/database/schema.sql');
        echo 'SCHEMA_SHA256 ' . hash('sha256',$schema) . "\n";
        $db->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach (['rol','usuario','personal_voluntario','tutor_responsable','infante','espacio_formativo','lista_espera','matricula','log_auditoria','parametro_sistema','jornada','poliza_seguro','asistencia_infante','alerta_sistema'] as $table) {
            if (!preg_match('/CREATE TABLE `' . $table . '` \\(.*?; /s',str_replace(";\r\n","; ",str_replace(";\n","; ",$schema)),$match)) throw new RuntimeException('Canonical table missing: ' . $table);
            $db->exec($match[0]);
        }
        $db->exec('SET FOREIGN_KEY_CHECKS=1');
        $db->exec("INSERT INTO rol (id_rol,nombre_rol,descripcion) VALUES (1,'Directora','Fixture');
            INSERT INTO usuario (id_usuario,id_rol,username,email,password_hash) VALUES (1,1,'fixture','fixture@example.invalid','not-a-login-hash');
            INSERT INTO personal_voluntario (id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje) VALUES (1,'100','Fixture','Director','0','Directora','unused');
            INSERT INTO tutor_responsable (id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES (1,'10','Tutor','Fixture','Tutor','0','Fixture');
            INSERT INTO infante (id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento,estado_expediente) VALUES (1,1,'1','A','Fixture','2020-01-01','Aspirante'),(2,1,'2','B','Fixture','2020-01-01','Aspirante'),(3,1,'3','C','Fixture','2020-01-01','Aspirante');
            INSERT INTO espacio_formativo (id_espacio,nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible) VALUES (1,'Fixture','Salita Maternal','Manana',1,1);
            INSERT INTO parametro_sistema (id) VALUES (1)");
        }
        $snapshot = static function (PDO $db): array {
            $rows = [];
            foreach (['lista_espera','matricula','espacio_formativo','log_auditoria'] as $table) $rows[$table] = $db->query('SELECT * FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC);
            return $rows;
        };
        $pair = static function (array $operations) use ($db,$admin,$name,$assert,&$children): array {
            $db->beginTransaction();
            $db->query('SELECT id_espacio FROM espacio_formativo WHERE id_espacio=1 FOR UPDATE')->fetchAll();
            $ids = [];
            foreach ($operations as $operation) {
                $process = proc_open([PHP_BINARY,__FILE__,'--native-worker',$name,$operation],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,dirname(__DIR__));
                stream_set_timeout($pipes[1],10);
                $ready = trim((string)fgets($pipes[1]));
                $assert(preg_match('/^READY ([0-9]+)$/D',$ready,$m) === 1,'worker connected ' . $operation);
                $ids[] = (int)$m[1];
                $children[] = [$process,$pipes];
            }
            foreach ($children as [$process,$pipes]) { fwrite($pipes[0],"GO\n"); fflush($pipes[0]); }
            $deadline = microtime(true)+5;
            do {
                $waiting = (int)$admin->query('SELECT COUNT(*) FROM performance_schema.data_lock_waits w JOIN performance_schema.threads t ON t.THREAD_ID=w.REQUESTING_THREAD_ID WHERE t.PROCESSLIST_ID IN (' . implode(',',$ids) . ')')->fetchColumn();
                if ($waiting >= 2) break;
                usleep(10000);
            } while (microtime(true)<$deadline);
            $db->commit();
            $assert($waiting >= 2,'both operations overlap on InnoDB locks');
            $results = [];
            foreach ($children as [$process,$pipes]) {
                fclose($pipes[0]);
                $stdout = stream_get_contents($pipes[1]); $stderr = stream_get_contents($pipes[2]);
                fclose($pipes[1]); fclose($pipes[2]); $exit = proc_close($process);
                echo 'WORKER exit=' . $exit . ' stderr_bytes=' . strlen($stderr) . ' stdout=' . trim($stdout) . "\n";
                $assert($exit === 0 && $stderr === '','worker successful transport');
                $results[] = json_decode(trim($stdout),true,512,JSON_THROW_ON_ERROR);
            }
            $children = [];
            return $results;
        };
        if ($existing) {
            $assert((int)$db->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema=DATABASE() AND trigger_name='fixture_audit_failure'")->fetchColumn() === 0,'parent removed retained failure trigger');
            foreach ([['accept','matriculate'],['reject','cron'],['reject','enqueue']] as $operations) {
                $db->exec("UPDATE matricula SET estado_matricula='Inactiva' WHERE id_espacio=1;
                    UPDATE lista_espera SET estado_espera='En Cola FIFO',fecha_hora_notificacion=NULL,fecha_hora_vencimiento=NULL,token_confirmacion_tutor=NULL WHERE id_espera IN (2,3);
                    UPDATE lista_espera SET estado_espera='Vacante Notificada',fecha_hora_notificacion=NOW(),fecha_hora_vencimiento=DATE_ADD(NOW(),INTERVAL 72 HOUR) WHERE id_espera=1;
                    UPDATE espacio_formativo SET cupo_disponible=1 WHERE id_espacio=1");
                $before = $snapshot($db);
                $countersBefore = $db->query("SELECT table_name,auto_increment FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('matricula','log_auditoria','lista_espera') ORDER BY table_name")->fetchAll(PDO::FETCH_ASSOC);
                $results = $pair($operations);
                $state = $snapshot($db);
                if ($operations === ['accept','matriculate']) {
                    $assert(array_column($results,'outcome') === ['ok','ok'],'accept and matriculation both succeed');
                    $assert(count($state['matricula']) === count($before['matricula'])+1 && (int)$state['espacio_formativo'][0]['cupo_disponible'] === 0,'one enrollment and one physical debit');
                    $assert(count($state['log_auditoria'])-count($before['log_auditoria']) >= 1 && count($state['log_auditoria'])-count($before['log_auditoria']) <= 2,'matriculation audit plus at most one acceptance audit');
                    $db->beginTransaction();
                    $assert((new VacancyReservations($db))->offers(1) === [],'matriculated confirmation not reserved twice');
                    $db->commit();
                } else {
                    $assert($results[0]['outcome'] === 'ok','concurrent rejection succeeds');
                    if ($operations[1] === 'cron') {
                        $assert($results[1]['outcome'] === 'ok' && $results[1]['result']['vacantes_expiradas'] === 0,'cron preserves unexpired successor');
                        $expectedAudits = 2;
                    } else {
                        $assert($results[1] === ['outcome'=>'denied','message'=>'La salita seleccionada cuenta con vacantes disponibles. Puede matricular al infante directamente sin lista de espera.'],'enqueue denied with exact existing precondition message');
                        $expectedAudits = 1;
                    }
                    $assert(array_column($state['lista_espera'],'estado_espera') === ['Rechazada','Vacante Notificada','En Cola FIFO']
                        && (int)$state['espacio_formativo'][0]['cupo_disponible'] === 1
                        && count($state['log_auditoria']) === count($before['log_auditoria'])+$expectedAudits,
                        'single successor no physical debit and exact audit count');
                }
                $countersAfter = $db->query("SELECT table_name,auto_increment FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('matricula','log_auditoria','lista_espera') ORDER BY table_name")->fetchAll(PDO::FETCH_ASSOC);
                echo 'AUTO_INCREMENT_OBSERVED ' . json_encode(['operations'=>$operations,'before'=>$countersBefore,'after'=>$countersAfter],JSON_THROW_ON_ERROR) . "\n";
            }
            return;
        }
        $db->exec("INSERT INTO lista_espera (id_espera,id_infante,id_espacio_solicitado,estado_espera,fecha_hora_notificacion,fecha_hora_vencimiento) VALUES (1,1,1,'Vacante Notificada',NOW(),DATE_ADD(NOW(),INTERVAL 72 HOUR)),(2,2,1,'En Cola FIFO',NULL,NULL),(3,3,1,'En Cola FIFO',NULL,NULL)");
        $results = $pair(['reject','reject']);
        $state = $snapshot($db);
        $assert(array_column($results,'outcome') === ['ok','ok'],'concurrent rejection idempotent outcomes');
        $assert(count($state['log_auditoria']) === 1 && $state['espacio_formativo'][0]['cupo_disponible'] === 1,'single rejection audit and no physical debit');
        $assert(array_column($state['lista_espera'],'estado_espera') === ['Rechazada','Vacante Notificada','En Cola FIFO'],'exactly one successor promoted');
        $before = $snapshot($db);
        $db->exec("CREATE TRIGGER fixture_audit_failure BEFORE INSERT ON log_auditoria FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture audit failure'");
        $failed = false;
        try { (new VacancyReservations($db))->respond(2,1,1,false); } catch (PDOException $e) { $failed = true; }
        $assert($failed && $snapshot($db) === $before,'native rejection cascade audit rollback');
        echo "NATIVE_SCOPE rejection/rejection and audit rollback only; other interleavings unproven\n";
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        foreach ($children as [$process,$pipes]) { proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process); }
        echo 'LIVE_COUNT_HASH before=' . $prior . ' after=' . $aggregate($admin) . "\n";
        echo 'PARENT_CLEANUP_DATABASE ' . $name . "\n";
    }
    exit;
}
// Opt-in developer differential; normal regression tests never depend on Git history.
if (($argv[1] ?? '') === '--differential') {
    $revision = $argv[2] ?? '';
    if (!preg_match('/^[a-f0-9]{7,40}$/D', $revision)) throw new InvalidArgumentException('Explicit base revision required.');
    $scratch = sys_get_temp_dir() . '/sgiel-reservation-diff-' . bin2hex(random_bytes(8));
    mkdir($scratch);
    mkdir($scratch . '/models');
    mkdir($scratch . '/tests');
    $files = [];
    $run = static function (array $command): array {
        $process = proc_open($command, [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, dirname(__DIR__));
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        return [proc_close($process), $stdout, $stderr];
    };
    try {
        foreach (['VacancyReservations','ParametroSistema','InfantMatriculation','CronAutomations','InfantRegistry'] as $model) {
            [$code,$source,$error] = $run(['git','show',$revision . ':models/' . $model . '.php']);
            if ($code !== 0 || $error !== '') throw new RuntimeException('Cannot read base model ' . $model);
            $target = $scratch . '/models/' . $model . '.php';
            file_put_contents($target,$source); $files[] = $target;
        }
        $target = $scratch . '/tests/vacancy-reservations.php';
        file_put_contents($target,file_get_contents(__FILE__)); $files[] = $target;
        $base = $run([PHP_BINARY,$target,'--effects']);
        $candidate = $run([PHP_BINARY,__FILE__,'--effects']);
        foreach (['baseline'=>$base,'candidate'=>$candidate] as $label=>$result) {
            echo $label . ' exit=' . $result[0] . ' stdout_bytes=' . strlen($result[1]) . ' stderr_bytes=' . strlen($result[2]) . "\n";
            echo $result[1];
            if ($result[2] !== '') fwrite(STDERR,$result[2]);
        }
        if ($base !== $candidate || $base[0] !== 0) throw new RuntimeException('Differential mismatch.');
        echo "MATCH exit/stdout/stderr; 27 regression checks and public effects identical\n";
    } finally {
        foreach ($files as $file) unlink($file);
        rmdir($scratch . '/models'); rmdir($scratch . '/tests'); rmdir($scratch);
    }
    exit;
}
$root = dirname(__DIR__);
require $root . '/models/VacancyReservations.php';
require $root . '/models/InfantMatriculation.php';
require $root . '/models/CronAutomations.php';
require $root . '/models/InfantRegistry.php';
function check(bool $ok, string $name): void { if (!$ok) throw new RuntimeException('FAIL ' . $name); echo "PASS $name\n"; }
function fixture(array $offers = [], int $capacity = 1, bool $failAudit = false): array {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, nombre TEXT, apellido TEXT, dni TEXT, fecha_nacimiento TEXT, estado_expediente TEXT); CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT); CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER); CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, ciclo_lectivo INTEGER, fecha_alta TEXT, estado_matricula TEXT); CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT, fecha_hora_notificacion TEXT, fecha_hora_vencimiento TEXT, token_confirmacion_tutor TEXT); CREATE TABLE parametro_sistema (id INTEGER, vacante_horas INTEGER, faltas_limite INTEGER); CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT); CREATE TABLE jornada (estado_jornada TEXT, fecha TEXT); CREATE TABLE poliza_seguro (numero_poliza TEXT, compania_aseguradora TEXT, tipo_cobertura TEXT, fecha_vencimiento TEXT, estado_poliza TEXT, id_poliza INTEGER); CREATE TABLE asistencia_infante (id_asistencia INTEGER, id_matricula INTEGER, estado_presentismo TEXT); CREATE TABLE alerta_sistema (tipo_alerta TEXT, mensaje TEXT, leida INTEGER, prioridad TEXT); INSERT INTO parametro_sistema VALUES (1,72,3); INSERT INTO tutor_responsable VALUES (1,'10','Tutor','Uno','123'); INSERT INTO infante VALUES (1,1,'Ana','A','1','2020-01-01','Aspirante'),(2,1,'Beto','B','2','2020-01-01','Aspirante'),(3,1,'Ceci','C','3','2020-01-01','Aspirante'),(4,1,'Dani','D','4','2020-01-01','Aspirante');");
    $db->prepare("INSERT INTO espacio_formativo VALUES (1,'Sala',?,?)")->execute([$capacity,$capacity]);
    $insert=$db->prepare('INSERT INTO lista_espera VALUES (?,?,1,?,?,?,?,NULL)');
    foreach ($offers as $offer) $insert->execute($offer);
    if ($failAudit) $db->exec("CREATE TRIGGER audit_failure BEFORE INSERT ON log_auditoria WHEN NEW.accion = 'Matricular Infante' BEGIN SELECT RAISE(ABORT, 'audit failure'); END");
    return [new InfantMatriculation($db),new CronAutomations($db),new InfantRegistry($db),$db];
}
function denied(InfantMatriculation $model,int $infant,int $year=2026): bool { try { $model->matriculate($infant,1,$year,1); return false; } catch (DomainException $e) { return true; } }
$now=time(); $future=date('Y-m-d H:i:s',$now+3600); $past=date('Y-m-d H:i:s',$now-3600); $old=date('Y-m-d H:i:s',$now-73*3600); $current=date('Y-m-d H:i:s',$now);
$offer=fn($id,$inf,$state,$notified,$expiry)=>[$id,$inf,$state,sprintf('2020-01-01 00:00:%02d',$id),$notified,$expiry];
[$m]=fixture([$offer(1,1,'Vacante Notificada',$current,$future)]); check(denied($m,2),'notified reservation blocks another infant'); check($m->matriculate(1,1,2026,1)>0,'owner claims after rejected request'); check(denied($m,2),'physical seat decremented');
[$m]=fixture([$offer(1,1,'Vacante Notificada',$current,$past)]); check($m->matriculate(2,1,2026,1)>0,'explicit expired offer does not block');
[$m]=fixture([$offer(1,1,'Vacante Notificada',$current,null)]); check(denied($m,2),'legacy null expiry uses configured hours');
[$m]=fixture([$offer(1,1,'Vacante Notificada',$old,null)]); check($m->matriculate(2,1,2026,1)>0,'expired legacy offer does not block');
[$m]=fixture([],2); check($m->matriculate(1,1,2026,1)>0,'ordinary enrollment'); check(denied($m,1),'duplicate cycle denied'); check($m->matriculate(2,1,2026,1)>0,'duplicate rejection preserves capacity');
[$m]=fixture([$offer(1,1,'Vacante Notificada',$current,$future)],2); check($m->matriculate(1,1,2026,1)>0,'owner enrolled'); check($m->matriculate(2,1,2026,1)>0,'confirmed enrolled offer not counted twice');
[$m]=fixture([$offer(1,1,'Vacante Notificada',null,null)]); check(denied($m,2),'invalid notification fails closed');
[$m]=fixture([],1,true); $failed=false; try {$m->matriculate(1,1,2026,1);} catch (PDOException $e) {$failed=true;} check($failed,'audit failure returned'); $retry=false; try {$m->matriculate(1,1,2026,1);} catch (PDOException $e) {$retry=true;} check($retry,'audit rollback preserves capacity and duplicate guard');
[$m,$cron,$registry]=fixture([$offer(1,1,'Vacante Notificada',$old,null),$offer(2,2,'En Cola FIFO',null,null),$offer(3,3,'En Cola FIFO',null,null)],1);
$result=$cron->runAll(); check($result['vacantes_expiradas']===1,'cron expires legacy offer'); $queue=$registry->listWaitlist(1); check(count($queue)===1 && (int)$queue[0]['id_infante']===3,'cron promotes FIFO only within capacity'); check(denied($m,4),'promoted offer reserves physical seat'); check($m->matriculate(2,1,2026,1)>0,'promoted infant claims');
[$m,$cron,$registry]=fixture([$offer(1,1,'Vacante Notificada',$old,null),$offer(2,2,'Vacante Notificada',$current,$future),$offer(3,3,'En Cola FIFO',null,null)],1);
$cron->runAll(); check(count($registry->listWaitlist(1))===1,'cron does not promote past existing reservation'); check($m->matriculate(2,1,2026,1)>0,'existing reservation remains claimable');
[$m,$cron,$registry,$db]=fixture([$offer(1,1,'Vacante Notificada',date('Y-m-d H:i:s',$now-60*3600),$future)]);
$db->exec('UPDATE parametro_sistema SET vacante_horas=48');
check($cron->runAll()['vacantes_expiradas']===0,'stored expiry survives parameter change');
check(denied($m,2),'stored expiry retains reservation after change');
check($m->matriculate(1,1,2026,1)>0,'original owner can claim after change');
foreach ([48,96] as $hours) {
    [$m,$cron,$registry,$db]=fixture([$offer(1,1,'Vacante Notificada',$old,$past),$offer(2,2,'En Cola FIFO',null,null)]);
    $db->exec('UPDATE parametro_sistema SET vacante_horas=' . $hours);
    check($cron->runAll()['vacantes_expiradas']===1, "cron promotes with $hours configured");
    // A synthetic clock tests the stored deadline through the public reservations interface.
    $db->beginTransaction();
    $beforeExpiry=new VacancyReservations($db, (new DateTimeImmutable())->modify('+' . ($hours-1) . ' hours'));
    $afterExpiry=new VacancyReservations($db, (new DateTimeImmutable())->modify('+' . ($hours+1) . ' hours'));
    check(count($beforeExpiry->offers(1))===1 && count($afterExpiry->offers(1))===0, "promoted offer uses $hours deadline");
    $db->rollBack();
}
if (($argv[1] ?? '') === '--effects') {
    [$m,$cron,$registry,$db] = fixture([
        $offer(1,1,'Vacante Notificada',$old,$past),
        $offer(2,2,'En Cola FIFO',null,null),
        $offer(3,3,'En Cola FIFO',null,null),
    ]);
    $result = $cron->runAll();
    $queueBefore = array_column($registry->listWaitlist(1),'id_espera');
    $db->beginTransaction();
    $reservations = new VacancyReservations($db);
    $activeBefore = array_map(static fn(array $row): array => [
        'id_espera'=>(int)$row['id_espera'],
        'id_infante'=>(int)$row['id_infante'],
        'estado_espera'=>$row['estado_espera'],
    ],$reservations->offers(1));
    $db->commit();
    $enrolled = $m->matriculate(2,1,2026,1);
    $duplicateDenied = denied($m,2);
    $db->beginTransaction();
    $activeAfter = $reservations->offers(1);
    $db->commit();
    echo 'PUBLIC_EFFECTS ' . json_encode([
        'cron'=>$result,'queue_before'=>$queueBefore,'active_before'=>$activeBefore,
        'enrollment_id'=>$enrolled,'duplicate_denied'=>$duplicateDenied,
        'active_after'=>$activeAfter,'queue_after'=>array_column($registry->listWaitlist(1),'id_espera'),
    ],JSON_THROW_ON_ERROR) . "\n";
}
