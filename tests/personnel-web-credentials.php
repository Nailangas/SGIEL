<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
require dirname(__DIR__).'/models/WhatsAppContact.php';
require dirname(__DIR__).'/models/PersonalVoluntario.php';
require dirname(__DIR__).'/models/PersonnelRegistration.php';
require dirname(__DIR__).'/models/Usuario.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico'); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,id_rol INTEGER,username TEXT UNIQUE,email TEXT,password_hash TEXT,activo INTEGER DEFAULT 1,debe_cambiar_password INTEGER DEFAULT 0); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT,funcion_operativa TEXT,pin_fichaje TEXT,valor_hora TEXT,activo INTEGER,id_usuario INTEGER); CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY AUTOINCREMENT,id_voluntario INTEGER); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT)");
$checks=0;$fails=0;
function check(bool $ok,string $name): void { global $checks,$fails; ++$checks; if(!$ok){++$fails;fwrite(STDERR,"FAIL $name\n");} }
function snapshot(PDO $db): array {return [$db->query('SELECT * FROM personal_voluntario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM auxiliar_sala')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM sqlite_sequence')->fetchAll(PDO::FETCH_ASSOC)];}
$input=['dni'=>'30000001','nombre'=>'Ándrea','apellido'=>'Móttá','telefono_whatsapp'=>'+5491123456789','funcion_operativa'=>'Directora','valor_hora'=>'0','pin'=>'1234','email'=>'andrea@example.test','password'=>'synthetic-secret','username'=>''];
$registration=new PersonnelRegistration($db);
try {
 $legacy=PersonnelRegistration::validate($input); $id=$registration->create($legacy,7); check((int)$db->query("SELECT COUNT(*) FROM personal_voluntario WHERE id_voluntario=$id AND id_usuario IS NULL")->fetchColumn()===1,'legacy direct create');
} catch(Throwable $e) {check(false,'legacy direct create: '.get_class($e));}
try {
 $input['dni']='30000002'; $id=$registration->create(PersonnelRegistration::validate($input,true),7);
 $row=$db->query("SELECT u.*,r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol JOIN personal_voluntario p ON p.id_usuario=u.id_usuario WHERE p.id_voluntario=$id")->fetch(PDO::FETCH_ASSOC);
 check($row && $row['username']==='andrea.motta','accent normalization and linkage'); check($row && $row['nombre_rol']==='SuperAdmin','director canonical role'); check($row && password_verify('synthetic-secret',$row['password_hash']) && (int)$row['debe_cambiar_password']===1,'hash and forced change');
 $input['dni']='30000003';$input['funcion_operativa']='Auxiliar de Sala';$id=$registration->create(PersonnelRegistration::validate($input,true),7);$row=$db->query("SELECT u.username,r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol JOIN personal_voluntario p ON p.id_usuario=u.id_usuario WHERE p.id_voluntario=$id")->fetch(PDO::FETCH_ASSOC);check($row && $row['username']==='andrea.motta2' && $row['nombre_rol']==='Personal Pedagogico','suffix and auxiliary role');
 $user=(new Usuario($db))->byUsername('andrea.motta2');check($user && $user['role']==='Personal Pedagogico' && password_verify('synthetic-secret',$user['password_hash']),'auxiliary public login model role and password');
 $input['dni']='30000004';$input['username']='manual.name';$id=$registration->create(PersonnelRegistration::validate($input,true),7);check($db->query("SELECT u.username FROM usuario u JOIN personal_voluntario p ON p.id_usuario=u.id_usuario WHERE p.id_voluntario=$id")->fetchColumn()==='manual.name','manual override');
} catch(Throwable $e) {check(false,'account creation: '.get_class($e).' '.$e->getMessage());}
foreach ([['email','bad'],['password','1234567']] as [$field,$value]) { $bad=$input;$bad['dni']='30000005';$bad[$field]=$value;$before=snapshot($db);try {$registration->create($bad+['web_credentials'=>['username'=>$bad['username'],'email'=>$bad['email'],'password'=>$bad['password']]],7);check(false,"reject $field");}catch(InvalidArgumentException $e){check(snapshot($db)===$before,"reject $field unchanged");}catch(Throwable $e){check(false,"reject $field wrong exception");} }
$input['dni']='30000006';$input['funcion_operativa']='Cocina y Comedor';$before=(int)$db->query('SELECT COUNT(*) FROM usuario')->fetchColumn();try {$registration->create(PersonnelRegistration::validate($input,true),7);check((int)$db->query('SELECT COUNT(*) FROM usuario')->fetchColumn()===$before,'operational no account');}catch(Throwable $e){check(false,'operational registration');}
$input['dni']='30000007';$input['funcion_operativa']='Directora';$before=snapshot($db);$db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit failure'); END");try {$registration->create(PersonnelRegistration::validate($input,true),7);check(false,'audit failure');}catch(Throwable $e){check(snapshot($db)===$before && !$db->inTransaction(),'audit rollback');}
check(!str_contains(json_encode($db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)), 'synthetic-secret'),'no password in audit');
require dirname(__DIR__).'/models/PersonnelEditing.php';
$db->exec('DROP TRIGGER fail_audit');
$editing=new PersonnelEditing($db);
try {
 $person=$editing->find(2); $edit=$person; $edit['snapshot']=PersonnelEditing::fingerprint($person);
 $edit['web_credentials']=['username'=>'edited.synthetic','email'=>'edited@example.test','password'=>''];
 $before=$db->query('SELECT password_hash FROM usuario WHERE id_usuario=(SELECT id_usuario FROM personal_voluntario WHERE id_voluntario=2)')->fetchColumn();
 $editing->save(2,$edit,7);
 $account=$db->query('SELECT u.* FROM usuario u JOIN personal_voluntario p ON p.id_usuario=u.id_usuario WHERE p.id_voluntario=2')->fetch(PDO::FETCH_ASSOC);
 check($account['username']==='edited.synthetic' && $account['email']==='edited@example.test' && $account['password_hash']===$before,'edit account and preserve blank password');
} catch(Throwable $e) {check(false,'edit account: '.get_class($e).' '.$e->getMessage());}
// Exercise collisions through registration with a synthetic, uniquely constrained database.
$collisionDb=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
foreach ($db->query("SELECT sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY rowid")->fetchAll(PDO::FETCH_COLUMN) as $sql) {
 if (str_starts_with($sql,'CREATE TABLE usuario(')) $sql=str_replace('email TEXT,','email TEXT UNIQUE,',$sql);
 $collisionDb->exec($sql);
}
$collisionDb->exec("INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico')");
$collisionRegistration=new PersonnelRegistration($collisionDb);
$long=str_repeat('a',50);
for ($n=1;$n<=10;$n++) {
 $candidate=['dni'=>(string)(31000000+$n),'nombre'=>'Ándrea','apellido'=>'Móttá','telefono_whatsapp'=>'+5491123456789','funcion_operativa'=>'Directora','valor_hora'=>'0','pin'=>'1234','username'=>$long,'email'=>"collision$n@example.test",'password'=>'synthetic-secret'];
 try {
  $id=$collisionRegistration->create(PersonnelRegistration::validate($candidate,true),7);
  $actual=$collisionDb->query("SELECT u.username FROM usuario u JOIN personal_voluntario p ON p.id_usuario=u.id_usuario WHERE p.id_voluntario=$id")->fetchColumn();
  $tail=$n===1?'':(string)$n;
  check($actual===substr($long,0,50-strlen($tail)).$tail && strlen($actual)===50,"50-character collision $n");
 } catch(Throwable $e) {check(false,"50-character collision $n: ".get_class($e));}
}
$before=snapshot($collisionDb);$candidate['dni']='31000011';$candidate['username']='different.name';$candidate['email']='collision1@example.test';
try { $collisionRegistration->create(PersonnelRegistration::validate($candidate,true),7); check(false,'unique email rejected'); }
catch(PDOException $e) {check(snapshot($collisionDb)===$before && !$collisionDb->inTransaction(),'unique email rejected unchanged');}
catch(Throwable $e) {check(false,'unique email wrong exception');}
$collisionEditing=new PersonnelEditing($collisionDb);$person=$collisionEditing->find(2);$edit=$person;$edit['snapshot']=PersonnelEditing::fingerprint($person);$edit['web_credentials']=['username'=>$long,'email'=>'collision2@example.test','password'=>''];$before=snapshot($collisionDb);
try {$collisionEditing->save(2,$edit,7);check(false,'edit duplicate username rejected');}
catch(InvalidArgumentException $e) {check(snapshot($collisionDb)===$before && !$collisionDb->inTransaction(),'edit duplicate username unchanged');}
catch(Throwable $e) {check(false,'edit duplicate username wrong exception');}
// Exercise role selection directly with isolated role sets and no external services.
foreach ([
 ['canonical only', ['Auxiliar de Sala'], 'Auxiliar de Sala'],
 ['canonical first', ['Auxiliar de Sala', 'Personal Pedagogico'], 'Auxiliar de Sala'],
 ['legacy first', ['Personal Pedagogico', 'Auxiliar de Sala'], 'Auxiliar de Sala'],
 ['legacy only', ['Personal Pedagogico'], 'Personal Pedagogico'],
 ['director', ['SuperAdmin', 'Auxiliar de Sala'], 'SuperAdmin'],
] as [$label, $roles, $expected]) {
 $roleDb=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $roleDb->exec('CREATE TABLE rol(id_rol INTEGER PRIMARY KEY AUTOINCREMENT,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,id_rol INTEGER,username TEXT UNIQUE,email TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER)');
 $insertRole=$roleDb->prepare('INSERT INTO rol(nombre_rol) VALUES (?)');
 foreach ($roles as $roleName) $insertRole->execute([$roleName]);
 $roleCount=(int)$roleDb->query('SELECT COUNT(*) FROM rol')->fetchColumn();
 try {
  $id=PersonnelWebCredentials::create($roleDb,$label==='director'?'Directora':'Auxiliar de Sala',['username'=>'test.user','email'=>'test@example.test','password'=>'synthetic-secret']);
  $query=$roleDb->prepare('SELECT r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol WHERE u.id_usuario=?');$query->execute([$id]);
  check($query->fetchColumn()===$expected && (int)$roleDb->query('SELECT COUNT(*) FROM rol')->fetchColumn()===$roleCount,"role selection $label");
 } catch(Throwable $e) {check(false,"role selection $label: ".get_class($e));}
}
$roleDb=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$roleDb->exec('CREATE TABLE rol(id_rol INTEGER PRIMARY KEY AUTOINCREMENT,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,id_rol INTEGER,username TEXT UNIQUE,email TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER)');
$roleDb->exec("INSERT INTO rol(nombre_rol) VALUES ('SuperAdmin')");
$state=static fn()=>[$roleDb->query('SELECT * FROM rol')->fetchAll(PDO::FETCH_ASSOC),$roleDb->query('SELECT * FROM usuario')->fetchAll(PDO::FETCH_ASSOC),$roleDb->query('SELECT * FROM sqlite_sequence')->fetchAll(PDO::FETCH_ASSOC)];
$before=$state();$credentials=['username'=>'test.user','email'=>'test@example.test','password'=>'synthetic-secret'];
try {PersonnelWebCredentials::create($roleDb,'Auxiliar de Sala',$credentials);check(false,'missing role rejected');}
catch(DomainException $e) {check($e->getMessage()==='No se encontró un rol web compatible para el personal.' && $state()===$before,'missing role rejected unchanged');}
catch(Throwable $e) {check(false,'missing role wrong exception');}
try {PersonnelWebCredentials::create($roleDb,'Cocina y Comedor',$credentials);check(false,'incompatible role rejected');}
catch(InvalidArgumentException $e) {check($state()===$before,'incompatible role rejected unchanged');}
catch(Throwable $e) {check(false,'incompatible role wrong exception');}
echo "CHECKS $checks FAILURES $fails\n";exit($fails?1:0);
