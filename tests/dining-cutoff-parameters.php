<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/ParametroSistema.php';
require dirname(__DIR__) . '/models/DirectorPolicy.php';
require dirname(__DIR__) . '/models/InfantAttendance.php';
require dirname(__DIR__) . '/controllers/AttendanceController.php';
function renderView(string $view, array $data): void { $GLOBALS['rendered'] = $data; }
function checkDining(bool $ok, string $name): void { if (!$ok) throw new RuntimeException('FAIL ' . $name); echo "PASS $name\n"; }
function fixtureDining(bool $legacy = false): array {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $column = $legacy ? '' : ", comedor_corte_turno_hora TEXT NOT NULL DEFAULT '13:00'";
    $db->exec("CREATE TABLE parametro_sistema (id INTEGER, version INTEGER, vacante_horas INTEGER, disponibilidad_horas INTEGER, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT, faltas_limite INTEGER, tarifa_hora TEXT, ia_modelo TEXT DEFAULT 'llama3', ia_timeout_segundos INTEGER DEFAULT 45, paginacion_filas INTEGER DEFAULT 20, alerta_seguro_dias INTEGER DEFAULT 7, kiosco_token_dias INTEGER DEFAULT 30 $column); INSERT INTO parametro_sistema (id,version,vacante_horas,disponibilidad_horas) VALUES (1,1,72,12); CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); INSERT INTO rol VALUES (1,'Directora'); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER); INSERT INTO usuario VALUES (1,1,1); CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER); INSERT INTO personal_voluntario VALUES (1,1,'Directora',1); CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT); CREATE TABLE asistencia_infante (id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT); CREATE TABLE matricula (id_matricula INTEGER,id_infante INTEGER); CREATE TABLE infante (id_infante INTEGER,nombre TEXT,apellido TEXT); CREATE TABLE ficha_medica (id_ficha INTEGER,id_infante INTEGER); CREATE TABLE alergia_infante (id_ficha INTEGER,alergeno TEXT,menu_sustituto_indicado TEXT,severidad TEXT,activa INTEGER); CREATE TABLE asignacion_sala_turno (id_asignacion INTEGER,id_espacio INTEGER,turno TEXT); CREATE TABLE espacio_formativo (id_espacio INTEGER,nombre_espacio TEXT); CREATE TABLE orden_comedor (id_orden INTEGER PRIMARY KEY, fecha TEXT, turno TEXT, total_presentes INTEGER,raciones_estandar INTEGER,raciones_especiales_alergia INTEGER,detalle_alertas_nominales TEXT,generado_en TEXT)");
    return [new ParametroSistema($db), $db];
}
function diningInput(): array { return ['vacante_horas'=>'72','disponibilidad_horas'=>'12','manana_inicio'=>'','manana_fin'=>'','tarde_inicio'=>'','tarde_fin'=>'','faltas_limite'=>'','tarifa_hora'=>'']; }
function kitchenAt(PDO $db, string $time, array $query = []): array {
    $_GET = $query;
    $controller = new AttendanceController(new InfantAttendance($db), $db, fn() => new DateTimeImmutable('2026-01-02 ' . $time));
    $controller->kitchen(['id_usuario' => 1, 'role' => 'SuperAdmin', 'activo' => 1]);
    return $GLOBALS['rendered'];
}
[$model,$db] = fixtureDining();
checkDining($model->current()['comedor_corte_turno_hora'] === '13:00', 'default 13:00');
checkDining(kitchenAt($db,'12:59:59')['shift'] === 'Manana' && kitchenAt($db,'13:00:00')['shift'] === 'Tarde', 'default boundary');
$values = ParametroSistema::validate(diningInput()+['comedor_corte_turno_hora'=>'14:30']);
checkDining($model->save($values,1,1) && $model->current()['comedor_corte_turno_hora'] === '14:30', 'custom saved');
checkDining(kitchenAt($db,'14:29:59')['shift'] === 'Manana' && kitchenAt($db,'14:30:00')['shift'] === 'Tarde', 'custom boundary');
foreach (['Manana', 'Tarde'] as $explicit) {
    $report = kitchenAt($db, '12:59:00', ['turno'=>$explicit]);
    checkDining($report['shift'] === $explicit && $report['orden']['turno'] === $explicit, 'explicit '.$explicit.' overrides custom default');
}
checkDining($model->save(ParametroSistema::validate(diningInput()),2,1) && $model->current()['comedor_corte_turno_hora'] === '14:30', 'old client preserves value');
foreach (['00:00','23:59'] as $cutoff) {
    $v=ParametroSistema::validate(diningInput()+['comedor_corte_turno_hora'=>$cutoff]);
    checkDining($model->save($v,(int)$model->current()['version'],1) && kitchenAt($db,$cutoff.':00')['shift']==='Tarde', 'boundary '.$cutoff);
    if ($cutoff === '00:00') checkDining(kitchenAt($db,'23:59:59')['shift']==='Tarde', 'midnight cutoff includes end of day');
    else checkDining(kitchenAt($db,'23:58:59')['shift']==='Manana' && kitchenAt($db,'23:59:59')['shift']==='Tarde', 'last minute boundary neighbors');
}
$before=$model->current(); $audit=(int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
foreach (['24:60','no','',[]] as $invalid) {
    $rejected=false; try { ParametroSistema::validate(diningInput()+['comedor_corte_turno_hora'=>$invalid]); } catch (InvalidArgumentException) { $rejected=true; }
    checkDining($rejected && $model->current()===$before && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===$audit, 'invalid unchanged');
}
checkDining(kitchenAt($db,'12:00:00',['turno'=>'Tarde','fecha'=>'2026-01-01'])['orden']['turno']==='Tarde', 'explicit shift preserved');
// Seed an attendance record, then observe it through the public roll-call method before and after the report.
$db->exec("ALTER TABLE matricula ADD COLUMN id_espacio INTEGER; ALTER TABLE matricula ADD COLUMN estado_matricula TEXT; ALTER TABLE infante ADD COLUMN dni TEXT; ALTER TABLE infante ADD COLUMN estado_expediente TEXT; INSERT INTO espacio_formativo VALUES (1,'Sala'); INSERT INTO asignacion_sala_turno VALUES (1,1,'Manana'); INSERT INTO matricula VALUES (1,1,1,'Vigente'); INSERT INTO infante VALUES (1,'Ana','Uno','123','Activo')");
$db->prepare("INSERT INTO asistencia_infante VALUES (1,1,1,?,'Presente','08:15:42')")->execute([date('Y-m-d')]);
$attendance = new InfantAttendance($db);
$rollBefore = $attendance->rollCall(1);
$report = kitchenAt($db, '12:59:00', ['fecha'=>date('Y-m-d'), 'turno'=>'Manana']);
$rollAfter = $attendance->rollCall(1);
checkDining(count($rollBefore) === 1 && $rollBefore[0]['hora_registro'] === '08:15:42' && $report['orden']['total_presentes'] === 1 && $rollAfter === $rollBefore, 'kitchen report preserves public attendance and timestamp');
[$legacy,$legacyDb]=fixtureDining(true);
checkDining($legacy->current()['comedor_corte_turno_hora']==='13:00' && kitchenAt($legacyDb,'13:00:00')['shift']==='Tarde', 'legacy read');
$failed=false; try { $legacy->save(ParametroSistema::validate(diningInput()),1,1); } catch (PDOException) { $failed=true; }
checkDining($failed && (int)$legacy->current()['version']===1 && (int)$legacyDb->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===0, 'legacy save fails closed');
