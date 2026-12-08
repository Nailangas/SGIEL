<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/models/KioskAttendance.php';
require_once dirname(__DIR__).'/models/RoomShiftAssignment.php';

function fixture(): PDO {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,activo INTEGER,funcion_operativa TEXT);
CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,hora_salida TEXT,horas_trabajadas REAL,estado_jornada TEXT,justificacion_directora TEXT);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT);
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
CREATE TABLE disponibilidad_auxiliar(id_auxiliar INTEGER,dia_semana TEXT,turno TEXT,disponible INTEGER);
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT,asignado_por_directora INTEGER);
CREATE TABLE asignacion_custodia_version(id_version INTEGER PRIMARY KEY AUTOINCREMENT,id_asignacion INTEGER,version INTEGER,id_usuario INTEGER,origen_anterior TEXT,anterior TEXT,posterior TEXT,capturado_en TEXT);
CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,tipo_alerta TEXT,leida INTEGER,mensaje TEXT,id_jornada INTEGER);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Admin'),(4,'Pedagogico');
INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,3,1),(4,4,1),(5,1,0),(6,2,1);
INSERT INTO personal_voluntario VALUES(1,1,'Uno','Admin',1,'Auxiliar'),(2,2,'Dos','Admin',0,'Directora'),(3,5,'Inactivo','Admin',1,'Directora'),(4,6,'Seis','Admin',1,'Directora'),(10,NULL,'Ana','Aux',1,'Auxiliar de Sala');
INSERT INTO jornada VALUES(1,10,'2026-11-16','08:00:00',NULL,NULL,'Inconclusa',NULL);
INSERT INTO espacio_formativo VALUES(1,'Sala'); INSERT INTO auxiliar_sala VALUES(1,10);
INSERT INTO disponibilidad_auxiliar VALUES(1,'Lunes','Manana',1);");
    return $db;
}
function state(PDO $db): array {
    $result=[];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $name) {
        $result[$name]=$db->query('SELECT * FROM "'.$name.'" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $result;
}
function invoke(PDO $db, string $op, int $actor): void {
    if ($op==='regularize') (new KioskAttendance($db))->regularize(1,'10:00','correccion',$actor);
    elseif ($op==='assign') (new RoomShiftAssignment($db))->assign(1,'2026-11-16','Manana',1,$actor);
    else (new RoomShiftAssignment($db))->setHabitual(1,'Manana',1,$actor);
}
$checks=0; $failures=[];
foreach (['regularize','assign','habitual'] as $op) {
    foreach ([1,2,6,3,4,5,99] as $actor) {
        $db=fixture(); $before=state($db);
        if (in_array($actor,[1,2,6],true)) {
            try { invoke($db,$op,$actor); } catch (Throwable $e) { $failures[]="$op actor $actor: ".$e->getMessage(); continue; }
            $after=state($db);
            if (count($after['log_auditoria'])!==1 || (int)$after['log_auditoria'][0]['id_usuario']!==$actor) throw new RuntimeException("missing audit $op $actor");
            if ($op==='regularize' && ($after['jornada'][0]['estado_jornada']!=='Regularizada' || (float)$after['jornada'][0]['horas_trabajadas']!==2.0)) throw new RuntimeException('regularization failed');
            if ($op==='assign' && (count($after['asignacion_sala_turno'])!==1 || count($after['asignacion_custodia_version'])!==1 || (int)$after['asignacion_sala_turno'][0]['asignado_por_directora']!==$actor)) throw new RuntimeException('assignment failed');
            if ($op==='habitual' && (int)$after['asignacion_habitual_sala'][0]['actualizado_por']!==$actor) throw new RuntimeException('habitual failed');
        } else {
            $message=match($op) {'regularize'=>'Solo la Directora activa puede regularizar jornadas.','assign'=>'Solo la Directora activa puede asignar auxiliares.','habitual'=>'Solo la Directora activa puede modificar asignaciones habituales.'};
            try { invoke($db,$op,$actor); $failures[]="unauthorized $op actor $actor"; continue; }
            catch (UnexpectedValueException|DomainException $e) {
                if ($e->getMessage()!==$message || state($db)!==$before || $db->inTransaction()) { $failures[]="incorrect rejection $op actor $actor"; continue; }
            }
        }
        ++$checks; echo "PASS $op actor $actor\n";
    }
}
echo "CHECKS: $checks\n";
if ($failures) { foreach ($failures as $failure) fwrite(STDERR,"FAIL $failure\n"); exit(1); }
