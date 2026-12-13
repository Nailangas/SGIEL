<?php
declare(strict_types=1);
require_once __DIR__ . '/Dni.php';

final class TutorRegistry
{
    public function __construct(private PDO $db) {}

    public static function hasEmailColumn(PDO $db): bool
    {
        try {
            $db->query('SELECT email FROM tutor_responsable WHERE 1 = 0');
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function search(string $dni, string $orden = 'nombre', string $dir = 'asc'): array
    {
        if ($dni !== '') Dni::validate($dni);
        $cols = 'id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio'
            . (self::hasEmailColumn($this->db) ? ',email' : '');
        $sortDir = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';
        $orderBy = $orden === 'dni'
            ? "dni {$sortDir}, id_tutor {$sortDir}"
            : "apellido {$sortDir}, nombre {$sortDir}, id_tutor {$sortDir}";
        $query = $this->db->prepare(
            "SELECT $cols
             FROM tutor_responsable WHERE (? = ? OR dni = ?) ORDER BY {$orderBy}"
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
        $region = $input['telefono_region'] ?? 'AR';
        $phone = is_string($region) ? WhatsAppContact::normalize($values['telefono_whatsapp'], $region) : null;
        if ($phone === null) throw new InvalidArgumentException();
        $values['telefono_whatsapp'] = $phone;
        if (array_key_exists('email', $input)) {
            if (!is_string($input['email'])) {
                throw new InvalidArgumentException();
            }
            $email = trim($input['email']);
            if ($email === '') {
                $values['email'] = null;
            } else {
                if (strlen($email) > 120 || preg_match('/[\r\n\x00-\x1F\x7F]/', $email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    throw new InvalidArgumentException();
                }
                $values['email'] = $email;
            }
        }
        return $values;
    }

    public function create(array $values, int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $withEmail = array_key_exists('email', $values) && self::hasEmailColumn($this->db);
            if ($withEmail) {
                $insert = $this->db->prepare(
                    'INSERT INTO tutor_responsable (dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio,email)
                     VALUES (?,?,?,?,?,?,?)'
                );
                $insert->execute([
                    $values['dni'],
                    $values['nombre'],
                    $values['apellido'],
                    $values['parentesco'],
                    $values['telefono_whatsapp'],
                    $values['domicilio_barrio'],
                    $values['email'],
                ]);
            } else {
                $insert = $this->db->prepare(
                    'INSERT INTO tutor_responsable (dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio)
                     VALUES (?,?,?,?,?,?)'
                );
                $insert->execute([
                    $values['dni'],
                    $values['nombre'],
                    $values['apellido'],
                    $values['parentesco'],
                    $values['telefono_whatsapp'],
                    $values['domicilio_barrio'],
                ]);
            }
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
