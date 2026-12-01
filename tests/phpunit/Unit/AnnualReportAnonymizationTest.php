<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AnnualReportAnonymizationTest extends TestCase
{
    public function testMetricsAndOfflinePromptContainAggregatesOnlyWithoutPii(): void
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT);
            INSERT INTO infante VALUES (1, '91234567', 'NombreConfidencial', 'ApellidoPrivado');
            CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, ciclo_lectivo INTEGER);
            INSERT INTO matricula VALUES (1, 1, 2026);
            CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY, fecha TEXT, horas_trabajadas REAL, estado_jornada TEXT);
            INSERT INTO jornada VALUES (1, '2026-05-10', 6.5, 'Cerrada'), (2, '2026-05-11', 3.5, 'Regularizada');
            CREATE TABLE orden_comedor (id_orden INTEGER PRIMARY KEY, fecha TEXT, total_presentes INTEGER, raciones_especiales_alergia INTEGER);
            INSERT INTO orden_comedor VALUES (1, '2026-05-10', 42, 4);
        ");

        $ai = new AnnualReportAI($db);
        $metrics = $ai->getMetrics(2026);

        $this->assertSame([
            'anio' => 2026,
            'mes' => null,
            'infantes_matriculados' => 1,
            'horas_voluntarias' => 10.0,
            'raciones_comedor' => 42,
            'raciones_especiales' => 4,
        ], $metrics);

        $serialized = json_encode($metrics, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('91234567', $serialized);
        $this->assertStringNotContainsString('NombreConfidencial', $serialized);
        $this->assertStringNotContainsString('ApellidoPrivado', $serialized);

        // Verify prompt PII sanitizer strips numeric DNI/phone patterns.
        $ref = new ReflectionMethod(AnnualReportAI::class, 'sanitizeNoPiiForPrompt');
        $sanitized = $ref->invoke($ai, 'Contacto DNI 91234567 tel +54 9 376 4123456');
        $this->assertStringNotContainsString('91234567', $sanitized);
        $this->assertStringNotContainsString('4123456', $sanitized);
        $this->assertStringContainsString('[DNI_RESERVADO_LEY_25326]', $sanitized);
    }
}
