<?php
declare(strict_types=1);
require_once __DIR__ . '/Dni.php';

final class TutorRegistry
{
    public function __construct(private PDO $db) {}

    public function search(string $dni): array
    {
        if ($dni !== '') Dni::validate($dni);
        $query = $this->db->prepare(
            'SELECT id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio
             FROM tutor_responsable WHERE (? = ? OR dni = ?) ORDER BY apellido,nombre,id_tutor'
        );
        $query->execute([$dni, '', $dni]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function validate(array $input): array
    {
        $values = [];
        foreach (['dni', 'nombre', 'apellido', 'parentesco', 'telefono_whatsapp', 'domicilio_barrio'] as $key) {
            if (!is_string($input[$key] ?? null)) {
                throw new InvalidArgumentException();
            }
            $values[$key] = $key === 'dni' ? Dni::validate($input[$key]) : trim($input[$key]);
        }
        if (!Dni::valid($values['dni'])) {
            throw new InvalidArgumentException();
        }
        foreach (['nombre' => 80, 'apellido' => 80, 'parentesco' => 40, 'domicilio_barrio' => 150] as $key => $max) {
            if ($values[$key] === '' || mb_strlen($values[$key]) > $max || preg_match('/[\x00-\x1F\x7F]/', $values[$key])) {
                throw new InvalidArgumentException();
            }
        }
        if (strlen($values['telefono_whatsapp']) > 25 || WhatsAppContact::url($values['telefono_whatsapp']) === null) {
            throw new InvalidArgumentException();
        }
        return $values;
    }

    public function create(array $values, int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $insert = $this->db->prepare(
                'INSERT INTO tutor_responsable (dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio)
                 VALUES (?,?,?,?,?,?)'
            );
            $insert->execute(array_values($values));
            $id = (int) $this->db->lastInsertId();
            $audit = $this->db->prepare(
                'INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen)
                 VALUES (?,?,?,?,?,?)'
            );
            $audit->execute([
                $userId, 'Registrar Tutor', 'tutor_responsable', $id,
                'Alta de tutor responsable.', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($error instanceof PDOException && (($error->errorInfo[1] ?? null) === 1062
                || str_contains($error->getMessage(), 'UNIQUE constraint failed: tutor_responsable.dni'))) {
                throw new DomainException('Duplicate DNI');
            }
            throw $error;
        }
    }
}
