<?php
declare(strict_types=1);

$schema = file_get_contents(__DIR__ . '/../database/schema.sql');
$migration = file_get_contents(__DIR__ . '/../database/migrations/038_espacio_descripcion.sql');
$ok = is_string($schema) && is_string($migration)
    && preg_match('/CREATE TABLE `espacio_formativo` \((.*?)\n\) ENGINE=/s', $schema, $table) === 1
    && preg_match('/`nombre_espacio` varchar\(80\) NOT NULL,\s*`descripcion` varchar\(255\) (?:NULL )?DEFAULT NULL,/', $table[1]) === 1
    && preg_match('/ALTER TABLE `espacio_formativo`\s+ADD COLUMN `descripcion` varchar\(255\) NULL DEFAULT NULL AFTER `nombre_espacio`;/s', $migration) === 1;
if (!$ok) {
    fwrite(STDERR, "espacio description schema parity failed\n");
    exit(1);
}
echo "espacio description schema parity ok\n";
