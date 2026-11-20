<?php
declare(strict_types=1);

$migration = __DIR__ . '/../database/migrations/027_alerta_jornada_regularizacion.sql';
$schema = __DIR__ . '/../database/schema.sql';
$checks = 0;
function migration027Check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL ' . $label);
    }
    ++$checks;
    echo "PASS $label\n";
}

try {
    migration027Check(is_file($migration), 'migration 027 file exists');
    $sql = file_get_contents($migration);
    migration027Check(is_string($sql), 'migration 027 readable');
    migration027Check(str_contains($sql, "ADD COLUMN id_jornada int DEFAULT NULL"), 'alerta_sistema journey link DDL');
    migration027Check(str_contains($sql, 'ADD UNIQUE KEY uk_alerta_jornada (id_jornada)'), 'journey alert uniqueness DDL');
    migration027Check(str_contains($sql, 'REFERENCES jornada (id_jornada)'), 'journey alert foreign key DDL');
    migration027Check(str_contains($sql, "'Anulada'"), 'annulled enum DDL');
    migration027Check(str_contains($sql, 'No backfill') || str_contains($sql, 'no reconstruction/backfill'), 'legacy links not backfilled');

    $canonical = file_get_contents($schema);
    migration027Check(str_contains($canonical, "'Abierta','Cerrada','Inconclusa','Regularizada','Anulada'"), 'canonical journey enum');
    migration027Check(str_contains($canonical, '`id_jornada` int DEFAULT NULL'), 'canonical alert journey column');
    migration027Check(str_contains($canonical, 'UNIQUE KEY `uk_alerta_jornada` (`id_jornada`)'), 'canonical alert journey unique key');
    migration027Check(str_contains($canonical, 'FOREIGN KEY (`id_jornada`) REFERENCES `jornada` (`id_jornada`)'), 'canonical alert journey foreign key');

    echo "CHECKS $checks FAILURES 0\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    echo "CHECKS $checks FAILURES 1\n";
    exit(1);
}
