<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/ReportEvidenceContext.php';

/** Builds trusted appendix markup without rendering a PDF or writing evidence. */
final class EvidenceAppendix
{
    public function __construct(private PDO $db) {}

    public function build(int $reportId,int $actor,?int $historyId=null): string
    {
        if ($this->db->inTransaction()) throw new LogicException('Transacción existente no permitida.');
        $sqlite=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
        if ($sqlite) $this->db->exec('BEGIN IMMEDIATE'); else $this->db->beginTransaction();
        try {
            $auth=new ReportEvidenceContext($this->db);
            $report=$auth->authorizeReport($reportId,$actor);
            $lock=$sqlite ? '' : ' FOR UPDATE';
            if ($historyId===null) {
                if ($report['estado_documento']!=='Aprobado Oficial') throw new DomainException('Informe no aprobado.');
                $q=$this->db->prepare('SELECT id FROM annual_report_reopenings WHERE report_id=? ORDER BY id DESC LIMIT 1'.$lock);
                $q->execute([$reportId]); $epoch=(int)($q->fetchColumn() ?: 0);
            } else {
                $q=$this->db->prepare('SELECT * FROM annual_report_reopenings WHERE id=? AND report_id=?'.$lock);
                $q->execute([$historyId,$reportId]); $history=$q->fetch(PDO::FETCH_ASSOC);
                if (!$history) throw new OutOfBoundsException('Historial no encontrado.');
                try { $snapshot=json_decode($history['report_json'],true,512,JSON_THROW_ON_ERROR); }
                catch (JsonException $e) { throw new DomainException('Historial inválido.',0,$e); }
                if (!is_array($snapshot) || ($snapshot['estado_documento'] ?? null)!=='Aprobado Oficial'
                    || (int)($snapshot['id_memoria'] ?? 0)!==$reportId
                    || (int)($snapshot['anio_ejercicio'] ?? 0)!==(int)$history['year']
                    || (int)$history['year']!==(int)$report['anio_ejercicio']
                    || ($snapshot['tipo_plantilla'] ?? null)!==$report['tipo_plantilla']
                    || (int)($snapshot['periodo_mes'] ?? -1)!==(int)$report['periodo_mes']) throw new DomainException('Historial inválido.');
                $q=$this->db->prepare('SELECT MAX(id) FROM annual_report_reopenings WHERE report_id=? AND id<?');
                $q->execute([$reportId,$historyId]); $epoch=(int)$q->fetchColumn();
            }
            $q=$this->db->prepare('SELECT attachment_id FROM report_evidence WHERE report_id=? AND epoch=? ORDER BY attachment_id'.$lock);
            $q->execute([$reportId,$epoch]); $policyIds=$q->fetchAll(PDO::FETCH_COLUMN);
            $q=$this->db->prepare('SELECT attachment_id FROM report_attachment_selection WHERE report_id=? AND epoch=? ORDER BY attachment_id'.$lock);
            $q->execute([$reportId,$epoch]); $directIds=$q->fetchAll(PDO::FETCH_COLUMN);
            $items=[];
            $policy=$this->db->prepare('SELECT a.* FROM insurance_policy_attachment a JOIN poliza_seguro p ON p.id_poliza=a.policy_id WHERE a.id=?'.$lock);
            foreach ($policyIds as $id) {
                $auth->authorizeAttachment((int)$id,$actor); $policy->execute([$id]); $row=$policy->fetch(PDO::FETCH_ASSOC);
                if (!$row) throw new InvalidArgumentException('Selección inválida.'); $items[]=$row;
            }
            $direct=$this->db->prepare('SELECT * FROM report_attachment WHERE id=? AND report_id=? AND epoch=?'.$lock);
            foreach ($directIds as $id) {
                $direct->execute([$id,$reportId,$epoch]); $row=$direct->fetch(PDO::FETCH_ASSOC);
                if (!$row) throw new InvalidArgumentException('Selección inválida.'); $items[]=$row;
            }
            $html=$this->render($items);
            if ($sqlite) $this->db->exec('COMMIT'); else $this->db->commit();
            return $html;
        } catch (Throwable $e) {
            /** @phpstan-ignore elseif.alwaysFalse */
            if ($sqlite) $this->db->exec('ROLLBACK'); elseif ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public static function extractPhotoDate(string $bytes, ?string $fallbackDate = null): ?string
    {
        if (function_exists('exif_read_data') && str_starts_with($bytes, "\xff\xd8\xff")) {
            $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes), 'EXIF', true);
            $raw = $exif['EXIF']['DateTimeOriginal'] ?? $exif['EXIF']['DateTimeDigitized'] ?? $exif['IFD0']['DateTime'] ?? null;
            if (is_string($raw) && preg_match('/^(\d{4}):(\d{2}):(\d{2})/', $raw, $m)) {
                return "{$m[1]}-{$m[2]}-{$m[3]}";
            }
        }
        if (is_string($fallbackDate) && preg_match('/^(\d{4}-\d{2}-\d{2})/', $fallbackDate, $m)) {
            return $m[1];
        }
        return null;
    }

    public static function weekOfMonth(?string $date): ?int
    {
        if ($date !== null && preg_match('/^\d{4}-\d{2}-(\d{2})/', $date, $m)) {
            $day = max(1, min(31, (int)$m[1]));
            return min(5, (int)ceil($day / 7));
        }
        return null;
    }

    private function render(array $items): string
    {
        if (!$items) return '';
        $enriched = [];
        foreach ($items as $idx => $item) {
            $bytes = is_resource($item['payload']) ? stream_get_contents($item['payload']) : (string)$item['payload'];
            $item['payload'] = $bytes;
            $photoDate = self::extractPhotoDate($bytes, isset($item['created_at']) ? (string)$item['created_at'] : null);
            $item['_date'] = $photoDate;
            $item['_week'] = self::weekOfMonth($photoDate);
            $item['_idx'] = $idx;
            $enriched[] = $item;
        }
        usort($enriched, static function (array $a, array $b): int {
            $wa = $a['_week'] ?? 99;
            $wb = $b['_week'] ?? 99;
            if ($wa !== $wb) return $wa <=> $wb;
            $da = $a['_date'] ?? '9999-99-99';
            $db = $b['_date'] ?? '9999-99-99';
            if ($da !== $db) return strcmp($da, $db);
            return $a['_idx'] <=> $b['_idx'];
        });

        $html='<section><h2>Anexo de evidencias</h2>'; $pixels=0; $currentWeek = null;
        foreach ($enriched as $item) {
            if ($item['_week'] !== null && $item['_week'] !== $currentWeek) {
                $currentWeek = $item['_week'];
                $html .= '<h3>Semana ' . (int)$currentWeek . '</h3>';
            }
            $name=htmlspecialchars($item['filename'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
            $dateSuffix = '';
            if ($item['_date'] !== null && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $item['_date'], $dm)) {
                $dateSuffix = ' (' . $dm[3] . '/' . $dm[2] . '/' . $dm[1] . ')';
            }
            $bytes=$item['payload'];
            $html.='<div><p>'.$name.$dateSuffix.'</p>';
            if ($item['mime']==='application/pdf' && str_starts_with($bytes,'%PDF-')) {
                $html.='<p>Documento PDF adjunto disponible en el sistema</p>';
            } else {
                $info=@getimagesizefromstring($bytes);
                $mime=$info['mime'] ?? '';
                $signature=($mime==='image/png' && str_starts_with($bytes,"\x89PNG\r\n\x1a\n")) || ($mime==='image/jpeg' && str_starts_with($bytes,"\xff\xd8\xff"));
                $size=($info[0] ?? 0)*($info[1] ?? 0);
                if (!$signature || $mime!==$item['mime'] || $size<1 || strlen($bytes)>5242880) $html.='<p>Imagen no disponible: formato o tamaño inválido.</p>';
                elseif ($size>4000000 || $pixels+$size>12000000) $html.='<p>Imagen no disponible: límite de píxeles excedido.</p>';
                else { $pixels+=$size; $html.='<img alt="" src="data:'.$mime.';base64,'.base64_encode($bytes).'">'; }
            }
            $html.='</div>';
        }
        return $html.'</section>';
    }
}
