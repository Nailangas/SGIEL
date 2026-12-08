<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/RoomAttendanceOmissionAlert.php';
$assertions = 0;
function ok(bool $v, string $m): void { global $assertions; if (!$v) throw new RuntimeException($m); $assertions++; }
function snapshot(PDO $db): array {
    $state = [];
    foreach (['parametro_sistema','espacio_formativo','infante','matricula','asignacion_sala_turno','asistencia_infante','personal_voluntario','rol','usuario','alerta_sistema','sqlite_sequence'] as $table) {
        $state[$table] = $db->query("SELECT * FROM $table ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY, manana_fin TEXT, tarde_fin TEXT);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,turno TEXT,activo INTEGER);
CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,nombre TEXT,apellido TEXT,estado_expediente TEXT);
CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT);
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,id_asignacion_custodia INTEGER,fecha TEXT,estado_presentismo TEXT);
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
INSERT INTO rol VALUES(1,'Directora'),(2,'SuperAdmin'),(3,'Admin'),(4,'Docente');
INSERT INTO usuario VALUES(1,1,1),(2,3,1),(3,2,1),(4,4,1),(5,2,0);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,tipo_alerta TEXT,prioridad TEXT,mensaje TEXT,leida INTEGER DEFAULT 0,id_espacio_alerta INTEGER,fecha_alerta TEXT,turno_alerta TEXT,
alerta_omision_pendiente TEXT GENERATED ALWAYS AS (CASE WHEN tipo_alerta='Carga de asistencia incompleta' AND leida=0 THEN printf('%s|%s|%s',id_espacio_alerta,fecha_alerta,turno_alerta) END) STORED, UNIQUE(alerta_omision_pendiente));
INSERT INTO parametro_sistema VALUES(1,'13:00','17:00');
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1);
INSERT INTO espacio_formativo VALUES(1,'Sala A','Manana',1),(2,'Sala B','Tarde',1),(3,'Inactiva','Manana',0);
INSERT INTO infante VALUES(1,'A','Uno','Activo'),(2,'B','Dos','Activo'),(3,'C','Tres','Baja Logica'),(4,'D','Cuatro','Activo');
INSERT INTO matricula VALUES(1,1,1,'Vigente'),(2,2,1,'Vigente'),(3,3,1,'Vigente'),(4,4,2,'Suspendida');
INSERT INTO asignacion_sala_turno VALUES(1,1,'2026-05-10','Manana','Activa'),(2,2,'2026-05-10','Tarde','Activa'),(3,3,'2026-05-10','Manana','Activa');
INSERT INTO asistencia_infante VALUES(1,1,1,'2026-05-10','Presente');");
$model = new RoomAttendanceOmissionAlert($db);
$initial = snapshot($db);
ok($model->createPending('2026-05-10','12:59:59')===0,'before cutoff');
ok(snapshot($db)===$initial,'before cutoff leaves all rows and counters unchanged');
// Eligible room 1 is assigned today and missing infant 2: no pending alert can mask this check.
$db->exec("UPDATE parametro_sistema SET manana_fin=NULL WHERE id=1");
$withoutEnd = snapshot($db);
ok($model->createPending('2026-05-10','13:00:00')===0,'missing end on actual assigned date with eligible missing attendance');
ok(snapshot($db)===$withoutEnd,'missing end leaves all rows and counters unchanged');
$db->exec("UPDATE parametro_sistema SET manana_fin='13:00' WHERE id=1");
$expected = snapshot($db);
ok($model->createPending('2026-05-10','13:00:00')===1,'at cutoff and partial attendance still missing');
$expected['alerta_sistema'][] = ['id_alerta'=>1,'tipo_alerta'=>'Carga de asistencia incompleta','prioridad'=>'Media','mensaje'=>'Carga de asistencia incompleta','leida'=>0,'id_espacio_alerta'=>1,'fecha_alerta'=>'2026-05-10','turno_alerta'=>'Manana','alerta_omision_pendiente'=>'1|2026-05-10|Manana'];
$expected['sqlite_sequence'][] = ['name'=>'alerta_sistema','seq'=>1];
ok(snapshot($db)===$expected,'alert creates only the exact expected alert and sequence change; all attendance rows and other data preserved');
ok($model->createPending('2026-05-10','13:01:00')===0,'dedup');
$rows=$model->pendingForDirector(1); ok(count($rows)===1 && $rows[0]['mensaje']==='Carga de asistencia incompleta','neutral room alert');
$beforeRead=snapshot($db);
ok($model->pendingForDirector(3)===$rows && snapshot($db)===$beforeRead, 'superadmin without personnel sees identical rows without mutation');
foreach ([0,2,4,5] as $actor) {
    try { $model->pendingForDirector($actor); throw new RuntimeException('missing denial'); }
    catch (DomainException $e) { ok($e->getMessage()==='Solo la Directora activa puede consultar omisiones de asistencia.' && snapshot($db)===$beforeRead, 'unauthorized actor exact denial without mutation'); }
}
$before=$db->query('SELECT COUNT(*) FROM asistencia_infante')->fetchColumn(); ok($before===1,'no attendance writes');
$db->exec("UPDATE parametro_sistema SET manana_fin=NULL WHERE id=1"); ok($model->createPending('2026-05-11','13:00:00')===0,'missing end no alert');
// schema.sql asistencia_infante enum is exactly Presente, Ausente, Justificado.
// Remove pending deduplication as an explanation for zero alerts, without deleting history.
$db->exec("UPDATE parametro_sistema SET manana_fin='13:00' WHERE id=1; UPDATE alerta_sistema SET leida=1 WHERE id_alerta=1;
INSERT INTO asistencia_infante VALUES(2,2,1,'2026-05-10','Ausente');");
foreach (['Ausente','Justificado'] as $status) {
    $db->prepare('UPDATE asistencia_infante SET estado_presentismo=?')->execute([$status]);
    $loaded = snapshot($db);
    ok($model->createPending('2026-05-10','13:00:00')===0,"$status counts as loaded for every eligible infant");
    ok(snapshot($db)===$loaded,"$status leaves all rows and counters unchanged");
}
echo "OK $assertions assertions\n";
