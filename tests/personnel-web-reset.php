<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/AdminAccessPolicy.php';
require dirname(__DIR__).'/models/PersonnelWebAccountReset.php';
require dirname(__DIR__).'/models/PersonnelWebCredentials.php';
require dirname(__DIR__).'/controllers/PersonnelWebAccountResetController.php';
class AuthMiddleware { public static function renderAccessDenied(string $message): void { http_response_code(403); echo $message; } }
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'valid'; }
function destroyWebSession(): void {}
function renderView(string $view, array $data): void { $GLOBALS['rendered'] = $data; echo 'VIEW'; }
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico'); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,id_rol INTEGER,username TEXT UNIQUE,email TEXT UNIQUE NOT NULL,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,funcion_operativa TEXT,activo INTEGER); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT); INSERT INTO usuario VALUES(7,1,'actor','actor@example.test','old',1,0); INSERT INTO personal_voluntario VALUES(11,7,'Actor','Sintetico','Directora',1),(12,NULL,'Andrea','Motta','Auxiliar de Sala',1),(13,NULL,'Operador','Sintetico','Cocina y Comedor',1)");
$controller=new PersonnelWebAccountResetController(new PersonnelWebAccountReset($db),new AdminAccessPolicy($db));
$checks=0;$failures=0;
function checkReset(bool $ok,string $label): void { global $checks,$failures; ++$checks; if(!$ok){++$failures;fwrite(STDERR,"FAIL $label\n");} }
function snapshotReset(PDO $db): array { $s=[]; foreach(['usuario','personal_voluntario','log_auditoria','sqlite_sequence'] as $t) $s[$t]=$db->query("SELECT * FROM $t ORDER BY rowid")->fetchAll(PDO::FETCH_ASSOC); return $s; }
function requestReset($controller,array $post,int $actor=7): array { $_POST=$post; $GLOBALS['rendered']=null; http_response_code(200); ob_start(); try { $controller->handle(['id_usuario'=>$actor],true); $error=null; } catch(Throwable $e) { $error=get_class($e); } return [http_response_code(),ob_get_clean(),$error,$GLOBALS['rendered']]; }
$db->exec("INSERT INTO rol VALUES(3,'Directora'),(4,'Admin'); INSERT INTO usuario VALUES(8,1,'super','super@example.test','old',1,0),(9,3,'directora','directora@example.test','old',1,0),(10,4,'generic','generic@example.test','old',1,0),(14,2,'teacher','teacher@example.test','old',1,0),(15,1,'inactive','inactive@example.test','old',0,0); INSERT INTO personal_voluntario VALUES(14,8,'Super','Test','Auxiliar de Sala',1),(15,9,'Directora','Test','Auxiliar de Sala',1)");
foreach ([8,9] as $actor) { $_GET=['id'=>'12']; http_response_code(200); ob_start(); $controller->handle(['id_usuario'=>$actor]); $output=ob_get_clean(); checkReset(http_response_code()===200 && $output==='VIEW', "admin actor $actor can view without operational director role"); }
$base=['id'=>'12','confirmar'=>'1','csrf'=>'valid','email'=>'andrea@example.test'];
foreach ([['email'=>'invalid'],['email'=>'actor@example.test'],['csrf'=>'bad']] as $change) { $before=snapshotReset($db); $result=requestReset($controller,array_replace($base,$change)); checkReset($result[0]>=400 && $result[2]===null && snapshotReset($db)===$before,'rejected request leaves state unchanged '.json_encode($change)); }
foreach ([10,14,15,999] as $actor) { $before=snapshotReset($db); $result=requestReset($controller,$base,$actor); checkReset($result[0]===403 && $result[1]==='Solo administradores activos pueden restablecer cuentas.' && $result[2]===null && snapshotReset($db)===$before,"unauthorized actor $actor unchanged"); }
$before=snapshotReset($db); $result=requestReset($controller,array_replace($base,['id'=>'13'])); checkReset($result[0]===409 && snapshotReset($db)===$before,'operational rejected');
$db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit failure'); END");
$before=snapshotReset($db); $result=requestReset($controller,$base); checkReset($result[2]!==null && snapshotReset($db)===$before,'audit failure rolls back');
$db->exec('DROP TRIGGER fail_audit');
$result=requestReset($controller,$base); $row=$db->query('SELECT u.* FROM usuario u JOIN personal_voluntario p ON p.id_usuario=u.id_usuario WHERE p.id_voluntario=12')->fetch(PDO::FETCH_ASSOC);
checkReset($result[0]===200 && $result[1]==='VIEW' && $row && $row['username']==='andrea.motta' && password_verify($result[3]['temporary'],$row['password_hash']) && ($result[3]['row']['username']??null)==='andrea.motta','missing account created and shown');
$result=requestReset($controller,['id'=>'12','confirmar'=>'1','csrf'=>'valid']); $row=$db->query("SELECT * FROM usuario WHERE username='andrea.motta'")->fetch(PDO::FETCH_ASSOC); $audit=json_encode($db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC));
checkReset($result[0]===200 && $result[1]==='VIEW' && password_verify($result[3]['temporary'],$row['password_hash']) && !str_contains($audit,$result[3]['temporary']) && (int)$row['debe_cambiar_password']===1,'linked reset without email and no audit secret');
foreach ([8,9] as $actor) { $before=count($db->query('SELECT * FROM log_auditoria')->fetchAll()); $result=requestReset($controller,['id'=>'12','confirmar'=>'1','csrf'=>'valid'],$actor); $row=$db->query("SELECT password_hash,debe_cambiar_password FROM usuario WHERE username='andrea.motta'")->fetch(PDO::FETCH_ASSOC); $audit=json_encode($db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)); checkReset($result[0]===200 && $result[1]==='VIEW' && $result[2]===null && password_verify($result[3]['temporary'],$row['password_hash']) && (int)$row['debe_cambiar_password']===1 && count($db->query('SELECT * FROM log_auditoria')->fetchAll())===$before+1 && !str_contains($audit,$result[3]['temporary']),"admin actor $actor can reset"); }
echo "CHECKS $checks FAILURES $failures\n"; exit($failures?1:0);
