<?php
declare(strict_types=1);

require_once __DIR__ . '/AdminAccessPolicy.php';

/** CU50: no clinical free text is read or copied into alerts. */
final class ExpiredMedicalAlert
{
    public function __construct(private PDO $db) {}

    private function today(?string $date): string
    {
        $date ??= (new DateTimeImmutable('today', new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Fecha de control inválida.');
        }
        return $date;
    }

    /** Shared eligibility: active file, at least one Vigente enrollment, maximum recorded expiry.
     * MAX prevents a superseded expired certificate from overriding a valid renewal.
     * No certificate is not an expired certificate. No inferred school-year policy.
     */
    private function eligibleSql(): string
    {
        return "SELECT i.id_infante, i.nombre, i.apellido, MAX(a.fecha_vencimiento) AS fecha_vencimiento
                FROM infante i
                JOIN ficha_medica f ON f.id_infante = i.id_infante
                JOIN apto_fisico a ON a.id_ficha = f.id_ficha
                WHERE i.estado_expediente = 'Activo'
                  AND EXISTS (SELECT 1 FROM matricula m WHERE m.id_infante = i.id_infante AND m.estado_matricula = 'Vigente')
                GROUP BY i.id_infante, i.nombre, i.apellido
                HAVING MAX(a.fecha_vencimiento) < ?";
    }

    public function createPending(?string $date = null): int
    {
        $today = $this->today($date);
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            $query = $this->db->prepare($this->eligibleSql() . ' ORDER BY i.id_infante');
            $query->execute([$today]);
            $ids = $query->fetchAll(PDO::FETCH_COLUMN);
            $insert = $this->db->prepare("INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, id_infante_apto)
                SELECT 'Apto Fisico Vencido', 'Media', ?, ?
                WHERE NOT EXISTS (SELECT 1 FROM alerta_sistema WHERE tipo_alerta = 'Apto Fisico Vencido' AND id_infante_apto = ? AND leida = 0)");
            $created = 0;
            foreach ($ids as $id) {
                // Serialize competing MySQL cron executions on the existing infant identity.
                // The nullable unique generated key also enforces pending uniqueness in SQL.
                if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
                    $lock = $this->db->prepare('SELECT id_infante FROM infante WHERE id_infante = ? FOR UPDATE');
                    $lock->execute([$id]);
                }
                $insert->execute(['Hay un apto físico vencido pendiente de revisión por Dirección.', $id, $id]);
                $created += $insert->rowCount();
            }
            if ($ownsTransaction) $this->db->commit();
            return $created;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Read-only: visiting does not acknowledge, resolve or alter an infant's status. */
    public function pendingForDirector(int $actor, ?string $date = null): array
    {
        if ($actor <= 0 || !(new AdminAccessPolicy($this->db))->actorCanAdmin($actor)) {
            throw new DomainException('Solo la Directora activa puede consultar aptos vencidos.');
        }
        $query = $this->db->prepare('SELECT e.id_infante, e.nombre, e.apellido, e.fecha_vencimiento FROM (' . $this->eligibleSql() . ") e
            WHERE EXISTS (SELECT 1 FROM alerta_sistema s WHERE s.tipo_alerta = 'Apto Fisico Vencido' AND s.leida = 0 AND s.id_infante_apto = e.id_infante)
            ORDER BY e.apellido, e.nombre, e.id_infante");
        $query->execute([$this->today($date)]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
