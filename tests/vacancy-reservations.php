<?php
declare(strict_types=1);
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
