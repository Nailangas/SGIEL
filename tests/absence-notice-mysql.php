<?php
declare(strict_types=1);

$database = 'sgiel_cu11_' . bin2hex(random_bytes(6));
$pdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$checks = 0;
$created = false;
function check(bool $value, string $message): void
{
    global $checks;
    if (!$value) throw new RuntimeException('FAIL: ' . $message);
    $checks++;
    echo "PASS: $message\n";
}

try {
    $pdo->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
    $created = true;
    $pdo->exec("USE `$database`");
    echo "DISPOSABLE_DATABASE_CREATED\n";

    $pdo->exec("CREATE TABLE auxiliar_sala (id_auxiliar INT NOT NULL PRIMARY KEY) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE aviso_inasistencia (
        id_aviso INT NOT NULL AUTO_INCREMENT,
        id_auxiliar INT NOT NULL,
        fecha_ausencia DATE NOT NULL,
        turno ENUM('Manana','Tarde') NOT NULL,
        motivo VARCHAR(255) NOT NULL,
        fecha_hora_aviso DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_aviso)
    ) ENGINE=InnoDB");
    $pdo->exec("INSERT INTO auxiliar_sala VALUES (1)");
    $pdo->exec("INSERT INTO aviso_inasistencia(id_auxiliar, fecha_ausencia, turno, motivo) VALUES (1, '2026-01-01', 'Manana', 'Salud'), (1, '2026-01-01', 'Manana', 'Estudio')");

    $migration = file_get_contents(dirname(__DIR__) . '/database/migrations/003_aviso_inasistencia.sql');
    if ($migration === false) throw new RuntimeException('Migration not readable.');
    $migration = preg_replace('/^--.*$/m', '', $migration) ?? '';
    $statements = array_filter(array_map('trim', explode(';', $migration)), static fn(string $statement): bool => $statement !== '');
    foreach ($statements as $statement) $pdo->exec($statement);

    $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aviso_inasistencia'")->fetchAll(PDO::FETCH_COLUMN);
    foreach (['tipo_novedad', 'observacion', 'estado', 'id_asignacion_original', 'id_auxiliar_original', 'id_alerta_cobertura', 'actualizado_en'] as $column) {
        check(in_array($column, $columns, true), "migration adds $column");
    }
    check((int) $pdo->query('SELECT COUNT(*) FROM aviso_inasistencia')->fetchColumn() === 2, 'migration preserves legacy duplicate rows');
    check((int) $pdo->query("SELECT COUNT(*) FROM aviso_inasistencia WHERE tipo_novedad IS NULL AND id_asignacion_original IS NULL")->fetchColumn() === 2, 'migration does not infer legacy type or provenance');
    check((int) $pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aviso_inasistencia' AND NON_UNIQUE = 0 AND INDEX_NAME <> 'PRIMARY'")->fetchColumn() === 0, 'migration adds no duplicate-rejecting unique key');
    echo "CHECKS: $checks\n";
} finally {
    if ($created) {
        try {
            $pdo->exec("DROP DATABASE `$database`");
            echo "DISPOSABLE_DATABASE_DROPPED\n";
        } catch (Throwable $error) {
            fwrite(STDERR, 'CLEANUP_WARNING: ' . get_class($error) . "\n");
        }
    }
}
