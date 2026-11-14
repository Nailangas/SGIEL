<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/ParametroSistema.php';
require dirname(__DIR__) . '/models/CronAutomations.php';
function checkInsurance(bool $ok, string $name): void { if (!$ok) throw new RuntimeException('FAIL ' . $name); echo "PASS $name\n"; }
function fixtureInsurance(bool $legacy = false): array {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $column = $legacy ? '' : ', alerta_seguro_dias INTEGER NOT NULL DEFAULT 7';
    $db->exec("CREATE TABLE parametro_sistema (id INTEGER, version INTEGER, vacante_horas INTEGER, disponibilidad_horas INTEGER, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT, faltas_limite INTEGER, tarifa_hora TEXT, comedor_corte_turno_hora TEXT NOT NULL DEFAULT '13:00' $column); INSERT INTO parametro_sistema (id,version,vacante_horas,disponibilidad_horas) VALUES (1,1,72,12); CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT); CREATE TABLE jornada (estado_jornada TEXT, fecha TEXT); CREATE TABLE poliza_seguro (id_poliza INTEGER, numero_poliza TEXT, compania_aseguradora TEXT, tipo_cobertura TEXT, fecha_vencimiento TEXT, estado_poliza TEXT); CREATE TABLE asistencia_infante (id_asistencia INTEGER, id_matricula INTEGER, estado_presentismo TEXT); CREATE TABLE matricula (id_matricula INTEGER, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT); CREATE TABLE infante (id_infante INTEGER, nombre TEXT, apellido TEXT); CREATE TABLE alerta_sistema (tipo_alerta TEXT, prioridad TEXT, mensaje TEXT, leida INTEGER DEFAULT 0); CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT, fecha_hora_notificacion TEXT, token_confirmacion_tutor TEXT); CREATE TABLE espacio_formativo (id_espacio INTEGER, cupo_disponible INTEGER)");
    return [new ParametroSistema($db), new CronAutomations($db), $db];
}
function inputInsurance(): array { return ['vacante_horas'=>'72','disponibilidad_horas'=>'12','manana_inicio'=>'','manana_fin'=>'','tarde_inicio'=>'','tarde_fin'=>'','faltas_limite'=>'','tarifa_hora'=>'','comedor_corte_turno_hora'=>'13:00']; }
[$model,$cron,$db]=fixtureInsurance();
checkInsurance((int)$model->current()['alerta_seguro_dias']===7, 'default 7');
$values=ParametroSistema::validate(inputInsurance()+['alerta_seguro_dias'=>'14']);
checkInsurance($model->save($values,1,1) && (int)$model->current()['alerta_seguro_dias']===14 && (int)$model->current()['version']===2 && (int)$db->query('SELECT COUNT(*) FROM log_auditoria WHERE accion="Modificar Parametros"')->fetchColumn()===1, '14 saved');
$insert=$db->prepare("INSERT INTO poliza_seguro VALUES (?,?,'A','Salud',?,'Vigente')");
foreach ([14,15,30,31] as $n) $insert->execute([$n,(string)$n,date('Y-m-d',strtotime("+$n days"))]);
checkInsurance($cron->runAll()['alertas_seguros']===1, '14 boundary');
checkInsurance($cron->runAll()['alertas_seguros']===0, 'no duplicate');
$current=$model->current(); $old=ParametroSistema::validate(inputInsurance());
checkInsurance($model->save($old,(int)$current['version'],1) && (int)$model->current()['alerta_seguro_dias']===14, 'omitted field preserves stored value');
$values=ParametroSistema::validate(inputInsurance()+['alerta_seguro_dias'=>'30']);
checkInsurance($model->save($values,(int)$model->current()['version'],1), '30 saved');
checkInsurance($cron->runAll()['alertas_seguros']===2, '30 boundary');
$before=$model->current(); $audit=(int)$db->query("SELECT COUNT(*) FROM log_auditoria")->fetchColumn();
foreach (['0','-1','bad','366','999999999999999999999',[]] as $invalid) {
    $rejected=false; try { ParametroSistema::validate(inputInsurance()+['alerta_seguro_dias'=>$invalid]); } catch (InvalidArgumentException) { $rejected=true; }
    checkInsurance($rejected && $model->current()===$before && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===$audit, 'invalid rejected without change');
}
[$legacy,$legacyCron,$legacyDb]=fixtureInsurance(true);
checkInsurance((int)$legacy->current()['alerta_seguro_dias']===7, 'legacy default');
$legacyDb->prepare("INSERT INTO poliza_seguro VALUES (1,'legacy','A','Salud',?,'Vigente')")->execute([date('Y-m-d',strtotime('+7 days'))]);
checkInsurance($legacyCron->runAll()['alertas_seguros']===1, 'legacy cron 7');
$failed=false; try { $legacy->save(ParametroSistema::validate(inputInsurance()+['alerta_seguro_dias'=>'14']),1,1); } catch (PDOException) { $failed=true; }
checkInsurance($failed && (int)$legacy->current()['version']===1 && (int)$legacyDb->query('SELECT COUNT(*) FROM log_auditoria WHERE accion = "Modificar Parametros"')->fetchColumn()===0, 'missing migration fails closed');
