<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/InfantDeparture.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,activo INTEGER); CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,estado_expediente TEXT); CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT);
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT); CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,fecha TEXT,estado_presentismo TEXT,id_asignacion_custodia INTEGER);
CREATE TABLE retiro_infante(id_retiro INTEGER PRIMARY KEY AUTOINCREMENT,id_asistencia INTEGER,id_asignacion INTEGER,id_usuario INTEGER,registrado_en TEXT,activo INTEGER,UNIQUE(id_asistencia,activo)); CREATE TABLE retiro_evento(id_evento INTEGER PRIMARY KEY AUTOINCREMENT,id_retiro INTEGER,id_usuario INTEGER,tipo TEXT,registrado_en TEXT,motivo TEXT); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Auxiliar'),(4,'Admin'),(5,'Pedagogico'); INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,1,1),(4,2,1),(5,3,1),(6,3,1),(7,4,1),(8,5,1),(9,3,0); INSERT INTO personal_voluntario VALUES(3,3,'Directora',0),(4,4,'Directora',0),(5,5,'Auxiliar de Sala',1),(6,6,'Auxiliar de Sala',1),(7,7,'Cocina',1),(8,8,'Cocina',1),(9,9,'Auxiliar de Sala',1); INSERT INTO auxiliar_sala VALUES(5,5),(6,6),(9,9);
INSERT INTO espacio_formativo VALUES(1,1); INSERT INTO infante VALUES(1,'Activo'); INSERT INTO matricula VALUES(1,1,1,'Vigente'); INSERT INTO asignacion_sala_turno VALUES(1,5,1,date('now','localtime'),'Manana','Activa'); INSERT INTO asistencia_infante VALUES(1,1,date('now','localtime'),'Presente',1);");
$m=new InfantDeparture($db); $checks=0;
function ok(bool $b,string $message): void { global $checks; if (!$b) throw new RuntimeException($message); ++$checks; }
function snapshot(PDO $db): array { $out=[]; foreach (['rol','usuario','personal_voluntario','auxiliar_sala','espacio_formativo','infante','matricula','asignacion_sala_turno','asistencia_infante','retiro_infante','retiro_evento','log_auditoria','sqlite_sequence'] as $t) $out[$t]=$db->query("SELECT * FROM $t ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC); return $out; }
function reject(callable $fn,PDO $db,string $message): void { $before=snapshot($db); $error=''; try { $fn(); } catch (DomainException $e) { $error=$e->getMessage(); } ok($error===$message && snapshot($db)===$before && !$db->inTransaction(),'rejected '.$message); }
try {
    foreach ([1,2,3,4] as $actor) {
        $r=$m->register(1,1,$actor); ok((int)$r['id_usuario']===$actor,'admin register '.$actor);
        reject(fn()=>$m->annul((int)$r['id_retiro'],$actor,'  '),$db,'Motivo requerido.');
        $a=$m->annul((int)$r['id_retiro'],$actor,' motivo '); ok($a['motivo']==='motivo' && (int)$a['id_usuario']===$actor,'admin annul '.$actor);
        $before=snapshot($db); ok($m->annul((int)$r['id_retiro'],$actor,'other')===$a && snapshot($db)===$before,'repeat annul');
    }
    foreach ([6,7,8,9] as $actor) { reject(fn()=>$m->register(1,1,$actor),$db,'Acceso denegado.'); reject(fn()=>$m->annul(1,$actor,'x'),$db,'Acceso denegado.'); }
    $r=$m->register(1,1,5); ok((int)$r['id_usuario']===5,'aux own custody'); reject(fn()=>$m->annul((int)$r['id_retiro'],5,'x'),$db,'Acceso denegado.');
    $m->annul((int)$r['id_retiro'],1,'x'); $db->exec("UPDATE asistencia_infante SET fecha='2000-01-01'");
    foreach ([1,2] as $actor) reject(fn()=>$m->register(1,1,$actor),$db,'Asistencia o custodia no vigente.');
    $db->exec("UPDATE asistencia_infante SET fecha=date('now','localtime'); UPDATE asignacion_sala_turno SET estado_cobertura='Finalizada'");
    foreach ([1,2] as $actor) reject(fn()=>$m->register(1,1,$actor),$db,'Asistencia o custodia no vigente.');
    echo "OK: $checks checks; synthetic SQLite.\n";
} catch (Throwable $e) { fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n"); exit(1); }
