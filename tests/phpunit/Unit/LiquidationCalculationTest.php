<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class LiquidationCalculationTest extends TestCase
{
    private function createSchema(): PDO
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE personal_voluntario (
                id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT,
                id_usuario INTEGER,
                dni TEXT UNIQUE,
                nombre TEXT,
                apellido TEXT,
                funcion_operativa TEXT,
                valor_hora REAL,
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
            CREATE TABLE liquidacion (
                id_liquidacion INTEGER PRIMARY KEY AUTOINCREMENT,
                id_voluntario INTEGER,
                fecha_desde TEXT,
                fecha_hasta TEXT,
                total_horas_liquidadas REAL,
                tarifa_hora_congelada REAL,
                monto_total REAL
            );
            CREATE TABLE liquidacion_jornada (
                id_liquidacion INTEGER,
                id_jornada INTEGER UNIQUE,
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
        return $db;
    }

    public function testWeeklySummaryAndFrozenRateEmission(): void
    {
        $db = $this->createSchema();
        $db->exec("INSERT INTO personal_voluntario (id_voluntario, id_usuario, dni, nombre, apellido, funcion_operativa, valor_hora, activo)
                   VALUES (1, 10, '30111222', 'Ana', 'Gomez', 'Auxiliar de Sala', 2500.50, 1)");
        $db->exec("INSERT INTO jornada (id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES
                   (1, '2026-11-02', '08:00:00', '12:00:00', 4.00, 'Cerrada'),
                   (1, '2026-11-03', '08:00:00', '11:30:00', 3.50, 'Regularizada'),
                   (1, '2026-11-04', '08:00:00', NULL, 0.00, 'Abierta')");

        $model = new WeeklyLiquidation($db);
        $summary = $model->weeklySummary('2026-11-01', '2026-11-07');

        $this->assertCount(1, $summary);
        $this->assertSame(7.5, (float)$summary[0]['horas_listas']);
        $this->assertSame(1, (int)$summary[0]['cant_abiertas']);

        $liqId = $model->emit(1, '2026-11-01', '2026-11-07', 99);
        $this->assertGreaterThan(0, $liqId);

        // Mutate live volunteer hourly rate after emission; frozen receipt must remain intact.
        $db->exec("UPDATE personal_voluntario SET valor_hora = 9999.00 WHERE id_voluntario = 1");

        $row = $db->query("SELECT * FROM liquidacion WHERE id_liquidacion = $liqId")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame(7.5, (float)$row['total_horas_liquidadas']);
        $this->assertSame(2500.50, (float)$row['tarifa_hora_congelada']);
        $this->assertSame(round(7.5 * 2500.50, 2), (float)$row['monto_total']);

        // Emitted jornadas are no longer pending.
        $after = $model->weeklySummary('2026-11-01', '2026-11-07');
        $this->assertSame(0.0, (float)$after[0]['horas_listas']);
        $this->assertSame(7.5, (float)$after[0]['horas_ya_liquidadas']);
    }

    public function testInconclusiveJornadaBlocksLiquidation(): void
    {
        $db = $this->createSchema();
        $db->exec("INSERT INTO personal_voluntario (id_voluntario, id_usuario, dni, nombre, apellido, funcion_operativa, valor_hora, activo)
                   VALUES (1, 10, '30111222', 'Ana', 'Gomez', 'Auxiliar de Sala', 2000.00, 1)");
        $db->exec("INSERT INTO jornada (id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES
                   (1, '2026-11-02', '08:00:00', NULL, 0.00, 'Inconclusa')");

        $model = new WeeklyLiquidation($db);
        $this->expectException(DomainException::class);
        $model->preview(1, '2026-11-01', '2026-11-07');
    }
}
