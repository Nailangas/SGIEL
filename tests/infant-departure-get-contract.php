<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/InfantAttendance.php';
require dirname(__DIR__).'/models/InfantDeparture.php';
require dirname(__DIR__).'/controllers/AttendanceController.php';

function checkCase(string $name, bool $ok): void {
    if (!$ok) throw new RuntimeException($name);
    echo "PASS: $name\n";
}
function snapshot(PDO $db, array $tables): array {
    $out=[];
    foreach ($tables as $table) $out[$table]=$db->query("SELECT * FROM $table ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    return $out;
}
try {
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,activo INTEGER);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,activo INTEGER,funcion_operativa TEXT);
    CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,activo INTEGER);
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,dni TEXT,nombre TEXT,apellido TEXT,estado_expediente TEXT);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT);
    CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
    CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT,id_asignacion_custodia INTEGER);
    CREATE TABLE ficha_medica(id_ficha INTEGER,id_infante INTEGER);
    CREATE TABLE alergia_infante(id_ficha INTEGER,alergeno TEXT,menu_sustituto_indicado TEXT,severidad TEXT,activa INTEGER);
    CREATE TABLE retiro_infante(id_retiro INTEGER PRIMARY KEY,id_asistencia INTEGER,activo INTEGER,registrado_en TEXT);
    CREATE TABLE retiro_evento(id_evento INTEGER PRIMARY KEY,id_retiro INTEGER,id_usuario INTEGER,tipo TEXT,registrado_en TEXT,motivo TEXT);
    CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY,contenido TEXT);
    INSERT INTO usuario VALUES(1,1),(2,1),(3,1),(4,0);
    INSERT INTO personal_voluntario VALUES(1,1,1,'Directora'),(2,2,1,'Auxiliar de Sala'),(3,3,1,'Auxiliar de Sala'),(4,4,1,'Directora');
    INSERT INTO auxiliar_sala VALUES(2,2),(3,3);
    INSERT INTO espacio_formativo VALUES(1,'Sala',1);
    INSERT INTO infante VALUES(1,'11111111','A','A','Activo'),(2,'22222222','B','B','Activo'),(3,'33333333','C','C','Activo'),(4,'44444444','D','D','Activo'),(5,'55555555','E','E','Activo');
    INSERT INTO matricula VALUES(1,1,1,'Vigente'),(2,2,1,'Vigente'),(3,3,1,'Vigente'),(4,4,1,'Vigente'),(5,5,1,'Inactiva');
    INSERT INTO asignacion_sala_turno VALUES(1,1,2,date('now','localtime'),'Manana','Activa'),(2,1,3,date('now','localtime'),'Tarde','Activa');
    INSERT INTO asistencia_infante VALUES(1,1,date('now','localtime'),'Presente','09:00',1),(2,2,date('now','localtime'),'Presente','09:00',1),(3,3,date('now','localtime','-1 day'),'Presente','09:00',1),(4,4,date('now','localtime','+1 day'),'Presente','09:00',1),(5,5,date('now','localtime'),'Presente','09:00',1);
    INSERT INTO retiro_infante VALUES(1,2,1,'09:30');
    INSERT INTO retiro_evento VALUES(1,1,2,'Registro','09:30',NULL);
    INSERT INTO orden_comedor VALUES(1,'daily sentinel');");
    $model=new InfantAttendance($db);
    $controller=new AttendanceController($model,$db);
    $helper=new ReflectionMethod(AttendanceController::class,'departureView');
    $custody=$model->getActiveCustody(2,'Personal Pedagogico');
    $roster=$model->rollCall(1);
    $infants=array_merge($roster,[['id_asistencia'=>3],['id_asistencia'=>4]]);
    $aux=['id_usuario'=>2,'activo'=>1,'role'=>'Personal Pedagogico'];
    $director=['id_usuario'=>1,'activo'=>1,'role'=>'SuperAdmin'];
    $tables=['usuario','personal_voluntario','auxiliar_sala','espacio_formativo','infante','matricula','asignacion_sala_turno','asistencia_infante','retiro_infante','retiro_evento','orden_comedor'];
    $before=snapshot($db,$tables);
    $invoke=fn(array $user): array => $helper->invoke($controller,$user,$custody,$custody,$infants);
    $own=$invoke($aux);
    checkCase('own custody auxiliary', $own['available']===true && $own['director']===false && array_keys($own['rows'])===[1,2] && $own['rows'][1]['can_register']===true && $own['rows'][2]['can_register']===false);
    $dir=$invoke($director);
    checkCase('active director', $dir['available']===true && $dir['director']===true && array_keys($dir['rows'])===[1,2]);
    $other=$invoke(['id_usuario'=>3,'activo'=>1,'role'=>'Personal Pedagogico']);
    checkCase('other custody auxiliary', $other===['available'=>false,'rows'=>[]]);
    $inactive=$invoke(['id_usuario'=>4,'activo'=>0,'role'=>'SuperAdmin']);
    checkCase('inactive actor', $inactive===['available'=>false,'rows'=>[]]);
    $preview=$invoke(array_replace($director,['preview_role'=>'Personal Pedagogico']));
    checkCase('preview', $preview===['available'=>false,'rows'=>[]]);
    checkCase('today past future', isset($own['rows'][1],$own['rows'][2]) && !isset($own['rows'][3],$own['rows'][4]));
    checkCase('inactive enrollment excluded from roster', !in_array(5,array_map('intval',array_column($roster,'id_matricula')),true) && !isset($own['rows'][5]));
    $daily=(int)$db->query("SELECT COUNT(*) FROM asistencia_infante WHERE fecha=date('now','localtime') AND estado_presentismo='Presente' AND id_matricula IN (1,2)")->fetchColumn();
    checkCase('physical versus daily', $daily===2 && $own['count']===1 && $own['rows'][1]['present']===true && $own['rows'][2]['present']===false && (new InfantDeparture($db))->presentNow(1)===[1]);
    checkCase('stored data unchanged', snapshot($db,$tables)===$before);
    $missing=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $missing->exec("CREATE TABLE usuario(id_usuario INTEGER,activo INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,activo INTEGER,funcion_operativa TEXT); INSERT INTO usuario VALUES(1,1); INSERT INTO personal_voluntario VALUES(1,1,1,'Directora');");
    $missingController=new AttendanceController(new InfantAttendance($missing),$missing);
    $result=$helper->invoke($missingController,$director,$custody,$custody,[]);
    checkCase('absent departure tables unavailable without count', $result===['available'=>false,'rows'=>[]]);
    echo "OK: synthetic departureView helper contract; not full HTTP.\n";
} catch (Throwable $error) {
    fwrite(STDERR,get_class($error).': '.$error->getMessage()."\n");
    exit(1);
}
