<?php
declare(strict_types=1);
require_once __DIR__ . '/DirectorPolicy.php';
require_once __DIR__ . '/VacancyReservations.php';

final class InfantArchival
{
    public function __construct(private PDO $db, private ?DateTimeImmutable $clock = null) {}

    public function activeEnrollments(int $infant): array
    {
        $q = $this->db->prepare("SELECT m.id_matricula, m.ciclo_lectivo, e.nombre_espacio FROM matricula m JOIN espacio_formativo e ON e.id_espacio=m.id_espacio WHERE m.id_infante=? AND m.estado_matricula='Vigente' ORDER BY m.ciclo_lectivo, m.id_matricula");
        $q->execute([$infant]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function reactivate(array $input, int $actor): void
    {
        require_once __DIR__ . '/InfantBatch.php';
        $input['miembros'] = [($input['id_infante'] ?? '') . ':' . ($input['id_matricula'] ?? '')];
        (new InfantBatch($this->db, $this->clock))->apply($input, $actor);
    }

    public function archive(int $infant, int $enrollment, int $actor, ?string $reason = null): void
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $q = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario=? AND funcion_operativa='Directora' AND activo=1" . $lock);
            $q->execute([$actor]);
            if (!$q->fetchColumn() || !(new DirectorPolicy($this->db))->isDirector($actor)) throw new DomainException('Solo la Directora activa puede dar de baja.');
            $q = $this->db->prepare('SELECT estado_expediente FROM infante WHERE id_infante=?' . $lock);
            $q->execute([$infant]);
            $state = $q->fetchColumn();
            if ($state === false) throw new OutOfBoundsException('Infante no encontrado.');
            if ($reason !== null && $state !== 'Activo') throw new DomainException('El expediente ya no está activo.');
            if ($reason !== null) {
                $q = $this->db->prepare("SELECT id_matricula FROM matricula WHERE id_infante=? AND estado_matricula='Vigente'" . $lock);
                $q->execute([$infant]);
                if (count($q->fetchAll(PDO::FETCH_COLUMN)) !== 1) throw new DomainException('Se requiere una única matrícula vigente.');
            }
            $q = $this->db->prepare("SELECT id_espacio FROM matricula WHERE id_matricula=? AND id_infante=? AND estado_matricula='Vigente'" . $lock);
            $q->execute([$enrollment, $infant]);
            $space = $q->fetchColumn();
            if ($space === false) throw new DomainException('Matrícula vigente no encontrada para el infante.');
            $q = $this->db->prepare('SELECT cupo_disponible, cupo_maximo FROM espacio_formativo WHERE id_espacio=?' . $lock);
            $q->execute([$space]);
            $capacity = $q->fetch(PDO::FETCH_ASSOC);
            if (!$capacity || (int)$capacity['cupo_disponible'] >= (int)$capacity['cupo_maximo']) throw new DomainException('Cupo inconsistente.');
            $q = $this->db->prepare("UPDATE matricula SET estado_matricula='Inactiva' WHERE id_matricula=? AND id_infante=? AND estado_matricula='Vigente'");
            $q->execute([$enrollment, $infant]);
            if ($q->rowCount() !== 1) throw new DomainException('La matrícula cambió.');
            $q = $this->db->prepare('UPDATE espacio_formativo SET cupo_disponible=cupo_disponible+1 WHERE id_espacio=?');
            $q->execute([$space]);
            $q = $this->db->prepare("UPDATE infante SET estado_expediente='Baja Logica' WHERE id_infante=? AND NOT EXISTS (SELECT 1 FROM matricula WHERE id_infante=? AND estado_matricula='Vigente')");
            $q->execute([$infant, $infant]);
            (new VacancyReservations($this->db, $this->clock))->promoteAvailable((int)$space);
            $q = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $detail = ['id_infante'=>$infant, 'id_espacio'=>(int)$space];
            if ($reason !== null) $detail['motivo'] = $reason;
            $q->execute([$actor, 'Baja lógica de matrícula', 'matricula', $enrollment, json_encode($detail, JSON_THROW_ON_ERROR), $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
