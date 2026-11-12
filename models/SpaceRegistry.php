<?php
declare(strict_types=1);

final class SpaceRegistry
{
    public function __construct(private PDO $db) {}

    public function all(): array
    {
        return $this->db->query('SELECT nombre_espacio, tipo_espacio, turno, cupo_maximo, cupo_disponible FROM espacio_formativo ORDER BY nombre_espacio, id_espacio')->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function validate(array $input): array
    {
        foreach (['nombre', 'tipo', 'turno', 'cupo'] as $key) {
            if (!is_string($input[$key] ?? null)) {
                throw new InvalidArgumentException();
            }
        }
        $name = trim($input['nombre']);
        $capacity = $input['cupo'];
        if ($name === '' || mb_strlen($name) > 80 || preg_match('/[\x00-\x1F\x7F]/', $input['nombre'])
            || !in_array($input['tipo'], ['Salita Maternal', 'Taller Apoyo Escolar', 'Taller Comunitario'], true)
            || !in_array($input['turno'], ['Manana', 'Tarde'], true)
            || !preg_match('/^[1-9][0-9]{0,9}$/D', $capacity)
            || (float) $capacity > 2147483647) {
            throw new InvalidArgumentException();
        }
        return [$name, $input['tipo'], $input['turno'], (int) $capacity];
    }

    public function create(array $values, int $userId): void
    {
        $this->db->beginTransaction();
        try {
            [$name, $type, $shift, $capacity] = $values;
            $insert = $this->db->prepare('INSERT INTO espacio_formativo (nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible) VALUES (?,?,?,?,?)');
            $insert->execute([$name, $type, $shift, $capacity, $capacity]);
            $id = (int) $this->db->lastInsertId();
            $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (?,?,?,?,?,?)');
            $audit->execute([$userId, 'RegistrarSala', 'espacio_formativo', $id, 'Alta de sala o taller.', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
