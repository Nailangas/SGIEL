<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ClinicalDissociationLey25326Test extends TestCase
{
    public function testKitchenOrderExposesOnlyPreventiveAllergiesAndDissociatesClinicalDiagnoses(): void
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, turno TEXT);
            INSERT INTO espacio_formativo VALUES (1, 'Sala Arco Iris', 'Manana');
            CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, estado_expediente TEXT);
            INSERT INTO infante VALUES
                (1, '80111222', 'Mateo', 'Rojas', 'Activo'),
                (2, '80333444', 'Sofia', 'Mendez', 'Activo');
            CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT);
            INSERT INTO matricula VALUES (10, 1, 1, 'Vigente'), (11, 2, 1, 'Vigente');
            CREATE TABLE asignacion_sala_turno (id_asignacion INTEGER PRIMARY KEY, id_espacio INTEGER, turno TEXT);
            INSERT INTO asignacion_sala_turno VALUES (5, 1, 'Manana');
            CREATE TABLE asistencia_infante (id_asistencia INTEGER PRIMARY KEY, id_matricula INTEGER, id_asignacion_custodia INTEGER, fecha TEXT, estado_presentismo TEXT);
            INSERT INTO asistencia_infante VALUES
                (1, 10, 5, '2026-11-18', 'Presente'),
                (2, 11, 5, '2026-11-18', 'Presente');
            CREATE TABLE ficha_medica (
                id_ficha INTEGER PRIMARY KEY,
                id_infante INTEGER,
                grupo_sanguineo TEXT,
                factor_rh TEXT,
                diagnostico_confidencial TEXT,
                observaciones_psicologicas TEXT
            );
            INSERT INTO ficha_medica VALUES
                (100, 1, 'O', '+', 'DIAGNOSTICO_CONFIDENCIAL_TEA_RESERVADO', 'DATO_CLINICO_SENSIBLE_LEY_25326'),
                (101, 2, 'A', '+', 'NINGUNO', 'NINGUNA');
            CREATE TABLE alergia_infante (
                id_alergia INTEGER PRIMARY KEY,
                id_ficha INTEGER,
                alergeno TEXT,
                menu_sustituto_indicado TEXT,
                severidad TEXT,
                activa INTEGER
            );
            INSERT INTO alergia_infante VALUES
                (1, 100, 'Gluten / TACC', 'Menú sin TACC certificado', 'Alta', 1);
        ");

        $attendance = new InfantAttendance($db);
        $kitchenOrder = $attendance->previewKitchenOrder('2026-11-18', 'Manana');

        $this->assertSame(2, $kitchenOrder['total_presentes']);
        $this->assertSame(1, $kitchenOrder['raciones_estandar']);
        $this->assertSame(1, $kitchenOrder['raciones_especiales']);
        $this->assertCount(1, $kitchenOrder['alertas_dieta']);
        $this->assertSame('Gluten / TACC', $kitchenOrder['alertas_dieta'][0]['alergeno']);
        $this->assertSame('Menú sin TACC certificado', $kitchenOrder['alertas_dieta'][0]['dieta_sustituta']);

        $serialized = json_encode($kitchenOrder, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('DIAGNOSTICO_CONFIDENCIAL_TEA_RESERVADO', $serialized);
        $this->assertStringNotContainsString('DATO_CLINICO_SENSIBLE_LEY_25326', $serialized);
    }
}
