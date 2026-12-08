<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/ReportEvidenceContext.php';

/** Selection references only; attachment bytes remain in the protected source. */
final class ReportEvidence
{
    public function __construct(private PDO $db) {}

    private function begin(): bool
    {
        if ($this->db->inTransaction()) throw new LogicException('Transacción existente no permitida.');
        $sqlite=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
        if ($sqlite) $this->db->exec('BEGIN IMMEDIATE'); else $this->db->beginTransaction();
        return $sqlite;
    }
    private function end(bool $sqlite, bool $commit): void
    {
        if ($sqlite) $this->db->exec($commit ? 'COMMIT' : 'ROLLBACK');
        elseif ($commit) $this->db->commit(); elseif ($this->db->inTransaction()) $this->db->rollBack();
    }
    private function context(int $id, int $actor): array { return (new ReportEvidenceContext($this->db))->context($id,$actor); }
    private function authorizeAttachment(int $attachment, int $actor): void { (new ReportEvidenceContext($this->db))->authorizeAttachment($attachment,$actor); }
    public function snapshot(int $id, int $actor): array
    {
        $sqlite=$this->begin();
        try { $result=$this->context($id,$actor); $this->end($sqlite,true); return $result; }
        catch (Throwable $e) { $this->end($sqlite,false); throw $e; }
    }
    public function available(int $id, int $actor): array
    {
        $sqlite=$this->begin();
        try {
            $this->context($id,$actor);
            $policies=$this->db->query('SELECT id_poliza, numero_poliza, compania_aseguradora, tipo_cobertura FROM poliza_seguro ORDER BY id_poliza')->fetchAll(PDO::FETCH_ASSOC);
            $rows=[]; $source=new ProtectedEvidence($this->db);
            foreach ($policies as $policy) {
                foreach ($source->listMetadata((int)$policy['id_poliza'],$actor) as $attachment) {
                    $rows[]=['policy'=>$policy,'attachment'=>$attachment];
                }
            }
            $this->end($sqlite,true); return $rows;
        } catch (Throwable $e) { $this->end($sqlite,false); throw $e; }
    }
    public function save(int $id, int $actor, array $ids, string $reportToken, string $selectionToken): void
    {
        $parsed=[];
        foreach ($ids as $value) {
            if ((!is_int($value) && !is_string($value)) || !preg_match('/\A[1-9][0-9]{0,9}\z/D',(string)$value) || (int)$value>2147483647) throw new InvalidArgumentException('Selección inválida.');
            $parsed[]=(int)$value;
        }
        if (count($parsed)!==count(array_unique($parsed))) throw new InvalidArgumentException('Selección inválida.');
        sort($parsed,SORT_NUMERIC);
        $sqlite=$this->begin();
        try {
            $context=$this->context($id,$actor);
            if ($context['status']!=='Borrador Preliminar' || !hash_equals($context['report_token'],$reportToken) || !hash_equals($context['selection_token'],$selectionToken)) throw new DomainException('El informe o la selección cambió.');
            foreach ($parsed as $attachment) $this->authorizeAttachment($attachment,$actor);
            if ($parsed!==$context['selected']) {
                $q=$this->db->prepare('DELETE FROM report_evidence WHERE report_id=? AND epoch=?'); $q->execute([$id,$context['epoch']]);
                $q=$this->db->prepare('INSERT INTO report_evidence(report_id,epoch,attachment_id) VALUES(?,?,?)');
                foreach ($parsed as $attachment) $q->execute([$id,$context['epoch'],$attachment]);
                $q=$this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
                $q->execute([$actor,'Seleccionar evidencia','report_evidence',$id,json_encode(['epoch'=>$context['epoch'],'count'=>count($parsed)],JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            }
            $this->end($sqlite,true);
        } catch (Throwable $e) { $this->end($sqlite,false); throw $e; }
    }
}
