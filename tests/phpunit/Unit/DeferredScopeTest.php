<?php
declare(strict_types=1);

namespace Tests\Unit;

use AnnualReportAI;
use AuxiliaryDeepLinkService;
use CronAutomations;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../services/AuxiliaryDeepLinkService.php';
require_once __DIR__ . '/../../../models/ParametroSistema.php';
require_once __DIR__ . '/../../../models/AnnualReportAI.php';
require_once __DIR__ . '/../../../models/CronAutomations.php';

final class DeferredScopeTest extends TestCase
{
    private function createDeepLinkDb(): PDO
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec('
            CREATE TABLE parametro_operativo_extra (clave TEXT PRIMARY KEY, valor TEXT);
            CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, activo INTEGER);
            CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, nombre TEXT, apellido TEXT, activo INTEGER);
            CREATE TABLE auxiliar_sala (id_auxiliar INTEGER PRIMARY KEY, id_voluntario INTEGER, token_deeplink_jwt TEXT, expiracion_jwt TEXT);
            INSERT INTO usuario VALUES (1, 1);
            INSERT INTO personal_voluntario VALUES (10, 1, "Sofía", "Martínez", 1);
            INSERT INTO auxiliar_sala VALUES (100, 10, NULL, NULL);
        ');
        return $db;
    }

    public function testAuxiliaryDeepLinkIssueVerifyExpireAndRevoke(): void
    {
        $db = $this->createDeepLinkDb();
        $now = new DateTimeImmutable('2026-12-31 10:00:00', new DateTimeZone('America/Argentina/Buenos_Aires'));
        $clock = static function () use (&$now): DateTimeImmutable {
            return $now;
        };

        $service = new AuxiliaryDeepLinkService($db, 'test-secret-key-32-chars-minimum!', $clock);
        $issued = $service->issue(100, 24);

        $this->assertLessThanOrEqual(255, strlen($issued['token']));
        $this->assertSame(100, $issued['id_auxiliar']);
        $this->assertSame('2027-01-01 10:00:00', $issued['expires_at']);

        $resolved = $service->verifyAndResolve($issued['token']);
        $this->assertNotNull($resolved);
        $this->assertSame(100, $resolved['id_auxiliar']);
        $this->assertSame(1, $resolved['id_usuario']);
        $this->assertSame('Sofía', $resolved['nombre']);

        // Tampered token is rejected
        $this->assertNull($service->verifyAndResolve($issued['token'] . 'x'));

        // Expired token is rejected
        $now = $now->modify('+25 hours');
        $this->assertNull($service->verifyAndResolve($issued['token']));

        // Re-issue and revoke
        $now = new DateTimeImmutable('2026-12-31 10:00:00', new DateTimeZone('America/Argentina/Buenos_Aires'));
        $reissued = $service->issue(100, 12);
        $this->assertNotNull($service->verifyAndResolve($reissued['token']));
        $service->revoke(100);
        $this->assertNull($service->verifyAndResolve($reissued['token']));
    }

    public function testAnnualReportAsyncQueueEnqueueAndProcess(): void
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec('
            CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, ia_modelo TEXT, ia_timeout_segundos INTEGER, tarifa_hora REAL);
            INSERT INTO parametro_sistema VALUES (1, "llama3.1:8b", 5, 4000);
            CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, ciclo_lectivo INTEGER);
            CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY, fecha TEXT, estado_jornada TEXT, horas_trabajadas REAL);
            CREATE TABLE orden_comedor (id_orden INTEGER PRIMARY KEY, fecha TEXT, total_presentes INTEGER, raciones_especiales_alergia INTEGER);
            CREATE TABLE memoria_anual_ia (
                id_memoria INTEGER PRIMARY KEY AUTOINCREMENT,
                anio_ejercicio INTEGER,
                prompt_metricas_anonimas TEXT,
                borrador_generado_ollama TEXT,
                texto_final_editado TEXT,
                estado_documento TEXT,
                declaracion_revision_humana INTEGER DEFAULT 0,
                aprobado_por_directora INTEGER,
                fecha_hora_aprobacion TEXT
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
        ');

        $ai = new AnnualReportAI($db, static function (): array {
            return [(string)json_encode(['response' => 'Borrador generado desde cola asíncrona.']), ''];
        });

        $id = $ai->enqueueAsyncGeneration(2026, 1);
        $this->assertGreaterThan(0, $id);

        $queuedRow = $ai->getDocumentById($id);
        $this->assertNotNull($queuedRow);
        $this->assertSame('En Cola Asincrona', $queuedRow['estado_documento']);

        $result = $ai->processAsyncQueue(5);
        $this->assertSame(1, $result['processed']);
        $this->assertSame([$id], $result['completed_ids']);
        $this->assertSame([], $result['failed']);

        $processedRow = $ai->getDocumentById($id);
        $this->assertNotNull($processedRow);
        $this->assertSame('Borrador Preliminar', $processedRow['estado_documento']);
        $this->assertStringContainsString('Borrador generado desde cola asíncrona.', (string)$processedRow['borrador_generado_ollama']);

        // CronAutomations::processAnnualReportQueue() also drains queued items
        $id2 = $ai->enqueueAsyncGeneration(2027, 1);
        $this->assertSame('En Cola Asincrona', $ai->getDocumentById($id2)['estado_documento']);
        $cronProcessed = (new CronAutomations($db))->processAnnualReportQueue();
        $this->assertSame(1, $cronProcessed);
        $this->assertSame('Borrador Preliminar', $ai->getDocumentById($id2)['estado_documento']);
    }
}
