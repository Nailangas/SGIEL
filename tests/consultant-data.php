<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/ConsultantData.php';

$checks = 0;
function check(bool $ok, string $message): void { global $checks; $checks++; if (!$ok) throw new RuntimeException($message); }
class LoggedPDO extends PDO {
    public array $statements = [];
    public bool $logging = false;
    public function prepare(string $query, array $options = []): PDOStatement|false {
        if ($this->logging) $this->statements[] = $query;
        return parent::prepare($query, $options);
    }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
        if ($this->logging) $this->statements[] = $query;
        return $fetchMode === null ? parent::query($query) : parent::query($query, $fetchMode, ...$fetchModeArgs);
    }
    public function exec(string $statement): int|false {
        if ($this->logging) $this->statements[] = $statement;
        return parent::exec($statement);
    }
}
$db = new LoggedPDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
foreach ([
    'CREATE TABLE rol (id_rol INTEGER, nombre_rol TEXT)',
    'CREATE TABLE usuario (id_usuario INTEGER, id_rol INTEGER, activo INTEGER)',
    'CREATE TABLE infante (id_infante INTEGER, nombre TEXT, apellido TEXT, estado_expediente TEXT, dni TEXT)',
    'CREATE TABLE espacio_formativo (id_espacio INTEGER, nombre_espacio TEXT, activo INTEGER)',
    'CREATE TABLE matricula (id_matricula INTEGER, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT)',
    'CREATE TABLE asistencia_infante (id_asistencia INTEGER, id_matricula INTEGER, fecha TEXT, estado_presentismo TEXT, hora_registro TEXT)',
    'CREATE TABLE retiro_infante (id_asistencia INTEGER, activo INTEGER)',
    'CREATE TABLE personal_voluntario (id_voluntario INTEGER, nombre TEXT, apellido TEXT, activo INTEGER, dni TEXT)',
    'CREATE TABLE jornada (id_jornada INTEGER, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, estado_jornada TEXT)',
    'CREATE TABLE ficha_medica (id_ficha INTEGER, id_infante INTEGER)',
    'CREATE TABLE apto_fisico (id_ficha INTEGER, fecha_vencimiento TEXT)',
    'CREATE TABLE alerta_sistema (tipo_alerta TEXT, leida INTEGER, id_infante_apto INTEGER)',
    'CREATE TABLE poliza_seguro (tipo_cobertura TEXT, fecha_vencimiento TEXT, estado_poliza TEXT)',
    "INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Personal Pedagogico')",
    'INSERT INTO usuario VALUES (1,1,1),(2,2,1),(3,1,0)',
    "INSERT INTO infante VALUES (1,'Ana','Perez','Activo','SECRET'),(2,'Ana','Perez','Activo','SECRET'),(3,'100%','Literal','Activo','SECRET')",
    "INSERT INTO espacio_formativo VALUES (1,'Sala Azul',1)",
    "INSERT INTO matricula VALUES (1,1,1,'Vigente'),(2,2,1,'Vigente'),(3,3,1,'Vigente')",
    "INSERT INTO asistencia_infante VALUES (1,1,'2026-01-10','Presente','09:00:00'),(2,2,'2026-01-10','Presente','09:01:00')",
    'INSERT INTO retiro_infante VALUES (2,1)',
    "INSERT INTO personal_voluntario VALUES (1,'Eva','Lopez',1,'SECRET')",
    "INSERT INTO jornada VALUES (1,1,'2026-01-10','08:00:00',NULL,'Abierta')",
    'INSERT INTO ficha_medica VALUES (1,1),(2,2)',
    "INSERT INTO apto_fisico VALUES (1,'2025-01-01'),(1,'2027-01-01'),(2,'2025-01-01')",
    "INSERT INTO alerta_sistema VALUES ('Apto Fisico Vencido',0,1),('Apto Fisico Vencido',0,2)",
    "INSERT INTO poliza_seguro VALUES ('Edilicio EBY','2026-01-11','Vigente')",
] as $sql) $db->exec($sql);
$source = new ConsultantData($db, fn() => new DateTimeImmutable('2026-01-10 10:00:00-03:00'));
$run = fn(string $op, array $filters = [], int $actor = 1, string $role = 'SuperAdmin') => $source->query($op, $filters, $actor, $role);
$db->exec("INSERT INTO infante VALUES (4,'Historica','Ejemplo','Inactivo','SECRET')");
$db->exec("INSERT INTO matricula VALUES (4,4,1,'Finalizada')");
$db->exec("INSERT INTO asistencia_infante VALUES (4,4,'2025-01-10','Presente','09:00:00'),(5,4,'2026-01-10','Presente','09:00:00')");
// Adversarial columns exist on every data table but are never part of the API.
foreach (['infante','personal_voluntario','asistencia_infante','jornada','matricula','espacio_formativo','retiro_infante','ficha_medica','apto_fisico','alerta_sistema','poliza_seguro'] as $table) {
    foreach (['contacto','notas','cuenta'] as $column) {
        $db->exec("ALTER TABLE $table ADD COLUMN $column TEXT DEFAULT 'CANARY_{$column}'");
    }
}
$db->logging = true;
$historical = $run('children_presence', ['from'=>'2025-01-10','to'=>'2025-01-10']);
check($historical['total'] === 1 && $historical['rows'] === [['nombre'=>'Historica','apellido'=>'Ejemplo','sala'=>'Sala Azul','fecha'=>'2025-01-10','estado'=>'Presente','hora'=>'09:00:00','retirado'=>false]], 'historical attendance includes inactive enrollment');
$before = $db->query("SELECT total_changes()")->fetchColumn();
$r = $run('children_presence');
check($r['total'] === 2 && count($r['rows']) === 2, 'attendance total');
check(array_keys($r['rows'][0]) === ['nombre','apellido','sala','fecha','estado','hora','retirado'], 'attendance projection');
check($r['rows'] === [
 ['nombre'=>'Ana','apellido'=>'Perez','sala'=>'Sala Azul','fecha'=>'2026-01-10','estado'=>'Presente','hora'=>'09:00:00','retirado'=>false],
 ['nombre'=>'Ana','apellido'=>'Perez','sala'=>'Sala Azul','fecha'=>'2026-01-10','estado'=>'Presente','hora'=>'09:01:00','retirado'=>true],
], 'today roster and active departure');
$r = $run('personnel_presence'); check($r['total'] === 1 && $r['rows'][0]['estado'] === 'Abierta', 'jornada');
$r = $run('children_lookup', ['name'=>'Ana']); check($r['total'] === 2 && $r['ambiguous'] === true, 'ambiguity');
$r = $run('children_lookup', ['name'=>'%']); check($r['total'] === 1 && $r['rows'][0]['nombre'] === '100%', 'literal wildcard');
$r = $run('medical_expiry'); check($r['total'] === 1 && $r['rows'][0]['apellido'] === 'Perez', 'latest expiry and pending');
$r = $run('insurance_expiry', ['from'=>'2026-01-01','to'=>'2026-01-31']); check($r['total'] === 1, 'insurance expiry');
check(array_keys($r['rows'][0]) === ['tipo_cobertura','fecha_vencimiento','estado'], 'insurance projection');
foreach (['children_presence','personnel_presence','medical_expiry','insurance_expiry'] as $op) check(!str_contains(json_encode($run($op)), 'SECRET'), 'privacy ' . $op);
check($run('children_presence', ['sala'=>999])['total'] === 0, 'empty is available');
check($run('personnel_lookup', ['name'=>"' OR 1=1 --"])['total'] === 0, 'prepared name');
check($run('children_presence', ['from'=>'2026-01-11','to'=>'2026-01-12'])['total'] === 0, 'date range');
check($run('children_presence')['consulted_at'] === '2026-01-10T10:00:00-03:00', 'clock metadata');
$db->logging = false;
for ($i=10; $i<115; $i++) $db->exec("INSERT INTO personal_voluntario (id_voluntario,nombre,apellido,activo,dni) VALUES ($i,'Test','Bound',1,'SECRET')");
$db->logging = true;
$bounded=$run('personnel_lookup', ['name'=>'Bound']); check($bounded['total'] === 105 && count($bounded['rows']) === 100 && $bounded['truncated'], 'bounded accurate count');
$before = $db->query('SELECT total_changes()')->fetchColumn();
$missing = new ConsultantData(new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]));
check($missing->query('children_presence', [], 1, 'SuperAdmin')['status'] === 'unavailable', 'unavailable');
foreach ([[1,'Personal Pedagogico'],[2,'SuperAdmin'],[3,'SuperAdmin']] as [$id,$role]) {
    try { $run('children_presence', [], $id, $role); throw new RuntimeException('access allowed'); } catch (DomainException $e) {}
}
try { $run('children_presence', ['sql'=>'DELETE']); throw new RuntimeException('filter allowed'); } catch (InvalidArgumentException $e) {}
check($before === $db->query('SELECT total_changes()')->fetchColumn(), 'query wrote data');
$expectKeys = [
 'children_presence'=>['nombre','apellido','sala','fecha','estado','hora','retirado'],
 'personnel_presence'=>['nombre','apellido','fecha','estado','hora_entrada','hora_salida'],
 'children_lookup'=>['nombre','apellido','sala','estado'],
 'personnel_lookup'=>['nombre','apellido','estado'],
 'medical_expiry'=>['nombre','apellido','fecha_vencimiento'],
 'insurance_expiry'=>['tipo_cobertura','fecha_vencimiento','estado'],
];
$expectedRows = [
 'children_presence'=>[
  ['nombre'=>'Ana','apellido'=>'Perez','sala'=>'Sala Azul','fecha'=>'2026-01-10','estado'=>'Presente','hora'=>'09:00:00','retirado'=>false],
  ['nombre'=>'Ana','apellido'=>'Perez','sala'=>'Sala Azul','fecha'=>'2026-01-10','estado'=>'Presente','hora'=>'09:01:00','retirado'=>true]],
 'personnel_presence'=>[['nombre'=>'Eva','apellido'=>'Lopez','fecha'=>'2026-01-10','estado'=>'Abierta','hora_entrada'=>'08:00:00','hora_salida'=>null]],
 'children_lookup'=>[['nombre'=>'Ana','apellido'=>'Perez','sala'=>'Sala Azul','estado'=>'Activo'],['nombre'=>'Ana','apellido'=>'Perez','sala'=>'Sala Azul','estado'=>'Activo']],
 'personnel_lookup'=>[['nombre'=>'Eva','apellido'=>'Lopez','estado'=>1]],
 'medical_expiry'=>[['nombre'=>'Ana','apellido'=>'Perez','fecha_vencimiento'=>'2025-01-01']],
 'insurance_expiry'=>[['tipo_cobertura'=>'Edilicio EBY','fecha_vencimiento'=>'2026-01-11','estado'=>'Vigente']],
];
foreach ($expectKeys as $op=>$keys) {
    $filters = str_ends_with($op, '_lookup') ? ['name'=>$op === 'children_lookup' ? 'Ana' : 'Eva'] : [];
    $result = $run($op, $filters);
    check(array_keys($result) === ['status','rows','total','truncated','ambiguous','source','consulted_at'], "$op envelope");
    check($result['status'] === 'ok' && count($result['rows']) > 0, "$op available");
    foreach ($result['rows'] as $row) check(array_keys($row) === $keys, "$op exact projection");
    check($result['rows'] === $expectedRows[$op], "$op exact values");
    foreach (['SECRET','CANARY_contacto','CANARY_notas','CANARY_cuenta'] as $canary) check(!str_contains(json_encode($result), $canary), "$op excludes $canary");
}
foreach ([
 ['bogus', [], 'Consulta inválida.'], ['children_presence',['name'=>'Ana'],'Consulta inválida.'],
 ['personnel_presence',['sala'=>1],'Consulta inválida.'], ['children_lookup',['from'=>'2026-01-01'],'Consulta inválida.'],
 ['personnel_lookup',['sala'=>1],'Consulta inválida.'], ['medical_expiry',['name'=>'Ana'],'Consulta inválida.'],
 ['insurance_expiry',['sala'=>1],'Consulta inválida.'], ['children_presence',['from'=>null],'Filtro inválido.'],
 ['children_presence',['from'=>'2026-02-30'],'Fecha inválida.'], ['children_presence',['to'=>1],'Fecha inválida.'],
 ['children_presence',['sala'=>0],'Sala inválida.'], ['children_presence',['sala'=>'1'],'Sala inválida.'],
 ['children_lookup',[],'Nombre inválido.'], ['personnel_lookup',['name'=>' '],'Nombre inválido.'],
 ['children_lookup',['name'=>str_repeat('a',201)],'Nombre inválido.'],
 ['medical_expiry',['from'=>'2026-01-02','to'=>'2026-01-01'],'Rango inválido.'],
] as [$op,$filters,$message]) {
    try { $run($op,$filters); check(false, "accepted invalid $op"); }
    catch (InvalidArgumentException $e) { check($e->getMessage() === $message, "invalid error $op"); }
}
// Exercise each allowed filter on each operation, including types, null and boundaries.
foreach (['children_presence','personnel_presence','medical_expiry','insurance_expiry'] as $op) {
    foreach (['from','to'] as $key) {
        foreach ([null, 1, true, [], '2025-02-29', '2026-13-01', '2026-1-01', ''] as $value) {
            try { $run($op, [$key=>$value]); check(false, "$op $key accepted invalid"); }
            catch (InvalidArgumentException $e) { check($e->getMessage() === ($value === null ? 'Filtro inválido.' : 'Fecha inválida.'), "$op $key invalid type/date"); }
        }
        $leapFilters = [$key=>'2024-02-29'];
        if (str_ends_with($op, '_presence')) $leapFilters[$key === 'from' ? 'to' : 'from'] = '2024-02-29';
        check($run($op, $leapFilters)['status'] === 'ok', "$op $key leap date");
    }
}
foreach (['children_presence','children_lookup'] as $op) {
    $base = $op === 'children_lookup' ? ['name'=>'Ana'] : [];
    foreach ([null, 0, -1, '1', 1.0, true, []] as $value) {
        try { $run($op, $base + ['sala'=>$value]); check(false, "$op invalid room accepted"); }
        catch (InvalidArgumentException $e) { check($e->getMessage() === ($value === null ? 'Filtro inválido.' : 'Sala inválida.'), "$op invalid room"); }
    }
    check($run($op, $base + ['sala'=>1])['total'] === 2, "$op positive room");
}
foreach (['children_lookup','personnel_lookup'] as $op) {
    foreach ([null, 1, true, [], '', " \t ", str_repeat('x',201)] as $value) {
        try { $run($op, ['name'=>$value]); check(false, "$op invalid name accepted"); }
        catch (InvalidArgumentException $e) { check($e->getMessage() === ($value === null ? 'Filtro inválido.' : 'Nombre inválido.'), "$op invalid name"); }
    }
    check($run($op, ['name'=>str_repeat('x',200)])['total'] === 0, "$op 200-byte name");
    $name = $op === 'children_lookup' ? 'Ana' : 'Eva';
    check($run($op, ['name'=>"  $name  "])['rows'] === $expectedRows[$op], "$op trimmed name");
}
foreach (['children_presence','personnel_presence'] as $op) {
    check($run($op, ['from'=>'2026-01-10'])['rows'] === $expectedRows[$op], "$op from-only defaults to today");
    check($run($op, ['to'=>'2026-01-10'])['rows'] === $expectedRows[$op], "$op to-only defaults from today");
    foreach ([['from'=>'2026-01-11'],['to'=>'2026-01-09']] as $filters) {
        try { $run($op, $filters); check(false, "$op default range accepted"); }
        catch (InvalidArgumentException $e) { check($e->getMessage() === 'Rango inválido.', "$op default range"); }
    }
}
foreach (['medical_expiry','insurance_expiry'] as $op) {
    $date = $op === 'medical_expiry' ? '2025-01-01' : '2026-01-11';
    check($run($op, ['from'=>$date])['rows'] === $expectedRows[$op], "$op from-only unbounded end");
    check($run($op, ['to'=>$date])['rows'] === $expectedRows[$op], "$op to-only unbounded start");
}
check($run('children_lookup',['name'=>'Ana','sala'=>999])['total'] === 0, 'lookup room filter');
check($run('personnel_lookup',['name'=>'_'])['total'] === 0, 'underscore literal');
check($run('children_lookup',['name'=>str_repeat('x',200)])['total'] === 0, 'name length boundary');
check($run('medical_expiry',['from'=>'2025-01-01','to'=>'2025-01-01'])['total'] === 1, 'medical inclusive dates');
check($run('insurance_expiry',['from'=>'2026-01-11','to'=>'2026-01-11'])['total'] === 1, 'insurance inclusive dates');
check($run('personnel_presence',['from'=>'2026-01-11','to'=>'2026-01-11'])['total'] === 0, 'personnel date filter');
foreach ([[0,'SuperAdmin'],[1,'Personal Pedagogico'],[2,'SuperAdmin'],[3,'SuperAdmin']] as [$id,$role]) {
    $start = count($db->statements);
    try { $run('children_presence', [], $id, $role); check(false, 'access accepted'); }
    catch (DomainException $e) { check($e->getMessage() === 'Acceso denegado.', 'access error'); }
    $queries = array_slice($db->statements, $start);
    check(count($queries) === (($id > 0 && $role === 'SuperAdmin') ? 1 : 0), 'denial before data reads');
}
$unavailable = $missing->query('children_presence', [], 1, 'SuperAdmin');
check($unavailable['status'] === 'unavailable' && $unavailable['total'] === null && $unavailable['rows'] === [], 'failure is not zero');
check(count($db->statements) > 0, 'query log populated');
foreach ($db->statements as $sql) check((bool)preg_match('/^\s*SELECT\b/i', $sql), 'non-SELECT statement: '.$sql);
check($before === $db->query('SELECT total_changes()')->fetchColumn(), 'all rejected requests preserve counter');
// Unique counts must filter records before bounding and group by identity, not name.
$db->logging = false;
$db->exec("INSERT INTO espacio_formativo (id_espacio,nombre_espacio,activo) VALUES (2,'Sala Roja',1)");
$db->exec("INSERT INTO matricula (id_matricula,id_infante,id_espacio,estado_matricula) VALUES (200,1,2,'Vigente'),(201,2,2,'Vigente')");
$db->exec("INSERT INTO asistencia_infante (id_asistencia,id_matricula,fecha,estado_presentismo,hora_registro) VALUES (200,200,'2026-01-10','Presente','10:00'),(201,201,'2026-01-10','Presente','10:00')");
for ($i=300; $i<405; $i++) {
    $db->exec("INSERT INTO infante (id_infante,nombre,apellido,estado_expediente,dni) VALUES ($i,'Duplicado','Znombre','Activo','SECRET')");
    $db->exec("INSERT INTO matricula (id_matricula,id_infante,id_espacio,estado_matricula) VALUES ($i,$i,1,'Vigente')");
    $db->exec("INSERT INTO asistencia_infante (id_asistencia,id_matricula,fecha,estado_presentismo,hora_registro) VALUES ($i,$i,'2026-01-10','Presente','10:00')");
}
$db->exec("INSERT INTO jornada (id_jornada,id_voluntario,fecha,hora_entrada,hora_salida,estado_jornada) VALUES (200,1,'2026-01-10','10:00',NULL,'Abierta')");
$db->logging = true;
$beforeUnique = $db->query('SELECT total_changes()')->fetchColumn();
$unique = $run('children_present_unique');
check($unique['total'] === 107 && count($unique['rows']) === 100 && $unique['truncated'], 'exact bounded unique children');
check(array_keys($unique['rows'][0]) === ['nombre','apellido','sala'], 'unique child projection');
check($run('children_present_unique',['sala'=>2])['total'] === 2, 'room filter before unique count');
$anaRows = array_values(array_filter($unique['rows'], fn($row) => $row['nombre'] === 'Ana'));
check(count($anaRows) === 2 && $anaRows[0]['sala'] === 'Sala Azul, Sala Roja' && $anaRows[1]['sala'] === 'Sala Roja', 'same names stay distinct and qualifying rooms aggregate');
check($run('children_present_unique',['from'=>'2025-01-10','to'=>'2025-01-10'])['total'] === 1, 'historical eligibility');
$personnel = $run('personnel_present_unique');
check($personnel['total'] === 1 && $personnel['rows'] === [['nombre'=>'Eva','apellido'=>'Lopez']], 'duplicate shifts count once');
check(!str_contains(json_encode([$unique,$personnel]), 'SECRET'), 'unique projections private');
check($db->query('SELECT total_changes()')->fetchColumn() === $beforeUnique, 'unique reads do not mutate');
foreach ($db->statements as $sql) check((bool)preg_match('/^\s*SELECT\b/i', $sql), 'unique queries read only');
// Filtering precedes grouping and the 100-person bound; room labels contain only qualifying records.
$db->logging = false;
$db->exec("INSERT INTO retiro_infante (id_asistencia,activo) VALUES (200,1),(201,1)");
$db->exec("INSERT INTO asistencia_infante (id_asistencia,id_matricula,fecha,estado_presentismo,hora_registro) VALUES (500,200,'2026-01-10','Ausente','10:00'),(501,200,'2026-01-09','Presente','10:00')");
$db->exec("INSERT INTO jornada (id_jornada,id_voluntario,fecha,hora_entrada,hora_salida,estado_jornada) VALUES (201,1,'2026-01-10','10:00','11:00','Abierta'),(202,10,'2026-01-10','10:00',NULL,'Cerrada')");
$db->logging = true;
$beforeExtra = $db->query('SELECT total_changes()')->fetchColumn();
check($run('children_present_unique')['total'] === 106, 'mixed withdrawal counts once; all withdrawn excluded');
check($run('children_present_unique',['sala'=>2])['total'] === 0, 'withdrawn and absent room records excluded');
check($run('children_present_unique',['from'=>'2026-01-09','to'=>'2026-01-09'])['rows'] === [['nombre'=>'Ana','apellido'=>'Perez','sala'=>'Sala Roja']], 'historical date and room');
check($run('personnel_present_unique')['total'] === 1, 'closed or exited shifts excluded');
check($run('personnel_present_unique',['from'=>'2026-01-09','to'=>'2026-01-09'])['total'] === 0, 'unique personnel date filter');
check($db->query('SELECT total_changes()')->fetchColumn() === $beforeExtra, 'additional unique reads do not mutate');
foreach ($db->statements as $sql) check((bool)preg_match('/^\s*SELECT\b/i', $sql), 'additional queries read only');
echo "consultant-data: $checks checks OK\n";
