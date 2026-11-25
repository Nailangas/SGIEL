<?php
declare(strict_types=1);

require_once __DIR__.'/../lib/Seed/NativeMysqlFactory.php';

function migrationCheck(bool $ok, string $label): void
{
    if (!$ok) {
        fwrite(STDERR, "FAIL migration_023_025 $label\n");
        exit(1);
    }
    echo "PASS $label\n";
}

try {
    NativeMysqlFactory::run(function (NativeMysqlFactory $owner): void {
        $db = $owner->connection();

        $db->exec("ALTER TABLE memoria_anual_ia
            DROP FOREIGN KEY fk_memoria_descarte_directora,
            DROP KEY fk_memoria_descarte_directora,
            DROP COLUMN motivo_descarte,
            DROP COLUMN descartado_por_directora,
            DROP COLUMN fecha_hora_descarte,
            MODIFY COLUMN estado_documento ENUM('En Cola Asincrona','Borrador Preliminar','Aprobado Oficial') NOT NULL DEFAULT 'Borrador Preliminar'");

        $db->exec("ALTER TABLE alerta_sistema
            DROP KEY uk_alerta_omision_pendiente,
            DROP COLUMN alerta_omision_pendiente,
            DROP COLUMN turno_alerta,
            DROP COLUMN fecha_alerta,
            DROP COLUMN id_espacio_alerta,
            DROP KEY uk_alerta_apto_pendiente,
            DROP COLUMN apto_pendiente,
            DROP COLUMN id_infante_apto,
            MODIFY COLUMN tipo_alerta ENUM('Sala Descubierta','Alergia Comedor','Vencimiento Seguro EBY','Inasistencia Reiterada Infante','Vacante FIFO Expirada','Jornada Inconclusa','Dosis Pendiente') NOT NULL");

        foreach (['023_memoria_descarte.sql','024_alerta_apto_vencido.sql','025_alerta_omision_asistencia.sql'] as $file) {
            $path = dirname(__DIR__).'/database/migrations/'.$file;
            $sql = file_get_contents($path);
            if (!is_string($sql) || $sql === '') {
                migrationCheck(false, 'missing migration '.$file);
            }
            $db->exec($sql);
        }

        $memory = $db->query("SHOW CREATE TABLE memoria_anual_ia")->fetch(PDO::FETCH_ASSOC);
        migrationCheck(
            str_contains($memory['Create Table'], "'Descartado'")
            && str_contains($memory['Create Table'], '`fecha_hora_descarte`')
            && str_contains($memory['Create Table'], '`descartado_por_directora`')
            && str_contains($memory['Create Table'], '`motivo_descarte`'),
            '023 memory DDL applied'
        );

        $alert = $db->query("SHOW CREATE TABLE alerta_sistema")->fetch(PDO::FETCH_ASSOC);
        migrationCheck(
            str_contains($alert['Create Table'], "'Apto Fisico Vencido'")
            && str_contains($alert['Create Table'], '`id_infante_apto`')
            && str_contains($alert['Create Table'], '`apto_pendiente`')
            && str_contains($alert['Create Table'], 'Carga de asistencia incompleta')
            && str_contains($alert['Create Table'], '`alerta_omision_pendiente`'),
            '024 and 025 alert DDL applied'
        );

        $unique = $db->query("SELECT INDEX_NAME FROM information_schema.statistics
            WHERE table_schema=DATABASE() AND table_name='alerta_sistema'
            AND index_name IN ('uk_alerta_apto_pendiente','uk_alerta_omision_pendiente')
            ORDER BY index_name")->fetchAll(PDO::FETCH_COLUMN);
        migrationCheck(
            $unique === ['uk_alerta_apto_pendiente','uk_alerta_omision_pendiente'],
            '023 to 025 unique keys present'
        );

        echo "PASS migrations_023_025_native 3 migrations isolated\n";
    });
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL migrations_023_025_native\n");
    exit(1);
}
