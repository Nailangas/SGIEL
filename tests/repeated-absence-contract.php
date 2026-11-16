<?php
declare(strict_types=1);

// Diagnostic only: actual CU39 public method, no bootstrap, real DB or scheduler.
// The accepted contract accumulates Ausente rows without a date window. The
// schema's distinct Presente/Justificado states are not Ausente rows.
require_once dirname(__DIR__) . '/models/CronAutomations.php';

$checks = 0;
function absenceCheck(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $checks++;
    echo 'PASS: ' . $label . PHP_EOL;
}

function absenceFixture(int $threshold): PDO
{
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA foreign_keys = ON');
    // Minimal projection of database/schema.sql; unrelated FK graphs deliberately
    // omitted. Retain actual queried fields, attendance uniqueness, alert defaults
    // and AUTOINCREMENT counters so unintended writes are observable.
    $db->exec(<<<'SQL'
CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY CHECK(id = 1), version INTEGER NOT NULL DEFAULT 1, faltas_limite INTEGER);
CREATE TABLE infante (id_infante INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, apellido TEXT NOT NULL, estado_expediente TEXT NOT NULL DEFAULT 'Activo');
CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER NOT NULL REFERENCES infante(id_infante), ciclo_lectivo INTEGER NOT NULL, estado_matricula TEXT NOT NULL DEFAULT 'Vigente');
CREATE TABLE asistencia_infante (id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT, id_matricula INTEGER NOT NULL REFERENCES matricula(id_matricula), id_asignacion_custodia INTEGER NOT NULL, fecha TEXT NOT NULL, estado_presentismo TEXT NOT NULL CHECK(estado_presentismo IN ('Presente','Ausente','Justificado')), hora_registro TEXT NOT NULL, UNIQUE(id_matricula, fecha));
CREATE TABLE alerta_sistema (id_alerta INTEGER PRIMARY KEY AUTOINCREMENT, tipo_alerta TEXT NOT NULL, prioridad TEXT NOT NULL CHECK(prioridad IN ('Baja','Media','Critica')), mensaje TEXT NOT NULL, enlace_whatsapp_uri TEXT DEFAULT NULL, leida INTEGER NOT NULL DEFAULT 0, fecha_creacion TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, fecha_creacion) VALUES ('Sala Descubierta', 'Critica', 'Synthetic unrelated pending alert', '2001-01-01 00:00:00');
SQL);
    $db->prepare('INSERT INTO parametro_sistema (id, faltas_limite) VALUES (1, ?)')->execute([$threshold]);
    return $db;
}

function absenceInfant(PDO $db, int $id, int $absences): void
{
    $db->prepare('INSERT INTO infante (id_infante, nombre, apellido) VALUES (?, ?, ?)')->execute([$id, 'Child' . $id, 'Synthetic' . $id]);
    $db->prepare('INSERT INTO matricula (id_matricula, id_infante, ciclo_lectivo) VALUES (?, ?, 2020)')->execute([$id, $id]);
    $insert = $db->prepare('INSERT INTO asistencia_infante (id_matricula, id_asignacion_custodia, fecha, estado_presentismo, hora_registro) VALUES (?, 1, ?, ?, ?)');
    // Widely separated years and intervening attendance defeat streak/window logic.
    for ($n = 0; $n < $absences; $n++) {
        $insert->execute([$id, (2000 + $n * 3) . '-01-01', 'Ausente', '08:00:00']);
        $insert->execute([$id, (2000 + $n * 3) . '-01-02', 'Presente', '08:00:00']);
        $insert->execute([$id, (2000 + $n * 3) . '-01-03', 'Justificado', '08:00:00']);
    }
}

function absenceSnapshot(PDO $db): array
{
    $snapshot = [];
    foreach (['parametro_sistema', 'infante', 'matricula', 'asistencia_infante', 'alerta_sistema'] as $table) {
        $snapshot[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY 1')->fetchAll();
    }
    $snapshot['counters'] = $db->query('SELECT name, seq FROM sqlite_sequence ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $snapshot;
}

function absenceRun(PDO $db, int $expectedCount, array $messages, string $label): void
{
    $before = absenceSnapshot($db);
    $start = gmdate('Y-m-d H:i:s');
    ob_start();
    try {
        $actual = (new CronAutomations($db))->checkRepeatedAbsences();
    } finally {
        $output = ob_get_clean();
    }
    $end = gmdate('Y-m-d H:i:s');
    $after = absenceSnapshot($db);
    absenceCheck($actual === $expectedCount && $output === '', "$label: exact returned creation count and no output");
    foreach (['parametro_sistema', 'infante', 'matricula', 'asistencia_infante'] as $table) {
        absenceCheck($before[$table] === $after[$table], "$label: $table rows unchanged");
    }
    $oldCount = count($before['alerta_sistema']);
    absenceCheck(array_slice($after['alerta_sistema'], 0, $oldCount) === $before['alerta_sistema'], "$label: existing alerts unchanged");
    $new = array_slice($after['alerta_sistema'], $oldCount);
    absenceCheck(count($new) === $expectedCount && count($messages) === $expectedCount, "$label: exact persisted alert delta");
    $actualMessages = [];
    foreach ($new as $offset => $row) {
        $actualMessages[] = $row['mensaje'];
        absenceCheck(
            $row['id_alerta'] === (int)$before['counters']['alerta_sistema'] + $offset + 1
            && $row['tipo_alerta'] === 'Inasistencia Reiterada Infante'
            && $row['prioridad'] === 'Media'
            && $row['leida'] === 0
            && $row['enlace_whatsapp_uri'] === null
            && $row['fecha_creacion'] >= $start && $row['fecha_creacion'] <= $end,
            "$label: new alert has exact identity/type/priority/pending/link defaults and creation timestamp"
        );
    }
    sort($actualMessages);
    sort($messages);
    absenceCheck($actualMessages === $messages, "$label: exact infant-specific messages, totals and configured limit");
    $expectedCounters = $before['counters'];
    $expectedCounters['alerta_sistema'] += $expectedCount;
    absenceCheck($after['counters'] === $expectedCounters, "$label: only alert counter advances by creations");
    absenceCheck(!$db->inTransaction(), "$label: no transaction left open");
}

try {
    if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('PDO SQLite unavailable; zero checks run.');
    }
    $db = absenceFixture(4); // Non-default setting proves the actual parameter is read.
    absenceInfant($db, 1, 3);
    absenceRun($db, 0, [], 'below configured limit despite Presente and Justificado rows');
    absenceInfant($db, 2, 4);
    absenceInfant($db, 3, 5);
    absenceInfant($db, 4, 1);
    $db->exec("INSERT INTO asistencia_infante (id_matricula, id_asignacion_custodia, fecha, estado_presentismo, hora_registro) VALUES (4, 1, '2024-01-01', 'Justificado', '08:00:00'), (4, 1, '2024-01-02', 'Justificado', '08:00:00'), (4, 1, '2024-01-03', 'Justificado', '08:00:00')");
    absenceRun($db, 2, [
        'Inasistencia Reiterada Infante: Synthetic2, Child2 registra 4 faltas injustificadas (límite: 4).',
        'Inasistencia Reiterada Infante: Synthetic3, Child3 registra 5 faltas injustificadas (límite: 4).',
    ], 'exactly/above limit independently accumulate separated dates, excluding non-Ausente');
    absenceRun($db, 0, [], 'identical repeat with pending alerts is idempotent');
    $db = null;

    $db = absenceFixture(3);
    absenceInfant($db, 1, 3);
    absenceRun($db, 1, [
        'Inasistencia Reiterada Infante: Synthetic1, Child1 registra 3 faltas injustificadas (límite: 3).',
    ], 'existing configured three-absence behavior preserved');
    $db = null;
    echo "CHECKS: $checks\n";
    echo "CLEANUP: in-memory SQLite connections released; no filesystem scratch created.\n";
} catch (Throwable $error) {
    $db = null;
    fwrite(STDERR, $error->getMessage() . "\nCHECKS BEFORE FAILURE: $checks\n");
    exit(1);
}
