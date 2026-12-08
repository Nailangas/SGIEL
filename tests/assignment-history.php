<?php
declare(strict_types=1);

// Public model integration only; no application bootstrap, private config or native DB.
$root = dirname(__DIR__);
foreach (['DirectorPolicy', 'RoomShiftAssignment'] as $name) require_once "$root/models/$name.php";
if (is_file("$root/models/AssignmentHistory.php")) require_once "$root/models/AssignmentHistory.php";
$tmp = sys_get_temp_dir() . '/sgiel-assignment-' . bin2hex(random_bytes(8));
mkdir($tmp, 0700);
$db = null;
$checks = 0;
function check(bool $ok, string $message): void {
    global $checks;
    if (!$ok) throw new RuntimeException("FAIL: $message");
    ++$checks;
    echo "PASS: $message\n";
}
function state(PDO $db): array {
    $result = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $result[$table] = $db->query('SELECT * FROM "' . $table . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $result;
}
function rejected(PDO $db, callable $call, string $class, string $message, string $label): void {
    $before = state($db);
    try { $call(); throw new RuntimeException('Expected rejection'); }
    catch (Throwable $e) {
        check($e instanceof $class && $e->getMessage() === $message && state($db) === $before && !$db->inTransaction(), $label);
    }
}
function snapshot(int $id, int $aux, int $actor, string $status = 'Activa', int $room = 1): array {
    return ['id_asignacion'=>$id, 'id_auxiliar'=>$aux, 'id_espacio'=>$room,
        'fecha_asignacion'=>'2026-11-16', 'turno'=>'Manana', 'estado_cobertura'=>$status,
        'asignado_por_directora'=>$actor];
}
try {
    $db = new PDO('sqlite:' . $tmp . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec(<<<'SQL'
PRAGMA foreign_keys=ON;
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT,dni TEXT,activo INTEGER,funcion_operativa TEXT);
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER);
CREATE TABLE disponibilidad_auxiliar(id_auxiliar INTEGER,dia_semana TEXT,turno TEXT,disponible INTEGER);
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT,asignado_por_directora INTEGER);
CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,tipo_alerta TEXT,leida INTEGER,mensaje TEXT);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
CREATE TABLE asignacion_custodia_version(id_version INTEGER PRIMARY KEY AUTOINCREMENT,id_asignacion INTEGER NOT NULL REFERENCES asignacion_sala_turno(id_asignacion),version INTEGER NOT NULL,id_usuario INTEGER NOT NULL REFERENCES usuario(id_usuario),origen_anterior TEXT NOT NULL,anterior TEXT,posterior TEXT NOT NULL,capturado_en TEXT NOT NULL,UNIQUE(id_asignacion,version));
CREATE TRIGGER version_no_update BEFORE UPDATE ON asignacion_custodia_version BEGIN SELECT RAISE(ABORT,'Assignment versions are immutable'); END;
CREATE TRIGGER version_no_delete BEFORE DELETE ON asignacion_custodia_version BEGIN SELECT RAISE(ABORT,'Assignment versions are immutable'); END;
INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar');
INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,2,1),(4,1,0);
INSERT INTO personal_voluntario VALUES(1,1,'Dora','Directora','','',1,'Directora'),(2,2,'Ana','Auxiliar','','',1,'Auxiliar de Sala'),(3,3,'Bea','Auxiliar','','',1,'Auxiliar de Sala'),(4,4,'Ina','Directora','','',0,'Directora');
INSERT INTO auxiliar_sala VALUES(1,2),(2,3);
INSERT INTO espacio_formativo VALUES(1,'Sala Uno',10),(2,'Sala Dos',10);
INSERT INTO disponibilidad_auxiliar VALUES(1,'Lunes','Manana',1);
INSERT INTO alerta_sistema VALUES(1,'Sala Descubierta',0,'Sala Uno 2026-11-16 Manana'),(2,'Otra',0,'Sala Uno 2026-11-16 Manana');
SQL);
    $model = new RoomShiftAssignment($db);
    $before = state($db);
    $id = $model->assign(1, '2026-11-16', 'Manana', 1, 1);
    $board = $model->board('2026-11-16', 'Manana');
    check($id === 1 && $board['salitas'][0]['asignacion']['id_auxiliar'] === 1, 'create returns ID and public board shows assigned auxiliary');
    $events = $db->query('SELECT * FROM asignacion_custodia_version')->fetchAll();
    check(count($events) === 1, 'effective creation appends one history event');
    $history = new AssignmentHistory($db);
    check($history->versions($id) === $events && $history->versions(999) === [], 'public history API preserves unknown legacy without inferred events');
    $event = $events[0];
    check((int)$event['id_usuario'] === 1 && (int)$event['version'] === 1 && $event['anterior'] === null && $event['origen_anterior'] === 'Inexistente' && json_decode($event['posterior'], true, 512, JSON_THROW_ON_ERROR) === snapshot(1,1,1) && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/D', $event['capturado_en']) === 1, 'creation records actual actor, typed non-PII snapshot and capture time');
    $expected = $before;
    $after = state($db);
    $expected['asignacion_sala_turno'] = [snapshot(1,1,1)];
    $expected['asignacion_custodia_version'] = $events;
    $expected['alerta_sistema'][0]['leida'] = 1;
    $expected['log_auditoria'] = [['id_log'=>1,'id_usuario'=>1,'accion'=>'Asignar Auxiliar Sala','tabla_afectada'=>'asignacion_sala_turno','id_registro_afectado'=>1,'detalle_cambio'=>json_encode(['salita'=>'Sala Uno','fecha'=>'2026-11-16','turno'=>'Manana','auxiliar'=>'Auxiliar, Ana','forzada'=>false], JSON_UNESCAPED_UNICODE),'ip_origen'=>'127.0.0.1']];
    $expected['sqlite_sequence'] = $after['sqlite_sequence'];
    check($expected === $after && array_column($after['sqlite_sequence'], 'seq', 'name') === ['alerta_sistema'=>2,'asignacion_sala_turno'=>1,'asignacion_custodia_version'=>1,'log_auditoria'=>1], 'creation preserves all unrelated rows, resolves only matching alert and retains exact audit');
    $prior = state($db);
    check($model->assign(1,'2026-11-16','Manana',1,1) === 1, 'no-op retains assignment ID');
    $next = state($db);
    $prior['log_auditoria'][] = array_replace($prior['log_auditoria'][0], ['id_log'=>2]);
    foreach ($prior['sqlite_sequence'] as &$seq) if ($seq['name'] === 'log_auditoria') $seq['seq'] = 2;
    unset($seq);
    check($next === $prior && $history->versions(1) === $events, 'no-op adds exact existing audit only, without history or other counter changes');
    $beforeReplacement = state($db);
    check($model->assign(1,'2026-11-16','Manana',2,1,true) === 1 && $model->board('2026-11-16','Manana')['salitas'][0]['asignacion']['id_auxiliar'] === 2, 'forced replacement preserves original row and public board behavior');
    $versions = $history->versions(1);
    check(count($versions) === 2 && $versions[0] === $event && $versions[1]['origen_anterior'] === 'Observado' && (int)$versions[1]['version'] === 2 && (int)$versions[1]['id_usuario'] === 1 && json_decode($versions[1]['anterior'],true) === snapshot(1,1,1) && json_decode($versions[1]['posterior'],true) === snapshot(1,2,1), 'replacement appends exact before/after and retains earlier immutable event');
    $replacementState = state($db);
    $beforeReplacement['asignacion_sala_turno'] = [snapshot(1,2,1)];
    $beforeReplacement['asignacion_custodia_version'] = $versions;
    $beforeReplacement['log_auditoria'][] = array_replace($beforeReplacement['log_auditoria'][0], ['id_log'=>3, 'detalle_cambio'=>json_encode(['salita'=>'Sala Uno','fecha'=>'2026-11-16','turno'=>'Manana','auxiliar'=>'Auxiliar, Bea','forzada'=>true], JSON_UNESCAPED_UNICODE)]);
    foreach ($beforeReplacement['sqlite_sequence'] as &$seq) {
        if ($seq['name'] === 'log_auditoria') $seq['seq'] = 3;
        if ($seq['name'] === 'asignacion_custodia_version') $seq['seq'] = 2;
    }
    unset($seq);
    check($replacementState === $beforeReplacement, 'replacement preserves full unrelated state and exact forced audit/counters');
    rejected($db, fn()=>$model->assign(2,'2026-11-16','Manana',2,1,true), DomainException::class, 'Colisión horaria: la auxiliar ya está asignada a Sala Uno en el mismo turno.', 'collision message and all rows/counters preserved');
    rejected($db, fn()=>$model->assign(1,'2026-11-16','Manana',2,1), DomainException::class, 'La auxiliar no tiene disponibilidad declarada para este turno. Confirme si desea forzar la asignación excepcional.', 'availability rejection preserves all rows/counters');
    rejected($db, fn()=>$model->assign(99,'2026-11-16','Manana',1,1), OutOfBoundsException::class, 'Salita no encontrada.', 'missing room preserves existing guard');
    rejected($db, fn()=>$model->assign(1,'2026-11-16','Manana',99,1), DomainException::class, 'La persona seleccionada no es una Auxiliar de Sala activa.', 'missing auxiliary preserves existing guard');
    rejected($db, fn()=>$model->assign(1,'invalid','Manana',1,1), InvalidArgumentException::class, 'Fecha inválida. Debe ser YYYY-MM-DD.', 'invalid date guard unchanged');
    rejected($db, fn()=>$model->assign(1,'2026-11-16','Noche',1,1), InvalidArgumentException::class, 'Turno inválido.', 'invalid shift guard unchanged');
    rejected($db, fn()=>$model->assign(1,'2026-11-16','Manana',1,4), DomainException::class, 'Solo la Directora activa puede asignar auxiliares.', 'inactive actor rejected without any mutation');
    rejected($db, fn()=>$model->assign(1,'2026-11-16','Manana',1,2), DomainException::class, 'Solo la Directora activa puede asignar auxiliares.', 'non-director actor rejected without any mutation');
    foreach (['UPDATE asignacion_custodia_version SET id_usuario=2', 'DELETE FROM asignacion_custodia_version'] as $sql) {
        rejected($db, fn()=>$db->exec($sql), PDOException::class, 'SQLSTATE[23000]: Integrity constraint violation: 19 Assignment versions are immutable', 'append-only restriction rejects mutation with full state unchanged');
    }
    $db->exec("INSERT INTO asignacion_sala_turno VALUES(2,1,2,'2026-11-16','Manana','Requiere Suplente',1)");
    check($history->versions(2) === [], 'existing legacy row has no invented historical actor/version');
    $model->assign(2,'2026-11-16','Manana',1,1);
    $legacy = $history->versions(2);
    check(count($legacy) === 1 && $legacy[0]['origen_anterior'] === 'Desconocido' && json_decode($legacy[0]['anterior'],true) === snapshot(2,1,1,'Requiere Suplente',2) && json_decode($legacy[0]['posterior'],true) === snapshot(2,1,1,'Activa',2), 'legacy before is captured now and marked unknown, not backfilled');
    foreach (['asignacion_custodia_version'=>'history failure', 'log_auditoria'=>'audit failure'] as $table=>$message) {
        $db->exec("UPDATE alerta_sistema SET leida=0 WHERE id_alerta=1");
        $db->exec("CREATE TRIGGER fail_insert BEFORE INSERT ON $table BEGIN SELECT RAISE(ABORT,'$message'); END");
        rejected($db, fn()=>$model->assign(1,'2026-11-16','Manana',1,1), DomainException::class, 'Colisión horaria: la auxiliar ya está asignada a Sala Dos en el mismo turno.', 'collision still precedes injected write failure');
        rejected($db, fn()=>$model->assign(1,'2026-11-17','Tarde',1,1,true), PDOException::class, "SQLSTATE[23000]: Integrity constraint violation: 19 $message", "$message rolls back new row, history, alerts, audit and counters");
        rejected($db, fn()=>$model->assign(1,'2026-11-16','Manana',2,1,false), DomainException::class, 'La auxiliar no tiene disponibilidad declarada para este turno. Confirme si desea forzar la asignación excepcional.', 'availability guard remains prior to write');
        // Change only recorded assigning actor on a replacement to exercise UPDATE rollback.
        $db->exec("INSERT INTO usuario VALUES(5,1,1); INSERT INTO personal_voluntario VALUES(5,5,'Otra','Directora','','',1,'Directora')");
        rejected($db, fn()=>$model->assign(1,'2026-11-16','Manana',2,5,true), PDOException::class, "SQLSTATE[23000]: Integrity constraint violation: 19 $message", "$message rolls back existing row and every counter");
        $db->exec('DROP TRIGGER fail_insert');
        // Retain this synthetic actor for subsequent checks, without rewriting production data.
        if ($table === 'asignacion_custodia_version') $db->exec('DELETE FROM personal_voluntario WHERE id_voluntario=5; DELETE FROM usuario WHERE id_usuario=5');
    }
    $db->exec('ALTER TABLE asignacion_custodia_version RENAME TO unavailable_history');
    $before = state($db);
    try { $model->assign(1,'2026-11-17','Tarde',1,1,true); throw new RuntimeException('Expected missing table failure'); }
    catch (PDOException $e) { check(str_contains($e->getMessage(), 'no such table: asignacion_custodia_version') && state($db) === $before && !$db->inTransaction(), 'missing history table fails closed and rolls back all rows/counters'); }
    echo "CHECKS: $checks\n";
} finally {
    unset($model, $history, $call);
    $db = null;
    // Remove only the file and directory created by this runner.
    if (is_file($tmp . '/fixture.sqlite')) unlink($tmp . '/fixture.sqlite');
    rmdir($tmp);
}
