<?php
declare(strict_types=1);
require_once __DIR__ . '/Dni.php';
require_once __DIR__ . '/PersonnelWebCredentials.php';

final class PersonnelRegistration
{
    public function __construct(private PDO $db) {}

    public static function validate(array $input, bool $withCredentials = false): array
    {
        $values = [];
        foreach (['dni','nombre','apellido','telefono_whatsapp','funcion_operativa','valor_hora','pin'] as $key) {
            if (!is_string($input[$key] ?? null)) throw new InvalidArgumentException("El campo {$key} es obligatorio.");
            $values[$key] = $key === 'dni' ? Dni::validate($input[$key]) : trim($input[$key]);
        }
        if (!Dni::valid($values['dni'])) throw new InvalidArgumentException('El DNI debe contener exactamente 8 dígitos numéricos.');
        if (!preg_match('/^[0-9]{4}$/D', $values['pin'])) throw new InvalidArgumentException('El PIN debe contener exactamente 4 dígitos.');
        if (!in_array($values['funcion_operativa'], PersonalVoluntario::ROLES, true)) throw new InvalidArgumentException('La función operativa seleccionada no es válida.');
        if (!preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D', $values['valor_hora'])) throw new InvalidArgumentException('El valor por hora debe ser un número válido (ej. 1500 o 1500.50).');
        foreach (['nombre','apellido'] as $key) {
            if ($values[$key] === '' || mb_strlen($values[$key]) > 80 || preg_match('/[\x00-\x1F\x7F]/', $values[$key])) {
                $label = $key === 'nombre' ? 'Nombre' : 'Apellido';
                throw new InvalidArgumentException("El campo {$label} es obligatorio y no puede superar 80 caracteres.");
            }
        }
        $region = $input['telefono_region'] ?? 'AR';
        $phone = is_string($region) ? WhatsAppContact::normalize($values['telefono_whatsapp'], $region) : null;
        if ($phone === null) throw new InvalidArgumentException('El teléfono WhatsApp no tiene un formato válido (incluí código de área).');
        $values['telefono_whatsapp'] = $phone;
        foreach (['fecha_nacimiento', 'fecha_ingreso'] as $dateKey) {
            $rawDate = $input[$dateKey] ?? null;
            if ($rawDate === null || trim((string)$rawDate) === '') {
                $values[$dateKey] = null;
                continue;
            }
            if (!is_string($rawDate)) throw new InvalidArgumentException('Formato de fecha inválido.');
            $trimmed = trim($rawDate);
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
            if (!$dt || $dt->format('Y-m-d') !== $trimmed) {
                $label = $dateKey === 'fecha_nacimiento' ? 'Fecha de nacimiento' : 'Fecha de ingreso';
                throw new InvalidArgumentException("La {$label} no tiene un formato válido (AAAA-MM-DD).");
            }
            if ($dateKey === 'fecha_nacimiento' && $trimmed > date('Y-m-d')) throw new InvalidArgumentException('La Fecha de nacimiento no puede ser posterior a la fecha actual.');
            $values[$dateKey] = $trimmed;
        }
        if ($withCredentials) $values['web_credentials'] = PersonnelWebCredentials::validate($input, $values);
        return $values;
    }

    public function create(array $values, int $userId): int
    {
        if (array_key_exists('web_credentials', $values) && PersonnelWebCredentials::eligible($values['funcion_operativa'])) {
            if (!is_array($values['web_credentials'])) throw new InvalidArgumentException();
            $values['web_credentials'] = PersonnelWebCredentials::validate($values['web_credentials'], $values);
        }
        $hash = password_hash($values['pin'], PASSWORD_DEFAULT);
        $this->db->beginTransaction();
        try {
            try {
                $insert = $this->db->prepare('INSERT INTO personal_voluntario (dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,valor_hora,fecha_nacimiento,fecha_ingreso,activo) VALUES (?,?,?,?,?,?,?,?,?,1)');
                $insert->execute([
                    $values['dni'],
                    $values['nombre'],
                    $values['apellido'],
                    $values['telefono_whatsapp'],
                    $values['funcion_operativa'],
                    $hash,
                    $values['valor_hora'],
                    $values['fecha_nacimiento'] ?? null,
                    $values['fecha_ingreso'] ?? null,
                ]);
            } catch (PDOException) {
                $insert = $this->db->prepare('INSERT INTO personal_voluntario (dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje,valor_hora,activo) VALUES (?,?,?,?,?,?,?,1)');
                $insert->execute([$values['dni'],$values['nombre'],$values['apellido'],$values['telefono_whatsapp'],$values['funcion_operativa'],$hash,$values['valor_hora']]);
            }
            $id = (int)$this->db->lastInsertId();
            if (PersonnelWebCredentials::eligible($values['funcion_operativa']) && array_key_exists('web_credentials', $values)) {
                $account = PersonnelWebCredentials::create($this->db, $values['funcion_operativa'], $values['web_credentials']);
                $link = $this->db->prepare('UPDATE personal_voluntario SET id_usuario = ? WHERE id_voluntario = ?');
                $link->execute([$account, $id]);
            }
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
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062 && preg_match('/(?:dni)/i', $error->getMessage())) throw new DomainException('Duplicate DNI');
            if ($error instanceof PDOException && str_contains($error->getMessage(), 'UNIQUE constraint failed: personal_voluntario.dni')) throw new DomainException('Duplicate DNI');
            throw $error;
        }
    }
}
