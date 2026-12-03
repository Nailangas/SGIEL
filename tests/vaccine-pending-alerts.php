<?php
declare(strict_types=1);
$args = array_slice($argv, 1);
if ($args === ['--help']) {
    echo "Usage: php tests/vaccine-pending-alerts.php [--isolated-only|--help]\nWARNING: default execution probes local MySQL. --isolated-only skips that probe.\n";
    exit(0);
}
if ($args !== [] && $args !== ['--isolated-only']) {
    fwrite(STDERR, "Unknown option. Use --help.\n");
    exit(2);
}
$isolatedOnly = $args === ['--isolated-only'];
require dirname(__DIR__) . '/models/MedicalRecord.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/fixtures/vaccine-schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/fixtures/vaccine-pending-alert-schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/fixtures/medical-schema.sql'));
$db->exec('CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT);
CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY, id_infante INTEGER);
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
CREATE TABLE apto_fisico (id_apto INTEGER, id_ficha INTEGER);
CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER, id_ficha INTEGER);
INSERT INTO infante VALUES (1,"551","Synthetic","Child","2020-01-01"),(2,"552","Other","Child","2020-01-01");
INSERT INTO ficha_medica VALUES (1,1),(2,2);
INSERT INTO personal_voluntario VALUES (1,1,"Directora",1),(2,2,"Directora",0),(3,3,"Auxiliar de Sala",1);
INSERT INTO alerta_sistema(tipo_alerta,prioridad,mensaje) VALUES ("Sala Descubierta","Critica","Unrelated");');
$model = new MedicalRecord($db);
$checks = 0;
function verifyPending(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException("FAIL: $label");
    ++$checks; echo "PASS $label\n";
}
// Mutations use the public model. This synthetic sink observes alert/audit effects;
// clinical records are read through getFullRecord, not private implementation storage.
function alerts(): array { global $db; return $db->query('SELECT * FROM alerta_sistema ORDER BY id_alerta')->fetchAll(PDO::FETCH_ASSOC); }
function snapshot(): array {
    global $db, $model;
    return [$model->getFullRecord(1), $model->getFullRecord(2), alerts(),
        $db->query('SELECT * FROM log_auditoria ORDER BY id_log')->fetchAll(PDO::FETCH_ASSOC),
        $db->query('SELECT * FROM sqlite_sequence ORDER BY name')->fetchAll(PDO::FETCH_ASSOC)];
}
function rejects(callable $call, string $class, string $message, string $label): void {
    $before = snapshot(); $caught = null;
    try { $call(); } catch (Throwable $e) { $caught = $e; }
    verifyPending($caught instanceof $class && $caught->getMessage() === $message && snapshot() === $before, $label);
}
$id = $model->addVaccine(1, 'Private vaccine', 'First', 'Pendiente', null, 1, 1);
$record = $model->getFullRecord(1)['vacunas'][0];
verifyPending(count(alerts()) === 2 && (int)($record['id_alerta_pendiente'] ?? 0) === (int)alerts()[1]['id_alerta'], 'new pending dose persists exactly one linked alert');
verifyPending(alerts()[1]['tipo_alerta'] === 'Dosis Pendiente' && alerts()[1]['mensaje'] === 'Hay una dosis pendiente de seguimiento.' && alerts()[1]['enlace_whatsapp_uri'] === null, 'general payload is generic and has no external link');
$id2 = $model->addVaccine(1, 'Private vaccine', 'Second', 'Pendiente', null, 1, 1);
verifyPending(count(alerts()) === 3 && alerts()[1]['id_alerta'] !== alerts()[2]['id_alerta'], 'different doses have independent alerts');
rejects(fn() => $model->addVaccine(1,'Private vaccine','First','Pendiente',null,1,1), InvalidArgumentException::class, 'La dosis de vacuna ya se encuentra registrada como Pendiente.', 'duplicate pending leaves dose alert audit and counters unchanged');
foreach ([2,3,999] as $actor) rejects(fn() => $model->addVaccine(1,'Denied','First','Pendiente',null,$actor,1), DomainException::class, 'Acceso denegado: solo la Directora activa puede registrar vacunas.', "actor $actor cannot mutate");
rejects(fn() => $model->addVaccine(1,'Foreign','First','Pendiente',null,1,2), InvalidArgumentException::class, 'La ficha médica no corresponde al infante especificado.', 'foreign child cannot mutate');
rejects(fn() => $model->addVaccine(1,'Invalid','First','Pendiente','2021-01-01',1,1), InvalidArgumentException::class, 'Una dosis pendiente no debe registrar fecha de aplicación.', 'contradictory pending date cannot mutate');
verifyPending($model->addVaccine(1,'Private vaccine','First','Aplicada','2021-01-01',1,1) === $id && (int)alerts()[1]['leida'] === 1 && (int)alerts()[2]['leida'] === 0 && alerts()[0]['mensaje'] === 'Unrelated' && (int)alerts()[0]['leida'] === 0, 'same dose resolves only its linked alert and preserves other alert types');
rejects(fn() => $model->addVaccine(1,'Private vaccine','First','Aplicada','2021-02-01',1,1), InvalidArgumentException::class, 'La vacuna ya fue aplicada en fecha 2021-01-01.', 'repeat applied preserves existing date and all effects');
$beforeAlerts = alerts();
$model->addVaccine(1,'Direct','First','Aplicada','2021-01-01',1,1);
verifyPending(alerts() === $beforeAlerts, 'direct applied creates no alert');
$db->exec("INSERT INTO vacuna_infante(id_ficha,nombre_vacuna,dosis,estado_vacunacion) VALUES(1,'Legacy','First','Pendiente')");
$model->addVaccine(1,'Legacy','First','Aplicada','2021-01-01',1,1);
verifyPending(alerts() === $beforeAlerts && $model->getFullRecord(1)['vacunas'][3]['id_alerta_pendiente'] === null, 'legacy unlinked pending applies without invented linkage or resolution');
foreach (['alerta_sistema','log_auditoria'] as $table) {
    $db->exec("CREATE TRIGGER fail_pending BEFORE INSERT ON $table BEGIN SELECT RAISE(ABORT, 'Synthetic failure'); END");
    rejects(fn() => $model->addVaccine(1,'Rollback','First','Pendiente',null,1,1), PDOException::class, 'SQLSTATE[23000]: Integrity constraint violation: 19 Synthetic failure', "$table failure rolls back dose alert audit and counters");
    $db->exec('DROP TRIGGER fail_pending');
}
$db->exec("CREATE TRIGGER fail_resolve BEFORE UPDATE ON alerta_sistema BEGIN SELECT RAISE(ABORT, 'Synthetic failure'); END");
rejects(fn() => $model->addVaccine(1,'Private vaccine','Second','Aplicada','2021-01-01',1,1), PDOException::class, 'SQLSTATE[23000]: Integrity constraint violation: 19 Synthetic failure', 'resolution failure rolls back application and all effects');
$db->exec('DROP TRIGGER fail_resolve');
$db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT, 'Synthetic failure'); END");
rejects(fn() => $model->addVaccine(1,'Private vaccine','Second','Aplicada','2021-01-01',1,1), PDOException::class, 'SQLSTATE[23000]: Integrity constraint violation: 19 Synthetic failure', 'transition audit failure rolls back resolution and dose');
$db->exec('DROP TRIGGER fail_audit');
$db->beginTransaction();
rejects(fn() => $model->addVaccine(1,'Outer','First','Pendiente',null,1,1), PDOException::class, 'There is already an active transaction', 'existing caller transaction rejection preserved');
verifyPending($db->inTransaction(), 'caller transaction remains active');
$db->rollBack();
$root = dirname(__DIR__);
$migration = file_get_contents($root . '/database/migrations/016_vaccine_pending_alert.sql');
$preflight = file_get_contents($root . '/database/preflight/vaccine_pending_alert.sql');
// Execute the actual column SELECT against synthetic INFORMATION_SCHEMA rows.
// SQLite is a predicate regression harness, NOT MySQL procedure/DDL proof.
function metadata016Rows(): array {
    $rows = [];
    foreach ([
        ['vacuna_infante','id_vacuna','int','NO',null,'auto_increment'],
        ['vacuna_infante','id_ficha','int','NO',null,''],
        ['vacuna_infante','nombre_vacuna','varchar(100)','NO',null,''],
        ['vacuna_infante','dosis','varchar(50)','NO',null,''],
        ['vacuna_infante','estado_vacunacion',"enum('Aplicada','Pendiente')",'NO','Aplicada',''],
        ['vacuna_infante','fecha_aplicacion','date','YES',null,''],
        ['vacuna_infante','lote','varchar(40)','YES',null,''],
        ['vacuna_infante','centro_salud_efector','varchar(100)','YES',null,''],
        ['alerta_sistema','id_alerta','int','NO',null,'auto_increment'],
        ['alerta_sistema','tipo_alerta',"enum('Sala Descubierta','Alergia Comedor','Vencimiento Seguro EBY','Inasistencia Reiterada Infante','Vacante FIFO Expirada','Jornada Inconclusa')",'NO',null,''],
        ['alerta_sistema','prioridad',"enum('Baja','Media','Critica')",'NO',null,''],
        ['alerta_sistema','mensaje','varchar(255)','NO',null,''],
        ['alerta_sistema','enlace_whatsapp_uri','varchar(500)','YES',null,''],
        ['alerta_sistema','leida','tinyint(1)','NO','0',''],
        ['alerta_sistema','fecha_creacion','datetime','NO','CURRENT_TIMESTAMP','DEFAULT_GENERATED'],
    ] as $row) {
        $rows[] = array_combine(['TABLE_NAME','COLUMN_NAME','COLUMN_TYPE','IS_NULLABLE','COLUMN_DEFAULT','EXTRA'], $row)
            + ['TABLE_SCHEMA' => 'synthetic_016', 'GENERATION_EXPRESSION' => ''];
    }
    return $rows;
}
function metadata016Count(string $sql, array $rows): int {
    if (!preg_match('/SELECT COUNT\(\*\) INTO v_count FROM INFORMATION_SCHEMA\.COLUMNS\s+WHERE TABLE_SCHEMA = v_db AND EXTRA.*?;/s', $sql, $match)) {
        throw new RuntimeException('016 column metadata SELECT not found');
    }
    $query = str_replace([' INTO v_count', 'INFORMATION_SCHEMA.COLUMNS', 'v_db', 'BINARY '],
        ['', 'columns016', "'synthetic_016'", ''], $match[0]);
    // SQLite text equality is case-sensitive here, matching the enum BINARY checks.
    $metadata = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $metadata->exec('CREATE TABLE columns016 (TABLE_NAME TEXT, COLUMN_NAME TEXT, COLUMN_TYPE TEXT, IS_NULLABLE TEXT, COLUMN_DEFAULT TEXT, EXTRA TEXT, TABLE_SCHEMA TEXT, GENERATION_EXPRESSION TEXT)');
    $insert = $metadata->prepare('INSERT INTO columns016 VALUES (?,?,?,?,?,?,?,?)');
    foreach ($rows as $row) $insert->execute(array_values($row));
    $before = $metadata->query('SELECT * FROM columns016')->fetchAll(PDO::FETCH_ASSOC);
    $count = (int)$metadata->query($query)->fetchColumn();
    if ($before !== $metadata->query('SELECT * FROM columns016')->fetchAll(PDO::FETCH_ASSOC)) {
        throw new RuntimeException('Metadata predicate changed input');
    }
    return $count;
}
$baseline016 = metadata016Rows();
verifyPending(metadata016Count($migration, $baseline016) === 15, '016 accepts full baseline including DEFAULT_GENERATED timestamp');
foreach ($baseline016 as $index => $row) {
    verifyPending(metadata016Count($migration, [$row]) === 1, '016 preserves allowlisted column ' . $row['COLUMN_NAME']);
    foreach (['VIRTUAL GENERATED','STORED GENERATED'] as $extra) {
        $invalid = $baseline016;
        $invalid[$index]['EXTRA'] = $extra;
        verifyPending(metadata016Count($migration, $invalid) === 14, "016 rejects $extra for " . $row['COLUMN_NAME']);
    }
    $invalid = $baseline016;
    $invalid[$index]['GENERATION_EXPRESSION'] = '1 + 1';
    verifyPending(metadata016Count($migration, $invalid) === 14, '016 rejects generated expression for ' . $row['COLUMN_NAME']);
    $invalid = $baseline016;
    $invalid[$index]['EXTRA'] = $row['EXTRA'] . ' unexpected';
    verifyPending(metadata016Count($migration, $invalid) === 14, '016 rejects unexpected EXTRA for ' . $row['COLUMN_NAME']);
}
foreach (['COLUMN_TYPE' => 'timestamp', 'IS_NULLABLE' => 'YES', 'COLUMN_DEFAULT' => 'CURRENT_TIMESTAMP(6)', 'EXTRA' => ''] as $field => $value) {
    $invalid = $baseline016;
    $invalid[14][$field] = $value;
    verifyPending(metadata016Count($migration, $invalid) === 14, "016 preserves timestamp $field allowlist");
}
$invalid = $baseline016;
$invalid[4]['COLUMN_TYPE'] = "enum('aplicada','Pendiente')";
verifyPending(metadata016Count($migration, $invalid) === 14, '016 preserves case-sensitive enum allowlist');
verifyPending(!preg_match('/^\s*(UPDATE|INSERT|DELETE|DROP)\s/mi', $migration), 'migration has no backfill destructive cleanup or automatic routine removal');
foreach (['COLUMNS','TABLES','STATISTICS','KEY_COLUMN_USAGE','REFERENTIAL_CONSTRAINTS','CHECK_CONSTRAINTS'] as $metadata) {
    verifyPending(str_contains($migration, 'INFORMATION_SCHEMA.' . $metadata) && str_contains($preflight, 'INFORMATION_SCHEMA.' . $metadata), "$metadata validated and inventoried");
}
verifyPending(strpos($migration, 'incompatible historical dose rows') < strpos($migration, 'ALTER TABLE') && str_contains($migration, 'v_count <> 15') && str_contains($migration, 'v_count <> 5'), 'strict column and key inventories and all row guards precede DDL');
verifyPending(str_contains($migration, 'ADD UNIQUE KEY uk_vacuna_alerta_pendiente') && str_contains($migration, 'REFERENCES alerta_sistema(id_alerta)'), 'prepared migration enforces unique persisted alert linkage');
// Native MySQL expression tests: SELECT only, no schema or application mutations.
if (!$isolatedOnly) {
$guardDb016 = new PDO('mysql:host=127.0.0.1;port=3306;dbname=sgiel;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if (!preg_match('/AND (REPLACE\(.*?)\s*;\s*IF v_count <> 1 THEN\s*SIGNAL SQLSTATE \'45000\' SET MESSAGE_TEXT = \'016: apply and verify/s', $migration, $checkMatch016)) throw new RuntimeException('CHECK predicate not found');
$predicate016 = $checkMatch016[1];
$observed016 = "(((`estado_vacunacion` = _cp850\\'Aplicada\\') and (`fecha_aplicacion` is not null)) or ((`estado_vacunacion` = _cp850\\'Pendiente\\') and (`fecha_aplicacion` is null)))";
$canonical016 = str_replace(['_cp850', "\\'"], ['', "'"], $observed016);
$cases016 = [$observed016 => true, $canonical016 => true,
    str_replace('_cp850', '_utf8mb4', $canonical016) => true,
    str_replace('is not null', 'is null', $observed016) => false,
    str_replace(' or ', ' and ', $observed016) => false,
    $observed016 . ' OR 1=1' => false,
    str_replace('_cp850', '_latin1', $observed016) => false,
    str_replace('Aplicada', 'aplicada', $observed016) => false,
    'activa in (0,1)' => false,
    str_replace('(((', '((', $observed016) => false];
foreach ($cases016 as $clause => $accepted) {
    $q = $guardDb016->prepare('SELECT (' . $predicate016 . ') FROM (SELECT ? AS CHECK_CLAUSE) c');
    $q->execute([$clause]);
    verifyPending((bool)$q->fetchColumn() === $accepted, 'native 016 CHECK strict case ' . hash('sha256', $clause));
}
}
verifyPending(str_contains($migration, "t.ENFORCED = 'YES'") && str_contains($migration, "t.CONSTRAINT_NAME = 'chk_vacuna_estado_fecha'"), '016 retains named enforced CHECK requirement');
if ($isolatedOnly) echo "NOT RUN: local MySQL probe (skipped)\n";
echo "ALL $checks CHECKS PASSED\n";
