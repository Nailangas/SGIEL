<?php
declare(strict_types=1);
require_once __DIR__ . '/AdminAccessPolicy.php';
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
            $q = $this->db->prepare("SELECT id_espera FROM lista_espera le WHERE id_espacio_solicitado=? AND estado_espera='En Cola FIFO' AND NOT EXISTS (SELECT 1 FROM matricula m WHERE m.id_infante=le.id_infante AND m.id_espacio=le.id_espacio_solicitado AND m.estado_matricula='Vigente') ORDER BY fecha_hora_inscripcion ASC, id_espera ASC LIMIT 1" . $lock);
            $q->execute([$space]); $id = $q->fetchColumn();
            if ($id === false) break;
            $q = $this->db->prepare("UPDATE lista_espera SET estado_espera='Vacante Notificada', fecha_hora_notificacion=?, fecha_hora_vencimiento=?, token_confirmacion_tutor=? WHERE id_espera=?");
            $q->execute([$now->format('Y-m-d H:i:s'), $now->modify("+$hours hours")->format('Y-m-d H:i:s'), bin2hex(random_bytes(16)), $id]);
            $promoted[] = (int)$id; $active[] = ['id_espera' => $id];
        }
        return $promoted;
    }

    /** Manual CU23 response: confirmation reserves, matriculation alone consumes capacity. */
    public function respond(int $id, int $space, int $actor, bool $accept): void
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            // Lock actor before policy evaluation, then serialize with cron/matriculation on space.
            $q = $this->db->prepare('SELECT id_voluntario FROM personal_voluntario WHERE id_usuario=?' . $lock);
            $q->execute([$actor]); $q->fetchAll();
            if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($actor)) throw new UnexpectedValueException('Acceso denegado.');
            $q = $this->db->prepare('SELECT cupo_disponible FROM espacio_formativo WHERE id_espacio=?' . $lock);
            $q->execute([$space]); $physical = $q->fetchColumn();
            $q = $this->db->prepare('SELECT * FROM lista_espera WHERE id_espera=? AND id_espacio_solicitado=?' . $lock);
            $q->execute([$id,$space]); $row = $q->fetch(PDO::FETCH_ASSOC);
            if ($physical === false || !$row) throw new OutOfBoundsException('Oferta no encontrada.');
            $target = $accept ? 'Confirmada' : 'Rechazada';
            if ($row['estado_espera'] === $target) { $this->db->commit(); return; }
            if ($row['estado_espera'] === 'Expirada') throw new DomainException('La oferta ha vencido.');
            if ($row['estado_espera'] !== 'Vacante Notificada') throw new DomainException('La oferta ya fue resuelta.');
            $active = $this->offers($space);
            $matching = array_filter($active, fn(array $offer): bool => (int)$offer['id_espera'] === $id);
            if (!$matching) throw new DomainException('La oferta ha vencido.');
            if ($accept && $this->unreserved((int)$physical, array_filter($active, fn(array $offer): bool => (int)$offer['id_espera'] !== $id)) < 1) throw new DomainException('Sin cupo disponible para confirmar la oferta.');
            $q = $this->db->prepare('UPDATE lista_espera SET estado_espera=? WHERE id_espera=? AND estado_espera=\'Vacante Notificada\'');
            $q->execute([$target,$id]);
            if ($q->rowCount() !== 1) throw new RuntimeException('La oferta cambió durante la respuesta.');
            // Rejection releases a reservation, not a physical seat. Replace only that offer.
            if (!$accept) $this->promoteAvailable($space, 1);
            $q = $this->db->prepare('INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (?,?,?,?,?,?)');
            $q->execute([$actor,$accept ? 'Aceptar Vacante' : 'Rechazar Vacante','lista_espera',$id,json_encode(['estado_espera'=>$target], JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Read-only manual offers, deliberately excluding confirmation tokens. */
    public function listPending(?int $space = null): array
    {
        $hasEmail = false;
        try {
            $this->db->query('SELECT email FROM tutor_responsable WHERE 1 = 0');
            $hasEmail = true;
        } catch (Throwable) {
            // Optional column may be absent in minimal test fixtures.
        }
        $emailCol = $hasEmail ? ', t.email AS tutor_email' : '';
        $q = $this->db->prepare("SELECT le.id_espera, le.id_infante, le.id_espacio_solicitado, le.estado_espera, le.fecha_hora_vencimiento,
            i.nombre, i.apellido, i.dni AS infante_dni, e.nombre_espacio,
            t.id_tutor, t.nombre AS tutor_nombre, t.apellido AS tutor_apellido, t.telefono_whatsapp AS tutor_telefono$emailCol
            FROM lista_espera le
            JOIN infante i ON i.id_infante=le.id_infante
            LEFT JOIN tutor_responsable t ON t.id_tutor=i.id_tutor
            JOIN espacio_formativo e ON e.id_espacio=le.id_espacio_solicitado
            WHERE le.estado_espera IN ('Vacante Notificada','Confirmada')" . ($space ? ' AND le.id_espacio_solicitado=?' : '') . ' ORDER BY le.fecha_hora_inscripcion, le.id_espera');
        $q->execute($space ? [$space] : []);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByToken(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{32}$/D', $token) !== 1) {
            return null;
        }
        $q = $this->db->prepare(
            'SELECT le.id_espera, le.id_infante, le.id_espacio_solicitado, le.estado_espera, le.fecha_hora_notificacion, le.fecha_hora_vencimiento,
                    i.nombre AS infante_nombre, i.apellido AS infante_apellido,
                    e.nombre_espacio, e.turno,
                    t.nombre AS tutor_nombre, t.apellido AS tutor_apellido
             FROM lista_espera le
             JOIN infante i ON i.id_infante = le.id_infante
             JOIN espacio_formativo e ON e.id_espacio = le.id_espacio_solicitado
             LEFT JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
             WHERE le.token_confirmacion_tutor = ?
             LIMIT 1'
        );
        $q->execute([$token]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $row['expired'] = false;
        if ($row['estado_espera'] === 'Vacante Notificada') {
            $notification = $this->parse($row['fecha_hora_notificacion']);
            $hours = $this->hours();
            $expiry = $row['fecha_hora_vencimiento'] === null
                ? ($notification ? $notification->modify("+$hours hours") : null)
                : $this->parse($row['fecha_hora_vencimiento']);
            $row['expired'] = !$expiry || $expiry <= $this->now();
        }
        return $row;
    }

    public function respondByToken(string $token, bool $accept): array
    {
        if (preg_match('/^[a-f0-9]{32}$/D', $token) !== 1) {
            throw new OutOfBoundsException('El enlace de confirmación no es válido.');
        }
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $q = $this->db->prepare('SELECT id_espera, id_espacio_solicitado FROM lista_espera WHERE token_confirmacion_tutor = ? LIMIT 1' . $lock);
            $q->execute([$token]);
            $seed = $q->fetch(PDO::FETCH_ASSOC);
            if (!$seed) {
                throw new OutOfBoundsException('Oferta de vacante no encontrada.');
            }
            $id = (int)$seed['id_espera'];
            $space = (int)$seed['id_espacio_solicitado'];

            $q = $this->db->prepare('SELECT cupo_disponible, nombre_espacio FROM espacio_formativo WHERE id_espacio = ?' . $lock);
            $q->execute([$space]);
            $spaceRow = $q->fetch(PDO::FETCH_ASSOC);
            $q = $this->db->prepare('SELECT * FROM lista_espera WHERE id_espera = ? AND id_espacio_solicitado = ?' . $lock);
            $q->execute([$id, $space]);
            $row = $q->fetch(PDO::FETCH_ASSOC);
            if (!$spaceRow || !$row) {
                throw new OutOfBoundsException('Oferta de vacante no encontrada.');
            }

            $target = $accept ? 'Confirmada' : 'Rechazada';
            if ($row['estado_espera'] === $target) {
                $this->db->commit();
                return ['estado_espera' => $target, 'nombre_espacio' => $spaceRow['nombre_espacio'], 'already' => true];
            }
            if ($row['estado_espera'] === 'Expirada') {
                throw new DomainException('El plazo para responder esta vacante ya expiró.');
            }
            if ($row['estado_espera'] !== 'Vacante Notificada') {
                throw new DomainException('Esta oferta de vacante ya fue resuelta anteriormente.');
            }

            $active = $this->offers($space);
            $matching = array_filter($active, static fn(array $offer): bool => (int)$offer['id_espera'] === $id);
            if (!$matching) {
                throw new DomainException('El plazo para responder esta vacante ya expiró.');
            }
            if ($accept && $this->unreserved((int)$spaceRow['cupo_disponible'], array_filter($active, static fn(array $offer): bool => (int)$offer['id_espera'] !== $id)) < 1) {
                throw new DomainException('Sin cupo disponible para confirmar la vacante.');
            }

            $q = $this->db->prepare("UPDATE lista_espera SET estado_espera = ? WHERE id_espera = ? AND estado_espera = 'Vacante Notificada'");
            $q->execute([$target, $id]);
            if ($q->rowCount() !== 1) {
                throw new RuntimeException('La oferta cambió durante la respuesta.');
            }
            if (!$accept) {
                $this->promoteAvailable($space, 1);
            }
            $q = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
            $q->execute([
                null,
                $accept ? 'Confirmar Vacante Tutor' : 'Rechazar Vacante Tutor',
                'lista_espera',
                $id,
                json_encode(['estado_espera' => $target, 'canal' => 'enlace_correo_tutor'], JSON_THROW_ON_ERROR),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);
            $this->db->commit();
            return ['estado_espera' => $target, 'nombre_espacio' => $spaceRow['nombre_espacio'], 'already' => false];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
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
