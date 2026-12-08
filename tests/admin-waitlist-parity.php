<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/models/InfantRegistry.php';
require_once dirname(__DIR__).'/models/VacancyReservations.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec(<<<'SQL'
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT NOT NULL);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER NOT NULL,activo INTEGER NOT NULL);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT NOT NULL);
CREATE TABLE infante(id_infante INTEGER PRIMARY KEY AUTOINCREMENT,id_tutor INTEGER,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,estado_expediente TEXT);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER);
CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT);
CREATE TABLE lista_espera(id_espera INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio_solicitado INTEGER,estado_espera TEXT,fecha_hora_inscripcion TEXT DEFAULT CURRENT_TIMESTAMP,fecha_hora_notificacion TEXT,fecha_hora_vencimiento TEXT,token_confirmacion_tutor TEXT);
CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY,vacante_horas INTEGER);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Admin'),(4,'Personal Pedagogico');
INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,3,1),(4,4,1),(5,1,0);
INSERT INTO personal_voluntario VALUES(1,2,'Directora',0),(2,4,'Auxiliar',1);
INSERT INTO espacio_formativo VALUES(1,'Sala',10,0),(2,'Disponible',10,1);
INSERT INTO parametro_sistema VALUES(1,48);
INSERT INTO tutor_responsable(dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES('00123456','Tutor','Original','Madre','123','Barrio A-4');
INSERT INTO infante(id_tutor,dni,nombre,apellido,fecha_nacimiento,estado_expediente) VALUES(1,'00001234','Ana','Original','2020-01-01','Aspirante'),(1,'00001235','Otro','Activo','2020-01-01','Activo'),(1,'00001236','Dos','Original','2020-01-01','Aspirante'),(1,'00001237','Tres','Original','2020-01-01','Aspirante');
SQL);
$registry=new InfantRegistry($db); $vacancies=new VacancyReservations($db);
$state=static function() use($db): array { $out=[]; foreach($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) $out[$table]=$db->query('SELECT * FROM "'.$table.'" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); return $out; };
$count=0; $check=static function(bool $condition,string $label) use(&$count): void { if (!$condition) throw new RuntimeException('FAIL '.$label); ++$count; echo "PASS $label\n"; };
$reject=static function(callable $call,string $class,string $message,string $label) use($state,$check): void { $before=$state(); $caught=null; try { $call(); } catch(Throwable $e) { $caught=$e; } $check($caught !== null && get_class($caught)===$class && $caught->getMessage()===$message && $state()===$before,$label); };
$input=static fn(int $id): array => ['id_infante_aspirante'=>(string)$id,'id_espacio'=>'1'];
foreach ([3,4,5] as $actor) $reject(fn()=>$registry->enqueue($input(1),$actor),UnexpectedValueException::class,'Acceso denegado.',"enqueue denied $actor");
$ids=[];
foreach ([1=>1,2=>3] as $actor=>$infant) {
 $before=$state(); $result=$registry->enqueue($input($infant),$actor); $after=$state(); $ids[]=$result['id_espera'];
 $audit=end($after['log_auditoria']); $entry=end($after['lista_espera']);
 $check($result['posicion']===$actor && $result['salita']==='Sala' && (int)$entry['id_infante']===$infant && $entry['estado_espera']==='En Cola FIFO' && count($after['lista_espera'])===count($before['lista_espera'])+1 && count($after['log_auditoria'])===count($before['log_auditoria'])+1 && (int)$audit['id_usuario']===$actor && $audit['accion']==='Inscribir Lista Espera' && (int)$audit['id_registro_afectado']===$result['id_espera'] && $before['infante']===$after['infante'] && $before['tutor_responsable']===$after['tutor_responsable'] && $before['espacio_formativo']===$after['espacio_formativo'],"enqueue success $actor");
}
foreach ([1,2] as $actor) {
 $reject(fn()=>$registry->enqueue($input(1),$actor),DomainException::class,'El aspirante ya se encuentra registrado en la lista de espera para esta salita.',"duplicate $actor");
 $reject(fn()=>$registry->enqueue($input(2),$actor),DomainException::class,'El aspirante ya no está disponible.',"ineligible aspirant $actor");
 $reject(fn()=>$registry->enqueue(['id_infante_aspirante'=>'4','id_espacio'=>'2'],$actor),DomainException::class,'La salita seleccionada cuenta con vacantes disponibles. Puede matricular al infante directamente sin lista de espera.',"available capacity $actor");
 $future=(new DateTimeImmutable(InfantBirthDate::today()))->modify('+1 day')->format('Y-m-d');
 $bad=['dni_infante'=>'01234567','nombre_infante'=>'Prueba','apellido_infante'=>'Sintética','fecha_nacimiento'=>$future,'dni_tutor'=>'07654321','id_espacio'=>'1','tutor_domicilio'=>'Barrio A-4'];
 $reject(fn()=>$registry->enqueue($bad,$actor),InvalidArgumentException::class,'La fecha de nacimiento no puede ser futura.',"future birth $actor");
}
$new=['dni_infante'=>'01234567','nombre_infante'=>'Prueba','apellido_infante'=>'Sintética','fecha_nacimiento'=>'2020-02-29','dni_tutor'=>'07654321','id_espacio'=>'1','tutor_nombre'=>'Tutor','tutor_apellido'=>'Sintético','tutor_parentesco'=>'Madre','tutor_telefono'=>'3764123456','tutor_domicilio'=>'Barrio A-4'];
$before=$state(); $created=$registry->enqueue($new,1); $after=$state();
$check(count($after['tutor_responsable'])===count($before['tutor_responsable'])+1 && end($after['tutor_responsable'])['domicilio_barrio']==='Barrio A-4' && count($after['infante'])===count($before['infante'])+1 && count($after['lista_espera'])===count($before['lista_espera'])+1 && (int)end($after['log_auditoria'])['id_usuario']===1,'new tutor address preserved');
$reject(fn()=>$registry->enqueue(array_replace($new,['dni_tutor'=>'07654322','tutor_domicilio'=>'Otra dirección']),2),DomainException::class,'El aspirante ya se encuentra registrado en la lista de espera para esta salita.','duplicate rolls back new tutor and address');
$db->exec('UPDATE espacio_formativo SET cupo_disponible=2 WHERE id_espacio=1');
$db->beginTransaction(); $promoted=$vacancies->promoteAvailable(1); $db->commit();
$check($promoted===$ids,'public FIFO promotion creates real offers');
foreach ([3,4,5] as $actor) $reject(fn()=>$vacancies->respond($ids[0],1,$actor,true),UnexpectedValueException::class,'Acceso denegado.',"offer denied $actor");
foreach ([1,2] as $actor) {
 $before=$state(); $result=$vacancies->respond($ids[$actor-1],1,$actor,true); $after=$state(); $audit=end($after['log_auditoria']);
 $check($result===null && $after['lista_espera'][$actor-1]['estado_espera']==='Confirmada' && count($after['log_auditoria'])===count($before['log_auditoria'])+1 && (int)$audit['id_usuario']===$actor && $audit['accion']==='Aceptar Vacante' && (int)$audit['id_registro_afectado']===$ids[$actor-1] && $after['espacio_formativo']===$before['espacio_formativo'] && $after['matricula']===$before['matricula'],"accept success $actor");
 $before=$state(); $vacancies->respond($ids[$actor-1],1,$actor,true); $check($state()===$before,"accept idempotent $actor");
}
echo "CHECKS: $count\n";
