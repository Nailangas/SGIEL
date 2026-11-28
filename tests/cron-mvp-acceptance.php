<?php
declare(strict_types=1);
/** T12 acceptance only: php tests/cron-mvp-acceptance.php
 * Synthetic SQLite memory only; no bootstrap/configuration, scheduler or external I/O.
 * Existing behavior is exercised through public CronAutomations/VacancyReservations APIs.
 */
require_once dirname(__DIR__) . '/models/CronAutomations.php';
require_once dirname(__DIR__) . '/models/VacancyReservations.php';
date_default_timezone_set('UTC');
$checks = 0;
function checkCron(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    ++$checks;
    echo "PASS $label\n";
}
function cronFixture(): PDO
{
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, vacante_horas INTEGER, faltas_limite INTEGER, alerta_seguro_dias INTEGER, manana_fin TEXT, tarde_fin TEXT);
    INSERT INTO parametro_sistema VALUES (1,72,3,7,'13:00:00','18:00:00');
        CREATE TABLE jornada (id INTEGER PRIMARY KEY AUTOINCREMENT, estado_jornada TEXT, fecha TEXT);
        CREATE TABLE poliza_seguro (id_poliza INTEGER PRIMARY KEY AUTOINCREMENT, numero_poliza TEXT, compania_aseguradora TEXT, tipo_cobertura TEXT, fecha_vencimiento TEXT, estado_poliza TEXT);
        CREATE TABLE alerta_sistema (id INTEGER PRIMARY KEY AUTOINCREMENT, tipo_alerta TEXT, prioridad TEXT, mensaje TEXT, leida INTEGER DEFAULT 0, id_infante_apto INTEGER, id_espacio_alerta INTEGER, fecha_alerta TEXT, turno_alerta TEXT);
        CREATE TABLE log_auditoria (id INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
        CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, cupo_disponible INTEGER, activo INTEGER);
        CREATE TABLE asignacion_sala_turno (id INTEGER PRIMARY KEY, id_espacio INTEGER, turno TEXT, fecha_asignacion TEXT);
        CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, nombre TEXT, apellido TEXT, estado_expediente TEXT);
        CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY, id_infante INTEGER);
        CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY, id_ficha INTEGER, fecha_vencimiento TEXT);
        CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT);
        CREATE TABLE asistencia_infante (id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT, id_matricula INTEGER, estado_presentismo TEXT);
        CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT, fecha_hora_notificacion TEXT, fecha_hora_vencimiento TEXT, token_confirmacion_tutor TEXT);
        INSERT INTO espacio_formativo VALUES (1,'Sala sintética',2,1);");
    return $db;
}
/** Complete observable fixture state, including generated IDs/counters and all audit columns. */
function cronState(PDO $db): array
{
    $state = [];
    foreach (['parametro_sistema','jornada','poliza_seguro','alerta_sistema','log_auditoria','espacio_formativo','infante','matricula','asistencia_infante','lista_espera','sqlite_sequence'] as $table) {
        $columns = $table === 'alerta_sistema'
            ? 'id,tipo_alerta,prioridad,mensaje,leida'
            : '*';
        $state[$table] = $db->query('SELECT ' . $columns . ' FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
function cronPolicy(PDO $db, int $id, int $offset, string $status = 'Vigente'): void
{
    $db->prepare('INSERT INTO poliza_seguro VALUES (?,?,\'Fixture\',\'Salud\',?,?)')
        ->execute([$id,'P'.$id,date('Y-m-d', strtotime("$offset days")),$status]);
}
function cronMessage(int $id, int $offset): string
{
    return 'Vencimiento Seguro EBY: Póliza P'.$id.' (Salud) vence el '.date('Y-m-d',strtotime("$offset days")).'.';
}
/** Exact model response and no emitted output; HTTP status is inapplicable to this CLI model API. */
function cronReject(PDO $db, callable $call, string $class, string $message, string $code, string $label): void
{
    $before = cronState($db);
    ob_start();
    $caught = null;
    try { $call(); } catch (Throwable $e) { $caught = $e; }
    $output = ob_get_clean();
    checkCron($caught !== null && get_class($caught) === $class && $caught->getMessage() === $message
        && (string)$caught->getCode() === $code && $output === '' && !$db->inTransaction()
        && cronState($db) === $before, $label);
}
function cronQueue(PDO $db): void
{
    $insert = $db->prepare('INSERT INTO lista_espera VALUES (?,?,1,?,?,?,?,?)');
    $now = time();
    $stamp = static fn(int $delta): string => date('Y-m-d H:i:s',$now+$delta);
    // Two expired reservations: explicit and legacy deadline. One live reservation.
    foreach ([
        [1,1,'Vacante Notificada','2020-01-01 00:00:00',$stamp(-3600),$stamp(-1),'old-1'],
        [2,2,'Vacante Notificada','2020-01-02 00:00:00',$stamp(-73*3600),null,'old-2'],
        [3,3,'Vacante Notificada','2020-01-03 00:00:00',$stamp(-3600),$stamp(3600),'live'],
        // Same inscription date: lower ID wins, regardless of insertion order.
        [5,5,'En Cola FIFO','2020-02-01 00:00:00',null,null,null],
        [4,4,'En Cola FIFO','2020-02-01 00:00:00',null,null,null],
        [6,6,'En Cola FIFO','2020-03-01 00:00:00',null,null,null],
        [7,7,'Confirmada','2020-01-01 00:00:00',$stamp(-3600),$stamp(-1),'confirmed'],
        [8,8,'Vacante Notificada','2020-01-01 00:00:00',$stamp(-3600),$stamp(-1),'enrolled'],
    ] as $row) $insert->execute($row);
    $db->exec("INSERT INTO matricula (id_infante,id_espacio,estado_matricula) VALUES (8,1,'Vigente');
        INSERT INTO infante VALUES (1,'Sintético','Uno','Activo');
        UPDATE espacio_formativo SET cupo_disponible=3");
}
function cronAudit(int $id, array $counts): array
{
    return ['id'=>$id,'id_usuario'=>1,'accion'=>'Ejecutar Cronjob Nocturno','tabla_afectada'=>'sistema',
        'id_registro_afectado'=>0,'detalle_cambio'=>json_encode($counts,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'ip_origen'=>'127.0.0.1'];
}
$day = date('Y-m-d');
try {
    $db = cronFixture(); $cron = new CronAutomations($db);
    $insert = $db->prepare('INSERT INTO jornada (estado_jornada,fecha) VALUES (?,?)');
    foreach ([['Abierta',-1],['Abierta',0],['Abierta',1],['Cerrada',-1],['Regularizada',0],['Inconclusa',-1]] as [$state,$offset]) {
        $insert->execute([$state,date('Y-m-d',strtotime("$offset days"))]);
    }
    $before = cronState($db); $expected = $before;
    $expected['jornada'][0]['estado_jornada'] = $expected['jornada'][1]['estado_jornada'] = 'Inconclusa';
    checkCron($cron->closeOrphanJornadas() === 2 && cronState($db) === $expected,
        'CU40 yesterday/today inclusive, future excluded; closed/regularized preserved; all effects exact');
    checkCron($cron->closeOrphanJornadas() === 0 && cronState($db) === $expected,'CU40 repeat zero and complete state unchanged');

    foreach ([1,7,14,365] as $days) {
        $db = cronFixture(); $cron = new CronAutomations($db);
        $db->exec('UPDATE parametro_sistema SET alerta_seguro_dias='.$days);
        foreach ([-1,0,$days,$days+1] as $index=>$offset) cronPolicy($db,$index+1,$offset);
        cronPolicy($db,5,-1,'Vencida'); cronPolicy($db,6,0,'Proxima a Vencer');
        $before = cronState($db); $expected = $before;
        foreach (['Vencida','Proxima a Vencer','Proxima a Vencer'] as $index=>$status) $expected['poliza_seguro'][$index]['estado_poliza']=$status;
        foreach ([-1,0,$days] as $index=>$offset) $expected['alerta_sistema'][] = ['id'=>$index+1,'tipo_alerta'=>'Vencimiento Seguro EBY','prioridad'=>'Critica','mensaje'=>cronMessage($index+1,$offset),'leida'=>0];
        $expected['sqlite_sequence'][]=['name'=>'alerta_sistema','seq'=>3];
        checkCron($cron->checkExpiringPoliciesAndMedicals() === 3 && cronState($db) === $expected,"CU38 threshold $days inclusive/status/exact alerts; outside and non-Vigente unchanged");
        checkCron($cron->checkExpiringPoliciesAndMedicals() === 0 && cronState($db) === $expected,"CU38 threshold $days repeat returns zero without effects");
    }
    foreach ([0,1] as $read) {
        $db=cronFixture(); $cron=new CronAutomations($db); cronPolicy($db,1,0);
        $db->prepare('INSERT INTO alerta_sistema (tipo_alerta,prioridad,mensaje,leida) VALUES (\'Vencimiento Seguro EBY\',\'Critica\',?,?)')->execute([cronMessage(1,0),$read]);
        $expected=cronState($db); $expected['poliza_seguro'][0]['estado_poliza']='Proxima a Vencer';
        if ($read === 1) {
            $expected['alerta_sistema'][]=['id'=>2,'tipo_alerta'=>'Vencimiento Seguro EBY','prioridad'=>'Critica','mensaje'=>cronMessage(1,0),'leida'=>0];
            $expected['sqlite_sequence'][1]['seq']=2;
        }
        checkCron($cron->checkExpiringPoliciesAndMedicals() === $read && cronState($db) === $expected,"CU38 existing alert leida=$read exact deduplication contract");
        checkCron($cron->checkExpiringPoliciesAndMedicals() === 0 && cronState($db) === $expected,"CU38 deduplication leida=$read unchanged repeat");
    }
    $db=cronFixture(); $cron=new CronAutomations($db);
    cronPolicy($db,1,-1,'Proxima a Vencer'); cronPolicy($db,2,0,'Proxima a Vencer');
    $expected=cronState($db);
    $expected['poliza_seguro'][0]['estado_poliza']='Vencida';
    $expected['alerta_sistema'][]=['id'=>1,'tipo_alerta'=>'Vencimiento Seguro EBY','prioridad'=>'Critica','mensaje'=>cronMessage(1,-1),'leida'=>0];
    $expected['sqlite_sequence'][]=['name'=>'alerta_sistema','seq'=>1];
    checkCron($cron->checkExpiringPoliciesAndMedicals() === 1 && cronState($db) === $expected,'CU38 overdue Proxima a Vencer transitions to Vencida; due-today stays Proxima a Vencer');
    checkCron($cron->checkExpiringPoliciesAndMedicals() === 0 && cronState($db) === $expected,'CU38 overdue Proxima a Vencer repeat returns zero');
    foreach (['0','366','-1','bad','1.5',''] as $bad) {
        $db=cronFixture(); $cron=new CronAutomations($db);
        $db->prepare('UPDATE parametro_sistema SET alerta_seguro_dias=?')->execute([$bad]);
        cronReject($db,fn()=>$cron->checkExpiringPoliciesAndMedicals(),RuntimeException::class,'Invalid insurance alert setting.','0','CU38 invalid '.json_encode($bad).' exact rejection/no effects');
    }
    $db=cronFixture(); $db->exec('DELETE FROM parametro_sistema'); $cron=new CronAutomations($db);
    cronReject($db,fn()=>$cron->checkExpiringPoliciesAndMedicals(),RuntimeException::class,'System settings missing.','0','CU38 missing settings exact rejection/no effects');

    $db=cronFixture(); cronQueue($db); $cron=new CronAutomations($db);
    cronReject($db,fn()=>$cron->expireWaitlistVacancies(),LogicException::class,'Se requiere una transacción activa.','0','CU41 transaction required/no output/all state unchanged');
    $before=cronState($db); $db->beginTransaction(); $lower=time();
    checkCron($cron->expireWaitlistVacancies() === 2,'CU41 explicit and legacy expired count');
    $upper=time(); $after=cronState($db); $expected=$before;
    $expected['lista_espera'][0]['estado_espera']=$expected['lista_espera'][1]['estado_espera']='Expirada';
    // State ordered by primary key; id4 must win the FIFO tie, while id5 remains queued.
    $promoted=$after['lista_espera'][3];
    $notified=strtotime($promoted['fecha_hora_notificacion']);
    checkCron($promoted['id_espera']===4 && $promoted['estado_espera']==='Vacante Notificada'
        && $notified >= $lower && $notified <= $upper
        && strtotime($promoted['fecha_hora_vencimiento'])===$notified+72*3600
        && preg_match('/^[a-f0-9]{32}$/D',$promoted['token_confirmacion_tutor'])===1,'CU41 FIFO tie, notification time, configured deadline and token');
    $expected['lista_espera'][3]=$promoted;
    checkCron($after===$expected,'CU41 only two expirations/one promotion; live/confirmed/enrolled/physical capacity/audit/counters preserved');
    $db->commit(); $db->beginTransaction();
    checkCron($cron->expireWaitlistVacancies()===0 && cronState($db)===$expected,'CU41 repeat zero and complete state unchanged');
    $db->commit();
    // Exact deadline semantics through public helper clock, without replacing the cron dependency.
    $db->beginTransaction();
    $expiry=new DateTimeImmutable($promoted['fecha_hora_vencimiento']);
    $prior=new VacancyReservations($db,$expiry->modify('-1 second'));
    $at=new VacancyReservations($db,$expiry);
    checkCron(in_array(4,array_column($prior->offers(1),'id_espera')) && !in_array(4,array_column($at->offers(1),'id_espera')),'CU41 deadline active one second before, expired at equality');
    $db->rollBack();

    // runAll bounded integration: CU39 has no attendance rows and no policy inference.
    $db=cronFixture(); cronQueue($db); $cron=new CronAutomations($db);
    $db->exec("INSERT INTO jornada (estado_jornada,fecha) VALUES ('Abierta','2000-01-01')");
    cronPolicy($db,1,0);
    $before=cronState($db);
    $counts=['cu40_inconclusas'=>1,'cu38_seguros_alertas'=>1,'cu50_aptos_vencidos_alertas'=>0,'cu51_omisiones_asistencia_alertas'=>0,'cu39_inasistencias_alertas'=>0,'cu41_vacantes_expiradas'=>2];
    checkCron($cron->runAll()===['inconclusas_marcadas'=>1,'alertas_seguros'=>1,'alertas_aptos_vencidos'=>0,'alertas_asistencia_incompleta'=>0,'alertas_inasistencias'=>0,'vacantes_expiradas'=>2] && !$db->inTransaction(),'runAll exact result/committed transaction with empty CU39/CU50/CU51 input');
    $after=cronState($db);
    checkCron($after['log_auditoria']===[cronAudit(1,$counts)],'runAll exact audit payload and actor');
    $expected=$after; $expected['log_auditoria'][]=cronAudit(2,array_fill_keys(array_keys($counts),0));
    foreach ($expected['sqlite_sequence'] as &$sequence) if ($sequence['name']==='log_auditoria') $sequence['seq']=2;
    unset($sequence);
    checkCron($cron->runAll()===['inconclusas_marcadas'=>0,'alertas_seguros'=>0,'alertas_aptos_vencidos'=>0,'alertas_asistencia_incompleta'=>0,'alertas_inasistencias'=>0,'vacantes_expiradas'=>0]
        && cronState($db)===$expected,'runAll repeat: only second execution audit/counter changes, no duplicate business effects');

    foreach (['promotion','audit','notification','expiry','hours','space','insurance'] as $failure) {
        $db=cronFixture(); cronQueue($db); $cron=new CronAutomations($db);
        $db->exec("INSERT INTO jornada (estado_jornada,fecha) VALUES ('Abierta','2000-01-01')"); cronPolicy($db,1,0);
        $class=PDOException::class; $code='23000';
        if ($failure==='promotion' || $failure==='audit') {
            $table=$failure==='promotion'?'lista_espera':'log_auditoria';
            $event=$failure==='promotion'?"UPDATE ON lista_espera WHEN NEW.id_espera=4 AND NEW.estado_espera='Vacante Notificada'":"INSERT ON log_auditoria";
            $db->exec("CREATE TRIGGER fixture_failure BEFORE $event BEGIN SELECT RAISE(ABORT,'fixture $failure failure'); END");
            $message="SQLSTATE[23000]: Integrity constraint violation: 19 fixture $failure failure";
        } else {
            $class= $failure==='notification' || $failure==='expiry' ? DomainException::class : RuntimeException::class; $code='0';
            if ($failure==='notification') { $db->exec("UPDATE lista_espera SET fecha_hora_notificacion='invalid' WHERE id_espera=3"); $message='La salita tiene una reserva con fecha de notificación inválida; requiere revisión.'; }
            if ($failure==='expiry') { $db->exec("UPDATE lista_espera SET fecha_hora_vencimiento='invalid' WHERE id_espera=3"); $message='La salita tiene una reserva con vencimiento inválido; requiere revisión.'; }
            if ($failure==='hours') { $db->exec('UPDATE parametro_sistema SET vacante_horas=0'); $message='Plazo de vacantes inválido.'; }
            if ($failure==='space') { $db->exec('UPDATE lista_espera SET id_espacio_solicitado=99'); $message='Salita no encontrada.'; }
            if ($failure==='insurance') { $db->exec('UPDATE parametro_sistema SET alerta_seguro_dias=0'); $message='Invalid insurance alert setting.'; }
        }
        cronReject($db,fn()=>$cron->runAll(),$class,$message,$code,"runAll $failure failure exact exception/output; rollback all effects/audit/counters");
    }
    checkCron(date('Y-m-d')===$day,'calendar stayed on same UTC day during bounded run');
    echo "CHECKS: $checks\nFAILURES: 0\n";
} catch (Throwable $e) {
    fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n");
    echo "CHECKS: $checks\nFAILURES: 1\n";
    exit(1);
}
