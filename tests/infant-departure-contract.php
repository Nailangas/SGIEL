<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/InfantDeparture.php';
function fixture(): PDO {
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,activo INTEGER,id_rol INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
    CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,activo INTEGER);
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,estado_expediente TEXT);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT);
    CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
    CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,fecha TEXT,estado_presentismo TEXT,id_asignacion_custodia INTEGER);
    CREATE TABLE retiro_infante(id_retiro INTEGER PRIMARY KEY AUTOINCREMENT,id_asistencia INTEGER NOT NULL,id_asignacion INTEGER NOT NULL,id_usuario INTEGER NOT NULL,registrado_en TEXT NOT NULL,activo INTEGER DEFAULT 1,UNIQUE(id_asistencia,activo));
    CREATE TABLE retiro_evento(id_evento INTEGER PRIMARY KEY AUTOINCREMENT,id_retiro INTEGER,id_usuario INTEGER,tipo TEXT,registrado_en TEXT,motivo TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
    CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY,contenido TEXT); CREATE TABLE pdf_sentinel(id INTEGER PRIMARY KEY,contenido TEXT);
    INSERT INTO rol VALUES(1,'Directora'),(2,'Personal Pedagogico'),(3,'Admin');
    INSERT INTO usuario VALUES(1,1,1),(2,1,2),(3,1,2),(4,0,1),(5,1,1),(6,1,3);
    INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Auxiliar de Sala',1),(4,4,'Directora',1),(5,5,'Directora',0),(6,6,'Cocina y Comedor',1);
    INSERT INTO auxiliar_sala VALUES(2,2),(3,3); INSERT INTO espacio_formativo VALUES(1,1),(2,1);
    INSERT INTO infante VALUES(1,'Activo'),(2,'Activo'); INSERT INTO matricula VALUES(1,1,1,'Vigente'),(2,2,2,'Vigente');
    INSERT INTO asignacion_sala_turno VALUES(1,2,1,date('now','localtime'),'Manana','Activa'),(2,3,2,date('now','localtime'),'Manana','Activa');
    INSERT INTO asistencia_infante VALUES(1,1,date('now','localtime'),'Presente',1),(2,2,date('now','localtime'),'Presente',2);
    INSERT INTO orden_comedor VALUES(1,'meal sentinel'); INSERT INTO pdf_sentinel VALUES(1,'pdf sentinel');
    INSERT INTO log_auditoria VALUES(1,1,'sentinel','test',1,'unchanged','local');");
    return $db;
}
function state(PDO $db): array {
    $out=[]; foreach(['rol','usuario','personal_voluntario','auxiliar_sala','espacio_formativo','infante','matricula','asignacion_sala_turno','asistencia_infante','retiro_infante','retiro_evento','log_auditoria','orden_comedor','pdf_sentinel','sqlite_sequence'] as $table) $out[$table]=$db->query("SELECT * FROM $table ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC); return $out;
}
function check(bool $ok,string $message): void { global $checks; if(!$ok) throw new RuntimeException($message); ++$checks; }
function denied(InfantDeparture $m,PDO $db,int $attendance,int $assignment,int $actor,string $message): void {
    $before=state($db); $actual=''; try { $m->register($attendance,$assignment,$actor); } catch(DomainException $e) { $actual=$e->getMessage(); }
    check($actual===$message && state($db)===$before && !$db->inTransaction(),'rejection '.$message);
}
$checks=0;
try {
    $db=fixture(); $m=new InfantDeparture($db); $initial=state($db);
    check($m->presentNow(1)===[1], 'initial presence');
    $before=date('Y-m-d H:i:s'); $result=$m->register(1,1,2); $after=date('Y-m-d H:i:s');
    check($result['registrado_en'] >= $before && $result['registrado_en'] <= $after && (int)$result['id_usuario']===2,'server time and actor');
    $saved=state($db); check(count($saved['retiro_infante'])===1 && count($saved['retiro_evento'])===1 && count($saved['log_auditoria'])===2,'single departure event audit');
    check($saved['asistencia_infante']===$initial['asistencia_infante'] && $saved['orden_comedor']===$initial['orden_comedor'] && $saved['pdf_sentinel']===$initial['pdf_sentinel'] && $saved['log_auditoria'][0]===$initial['log_auditoria'][0],'existing data preserved');
    check($m->presentNow(1)===[] && $m->presentNow(2)===[2],'presence subtraction scoped');
    check($m->register(1,1,2)===$result && state($db)===$saved,'duplicate idempotent');
    $db=fixture(); $m=new InfantDeparture($db); check((int)$m->register(2,2,1)['id_usuario']===1,'director intervention');
    $db=fixture(); $m=new InfantDeparture($db); check((int)$m->register(1,1,5)['id_usuario']===5,'active admin with inactive personnel');
    foreach ([3,4,6,99] as $actor) { $db=fixture(); $m=new InfantDeparture($db); denied($m,$db,1,1,$actor,'Acceso denegado.'); }
    foreach (["UPDATE asignacion_sala_turno SET estado_cobertura='Finalizada' WHERE id_asignacion=1", "UPDATE asignacion_sala_turno SET fecha_asignacion='2000-01-01' WHERE id_asignacion=1", "UPDATE espacio_formativo SET activo=0 WHERE id_espacio=1", "UPDATE matricula SET estado_matricula='Inactiva' WHERE id_matricula=1", "UPDATE infante SET estado_expediente='Inactivo' WHERE id_infante=1", "UPDATE asistencia_infante SET estado_presentismo='Ausente' WHERE id_asistencia=1", "UPDATE asistencia_infante SET fecha='2000-01-01' WHERE id_asistencia=1"] as $sql) {
        $db=fixture(); $db->exec($sql); $m=new InfantDeparture($db); denied($m,$db,1,1,2,'Asistencia o custodia no vigente.');
    }
    $db=fixture(); $m=new InfantDeparture($db); denied($m,$db,2,1,2,'Asistencia o custodia no vigente.'); denied($m,$db,99,1,1,'Asistencia o custodia no vigente.');
    $db=fixture(); $db->exec("INSERT INTO asignacion_sala_turno VALUES(3,3,1,date('now','localtime'),'Manana','Activa')");
    $m=new InfantDeparture($db); denied($m,$db,1,3,3,'Asistencia o custodia no vigente.');
    foreach(['retiro_evento','log_auditoria'] as $table) {
        $db=fixture(); $db->exec("CREATE TRIGGER failure BEFORE INSERT ON $table BEGIN SELECT RAISE(ABORT,'forced'); END"); $m=new InfantDeparture($db); $before=state($db); $error='';
        try { $m->register(1,1,2); } catch(PDOException $e) { $error=$e->getMessage(); }
        check(str_contains($error,'forced') && state($db)===$before && !$db->inTransaction(),$table.' rollback');
    }
    $db=fixture(); $m=new InfantDeparture($db); $original=$m->register(1,1,2); $id=(int)$original['id_retiro']; $saved=state($db);
    foreach ([[2,'motivo','Acceso denegado.'],[4,'motivo','Acceso denegado.'],[6,'motivo','Acceso denegado.'],[99,'motivo','Acceso denegado.'],[1,'','Motivo requerido.'],[1,'   ','Motivo requerido.']] as [$actor,$reason,$expected]) {
        $actual=''; try { $m->annul($id,$actor,$reason); } catch(DomainException $e) { $actual=$e->getMessage(); }
        check($actual===$expected && state($db)===$saved && !$db->inTransaction(),'annul rejection '.$expected);
    }
    $actual=''; try { $m->annul(999,1,'motivo'); } catch(DomainException $e) { $actual=$e->getMessage(); }
    check($actual==='Retiro inexistente.' && state($db)===$saved && !$db->inTransaction(),'missing departure');
    $db->exec("CREATE TRIGGER fail_annul_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'forced'); END");
    $error=''; try { $m->annul($id,1,'error'); } catch(PDOException $e) { $error=$e->getMessage(); }
    check(str_contains($error,'forced') && state($db)===$saved && !$db->inTransaction(),'annul audit rollback');
    $db->exec('DROP TRIGGER fail_annul_audit');
    $before=date('Y-m-d H:i:s'); $annul=$m->annul($id,1,' error '); $after=date('Y-m-d H:i:s'); $corrected=state($db);
    check($annul['motivo']==='error' && (int)$annul['id_usuario']===1 && $annul['registrado_en'] >= $before && $annul['registrado_en'] <= $after,'annul actor reason server time');
    check($corrected['retiro_evento'][0]===$saved['retiro_evento'][0] && count($corrected['retiro_evento'])===2 && count($corrected['log_auditoria'])===3 && $m->presentNow(1)===[1],'correction retains event and fixes presence');
    check($m->annul($id,1,'different')===$annul && state($db)===$corrected,'repeat stable without reason overwrite');
    $second=$m->register(1,1,2); $final=state($db);
    check((int)$second['id_retiro']!==$id && count($final['retiro_infante'])===2 && $final['retiro_evento'][1]===$corrected['retiro_evento'][1] && count($final['retiro_evento'])===3 && $m->presentNow(1)===[],'later departure and history');
    check($final['asistencia_infante']===$saved['asistencia_infante'] && $final['orden_comedor']===$saved['orden_comedor'] && $final['pdf_sentinel']===$saved['pdf_sentinel'] && $m->register(1,1,2)===$second && state($db)===$final,'sentinels and unique active preserved');
    echo "OK: $checks checks; synthetic SQLite.\n";
} catch(Throwable $e) { fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n"); exit(1); }
