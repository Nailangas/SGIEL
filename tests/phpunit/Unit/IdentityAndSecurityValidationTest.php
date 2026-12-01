<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class IdentityAndSecurityValidationTest extends TestCase
{
    public function testDniValidationPreservesLeadingZeroesAndRejectsMalformedInputs(): void
    {
        $this->assertTrue(Dni::valid('01234567'));
        $this->assertTrue(Dni::valid('00000000'));
        $this->assertSame('01234567', Dni::validate('01234567'));

        foreach (['1234567', '123456789', ' 01234567', '01234567 ', '1234a678', 12345678, null, []] as $invalid) {
            $this->assertFalse(Dni::valid($invalid));
        }

        $this->expectException(InvalidArgumentException::class);
        Dni::validate('1234567');
    }

    public function testPersonnelRegistrationHashesPinWithBcrypt(): void
    {
        $validated = PersonnelRegistration::validate([
            'dni' => '04567891',
            'nombre' => 'Lucia',
            'apellido' => 'Fernandez',
            'telefono_whatsapp' => '+54 9 376 4123456',
            'funcion_operativa' => 'Auxiliar de Sala',
            'valor_hora' => '1800.00',
            'pin' => '0429',
        ]);

        $this->assertSame('04567891', $validated['dni']);

        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE personal_voluntario (
                id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT,
                id_usuario INTEGER,
                dni TEXT UNIQUE,
                nombre TEXT,
                apellido TEXT,
                telefono_whatsapp TEXT,
                funcion_operativa TEXT,
                pin_fichaje TEXT,
                valor_hora TEXT,
                activo INTEGER
            );
            CREATE TABLE auxiliar_sala (
                id_auxiliar INTEGER PRIMARY KEY AUTOINCREMENT,
                id_voluntario INTEGER,
                especialidad TEXT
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

        $id = (new PersonnelRegistration($db))->create($validated, 1);
        $storedHash = (string)$db->query("SELECT pin_fichaje FROM personal_voluntario WHERE id_voluntario = $id")->fetchColumn();

        $this->assertStringStartsWith('$2y$', $storedHash);
        $this->assertTrue(password_verify('0429', $storedHash));
        $this->assertFalse(password_verify('0000', $storedHash));
    }

    public function testKioskRejectsInvalidPinFormatBeforeQuerying(): void
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $kiosk = new KioskAttendance($db);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('DNI o PIN con formato inválido.');
        $kiosk->recordPunch('04567891', '123');
    }
}
