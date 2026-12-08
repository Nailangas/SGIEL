<?php
declare(strict_types=1);
// Fresh in-memory SQLite only. No bootstrap, credentials, existing database or mail.
require dirname(__DIR__) . '/models/InsurancePolicy.php';
function verify(bool $ok, string $name): void { if (!$ok) throw new RuntimeException('FAIL ' . $name); echo "PASS $name\n"; }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("PRAGMA foreign_keys=ON;
CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER REFERENCES rol, activo INTEGER);
INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Personal Pedagogico'),(3,'Directora'),(4,'Admin');
INSERT INTO usuario VALUES (1,1,1),(2,2,1),(3,1,0),(4,3,1),(5,3,0),(6,4,1);
CREATE TABLE poliza_seguro (id_poliza INTEGER PRIMARY KEY AUTOINCREMENT, numero_poliza TEXT UNIQUE, compania_aseguradora TEXT, tipo_cobertura TEXT, fecha_vigencia_desde TEXT, fecha_vencimiento TEXT, estado_poliza TEXT);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER REFERENCES usuario, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
CREATE TABLE poliza_seguro_version (id_version INTEGER PRIMARY KEY AUTOINCREMENT, id_poliza INTEGER NOT NULL REFERENCES poliza_seguro, version INTEGER NOT NULL, id_usuario INTEGER NOT NULL REFERENCES usuario, operacion TEXT NOT NULL, origen_anterior TEXT NOT NULL, anterior TEXT NOT NULL, posterior TEXT NOT NULL, capturado_en TEXT NOT NULL, UNIQUE(id_poliza,version));
CREATE TRIGGER version_no_update BEFORE UPDATE ON poliza_seguro_version BEGIN SELECT RAISE(ABORT,'Insurance versions are immutable'); END;
CREATE TRIGGER version_no_delete BEFORE DELETE ON poliza_seguro_version BEGIN SELECT RAISE(ABORT,'Insurance versions are immutable'); END;");
$model = new InsurancePolicy($db);
$data = ['numero_poliza'=>' P-1 ', 'compania_aseguradora'=>' A ', 'tipo_cobertura'=>'Edilicio EBY', 'fecha_vigencia_desde'=>'2026-01-01', 'fecha_vencimiento'=>'2026-12-31'];
$id = $model->save($data,1);
$original = ['id_poliza'=>1,'numero_poliza'=>'P-1','compania_aseguradora'=>'A','tipo_cobertura'=>'Edilicio EBY','fecha_vigencia_desde'=>'2026-01-01','fecha_vencimiento'=>'2026-12-31','estado_poliza'=>'Vigente'];
verify($id===1 && $model->list()===[$original], 'legacy save fields and list');
$legacyAudit = $db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC);
verify($legacyAudit===[['id_log'=>1,'id_usuario'=>1,'accion'=>'Registrar Poliza Seguro','tabla_afectada'=>'poliza_seguro','id_registro_afectado'=>1,'detalle_cambio'=>'Póliza P-1 (Edilicio EBY) - A','ip_origen'=>'127.0.0.1']], 'legacy create audit unchanged');
function state(PDO $db): array {
    $out=[];
    foreach (['rol','usuario','poliza_seguro','poliza_seguro_version','log_auditoria','sqlite_sequence'] as $table) $out[$table]=$db->query('SELECT * FROM '.$table)->fetchAll(PDO::FETCH_ASSOC);
    return $out;
}
function rejected(PDO $db, callable $call, string $class, string $message): void {
    $before=state($db); $caught=null;
    try { $call(); } catch (Throwable $e) { $caught=$e; }
    verify($caught instanceof $class && $caught->getMessage()===$message && state($db)===$before && !$db->inTransaction(), 'reject unchanged: '.$message);
}
$token=$model->revision($id);
verify($model->versions($id)===[], 'creation needs no historical version');
$changed=$data; $changed['compania_aseguradora']='B'; $changed['tipo_cobertura']='Responsabilidad Civil';
foreach ([2,3,999] as $actor) rejected($db,fn()=>$model->update($id,$changed,$actor,$token),UnexpectedValueException::class,'Acceso denegado.');
rejected($db,fn()=>$model->update(99,$changed,1,$token),OutOfBoundsException::class,'Póliza no encontrada.');
rejected($db,fn()=>$model->update($id,$changed,1,'stale'),DomainException::class,'La póliza cambió. Recargue e intente nuevamente.');
foreach (['numero_poliza'=>'OTHER','tipo_cobertura'=>'Salud','compania_aseguradora'=>'','fecha_vigencia_desde'=>'2027-01-01','fecha_vencimiento'=>'2026-02-30'] as $field=>$value) {
    $invalid=$changed; $invalid[$field]=$value;
    $message=$field==='numero_poliza' ? 'El número de póliza no puede cambiar.' : (str_starts_with($field,'fecha_') ? 'Rango de fechas de vigencia inválido.' : 'Datos de póliza incompletos o tipo inválido.');
    rejected($db,fn()=>$model->update($id,$invalid,1,$token),InvalidArgumentException::class,$message);
}
foreach (['2026-12-31','2026-12-30'] as $end) {
    $invalid=$changed; $invalid['fecha_vencimiento']=$end;
    rejected($db,fn()=>$model->renew($id,$invalid,1,$token),InvalidArgumentException::class,'La renovación debe extender el vencimiento actual.');
}
foreach (['poliza_seguro_version','log_auditoria','poliza_seguro'] as $table) {
    $event=$table==='poliza_seguro' ? 'UPDATE' : 'INSERT';
    $db->exec("CREATE TRIGGER fail_write BEFORE $event ON $table BEGIN SELECT RAISE(ABORT,'Injected failure'); END");
    rejected($db,fn()=>$model->update($id,$changed,1,$token),PDOException::class,'SQLSTATE[23000]: Integrity constraint violation: 19 Injected failure');
    $db->exec('DROP TRIGGER fail_write');
}
$start=date('Y-m-d H:i:s');
verify($model->update($id,$changed,1,$token)===1, 'update returns version one');
$updated=$original; $updated['compania_aseguradora']='B'; $updated['tipo_cobertura']='Responsabilidad Civil';
verify($model->list()===[$updated], 'update full current row stable identity');
$history=$model->versions($id);
$expected=['id_version'=>1,'id_poliza'=>1,'version'=>1,'id_usuario'=>1,'operacion'=>'Actualizar','origen_anterior'=>'Baseline','anterior'=>json_encode($original,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'posterior'=>json_encode($updated,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'capturado_en'=>$history[0]['capturado_en']];
verify($history===[$expected] && $history[0]['capturado_en'] >= $start && $history[0]['capturado_en'] <= date('Y-m-d H:i:s'), 'first snapshot captured now, no historical provenance invented');
function auditVersion(PDO $db, int $version, string $action): void {
    $rows=$db->query('SELECT * FROM log_auditoria ORDER BY id_log')->fetchAll(PDO::FETCH_ASSOC);
    $expected=['id_log'=>$version+1,'id_usuario'=>1,'accion'=>$action,'tabla_afectada'=>'poliza_seguro','id_registro_afectado'=>1,'detalle_cambio'=>json_encode(['version'=>$version,'id_version'=>$version],JSON_THROW_ON_ERROR),'ip_origen'=>'127.0.0.1'];
    verify(count($rows)===$version+1 && end($rows)===$expected, 'exact audit version '.$version);
}
auditVersion($db,1,'Actualizar Poliza Seguro');
rejected($db,fn()=>$model->update($id,$changed,1,$token),DomainException::class,'La póliza cambió. Recargue e intente nuevamente.');
$renewed=$changed; $renewed['fecha_vigencia_desde']='2027-01-01'; $renewed['fecha_vencimiento']='2027-12-31';
verify($model->renew($id,$renewed,1,$model->revision($id))===2, 'renew returns version two');
$current=$updated; $current['fecha_vigencia_desde']='2027-01-01'; $current['fecha_vencimiento']='2027-12-31';
$second=$model->versions($id)[1];
$expectedSecond=$expected; $expectedSecond['id_version']=2; $expectedSecond['version']=2; $expectedSecond['operacion']='Renovar'; $expectedSecond['origen_anterior']='Observado'; $expectedSecond['anterior']=json_encode($updated,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); $expectedSecond['posterior']=json_encode($current,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); $expectedSecond['capturado_en']=$second['capturado_en'];
verify($model->list()===[$current] && $model->versions($id)===[$expected,$expectedSecond], 'renew full rows and prior history unchanged');
auditVersion($db,2,'Renovar Poliza Seguro');
foreach (["UPDATE poliza_seguro_version SET operacion='Other'",'DELETE FROM poliza_seguro_version'] as $sql) rejected($db,fn()=>$db->exec($sql),PDOException::class,'SQLSTATE[23000]: Integrity constraint violation: 19 Insurance versions are immutable');
// FK protection, including legacy identity and recorded actor, is checked on synthetic rows only.
foreach (['DELETE FROM poliza_seguro WHERE id_poliza=1','DELETE FROM usuario WHERE id_usuario=1'] as $sql) rejected($db,fn()=>$db->exec($sql),PDOException::class,'SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed');
verify($db->query('SELECT * FROM log_auditoria WHERE id_log=1')->fetch(PDO::FETCH_ASSOC)===$legacyAudit[0], 'prior audit immutable across changes');
verify($db->query("SELECT seq FROM sqlite_sequence WHERE name='poliza_seguro_version'")->fetchColumn()===2, 'exact version counter after rejections');
$directorData=$data; $directorData['numero_poliza']='DIRECTORA';
$directorId=$model->save($directorData,4);
$directorData['compania_aseguradora']='Directora update';
verify($model->update($directorId,$directorData,4,$model->revision($directorId))===1, 'Directora update');
$directorData['fecha_vencimiento']='2027-12-31';
verify($model->renew($directorId,$directorData,4,$model->revision($directorId))===2, 'Directora renew');
$events=$model->versions($directorId);
verify(array_column($events,'id_usuario')===[4,4] && array_column($events,'operacion')===['Actualizar','Renovar'], 'Directora version actors and operations');
$audits=$db->query('SELECT id_usuario,accion FROM log_auditoria WHERE id_registro_afectado='.$directorId.' ORDER BY id_log')->fetchAll(PDO::FETCH_ASSOC);
verify($audits===[['id_usuario'=>4,'accion'=>'Registrar Poliza Seguro'],['id_usuario'=>4,'accion'=>'Actualizar Poliza Seguro'],['id_usuario'=>4,'accion'=>'Renovar Poliza Seguro']], 'Directora creation and version audits');
foreach ([2,3,5,6,999] as $actor) {
    rejected($db,fn()=>$model->save($directorData,$actor),UnexpectedValueException::class,'Acceso denegado.');
    foreach (['update','renew'] as $method) rejected($db,fn()=>$model->$method($directorId,$directorData,$actor,$model->revision($directorId)),UnexpectedValueException::class,'Acceso denegado.');
}
