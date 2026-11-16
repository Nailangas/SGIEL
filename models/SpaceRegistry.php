<?php
declare(strict_types=1);

final class SpaceRegistry
{
    public function __construct(private PDO $db) {}

    public function all(): array
    {
        $rows = $this->db->query("SELECT e.*, (SELECT COUNT(*) FROM matricula m WHERE m.id_espacio=e.id_espacio AND m.estado_matricula='Vigente') AS ocupados FROM espacio_formativo e ORDER BY nombre_espacio, id_espacio")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['ocupados'] = (int) $row['ocupados'];
            $ratio = self::positiveInteger((string) $row['ratio_recomendado_auxiliar']);
            $row['personas_recomendadas'] = intdiv($row['ocupados'], $ratio) + (int) ($row['ocupados'] % $ratio !== 0);
        }
        return $rows;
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
        return [$name, $input['tipo'], $input['turno'], (int) $capacity, self::positiveInteger($input['ratio'] ?? '10')];
    }

    private static function positiveInteger(mixed $value): int
    {
        if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D', $value) || (float) $value > 2147483647) throw new InvalidArgumentException();
        return (int) $value;
    }

    public function update(array $input, int $userId): void
    {
        $id = self::positiveInteger($input['id'] ?? null);
        $capacity = self::positiveInteger($input['cupo'] ?? null);
        $ratio = self::positiveInteger($input['ratio'] ?? null);
        if (!in_array($input['activo'] ?? null, ['0','1'], true)) throw new InvalidArgumentException();
        $active = (int) $input['activo'];
        // Own a fresh transaction; never change the isolation of a caller's transaction.
        if ($this->db->inTransaction()) throw new LogicException('Se requiere una transacción propia.');
        $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        // Next transaction ONLY, not SESSION: nonlocking COUNT even under a SERIALIZABLE session.
        if ($mysql) $this->db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $this->db->beginTransaction();
        try {
            $lock = $mysql ? ' FOR UPDATE' : '';
            // Enrollment/archive/batch hold this room mutex through their capacity commit.
            // Never lock matricula here: archive/batch can already hold it while waiting for room.
            $q = $this->db->prepare('SELECT * FROM espacio_formativo WHERE id_espacio=?' . $lock);
            $q->execute([$id]);
            $room = $q->fetch(PDO::FETCH_ASSOC);
            if (!$room) throw new InvalidArgumentException();
            // First consistent read AFTER acquiring room. RC sees commits preceding the lock;
            // an archive still waiting for room remains Vigente until it can release its vacancy.
            $q = $this->db->prepare("SELECT COUNT(*) FROM matricula WHERE id_espacio=? AND estado_matricula='Vigente'");
            $q->execute([$id]);
            $occupied = (int) $q->fetchColumn();
            if ($capacity < $occupied) throw new DomainException('El cupo máximo no puede ser menor que las matrículas vigentes.');
            $available = $capacity - $occupied;
            if ([(int)$room['cupo_maximo'], (int)$room['cupo_disponible'], (int)$room['ratio_recomendado_auxiliar'], (int)$room['activo']] !== [$capacity, $available, $ratio, $active]) {
                $this->db->prepare('UPDATE espacio_formativo SET cupo_maximo=?,cupo_disponible=?,ratio_recomendado_auxiliar=?,activo=? WHERE id_espacio=?')->execute([$capacity,$available,$ratio,$active,$id]);
                $this->audit($userId, $id, 'ActualizarSala', 'Actualización de cupo, ratio o estado.');
            }
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function audit(int $userId, int $id, string $action, string $detail): void
    {
        $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (?,?,?,?,?,?)');
        $audit->execute([$userId, $action, 'espacio_formativo', $id, $detail, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
    }

    public function create(array $values, int $userId): void
    {
        $this->db->beginTransaction();
        try {
            [$name, $type, $shift, $capacity] = $values;
            $ratio = self::positiveInteger((string) ($values[4] ?? 10));
            $insert = $this->db->prepare('INSERT INTO espacio_formativo (nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible,ratio_recomendado_auxiliar) VALUES (?,?,?,?,?,?)');
            $insert->execute([$name, $type, $shift, $capacity, $capacity, $ratio]);
            $id = (int) $this->db->lastInsertId();
            $this->audit($userId, $id, 'RegistrarSala', 'Alta de sala o taller.');
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
