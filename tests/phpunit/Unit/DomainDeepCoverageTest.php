<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class DomainDeepCoverageTest extends TestCase
{
    public function testKioskAttendanceFullPunchCycleAndIdentityChallenge(): void
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
            INSERT INTO rol VALUES (1, 'Personal Pedagogico');
            CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, email TEXT, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER);
            INSERT INTO usuario VALUES (10, 1, 'aux@sgiel.test', 1, 'hash', 0);
            CREATE TABLE personal_voluntario (
                id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT,
                id_usuario INTEGER,
                dni TEXT UNIQUE,
                nombre TEXT,
                apellido TEXT,
                funcion_operativa TEXT,
                pin_fichaje TEXT,
                activo INTEGER
            );
            CREATE TABLE jornada (
                id_jornada INTEGER PRIMARY KEY AUTOINCREMENT,
                id_voluntario INTEGER,
                fecha TEXT,
                hora_entrada TEXT,
                hora_salida TEXT,
                horas_trabajadas REAL,
                estado_jornada TEXT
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
        ");

        $pinHash = password_hash('0456', PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO personal_voluntario (id_usuario, dni, nombre, apellido, funcion_operativa, pin_fichaje, activo) VALUES (10, '35111222', 'Carla', 'Lopez', 'Auxiliar de Sala', ?, 1)");
        $stmt->execute([$pinHash]);

        $now = new DateTimeImmutable('2026-11-20 08:00:00', new DateTimeZone('America/Argentina/Buenos_Aires'));
        $kioskIn = new KioskAttendance($db, static fn(): DateTimeImmutable => $now);

        $identity = $kioskIn->verifyIdentityForChallenge('35111222', '0456');
        $this->assertSame('Carla', $identity['nombre']);
        $this->assertArrayNotHasKey('pin_fichaje', $identity);

        $entrada = $kioskIn->recordPunch('35111222', '0456');
        $this->assertSame('ENTRADA', $entrada['tipo']);
        $this->assertSame('08:00', $entrada['hora']);

        $kioskOut = new KioskAttendance($db, static fn(): DateTimeImmutable => $now->modify('+4 hours 30 minutes'));
        $salida = $kioskOut->recordPunch('35111222', '0456');
        $this->assertSame('SALIDA', $salida['tipo']);
        $horasDb = (float)$db->query('SELECT horas_trabajadas FROM jornada WHERE id_voluntario = 1')->fetchColumn();
        $this->assertSame(4.5, $horasDb);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Credenciales de fichaje incorrectas.');
        $kioskOut->recordPunch('35111222', '9999');
    }

    public function testAnnualReportAiTemplatesChecklistFallbackAndLifecycle(): void
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
            INSERT INTO rol VALUES (1, 'SuperAdmin');
            CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER);
            INSERT INTO usuario VALUES (1, 1, 1);
            CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
            INSERT INTO personal_voluntario VALUES (1, 1, 'Directora', 1);
            CREATE TABLE parametro_sistema (
                id INTEGER PRIMARY KEY,
                vacante_horas INTEGER,
                disponibilidad_horas INTEGER,
                manana_inicio TEXT,
                manana_fin TEXT,
                tarde_inicio TEXT,
                tarde_fin TEXT,
                faltas_limite INTEGER,
                tarifa_hora REAL,
                alerta_seguro_dias INTEGER,
                comedor_corte_turno_hora TEXT,
                kiosco_token_dias INTEGER,
                ia_modelo TEXT,
                ia_timeout_segundos INTEGER,
                paginacion_filas INTEGER
            );
            INSERT INTO parametro_sistema VALUES (1, 120, 12, '08:00', '12:00', '13:00', '17:00', 3, 2500.00, 15, '09:30', 30, 'llama3.2:3b', 15, 25);
            CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, ciclo_lectivo INTEGER);
            INSERT INTO matricula VALUES (1, 1, 2026);
            CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY, fecha TEXT, horas_trabajadas REAL, estado_jornada TEXT);
            INSERT INTO jornada VALUES (1, '2026-06-10', 8.0, 'Cerrada');
            CREATE TABLE orden_comedor (id_orden INTEGER PRIMARY KEY, fecha TEXT, total_presentes INTEGER, raciones_especiales_alergia INTEGER);
            INSERT INTO orden_comedor VALUES (1, '2026-06-10', 25, 2);
            CREATE TABLE poliza_seguro (id_poliza INTEGER PRIMARY KEY, tipo_cobertura TEXT, estado_poliza TEXT, compania_aseguradora TEXT, numero_poliza TEXT, fecha_vigencia_desde TEXT, fecha_vencimiento TEXT);
            INSERT INTO poliza_seguro VALUES (1, 'Edilicio EBY', 'Vigente', 'Sancor', 'POL-EBY-1', '2026-01-01', '2027-01-01');
            CREATE TABLE memoria_anual_ia (
                id_memoria INTEGER PRIMARY KEY AUTOINCREMENT,
                anio_ejercicio INTEGER,
                template_key TEXT,
                mes_periodo INTEGER,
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
            CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
        ");

        $this->assertSame('memoria_anual_dgpjrp', AnnualReportAI::normalizeTemplate('unknown'));
        $this->assertSame(0, AnnualReportAI::normalizeMonth('memoria_anual_dgpjrp', 5));
        $this->assertSame(5, AnnualReportAI::normalizeMonth('eby_mensual_jardin', 5));
        $this->assertSame(4, AnnualReportAI::countBusinessDays('2026-11-02', '2026-11-06'));

        // Simulate unreachable Ollama so deterministic offline fallback is exercised.
        $transport = static fn(): array => [false, 'Connection refused', 7, 0];
        $ai = new AnnualReportAI($db, $transport);

        $draft = $ai->generateDraftWithOllama(2026, 'llama3.2:3b', 1, ['template_key' => 'memoria_anual_dgpjrp']);
        $this->assertTrue($ai->didLastGenerationUseFallback());
        $this->assertNotEmpty($draft);

        $report = $ai->getReport(2026);
        $this->assertNotNull($report);
        $snapshot = AnnualReportAI::discardSnapshot($report);

        $ai->saveDraft((int)$report['id_memoria'], 2026, 'Borrador revisado por Dirección.', $snapshot, 1);
        $this->assertSame('Borrador revisado por Dirección.', $ai->getReport(2026)['texto_final_editado']);

        $ai->approve(2026, 'Texto final oficial aprobado.', 1, true);
        $this->assertSame('Aprobado Oficial', $ai->getReport(2026)['estado_documento']);
    }
}
