<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/EvidenceUpload.php';
require_once __DIR__.'/AdminAccessPolicy.php';

/** Persistence only: callers must verify actual HTTP uploads and authorize responses. */
final class ProtectedEvidence
{
    public function __construct(private PDO $db) {}

    private function authorize(int $policy, int $actor, bool $lock = false): void
    {
        $suffix = $lock && $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $q=$this->db->prepare('SELECT u.activo,r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol WHERE u.id_usuario=?'.$suffix);
        $q->execute([$actor]); $user=$q->fetch(PDO::FETCH_ASSOC);
        if (!$user || (int)$user['activo'] !== 1 || !AdminAccessPolicy::isAdministrativeRole($user['nombre_rol'])) throw new UnexpectedValueException('Acceso denegado.');
        $q=$this->db->prepare('SELECT id_poliza FROM poliza_seguro WHERE id_poliza=?'.$suffix);
        $q->execute([$policy]);
        if ($q->fetchColumn() === false) throw new OutOfBoundsException('Póliza no encontrada.');
    }

    public function store(int $policy, int $actor, string $filename, string $bytes): int
    {
        if ($this->db->inTransaction()) throw new LogicException('Transacción existente no permitida.');
        $mime=EvidenceUpload::validate($filename,$bytes);
        $sqlite=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        if ($sqlite) $this->db->exec('BEGIN IMMEDIATE'); else $this->db->beginTransaction();
        try {
            $this->authorize($policy,$actor,true);
            $q=$this->db->prepare('SELECT COUNT(*) FROM insurance_policy_attachment WHERE policy_id=?');
            $q->execute([$policy]);
            if ((int)$q->fetchColumn() >= EvidenceUpload::MAX_ATTACHMENTS_PER_OWNER) throw new OverflowException('Límite de adjuntos alcanzado.');
            $q=$this->db->prepare('INSERT INTO insurance_policy_attachment (policy_id,actor_id,filename,mime,payload,created_at) VALUES (?,?,?,?,?,?)');
            $q->bindValue(1,$policy,PDO::PARAM_INT); $q->bindValue(2,$actor,PDO::PARAM_INT);
            $q->bindValue(3,$filename); $q->bindValue(4,$mime); $q->bindValue(5,$bytes,PDO::PARAM_LOB); $q->bindValue(6,date('Y-m-d H:i:s')); $q->execute();
            $id=(int)$this->db->lastInsertId();
            $q=$this->db->prepare('INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (?,?,?,?,?,?)');
            $q->execute([$actor,'Adjuntar evidencia','insurance_policy_attachment',$id,json_encode(['policy_id'=>$policy],JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            if ($sqlite) $this->db->exec('COMMIT'); else $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($sqlite) $this->db->exec('ROLLBACK'); elseif ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function listMetadata(int $policy, int $actor): array
    {
        $this->authorize($policy, $actor);
        $q = $this->db->prepare('SELECT id, filename, mime, created_at, LENGTH(payload) AS size FROM insurance_policy_attachment WHERE policy_id=? ORDER BY id LIMIT ' . EvidenceUpload::MAX_ATTACHMENTS_PER_OWNER);
        $q->execute([$policy]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function get(int $policy, int $actor, int $id): array
    {
        $this->authorize($policy,$actor);
        $q=$this->db->prepare('SELECT * FROM insurance_policy_attachment WHERE policy_id=? AND id=?');
        $q->execute([$policy,$id]); $row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new OutOfBoundsException('Adjunto no encontrado.');
        if (is_resource($row['payload'])) $row['payload']=stream_get_contents($row['payload']);
        return $row;
    }
}
