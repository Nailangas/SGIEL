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
            CREATE TABLE ficha_medica (derivacion_caps23 INTEGER, diagnostico TEXT);
            INSERT INTO ficha_medica VALUES (1, 'DiagnosticoCanarioPrivado'), (0, 'OtroDiagnosticoPrivado');
            CREATE TABLE asistencia_infante (fecha TEXT, estado_presentismo TEXT);
            INSERT INTO asistencia_infante VALUES ('2026-05-10', 'Presente'), ('2026-05-11', 'Ausente'), ('2025-05-10', 'Presente');
            CREATE TABLE vacuna_infante (estado_vacunacion TEXT, observacion TEXT);
            INSERT INTO vacuna_infante VALUES ('Aplicada', 'VacunaCanarioPrivado'), ('Pendiente', 'OtraVacunaPrivada');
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
            'espacios_activos' => 0,
            'cupo_total_activo' => 0,
            'espacios_resumen' => '',
            'espacios_detalle' => [],
            'infantes_sin_sala' => 0,
            'lista_espera_pendiente' => 0,
            'asistencias_totales' => 2,
            'asistencias_presentes' => 1,
            'presentismo_pct' => 50.0,
            'retiros_anticipados' => 0,
            'fichas_medicas' => 2,
            'derivaciones_caps23' => 1,
            'vacunas_aplicadas' => 1,
            'vacunas_pendientes' => 1,
            'alergias_activas' => 0,
            'aptos_vigentes' => 0,
            'aptos_vencidos' => 0,
            'cardiogramas' => 0,
            'observaciones_pedagogicas' => 0,
            'voluntarios_activos' => 0,
            'coberturas_turno' => 0,
            'avisos_inasistencia' => 0,
            'liquidaciones_emitidas' => 0,
            'monto_liquidado' => 0.0,
        ], $metrics);

        $serialized = json_encode($metrics, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('91234567', $serialized);
        $this->assertStringNotContainsString('NombreConfidencial', $serialized);
        $this->assertStringNotContainsString('ApellidoPrivado', $serialized);
        foreach (['DiagnosticoCanarioPrivado', 'OtroDiagnosticoPrivado', 'VacunaCanarioPrivado', 'OtraVacunaPrivada'] as $canary) {
            $this->assertStringNotContainsString($canary, $serialized);
        }

        $promptMethod = new ReflectionMethod(AnnualReportAI::class, 'buildStructuredPrompt');
        $prompt = $promptMethod->invoke($ai, 2026, 'memoria_anual_dgpjrp', 0, 'Ciclo Institucional 2026', '', false, true, $metrics, null, [], false);
        $this->assertStringContainsString('1 presentes sobre 2 registros (50% presentismo', $prompt);
        $this->assertStringContainsString('2 fichas médicas, 1 derivaciones CAPS N° 23, 1 vacunas aplicadas / 1 pendientes', $prompt);
        foreach (['91234567', 'NombreConfidencial', 'ApellidoPrivado', 'DiagnosticoCanarioPrivado', 'OtroDiagnosticoPrivado', 'VacunaCanarioPrivado', 'OtraVacunaPrivada'] as $canary) {
            $this->assertStringNotContainsString($canary, $prompt);
        }

        // Verify prompt PII sanitizer strips numeric DNI/phone patterns.
        $ref = new ReflectionMethod(AnnualReportAI::class, 'sanitizeNoPiiForPrompt');
        $sanitized = $ref->invoke($ai, 'Contacto DNI 91234567 tel +54 9 376 4123456');
        $this->assertStringNotContainsString('91234567', $sanitized);
        $this->assertStringNotContainsString('4123456', $sanitized);
        $this->assertStringContainsString('[DNI_RESERVADO_LEY_25326]', $sanitized);
    }
}
