<?php
declare(strict_types=1);
require_once __DIR__ . '/Dni.php';

final class PersonnelRegistration
{
    public function __construct(private PDO $db) {}

    public static function validate(array $input): array
    {
        $values = [];
        foreach (['dni','nombre','apellido','telefono_whatsapp','funcion_operativa','valor_hora','pin'] as $key) {
            if (!is_string($input[$key] ?? null)) throw new InvalidArgumentException();
            $values[$key] = $key === 'dni' ? Dni::validate($input[$key]) : trim($input[$key]);
        }
        if (!Dni::valid($values['dni'])
            || !preg_match('/^[0-9]{4}$/D', $values['pin'])
            || !in_array($values['funcion_operativa'], PersonalVoluntario::ROLES, true)
            || !preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D', $values['valor_hora'])) throw new InvalidArgumentException();
        foreach (['nombre','apellido'] as $key) {
            if ($values[$key] === '' || mb_strlen($values[$key]) > 80 || preg_match('/[\x00-\x1F\x7F]/', $values[$key])) throw new InvalidArgumentException();
        }
        if (strlen($values['telefono_whatsapp']) > 25 || WhatsAppContact::url($values['telefono_whatsapp']) === null) throw new InvalidArgumentException();
        return $values;
    }

    public function create(array $values, int $userId): int
    {
        $hash = password_hash($values['pin'], PASSWORD_DEFAULT);
        $this->db->beginTransaction();
        try {
            $insert = $this->db->prepare('INSERT INTO personal_voluntario (dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,valor_hora,activo) VALUES (?,?,?,?,?,?,?,1)');
            $insert->execute([$values['dni'],$values['nombre'],$values['apellido'],$values['telefono_whatsapp'],$values['funcion_operativa'],$hash,$values['valor_hora']]);
            $id = (int)$this->db->lastInsertId();
            if ($values['funcion_operativa'] === 'Auxiliar de Sala') {
                $aux = $this->db->prepare('INSERT INTO auxiliar_sala (id_voluntario) VALUES (?)');
                $aux->execute([$id]);
            }
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $audit->execute([$userId,'Registrar Personal','personal_voluntario',$id,'Alta de personal; credenciales excluidas.',$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062) throw new DomainException('Duplicate DNI');
            if ($error instanceof PDOException && str_contains($error->getMessage(), 'UNIQUE constraint failed: personal_voluntario.dni')) throw new DomainException('Duplicate DNI');
            throw $error;
        }
    }
}
