<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/EvidenceUpload.php';
require_once dirname(__DIR__).'/lib/ReportEvidenceContext.php';

/** Direct report uploads and their independently versioned manual selection. */
final class ReportAttachment
{
    public function __construct(private PDO $db) {}
    private function transaction(callable $operation): mixed
    {
        if ($this->db->inTransaction()) throw new LogicException('Transacción existente no permitida.');
        $sqlite=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
        if ($sqlite) $this->db->exec('BEGIN IMMEDIATE'); else $this->db->beginTransaction();
        try {
            $result=$operation();
            if ($sqlite) $this->db->exec('COMMIT'); else $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            /** @phpstan-ignore elseif.alwaysFalse */
            if ($sqlite) $this->db->exec('ROLLBACK'); elseif ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
    private function selectionContext(int $report,int $actor): array
    {
        $context=(new ReportEvidenceContext($this->db))->context($report,$actor);
        $lock=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? ' FOR UPDATE' : '';
        $q=$this->db->prepare('SELECT attachment_id FROM report_attachment_selection WHERE report_id=? AND epoch=? ORDER BY attachment_id'.$lock);
        $q->execute([$report,$context['epoch']]);
        $selected=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
        return ['epoch'=>$context['epoch'],'status'=>$context['status'],'report_token'=>$context['report_token'],
            'selected'=>$selected,'selection_token'=>hash('sha256',json_encode(['direct',$report,$context['epoch'],$selected],JSON_THROW_ON_ERROR))];
    }
    public function selectionSnapshot(int $report,int $actor): array
    {
        return $this->transaction(fn()=>$this->selectionContext($report,$actor));
    }
    public function saveSelection(int $report,int $actor,array $ids,string $reportToken,string $selectionToken): void
    {
        $parsed=[];
        foreach ($ids as $value) {
            if ((!is_int($value) && !is_string($value)) || !preg_match('/\A[1-9][0-9]{0,9}\z/D',(string)$value) || (int)$value>2147483647) throw new InvalidArgumentException('Selección inválida.');
            $parsed[]=(int)$value;
        }
        if (count($parsed)!==count(array_unique($parsed))) throw new InvalidArgumentException('Selección inválida.');
        sort($parsed,SORT_NUMERIC);
        $this->transaction(function () use ($report,$actor,$parsed,$reportToken,$selectionToken) {
            $context=$this->selectionContext($report,$actor);
            if ($context['status']!=='Borrador Preliminar' || !hash_equals($context['report_token'],$reportToken) || !hash_equals($context['selection_token'],$selectionToken)) throw new DomainException('El informe o la selección cambió.');
            $q=$this->db->prepare('SELECT id FROM report_attachment WHERE report_id=? AND epoch=? AND id=?');
            foreach ($parsed as $id) { $q->execute([$report,$context['epoch'],$id]); if ($q->fetchColumn()===false) throw new InvalidArgumentException('Selección inválida.'); }
            if ($parsed!==$context['selected']) {
                $q=$this->db->prepare('DELETE FROM report_attachment_selection WHERE report_id=? AND epoch=?'); $q->execute([$report,$context['epoch']]);
                $q=$this->db->prepare('INSERT INTO report_attachment_selection(report_id,epoch,attachment_id) VALUES(?,?,?)');
                foreach ($parsed as $id) $q->execute([$report,$context['epoch'],$id]);
                $q=$this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
                $q->execute([$actor,'Seleccionar evidencia','report_attachment_selection',$report,json_encode(['epoch'=>$context['epoch'],'count'=>count($parsed)],JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            }
        });
    }
    public function store(int $report,int $actor,string $filename,string $bytes,string $reportToken): int
    {
        $mime=EvidenceUpload::validate($filename,$bytes);
        return $this->transaction(function () use ($report,$actor,$filename,$bytes,$reportToken,$mime) {
            $context=(new ReportEvidenceContext($this->db))->context($report,$actor);
            if ($context['status']!=='Borrador Preliminar' || !hash_equals($context['report_token'],$reportToken)) throw new DomainException('El informe o la selección cambió.');
            $q=$this->db->prepare('SELECT COUNT(*) FROM report_attachment WHERE report_id=? AND epoch=?'); $q->execute([$report,$context['epoch']]);
            if ((int)$q->fetchColumn()>=EvidenceUpload::MAX_ATTACHMENTS_PER_OWNER) throw new OverflowException('Límite de adjuntos alcanzado.');
            $q=$this->db->prepare('INSERT INTO report_attachment(report_id,epoch,actor_id,filename,mime,payload,created_at) VALUES(?,?,?,?,?,?,?)');
            $q->bindValue(1,$report,PDO::PARAM_INT); $q->bindValue(2,$context['epoch'],PDO::PARAM_INT); $q->bindValue(3,$actor,PDO::PARAM_INT);
            $q->bindValue(4,$filename); $q->bindValue(5,$mime); $q->bindValue(6,$bytes,PDO::PARAM_LOB); $q->bindValue(7,date('Y-m-d H:i:s')); $q->execute();
            $id=(int)$this->db->lastInsertId();
            $q=$this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
            $q->execute([$actor,'Adjuntar evidencia','report_attachment',$id,json_encode(['report_id'=>$report,'epoch'=>$context['epoch']],JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            return $id;
        });
    }
    public function listMetadata(int $report,int $actor): array
    {
        return $this->transaction(function () use ($report,$actor) {
            $context=(new ReportEvidenceContext($this->db))->context($report,$actor);
            $q=$this->db->prepare('SELECT id,filename,mime,created_at,LENGTH(payload) AS size FROM report_attachment WHERE report_id=? AND epoch=? ORDER BY id LIMIT ' . EvidenceUpload::MAX_ATTACHMENTS_PER_OWNER);
            $q->execute([$report,$context['epoch']]); return $q->fetchAll(PDO::FETCH_ASSOC);
        });
    }
    public function get(int $report,int $actor,int $id): array
    {
        return $this->transaction(function () use ($report,$actor,$id) {
            $context=(new ReportEvidenceContext($this->db))->context($report,$actor);
            $q=$this->db->prepare('SELECT * FROM report_attachment WHERE report_id=? AND epoch=? AND id=?'); $q->execute([$report,$context['epoch'],$id]);
            $row=$q->fetch(PDO::FETCH_ASSOC); if (!$row) throw new OutOfBoundsException('Adjunto no encontrado.');
            if (is_resource($row['payload'])) $row['payload']=stream_get_contents($row['payload']);
            return $row;
        });
    }
}
