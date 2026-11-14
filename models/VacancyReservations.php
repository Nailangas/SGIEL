<?php
declare(strict_types=1);
require_once __DIR__ . '/ParametroSistema.php';

/** Caller must hold the space row lock in an existing transaction. */
final class VacancyReservations
{
    public function __construct(private PDO $db, private ?DateTimeImmutable $clock = null) {}

    public function now(): DateTimeImmutable { return $this->clock ?? new DateTimeImmutable('now'); }

    public function hours(): int
    {
        $value = $this->db->query('SELECT vacante_horas FROM parametro_sistema WHERE id=1')->fetchColumn();
        if (!is_scalar($value) || !preg_match('/^[1-9][0-9]{0,3}$/D', (string) $value)) throw new RuntimeException('Plazo de vacantes inválido.');
        return (int) $value;
    }

    public function offers(int $space): array
    {
        if (!$this->db->inTransaction()) throw new LogicException('Se requiere una transacción activa.');
        $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $q = $this->db->prepare("SELECT le.id_espera, le.id_infante, le.estado_espera, le.fecha_hora_notificacion, le.fecha_hora_vencimiento,
            (SELECT COUNT(*) FROM matricula m WHERE m.id_infante = le.id_infante AND m.id_espacio = le.id_espacio_solicitado AND m.estado_matricula = 'Vigente') AS matriculas
            FROM lista_espera le WHERE le.id_espacio_solicitado = ? AND le.estado_espera IN ('Vacante Notificada','Confirmada') ORDER BY le.id_espera" . $lock);
        $q->execute([$space]);
        $active = []; $hours = $this->hours();
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ((int)$row['matriculas'] > 0) continue;
            if ($row['estado_espera'] === 'Confirmada') { $active[] = $row; continue; }
            $notification = $this->parse($row['fecha_hora_notificacion']);
            if (!$notification) throw new DomainException('La salita tiene una reserva con fecha de notificación inválida; requiere revisión.');
            $expiry = $row['fecha_hora_vencimiento'] === null ? $notification->modify("+$hours hours") : $this->parse($row['fecha_hora_vencimiento']);
            if (!$expiry) throw new DomainException('La salita tiene una reserva con vencimiento inválido; requiere revisión.');
            if ($expiry > $this->now()) $active[] = $row;
        }
        return $active;
    }

    /** Promote FIFO offers while holding the space lock in the caller's transaction. */
    public function promoteAvailable(int $space, ?int $limit = null): array
    {
        if (!$this->db->inTransaction()) throw new LogicException('Se requiere una transacción activa.');
        $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $q = $this->db->prepare('SELECT cupo_disponible FROM espacio_formativo WHERE id_espacio=?' . $lock);
        $q->execute([$space]);
        $physical = $q->fetchColumn();
        if ($physical === false) throw new RuntimeException('Salita no encontrada.');
        $active = $this->offers($space);
        $now = $this->now(); $hours = $this->hours(); $promoted = [];
        while ($this->unreserved((int)$physical, $active) > 0 && ($limit === null || count($promoted) < $limit)) {
            $q = $this->db->prepare("SELECT id_espera FROM lista_espera WHERE id_espacio_solicitado=? AND estado_espera='En Cola FIFO' ORDER BY fecha_hora_inscripcion ASC, id_espera ASC LIMIT 1" . $lock);
            $q->execute([$space]); $id = $q->fetchColumn();
            if ($id === false) break;
            $q = $this->db->prepare("UPDATE lista_espera SET estado_espera='Vacante Notificada', fecha_hora_notificacion=?, fecha_hora_vencimiento=?, token_confirmacion_tutor=? WHERE id_espera=?");
            $q->execute([$now->format('Y-m-d H:i:s'), $now->modify("+$hours hours")->format('Y-m-d H:i:s'), bin2hex(random_bytes(16)), $id]);
            $promoted[] = (int)$id; $active[] = ['id_espera' => $id];
        }
        return $promoted;
    }

    private function parse(?string $value): ?DateTimeImmutable
    {
        if (!$value) return null;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
        return $date && $date->format('Y-m-d H:i:s') === $value ? $date : null;
    }

    public function unreserved(int $physical, array $offers): int { return max(0, $physical - count($offers)); }

    public function claim(array $offers, int $infant): bool
    {
        foreach ($offers as $offer) {
            if ((int)$offer['id_infante'] !== $infant) continue;
            if ($offer['estado_espera'] === 'Vacante Notificada') {
                $q = $this->db->prepare("UPDATE lista_espera SET estado_espera = 'Confirmada' WHERE id_espera = ? AND estado_espera = 'Vacante Notificada'");
                $q->execute([$offer['id_espera']]);
                if ($q->rowCount() !== 1) throw new RuntimeException('La reserva cambió durante la matrícula.');
            }
            return true;
        }
        return false;
    }
}
