<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/ReportEvidenceContext.php';

final class ReportIncidentSelection
{
    public function __construct(private PDO $db) {}
    private function transaction(callable $f): mixed
    {
        if ($this->db->inTransaction()) throw new LogicException('Transacción existente no permitida.');
        $sqlite=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
        if ($sqlite) $this->db->exec('BEGIN IMMEDIATE'); else $this->db->beginTransaction();
        try {
            $result=$f();
            if ($sqlite) $this->db->exec('COMMIT'); else $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            /** @phpstan-ignore elseif.alwaysFalse */
            if ($sqlite) $this->db->exec('ROLLBACK'); elseif ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
    private function context(int $report,int $actor): array
    {
        $c=(new ReportEvidenceContext($this->db))->context($report,$actor);
        $lock=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? ' FOR UPDATE' : '';
        $q=$this->db->prepare('SELECT incident_id FROM report_incident_selection WHERE report_id=? AND epoch=? ORDER BY incident_id'.$lock);
        $q->execute([$report,$c['epoch']]); $ids=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
        return ['epoch'=>$c['epoch'],'status'=>$c['status'],'report_token'=>$c['report_token'],'selected'=>$ids,
            'selection_token'=>hash('sha256',json_encode(['insurance-incident-selection-v1',$report,$c['epoch'],$ids],JSON_THROW_ON_ERROR))];
    }
    public function snapshot(int $report,int $actor): array
    {
        return $this->transaction(function() use ($report,$actor) {
            $c=$this->context($report,$actor);
            $row=(new ReportEvidenceContext($this->db))->authorizeReport($report,$actor);
            $year=$row['anio_ejercicio'] ?? null; $month=$row['periodo_mes'] ?? null;
            $c['period_year']=is_scalar($year) && preg_match('/\A[1-9][0-9]{3}\z/D',(string)$year) ? (int)$year : null;
            $c['period_month']=is_scalar($month) && preg_match('/\A(?:0|[1-9]|1[0-2])\z/D',(string)$month) ? (int)$month : null;
            $q=$this->db->prepare('SELECT incident_id,selection_order,institutional_summary FROM report_incident_selection WHERE report_id=? AND epoch=? ORDER BY selection_order');
            $q->execute([$report,$c['epoch']]); $c['items']=$q->fetchAll(PDO::FETCH_ASSOC);
            return $c;
        });
    }
    public function available(int $report,int $actor): array
    {
        return $this->transaction(function() use ($report,$actor) {
            $this->context($report,$actor);
            return $this->db->query('SELECT i.id,p.tipo_cobertura,i.event_date,i.kind,i.title FROM insurance_incident i JOIN poliza_seguro p ON p.id_poliza=i.policy_id ORDER BY i.event_date,i.id')->fetchAll(PDO::FETCH_ASSOC);
        });
    }
    public function save(int $report,int $actor,array $ids,string $reportToken,string $selectionToken): void
    {
        $parsed=[];
        foreach ($ids as $value) {
            if ((!is_int($value) && !is_string($value)) || !preg_match('/\A[1-9][0-9]{0,9}\z/D',(string)$value) || (int)$value>2147483647) throw new InvalidArgumentException('Selección inválida.');
            $parsed[]=(int)$value;
        }
        if (count($parsed)!==count(array_unique($parsed))) throw new InvalidArgumentException('Selección inválida.');
        sort($parsed,SORT_NUMERIC);
        $this->transaction(function() use ($report,$actor,$parsed,$reportToken,$selectionToken) {
            $c=$this->context($report,$actor);
            if ($c['status']!=='Borrador Preliminar' || !hash_equals($c['report_token'],$reportToken) || !hash_equals($c['selection_token'],$selectionToken)) throw new DomainException('El informe o la selección cambió.');
            $lock=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? ' FOR UPDATE' : '';
            $q=$this->db->prepare('SELECT p.tipo_cobertura,i.kind,i.event_date,i.notification_date FROM insurance_incident i JOIN poliza_seguro p ON p.id_poliza=i.policy_id WHERE i.id=?'.$lock);
            $summaries=[];
            foreach ($parsed as $id) {
                $q->execute([$id]); $row=$q->fetch(PDO::FETCH_ASSOC);
                if (!$row) throw new InvalidArgumentException('Selección inválida.');
                $kind=['administrativo'=>'administrativa','incidente'=>'de incidente','reclamo'=>'de reclamo'][$row['kind']] ?? null;
                if ($kind===null || !in_array($row['tipo_cobertura'],['Edilicio EBY','Responsabilidad Civil','Accidentes Personales Voluntariado'],true) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/D',$row['event_date'])) throw new InvalidArgumentException('Selección inválida.');
                $summaries[$id]='Se registra una novedad '.$kind.' vinculada a la póliza de '.$row['tipo_cobertura'].' con fecha '.$row['event_date'].'. '.($row['notification_date']===null ? 'No consta fecha de notificación. ' : 'Consta fecha de notificación. ').'Su inclusión no acredita cobertura ni denuncia.';
            }
            if ($parsed===$c['selected']) return;
            $q=$this->db->prepare('DELETE FROM report_incident_selection WHERE report_id=? AND epoch=?'); $q->execute([$report,$c['epoch']]);
            $q=$this->db->prepare('INSERT INTO report_incident_selection(report_id,epoch,incident_id,selection_order,institutional_summary) VALUES(?,?,?,?,?)');
            foreach ($parsed as $order=>$id) $q->execute([$report,$c['epoch'],$id,$order,$summaries[$id]]);
            $q=$this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
            $q->execute([$actor,'Seleccionar incidencias','report_incident_selection',$report,json_encode(['epoch'=>$c['epoch'],'incident_ids'=>$parsed],JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
        });
    }
}
