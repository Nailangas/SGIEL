<?php
declare(strict_types=1);
// Synthetic scratch database only. Never imports or queries live personnel.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/models/WhatsAppContact.php';
require $root . '/models/PersonalVoluntario.php';
require $root . '/models/PersonnelRegistration.php';
require $root . '/models/PersonnelEditing.php';
require $root . '/models/PersonnelDeactivation.php';
require $root . '/models/ParametroSistema.php';
require $root . '/models/AuxiliaryAvailability.php';
$admin = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$name = 'sgiel_personnel_' . bin2hex(random_bytes(8));
$admin->exec("CREATE DATABASE `$name`");
try {
    $admin->exec("USE `$name`");
    $schema = file_get_contents($root . '/database/schema.sql');
    // PDO does not understand mysql-client DELIMITER directives; use only needed original CREATE TABLE statements.
    $admin->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach (['rol','usuario','personal_voluntario','auxiliar_sala','log_auditoria','jornada','liquidacion','alerta_sistema','espacio_formativo','asignacion_sala_turno','asignacion_custodia_version','disponibilidad_auxiliar'] as $table) {
        if (!preg_match('/CREATE TABLE `'. $table .'` \\(.*?ENGINE=InnoDB[^;]*;/s', $schema, $match)) throw new RuntimeException('Fixture table missing');
        $admin->exec($match[0]);
    }
    $admin->exec('SET FOREIGN_KEY_CHECKS=1');
    $admin->exec("INSERT INTO personal_voluntario(dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,valor_hora) VALUES('12345678','Legacy','Fixture','123','Cocina y Comedor','0123',0)");
    $legacy = $admin->query('SELECT * FROM personal_voluntario')->fetchAll(PDO::FETCH_ASSOC);
    for ($i=0;$i<2;$i++) $admin->exec(file_get_contents($root . '/database/migrations/002_personnel_pin_hash.sql'));
    if ($legacy !== $admin->query('SELECT * FROM personal_voluntario')->fetchAll(PDO::FETCH_ASSOC)) throw new RuntimeException('Migration changed legacy records');
    $type = $admin->query("SELECT COLUMN_TYPE FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='personal_voluntario' AND COLUMN_NAME='pin_fichaje'")->fetchColumn();
    if ($type !== 'varchar(255)') throw new RuntimeException('PIN hash capacity missing');
    $admin->exec("INSERT INTO rol(nombre_rol,descripcion) VALUES('Directora','Synthetic test role')");
    $role = $admin->lastInsertId();
    $user = $admin->prepare('INSERT INTO usuario(id_rol,username,email,password_hash,activo) VALUES(?,?,?, ?,1)');
    $user->execute([$role,'fixture','fixture@example.invalid',password_hash('Fixture-password',PASSWORD_DEFAULT)]);
    $userId = (int)$admin->lastInsertId();
    $values = PersonnelRegistration::validate(['dni'=>'30000001','nombre'=>'Nueva','apellido'=>'Persona','telefono_whatsapp'=>'+54 9 11 2345-6789','funcion_operativa'=>'Auxiliar de Sala','valor_hora'=>'0.00','pin'=>'0456']);
    $id = (new PersonnelRegistration($admin))->create($values,$userId);
    $row = $admin->query('SELECT * FROM personal_voluntario WHERE id_voluntario='.$id)->fetch(PDO::FETCH_ASSOC);
    if (!password_verify('0456',$row['pin_fichaje']) || $row['id_usuario'] !== null || (int)$admin->query('SELECT COUNT(*) FROM auxiliar_sala')->fetchColumn() !== 1 || (int)$admin->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() !== 1) throw new RuntimeException('Registration invariant failed');
    try { (new PersonnelRegistration($admin))->create($values,$userId); throw new RuntimeException('Duplicate accepted'); } catch (DomainException) {}
    if ((int)$admin->query('SELECT COUNT(*) FROM personal_voluntario')->fetchColumn() !== 2 || (int)$admin->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() !== 1) throw new RuntimeException('Duplicate side effect');
    $editing=new PersonnelEditing($admin);
    $edit=$values;$edit['snapshot']=PersonnelEditing::fingerprint($editing->find($id));$edit['dni']='30000009';
    $editing->save($id,$edit,$userId);
    $changed=$admin->query('SELECT * FROM personal_voluntario WHERE id_voluntario='.$id)->fetch(PDO::FETCH_ASSOC);
    if($changed['dni']!=='30000009'||$changed['pin_fichaje']!==$row['pin_fichaje']||(int)$admin->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()!==2)throw new RuntimeException('Edit invariant failed');
    try{$editing->save($id,$edit,$userId);throw new RuntimeException('Stale accepted');}catch(UnexpectedValueException){}
    $edit['snapshot']=PersonnelEditing::fingerprint($editing->find($id));$editing->save($id,$edit,$userId);
    $edit['dni']='12345678';try{$editing->save($id,$edit,$userId);throw new RuntimeException('Duplicate edit accepted');}catch(DomainException){}
    if((int)$admin->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()!==2||$editing->find($id)['dni']!=='30000009')throw new RuntimeException('Edit duplicate/no-op side effect');
    // A second connection probes the actual transaction locks before its commit.
    $probe=new class('mysql:host=127.0.0.1;dbname='.$name.';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]) extends PDO {
        public ?Closure $beforeCommit=null;
        public function commit(): bool { if($this->beforeCommit)($this->beforeCommit)();return parent::commit(); }
    };
    $probe->beforeCommit=function()use($name,$id):void{
        $other=new PDO('mysql:host=127.0.0.1;dbname='.$name.';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $other->exec('SET SESSION innodb_lock_wait_timeout=1');$other->beginTransaction();
        try{$q=$other->prepare('SELECT id_auxiliar FROM auxiliar_sala WHERE id_voluntario=? FOR UPDATE');$q->execute([$id]);throw new RuntimeException('Auxiliary lock missing');}
        catch(PDOException $e){if((int)($e->errorInfo[1]??0)!==1205)throw $e;}
        finally{$other->rollBack();}
    };
    $baja=new PersonnelDeactivation($probe);$preview=$baja->preview($id);
    // Last administrator guard is independent of the own-account guard.
    $admin->exec('UPDATE personal_voluntario SET id_usuario='.$userId.' WHERE id_voluntario='.$id);
    $last=$baja->preview($id);$countBefore=(int)$admin->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
    try{$baja->deactivate($id,['motivo'=>'Last admin test','confirmar'=>'1','snapshot'=>PersonnelDeactivation::snapshot($last)],$userId+1000);throw new RuntimeException('Last administrator accepted');}catch(UnexpectedValueException){}
    if((int)$admin->query('SELECT activo FROM usuario WHERE id_usuario='.$userId)->fetchColumn()!==1||(int)$admin->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()!==$countBefore)throw new RuntimeException('Last admin rejection side effects');
    $admin->exec('UPDATE personal_voluntario SET id_usuario=NULL WHERE id_voluntario='.$id);
    $preview=$baja->preview($id);
    $baja->deactivate($id,['motivo'=>'Synthetic test','confirmar'=>'1','snapshot'=>PersonnelDeactivation::snapshot($preview)],$userId);
    $after=$admin->query('SELECT * FROM personal_voluntario WHERE id_voluntario='.$id)->fetch(PDO::FETCH_ASSOC);
    if((int)$after['activo']!==0||$after['pin_fichaje']!==$row['pin_fichaje']||(int)$admin->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()!==3)throw new RuntimeException('Baja invariant failed');
    try{$baja->deactivate($id,['motivo'=>'Synthetic test','confirmar'=>'1','snapshot'=>PersonnelDeactivation::snapshot($preview)],$userId);throw new RuntimeException('Repeated baja accepted');}catch(UnexpectedValueException){}
    $admin->exec(file_get_contents($root . '/database/migrations/001_system_settings.sql'));
    $avUser = $userId;
    $admin->exec("UPDATE personal_voluntario SET id_usuario=$avUser, activo=1, funcion_operativa='Auxiliar de Sala' WHERE id_voluntario=$id");
    $auxRow = $admin->query("SELECT id_auxiliar FROM auxiliar_sala WHERE id_voluntario=$id")->fetch(PDO::FETCH_ASSOC);
    $auxId = (int)$auxRow['id_auxiliar'];
    $admin->exec("INSERT INTO espacio_formativo(nombre_espacio,cupo_maximo,cupo_disponible) VALUES('Sala Prueba', 20, 20)");
    $espacioId = (int)$admin->lastInsertId();
    $admin->exec("UPDATE parametro_sistema SET disponibilidad_horas=12, manana_inicio='08:00', manana_fin='12:00'");
    $fixedClock = new DateTimeImmutable('2026-11-10 10:00:00', new DateTimeZone('America/Argentina/Buenos_Aires'));
    $avModel = new AuxiliaryAvailability($admin, static fn() => $fixedClock);
    $avData = $avModel->forUser($avUser);
    if (!$avData || $avData['id_auxiliar'] !== $auxId) throw new RuntimeException('Availability user resolution failed');
    $avModel->save($avUser, ['slots' => ['Lunes_Manana', 'Viernes_Tarde'], 'snapshot' => AuxiliaryAvailability::snapshot($avData)]);
    $gridCount = (int)$admin->query("SELECT COUNT(*) FROM disponibilidad_auxiliar WHERE id_auxiliar=$auxId AND disponible=1")->fetchColumn();
    if ($gridCount !== 2) throw new RuntimeException('Availability grid save failed');
    $admin->exec("INSERT INTO asignacion_sala_turno(id_auxiliar, id_espacio, fecha_asignacion, turno, estado_cobertura, asignado_por_directora) VALUES($auxId, $espacioId, '2026-11-16', 'Manana', 'Activa', $userId)");
    $asigId = (int)$admin->lastInsertId();
    $avData2 = $avModel->forUser($avUser);
    $avModel->save($avUser, ['slots' => ['Viernes_Tarde'], 'snapshot' => AuxiliaryAvailability::snapshot($avData2)]);
    $asigStatus = $admin->query("SELECT estado_cobertura FROM asignacion_sala_turno WHERE id_asignacion=$asigId")->fetchColumn();
    $alertCount = (int)$admin->query("SELECT COUNT(*) FROM alerta_sistema WHERE tipo_alerta='Sala Descubierta'")->fetchColumn();
    if ($asigStatus !== 'Requiere Suplente' || $alertCount !== 1) throw new RuntimeException('Availability release/alert invariant failed');
    $admin->exec("UPDATE personal_voluntario SET id_usuario=NULL WHERE id_voluntario=$id");
    echo "PASS: MySQL availability grid save, assignment release with threshold, alert generation and audit invariant.\n";
    echo "PASS: MySQL edit identity/hash preservation, stale rejection, duplicate rollback and no-op audit.\n";
    echo "PASS: MySQL migration twice preserves legacy records; hash capacity; atomic registration; no web account; duplicate has no rows/audit.\n";
} finally {
    $admin->exec("DROP DATABASE `$name`");
}
