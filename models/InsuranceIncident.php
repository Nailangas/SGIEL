<?php
declare(strict_types=1);
require_once __DIR__.'/AdminAccessPolicy.php';

final class InsuranceIncident
{
    public const STATUSES = ['Registrada', 'En Seguimiento', 'Resuelta', 'Cerrada'];

    public function __construct(private PDO $db) {}

    private function authorize(int $policy, int $actor): void
    {
        if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($actor)) throw new UnexpectedValueException('Acceso denegado.');
        $q=$this->db->prepare('SELECT id_poliza FROM poliza_seguro WHERE id_poliza=?');
        $q->execute([$policy]);
        if ($q->fetchColumn()===false) throw new OutOfBoundsException('Póliza no encontrada.');
    }

    public function list(int $policy, int $actor): array
    {
        $this->authorize($policy,$actor);
        $q=$this->db->prepare('SELECT * FROM insurance_incident WHERE policy_id=? ORDER BY event_date ASC,id ASC');
        $q->execute([$policy]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Devuelve metadatos resumidos de la póliza si están disponibles en el esquema activo.
     *
     * @return array<string, mixed>|null
     */
    public function policySummary(int $policy, int $actor): ?array
    {
        $this->authorize($policy, $actor);
        try {
            $q = $this->db->prepare(
                'SELECT id_poliza, numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vigencia_desde, fecha_vencimiento, estado_poliza
                 FROM poliza_seguro WHERE id_poliza = ?'
            );
            $q->execute([$policy]);
            $row = $q->fetch(PDO::FETCH_ASSOC);
            return is_array($row) ? $row : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function create(int $policy, array $data, int $actor): int
    {
        $this->db->beginTransaction();
        try {
            $this->authorize($policy,$actor);
            $values=[];
            foreach (['event_date','known_date','kind','title','description','claim_reference','notification_date'] as $field) {
                $v=$data[$field] ?? null;
                if ($v!==null && !is_string($v)) throw new InvalidArgumentException('Datos de incidencia inválidos.');
                $values[$field]=$v===null ? null : trim($v);
            }
            foreach (['known_date','claim_reference','notification_date'] as $field) if ($values[$field]==='') $values[$field]=null;
            foreach (['event_date','known_date','notification_date'] as $field) {
                $v=$values[$field];
                if ($v===null && $field!=='event_date') continue;
                if (!is_string($v) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$v,$m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) throw new InvalidArgumentException('Datos de incidencia inválidos.');
            }
            if (!in_array($values['kind'],['incidente','reclamo','administrativo'],true)) throw new InvalidArgumentException('Datos de incidencia inválidos.');
            foreach (['title'=>150,'description'=>4000,'claim_reference'=>100] as $field=>$max) {
                $v=$values[$field];
                if ($v===null && $field==='claim_reference') continue;
                if (!is_string($v) || $v==='' || !preg_match('//u',$v) || preg_match_all('/./us',$v)>$max) throw new InvalidArgumentException('Datos de incidencia inválidos.');
            }
            $q=$this->db->prepare('INSERT INTO insurance_incident (policy_id,actor_id,event_date,known_date,kind,title,description,claim_reference,notification_date) VALUES (?,?,?,?,?,?,?,?,?)');
            $q->execute([$policy,$actor,...array_values($values)]);
            $id=(int)$this->db->lastInsertId();
            $q=$this->db->prepare('INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (?,?,?,?,?,?)');
            $q->execute([$actor,'Registrar Incidencia Seguro','insurance_incident',$id,json_encode(['policy_id'=>$policy,'kind'=>$values['kind']],JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function updateStatus(int $policy, int $incidentId, string $status, int $actor): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Estado de incidencia inválido.');
        }
        $this->db->beginTransaction();
        try {
            $this->authorize($policy, $actor);
            $q = $this->db->prepare('SELECT status FROM insurance_incident WHERE id = ? AND policy_id = ?');
            $q->execute([$incidentId, $policy]);
            $prev = $q->fetchColumn();
            if ($prev === false) {
                throw new OutOfBoundsException('Incidencia no encontrada.');
            }
            if ($prev !== $status) {
                $upd = $this->db->prepare('UPDATE insurance_incident SET status = ? WHERE id = ? AND policy_id = ?');
                $upd->execute([$status, $incidentId, $policy]);
                $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
                $audit->execute([
                    $actor,
                    'Actualizar Estado Incidencia Seguro',
                    'insurance_incident',
                    $incidentId,
                    json_encode(['policy_id' => $policy, 'before' => $prev, 'after' => $status], JSON_THROW_ON_ERROR),
                    $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                ]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
