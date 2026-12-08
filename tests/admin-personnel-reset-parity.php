<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/DirectorPolicy.php';
require dirname(__DIR__).'/models/AdminAccessPolicy.php';
require dirname(__DIR__).'/models/PersonnelWebAccountReset.php';
require dirname(__DIR__).'/models/PersonnelPinReset.php';
require dirname(__DIR__).'/controllers/PersonnelPinResetController.php';
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'valid'; }
function renderView(string $view, array $data): void { echo 'VIEW'; }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY, nombre_rol TEXT); INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Directora'),(3,'Admin'),(4,'Personal Pedagogico'); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, username TEXT, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER); INSERT INTO usuario VALUES (1,1,'super',1,'old',0),(2,2,'director',1,'old',0),(3,3,'admin',1,'old',0),(4,4,'teacher',1,'old',0),(5,1,'inactive',0,'old',0),(6,4,'target',1,'old',0); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, nombre TEXT, apellido TEXT, funcion_operativa TEXT, activo INTEGER, dni TEXT, pin_fichaje TEXT); INSERT INTO personal_voluntario VALUES (10,6,'Test','Target','Auxiliar de Sala',1,'1','old'),(11,NULL,'Inactive','Target','Auxiliar de Sala',0,'2','old'); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT)");
$db->exec('ALTER TABLE usuario ADD COLUMN email TEXT');
$checks = 0; $failures = 0;
function checkParity(bool $ok, string $label): void { global $checks, $failures; ++$checks; if (!$ok) { ++$failures; fwrite(STDERR, "FAIL $label\n"); } }
function stateParity(PDO $db): array { $state=[]; foreach (['rol','usuario','personal_voluntario','log_auditoria','sqlite_sequence'] as $table) $state[$table]=$db->query("SELECT * FROM $table ORDER BY rowid")->fetchAll(PDO::FETCH_ASSOC); return $state; }
$model = new PersonnelWebAccountReset($db);
foreach ([3,4,5,999] as $actor) {
    $before=stateParity($db); $rejected=false;
    try { $model->reset(10,$actor,password_hash('synthetic',PASSWORD_DEFAULT)); } catch (DomainException) { $rejected=true; }
    checkParity($rejected && stateParity($db)===$before, "web rejects actor $actor without changes");
}
foreach ([1,2] as $actor) {
    $before=(int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
    try { $id=$model->reset(10,$actor,password_hash('synthetic',PASSWORD_DEFAULT)); $ok=$id===6; } catch (DomainException) { $ok=false; }
    $row=$db->query('SELECT password_hash,debe_cambiar_password FROM usuario WHERE id_usuario=6')->fetch(PDO::FETCH_ASSOC);
    checkParity($ok && password_verify('synthetic',$row['password_hash']) && (int)$row['debe_cambiar_password']===1 && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===$before+1, "web permits actor $actor");
}
$before=stateParity($db); $rejected=false; try { $model->reset(11,1,password_hash('synthetic',PASSWORD_DEFAULT)); } catch (DomainException) { $rejected=true; }
checkParity($rejected && stateParity($db)===$before,'web rejects inactive target');
$controller=new PersonnelPinResetController(new PersonnelPinReset($db),new AdminAccessPolicy($db));
foreach ([1,2,3,4,5,999] as $actor) {
    $before=stateParity($db); $_POST=['id'=>'10','csrf'=>'valid','modo'=>'ingresar','pin'=>'1234','confirmar'=>'1']; http_response_code(200); ob_start(); $controller->handle(['id_usuario'=>$actor],true); $output=ob_get_clean(); $status=http_response_code();
    if ($actor <= 2) { $row=$db->query('SELECT pin_fichaje FROM personal_voluntario WHERE id_voluntario=10')->fetchColumn(); checkParity($status===200 && $output==='VIEW' && password_verify('1234',$row) && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===count($before['log_auditoria'])+1,"pin permits actor $actor"); }
    else checkParity($status===403 && stateParity($db)===$before,"pin rejects actor $actor without changes");
}
$before=stateParity($db); $_POST=['id'=>'10','csrf'=>'bad']; http_response_code(200); ob_start(); $controller->handle(['id_usuario'=>1],true); ob_end_clean(); checkParity(http_response_code()===403 && stateParity($db)===$before,'pin csrf unchanged');
$before=stateParity($db); $_POST=['id'=>'11','csrf'=>'valid']; http_response_code(200); ob_start(); $controller->handle(['id_usuario'=>1],true); ob_end_clean(); checkParity(http_response_code()===409 && stateParity($db)===$before,'pin inactive target unchanged');
echo "CHECKS $checks FAILURES $failures\n"; exit($failures ? 1 : 0);
