<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class VacancyFifo120HoursTest extends TestCase
{
    private function createSchema(): PDO
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, vacante_horas INTEGER);
            INSERT INTO parametro_sistema VALUES (1, 120);
            CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, cupo_disponible INTEGER);
            INSERT INTO espacio_formativo VALUES (1, 'Sala Semillitas', 1);
            CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT);
            CREATE TABLE lista_espera (
                id_espera INTEGER PRIMARY KEY AUTOINCREMENT,
                id_infante INTEGER,
                id_espacio_solicitado INTEGER,
                fecha_hora_inscripcion TEXT,
                estado_espera TEXT,
                fecha_hora_notificacion TEXT,
                fecha_hora_vencimiento TEXT,
                token_confirmacion_tutor TEXT
            );
        ");
        return $db;
    }

    public function testFifoPromotionSets120HourWindowAndExpiresAfterDeadline(): void
    {
        $db = $this->createSchema();
        $db->exec("INSERT INTO lista_espera (id_infante, id_espacio_solicitado, fecha_hora_inscripcion, estado_espera) VALUES
                   (101, 1, '2026-11-01 08:00:00', 'En Cola FIFO'),
                   (102, 1, '2026-11-01 09:00:00', 'En Cola FIFO')");

        $t0 = new DateTimeImmutable('2026-11-10 10:00:00');
        $reservations = new VacancyReservations($db, $t0);

        $db->beginTransaction();
        $promoted = $reservations->promoteAvailable(1);
        $db->commit();

        $this->assertSame([1], $promoted);

        $first = $db->query('SELECT estado_espera, fecha_hora_vencimiento FROM lista_espera WHERE id_espera = 1')->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('Vacante Notificada', $first['estado_espera']);
        $this->assertSame('2026-11-15 10:00:00', $first['fecha_hora_vencimiento']);

        // At +119h 59m, offer is still active; second applicant must not be promoted.
        $beforeExpiry = new VacancyReservations($db, $t0->modify('+119 hours 59 minutes'));
        $db->beginTransaction();
        $this->assertCount(1, $beforeExpiry->offers(1));
        $this->assertSame([], $beforeExpiry->promoteAvailable(1));
        $db->commit();

        // At +120h 01s, offer has expired; second FIFO applicant can now be promoted.
        $afterExpiry = new VacancyReservations($db, $t0->modify('+120 hours 1 second'));
        $db->beginTransaction();
        $this->assertSame([], $afterExpiry->offers(1));
        $promotedNext = $afterExpiry->promoteAvailable(1);
        $db->commit();

        $this->assertSame([2], $promotedNext);
    }
}
