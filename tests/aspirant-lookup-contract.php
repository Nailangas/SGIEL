<?php
declare(strict_types=1);
ob_start();
require __DIR__.'/../models/InfantRegistry.php';
require __DIR__.'/../models/DirectorPolicy.php';
require __DIR__.'/../models/VacancyReservations.php';
require __DIR__.'/../controllers/InfantController.php';
function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'ok'; }
function redirectTo(string $url): void { http_response_code(303); }
define('BASE_PATH', '');
function csrfToken(): string { return 'ok'; }
function renderView(string $name, array $data): void { if (empty($GLOBALS['realView'])) { echo json_encode($data, JSON_UNESCAPED_UNICODE); return; } extract($data); require __DIR__.'/../views/infants/waitlist.php'; }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, parentesco TEXT, telefono_whatsapp TEXT, domicilio_barrio TEXT);
CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, estado_expediente TEXT);
CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, cupo_maximo INTEGER, cupo_disponible INTEGER);
CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT);
CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT DEFAULT CURRENT_TIMESTAMP, fecha_hora_vencimiento TEXT);
CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
INSERT INTO personal_voluntario VALUES (1,1,'Directora',1),(2,2,'Auxiliar',1),(3,3,'Directora',0);
INSERT INTO tutor_responsable VALUES (1,'00123456','Tutor','Original','Madre','private-phone','private-home');
INSERT INTO infante VALUES (1,1,'00001234','Ana','Original','2020-01-01','Aspirante'),(2,1,'00001235','Otro','Activo','2020-01-01','Activo');
INSERT INTO espacio_formativo VALUES (1,'Sala',10,0),(2,'Disponible',10,1)");
$controller = new InfantController(new InfantRegistry($db),$db);
function state(): array { global $db; $s=[]; foreach (['infante','tutor_responsable','espacio_formativo','matricula','lista_espera','log_auditoria'] as $t) $s[$t]=$db->query("SELECT * FROM $t")->fetchAll(PDO::FETCH_ASSOC); return $s; }
function callController(string $action, array $input, int $actor=1): array { global $controller; $_GET=$action==='waitlist'?$input:[]; $_POST=$action==='enqueue'?$input:[]; $_SESSION=[]; http_response_code(200); ob_start(); $controller->$action(['id_usuario'=>$actor,'role'=>$actor===1?'SuperAdmin':'Auxiliar']); $body=ob_get_clean(); return [http_response_code(),$body]; }
function check(bool $ok,string $label): void { if (!$ok) { fwrite(STDERR,"FAIL $label\n"); exit(1); } echo "PASS $label\n"; }
function rejected(string $action,array $input,int $actor,int $status,string $body,string $label): void { $before=state(); $r=callController($action,$input,$actor); check($r===[$status,$body] && state()===$before,$label); }
foreach ([2,3,99] as $actor) rejected('waitlist',['aspirant_dni'=>'00001234'],$actor,403,'Acceso denegado.','lookup denied '.$actor);
rejected('waitlist',['aspirant_dni'=>'123'],1,422,'El DNI debe contener exactamente 8 dígitos.','invalid DNI');
foreach (['00001235','99999999'] as $dni) rejected('waitlist',['aspirant_dni'=>$dni],1,404,'Aspirante no encontrado.','not found '.$dni);
$before=state(); [$status,$body]=callController('waitlist',['aspirant_dni'=>'00001234']); $data=json_decode($body,true);
check($status===200 && ($data['aspirant']['dni']??null)==='00001234' && ($data['aspirant']['nombre']??null)==='Ana' && ($data['aspirant']['tutor_dni']??null)==='00123456' && ($data['aspirant']['tutor_nombre']??null)==='Tutor' && !str_contains($body,'private-phone') && !str_contains($body,'private-home') && state()===$before,'lookup minimal leading zero and prefill');
$GLOBALS['realView']=true; [$code,$html]=callController('waitlist',['aspirant_dni'=>'00001234']); $GLOBALS['realView']=false;
check($code===200 && str_contains($html,'value="00001234"') && str_contains($html,'value="00123456"') && str_contains($html,'name="id_infante_aspirante" value="1"') && !str_contains($html,'private-phone') && !str_contains($html,'private-home'),'real view inline prefill privacy');
$post=['csrf'=>'ok','id_infante_aspirante'=>'1','dni_infante'=>'99999999','nombre_infante'=>'Falso','apellido_infante'=>'Falso','fecha_nacimiento'=>'2020-01-01','dni_tutor'=>'99999999','tutor_nombre'=>'Falso','id_espacio'=>'1'];
$db->exec("UPDATE infante SET estado_expediente='Activo' WHERE id_infante=1");
rejected('enqueue',$post,1,409,'El aspirante ya no está disponible.','state change rejected');
$db->exec("UPDATE infante SET estado_expediente='Aspirante' WHERE id_infante=1");
$before=state(); check(callController('enqueue',$post)===[303,''],'selected enqueue response'); $after=state();
check($after['infante']===$before['infante'] && $after['tutor_responsable']===$before['tutor_responsable'] && $after['espacio_formativo']===$before['espacio_formativo'] && count($after['lista_espera'])===1 && (int)$after['lista_espera'][0]['id_infante']===1 && count($after['log_auditoria'])===1 && str_contains($after['log_auditoria'][0]['detalle_cambio'],'Original, Ana') && !str_contains($after['log_auditoria'][0]['detalle_cambio'],'Falso'),'canonical identity and no overwrites');
rejected('enqueue',$post,1,409,'El aspirante ya se encuentra registrado en la lista de espera para esta salita.','duplicate unchanged');
rejected('enqueue',array_replace($post,['id_infante_aspirante'=>'999']),1,409,'El aspirante ya no está disponible.','missing selected unchanged');
$new=['csrf'=>'ok','dni_infante'=>'00004321','nombre_infante'=>'Nuevo','apellido_infante'=>'Niño','fecha_nacimiento'=>'2020-01-01','dni_tutor'=>'00876543','tutor_nombre'=>'Nuevo','tutor_apellido'=>'Tutor','id_espacio'=>'1'];
check(callController('enqueue',$new)===[303,''] && count(state()['infante'])===3 && count(state()['lista_espera'])===2 && count(state()['log_auditoria'])===2,'legacy new child enqueue');
$legacy=array_replace($new,['dni_infante'=>'00001234','dni_tutor'=>'00123456']);
rejected('enqueue',$legacy,1,409,'El aspirante ya se encuentra registrado en la lista de espera para esta salita.','legacy existing child duplicate');
echo "OK\n";
