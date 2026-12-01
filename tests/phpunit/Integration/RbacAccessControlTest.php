<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class RbacAccessControlTest extends TestCase
{
    private function createSchema(): PDO
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
            INSERT INTO rol VALUES (1, 'SuperAdmin'), (2, 'Personal Pedagogico'), (3, 'Personal Cocina'), (4, 'Gabinete Profesional');
            CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, username TEXT, password_hash TEXT, debe_cambiar_password INTEGER, activo INTEGER);
            INSERT INTO usuario VALUES
                (1, 1, 'directora', 'hash1', 0, 1),
                (2, 2, 'auxiliar', 'hash2', 0, 1),
                (3, 1, 'directora_inactiva', 'hash3', 0, 0),
                (4, 4, 'gabinete', 'hash4', 0, 1);
            CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
            INSERT INTO personal_voluntario VALUES
                (1, 1, 'Directora', 1),
                (2, 2, 'Auxiliar de Sala', 1),
                (3, 3, 'Directora', 0),
                (4, 4, 'Gabinete Profesional', 1);
            CREATE TABLE memoria_anual_ia (
                id_memoria INTEGER PRIMARY KEY AUTOINCREMENT,
                anio_ejercicio INTEGER,
                prompt_metricas_anonimas TEXT,
                borrador_generado_ollama TEXT,
                texto_final_editado TEXT,
                estado_documento TEXT,
                declaracion_revision_humana INTEGER,
                aprobado_por_directora INTEGER,
                fecha_hora_aprobacion TEXT,
                ruta_memoria_pdf TEXT,
                fecha_hora_descarte TEXT,
                descartado_por_directora INTEGER,
                motivo_descarte TEXT
            );
            INSERT INTO memoria_anual_ia VALUES (1, 2026, 'p', 'b', 'texto', 'Borrador Preliminar', 0, NULL, NULL, NULL, NULL, NULL, NULL);
            CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
        ");
        return $db;
    }

    public function testDirectorPolicyAllowsOnlyActiveDirector(): void
    {
        $db = $this->createSchema();
        $policy = new DirectorPolicy($db);

        $this->assertTrue($policy->isDirector(1));
        $this->assertFalse($policy->isDirector(2));
        $this->assertFalse($policy->isDirector(3));
        $this->assertFalse($policy->isDirector(4));
        $this->assertFalse($policy->isDirector(999));
    }

    public function testUsuarioByIdResolvesCanonicalRoleAndActiveFlag(): void
    {
        $db = $this->createSchema();
        $users = new Usuario($db);

        $director = $users->byId(1);
        $this->assertNotNull($director);
        $this->assertSame('SuperAdmin', $director['role']);
        $this->assertSame(1, (int)$director['activo']);

        $inactive = $users->byId(3);
        $this->assertNotNull($inactive);
        $this->assertSame(0, (int)$inactive['activo']);
    }

    public function testNonDirectorAndInactiveDirectorBlockedFromAnnualReportMutation(): void
    {
        $db = $this->createSchema();
        $ai = new AnnualReportAI($db);
        $snapshot = AnnualReportAI::discardSnapshot($ai->getReport(2026));

        foreach ([2, 3, 4] as $unauthorizedActor) {
            try {
                $ai->saveDraft(1, 2026, 'Intento no autorizado', $snapshot, $unauthorizedActor);
                $this->fail("Expected DomainException for actor $unauthorizedActor");
            } catch (DomainException $e) {
                $this->assertSame('Solo Dirección activa puede guardar borradores.', $e->getMessage());
            }
        }

        $this->assertSame('texto', $ai->getReport(2026)['texto_final_editado']);
        $this->assertSame(0, (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn());
    }
}
