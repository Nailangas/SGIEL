<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class IntegrityAndPdoIsolationTest extends TestCase
{
    public function testOptimisticLockPreventsConcurrentOverwriteOnInsurancePolicy(): void
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
            INSERT INTO rol VALUES (1, 'SuperAdmin');
            CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER);
            INSERT INTO usuario VALUES (1, 1, 1);
            CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
            INSERT INTO personal_voluntario VALUES (1, 1, 'Directora', 1);
            CREATE TABLE poliza_seguro (
                id_poliza INTEGER PRIMARY KEY AUTOINCREMENT,
                tipo_cobertura TEXT,
                estado_poliza TEXT,
                compania_aseguradora TEXT,
                numero_poliza TEXT,
                fecha_vigencia_desde TEXT,
                fecha_vencimiento TEXT
            );
            CREATE TABLE poliza_seguro_version (
                id_version INTEGER PRIMARY KEY AUTOINCREMENT,
                id_poliza INTEGER,
                version INTEGER,
                id_usuario INTEGER,
                tipo_cobertura TEXT,
                estado_poliza TEXT,
                compania_aseguradora TEXT,
                numero_poliza TEXT,
                fecha_vigencia_desde TEXT,
                fecha_vencimiento TEXT,
                capturado_en TEXT
            );
            CREATE TABLE log_auditoria (
                id_log INTEGER PRIMARY KEY AUTOINCREMENT,
                id_usuario INTEGER,
                accion TEXT,
                tabla_afectada TEXT,
                id_registro_afectado INTEGER,
                detalle_cambio TEXT,
                ip_origen TEXT
            );
            INSERT INTO poliza_seguro VALUES (1, 'Edilicio EBY', 'Vigente', 'Sancor', 'POL-001', '2026-01-01', '2027-01-01');
            INSERT INTO poliza_seguro_version VALUES (1, 1, 1, 1, 'Edilicio EBY', 'Vigente', 'Sancor', 'POL-001', '2026-01-01', '2027-01-01', '2026-01-01 00:00:00');
        ");

        $model = new InsurancePolicy($db);
        $validRevision = $model->revision(1);
        $this->assertSame(64, strlen($validRevision));

        $this->expectException(DomainException::class);
        $model->update(1, [
            'tipo_cobertura' => 'Edilicio EBY',
            'compania_aseguradora' => 'Otra',
            'numero_poliza' => 'POL-999',
            'fecha_vigencia_desde' => '2026-02-01',
            'fecha_vencimiento' => '2027-02-01',
        ], 1, 'stale-revision-token');
    }

    public function testProductionMysqlReadOnlyConnectionIfAvailableDoesNotMutateAuditLog(): void
    {
        try {
            $pdo = Database::getConexion();
        } catch (Throwable) {
            $this->markTestSkipped('MySQL local no disponible en este entorno.');
        }

        $this->assertInstanceOf(PDO::class, $pdo);
        $countBefore = (int)$pdo->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
        $rolesCount = (int)$pdo->query('SELECT COUNT(*) FROM rol')->fetchColumn();
        $this->assertGreaterThanOrEqual(1, $rolesCount);
        $countAfter = (int)$pdo->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
        $this->assertSame($countBefore, $countAfter);
    }
}
