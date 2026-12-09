<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/models/AdminAccessPolicy.php';

/** Caller owns the transaction; locking and authorization match report selection. */
final class ReportEvidenceContext
{
    public function __construct(private PDO $db) {}
    private function locked(): string { return $this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? ' FOR UPDATE' : ''; }
    private function authorize(int $actor): void
    {
        foreach (['usuario'=>'id_usuario','personal_voluntario'=>'id_usuario'] as $table=>$key) {
            $q=$this->db->prepare("SELECT * FROM $table WHERE $key=?".$this->locked()); $q->execute([$actor]); $q->fetchAll();
        }
        $q=$this->db->prepare('SELECT r.* FROM rol r JOIN usuario u ON u.id_rol=r.id_rol WHERE u.id_usuario=?'.$this->locked());
        $q->execute([$actor]); $q->fetchAll();
        if (!(new AdminAccessPolicy($this->db))->actorCanAdmin($actor)) throw new UnexpectedValueException('Acceso denegado.');
    }
    /** Caller owns the transaction, as with context(). */
    public function authorizeReport(int $id, int $actor): array
    {
        $this->authorize($actor);
        $q=$this->db->prepare('SELECT * FROM memoria_anual_ia WHERE id_memoria=?'.$this->locked()); $q->execute([$id]);
        $report=$q->fetch(PDO::FETCH_ASSOC); if (!$report) throw new OutOfBoundsException('Informe no encontrado.');
        return $report;
    }
    public function context(int $id, int $actor): array
    {
        $report=$this->authorizeReport($id,$actor);
        $q=$this->db->prepare('SELECT id FROM annual_report_reopenings WHERE report_id=? ORDER BY id DESC LIMIT 1'.$this->locked()); $q->execute([$id]);
        $epoch=(int)($q->fetchColumn() ?: 0);
        $q=$this->db->prepare('SELECT attachment_id FROM report_evidence WHERE report_id=? AND epoch=? ORDER BY attachment_id'.$this->locked()); $q->execute([$id,$epoch]);
        $selected=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
        foreach ($selected as $attachment) $this->authorizeAttachment($attachment,$actor);
        return ['epoch'=>$epoch,'selected'=>$selected,'status'=>$report['estado_documento'],
            'report_token'=>hash('sha256',json_encode(['sgiel-evidence-report-v1',$id,$epoch,AnnualReportAI::discardSnapshot($report)],JSON_THROW_ON_ERROR)),
            'selection_token'=>hash('sha256',json_encode([$id,$epoch,$selected],JSON_THROW_ON_ERROR))];
    }
    public function authorizeAttachment(int $attachment, int $actor): void
    {
        $q=$this->db->prepare('SELECT policy_id FROM insurance_policy_attachment WHERE id=?'.$this->locked()); $q->execute([$attachment]); $policy=$q->fetchColumn();
        if ($policy===false) throw new InvalidArgumentException('Selección inválida.');
        $list=(new ProtectedEvidence($this->db))->listMetadata((int)$policy,$actor);
        if (!in_array($attachment,array_map('intval',array_column($list,'id')),true)) throw new InvalidArgumentException('Selección inválida.');
    }
}
