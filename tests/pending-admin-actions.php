<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/SystemAlert.php';

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE alerta_sistema (id_alerta INTEGER PRIMARY KEY, leida INTEGER NOT NULL); CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT); INSERT INTO alerta_sistema VALUES (1,0),(2,0),(3,1)');
$model = new SystemAlert($db);
$checks = 0;
$check = static function (bool $condition, string $label) use (&$checks): void {
    if (!$condition) throw new RuntimeException('FAIL ' . $label);
    ++$checks;
    echo "PASS $label\n";
};
$snapshot = static fn(): array => [$db->query('SELECT * FROM alerta_sistema ORDER BY id_alerta')->fetchAll(PDO::FETCH_ASSOC), $db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)];
$before = $snapshot();
foreach ([['1', '2junk'], ['1', '0'], ['1', ['2']]] as $ids) {
    try { $model->resolveBatch($ids, 1); $rejected = false; } catch (InvalidArgumentException) { $rejected = true; }
    $check($rejected && $snapshot() === $before, 'invalid mixed batch rejected without writes');
}
$check($model->resolveBatch(['1', '1', '3'], 1) === 1, 'duplicates and already resolved count once');
$check((int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() === 1, 'one audit record');
$after = $snapshot();
$check($model->resolveBatch(['1', '3'], 1) === 0 && $snapshot() === $after, 'already resolved batch unchanged');
echo "OK $checks checks\n";
