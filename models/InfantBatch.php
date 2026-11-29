<?php
declare(strict_types=1);
require_once __DIR__ . '/DirectorPolicy.php';
require_once __DIR__ . '/VacancyReservations.php';
require_once __DIR__ . '/InfantMatriculation.php';
require_once __DIR__ . '/InfantRegistry.php';

final class InfantBatch
{
    public function __construct(private PDO $db, private ?DateTimeImmutable $clock = null) {}

    public static function input(array $input): array
    {
        $validId = static fn($v): bool => is_string($v) && preg_match('/^[1-9][0-9]{0,9}$/D',$v) === 1 && (float)$v <= 2147483647;
        $action = $input['accion'] ?? null;
        $members = $input['miembros'] ?? null;
        if (!in_array($action,['trasladar','baja','reactivar'],true) || !is_array($members) || count($members)<1 || count($members)>100 || ($input['confirmar'] ?? null)!=='1') throw new InvalidArgumentException();
        $parsed = []; $enrollments = [];
        foreach ($members as $member) {
            if (!is_string($member) || count($pair=explode(':',$member))!==2 || !$validId($pair[0]) || !$validId($pair[1]) || isset($parsed[(int)$pair[0]]) || isset($enrollments[(int)$pair[1]])) throw new InvalidArgumentException();
            $parsed[(int)$pair[0]]=(int)$pair[1]; $enrollments[(int)$pair[1]]=true;
        }
        ksort($parsed,SORT_NUMERIC);
        $space = null; $shift = null; $cycle = null;
        if ($action!=='baja') {
            if (!$validId($input['id_espacio'] ?? null) || !in_array($input['turno'] ?? null,['Manana','Tarde'],true)) throw new InvalidArgumentException();
            $space=(int)$input['id_espacio']; $shift=$input['turno'];
        } else {
            $reason=$input['motivo'] ?? null;
            if (!is_string($reason) || !mb_check_encoding($reason,'UTF-8') || trim($reason)==='' || mb_strlen($reason)>255 || preg_match('/[\x00-\x1f\x7f]/',$reason)) throw new InvalidArgumentException();
        }
        if (($input['individual'] ?? null) === '1') {
            $reason = $input['motivo'] ?? null;
            if (!is_string($reason) || !mb_check_encoding($reason,'UTF-8') || trim($reason)==='' || mb_strlen($reason)>255 || preg_match('/[\x00-\x1f\x7f]/',$reason)) throw new InvalidArgumentException();
        }
        if ($action==='reactivar') {
            if (!is_string($input['ciclo'] ?? null) || !preg_match('/^[0-9]{4}$/D',$input['ciclo']) || (int)$input['ciclo']<1901 || (int)$input['ciclo']>2155) throw new InvalidArgumentException();
            $cycle=(int)$input['ciclo'];
        }
        return [$action,$parsed,$space,$shift,$cycle];
    }

    public function search(array $filters): array
    {
        // CU18 remains the single search implementation. Its legacy shift filter refers
        // to m.turno, absent in the canonical schema; resolve shift through spaces here.
        $shift=$filters['turno'] ?? ''; unset($filters['turno']);
        $spaces=$this->db->query('SELECT id_espacio,nombre_espacio,turno,activo FROM espacio_formativo ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);
        if ($shift==='' && !array_filter($filters,static fn($value)=>$value!=='')) {
            // Start with enrolled infants, not a page of aspirants expanded into history.
            $rows=$this->db->query("SELECT m.*, e.nombre_espacio,e.turno,i.nombre,i.apellido,i.dni
                FROM matricula m
                JOIN infante i ON i.id_infante=m.id_infante
                JOIN espacio_formativo e ON e.id_espacio=m.id_espacio
                WHERE m.estado_matricula='Vigente'
                ORDER BY i.apellido,i.nombre,i.id_infante,m.id_matricula
                LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
            return ['rows'=>$rows,'spaces'=>$spaces];
        }
        $result=(new InfantRegistry($this->db))->search($filters,1,100);
        $rows=[];
        $seen=[];
        foreach ($result['rows'] as $infant) {
            if (isset($seen[(int)$infant['id_infante']])) continue;
            $seen[(int)$infant['id_infante']]=true;
            $q=$this->db->prepare('SELECT m.*, e.nombre_espacio,e.turno FROM matricula m JOIN espacio_formativo e ON e.id_espacio=m.id_espacio WHERE m.id_infante=? ORDER BY m.id_matricula');
            $q->execute([$infant['id_infante']]);
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $enrollment) {
                if ($shift!=='' && $enrollment['turno']!==$shift) continue;
                if (($filters['id_espacio'] ?? '')!=='' && (int)$enrollment['id_espacio']!==(int)$filters['id_espacio']) continue;
                $rows[]=$enrollment + ['nombre'=>$infant['nombre'],'apellido'=>$infant['apellido'],'dni'=>$infant['dni']];
            }
        }
        return ['rows'=>$rows,'spaces'=>$spaces];
    }

    public function apply(array $input, int $actor): int
    {
        [$action,$members,$destination,$shift,$cycle]=self::input($input);
        $this->db->beginTransaction();
        try {
            $lock=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? ' FOR UPDATE' : '';
            $q=$this->db->prepare('SELECT id_voluntario FROM personal_voluntario WHERE id_usuario=?' . $lock); $q->execute([$actor]); $q->fetchAll();
            if (!(new DirectorPolicy($this->db))->isDirector($actor)) throw new UnexpectedValueException('Acceso denegado.');
            $selected=[]; $releases=[]; $spaceIds=$destination===null ? [] : [$destination=>true];
            foreach ($members as $infant=>$enrollment) {
                $q=$this->db->prepare('SELECT estado_expediente FROM infante WHERE id_infante=?' . $lock); $q->execute([$infant]);
                $state=$q->fetchColumn();
                if ($state === false) throw new InvalidArgumentException();
                if (($input['individual'] ?? null) === '1' && $action === 'reactivar' && $state !== 'Baja Logica') throw new DomainException('El expediente ya no está dado de baja.');
                $q=$this->db->prepare('SELECT * FROM matricula WHERE id_infante=? ORDER BY id_matricula' . $lock); $q->execute([$infant]); $history=$q->fetchAll(PDO::FETCH_ASSOC);
                $matching=array_values(array_filter($history,static fn($r)=>(int)$r['id_matricula']===$enrollment));
                if (!$matching) throw new InvalidArgumentException();
                $row=$matching[0];
                $active=array_filter($history,static fn($r)=>$r['estado_matricula']==='Vigente');
                if ($action==='reactivar') {
                    if ($row['estado_matricula']!=='Inactiva' || $active) throw new DomainException('El lote contiene matrículas no elegibles.');
                } else {
                    if ($row['estado_matricula']!=='Vigente' || ($action==='trasladar' && (count($active)!==1 || (int)$row['id_espacio']===$destination))) throw new DomainException('El lote contiene matrículas no elegibles.');
                    $origin=(int)$row['id_espacio']; $releases[$origin]=($releases[$origin] ?? 0)+1; $spaceIds[$origin]=true;
                }
                $selected[$infant]=$row;
            }
            ksort($spaceIds,SORT_NUMERIC); $spaces=[];
            foreach ($spaceIds as $id=>$_) {
                $q=$this->db->prepare('SELECT * FROM espacio_formativo WHERE id_espacio=?' . $lock); $q->execute([$id]); $space=$q->fetch(PDO::FETCH_ASSOC);
                if (!$space) throw new DomainException('Salita no encontrada.');
                if ((int)$space['cupo_disponible']<0 || (int)$space['cupo_disponible']+($releases[$id] ?? 0)>(int)$space['cupo_maximo']) throw new DomainException('Cupo inconsistente.');
                $spaces[$id]=$space;
            }
            $reservations=new VacancyReservations($this->db,$this->clock); $offers=[];
            if ($destination!==null) {
                if (!(int)$spaces[$destination]['activo']) throw new DomainException('Salita inactiva.');
                if ($spaces[$destination]['turno']!==$shift) throw new DomainException('El turno no corresponde a la salita destino.');
                $offers=$reservations->offers($destination);
                $foreign=array_filter($offers,static fn($offer)=>!isset($members[(int)$offer['id_infante']]));
                $available=$reservations->unreserved((int)$spaces[$destination]['cupo_disponible'],$foreign);
                if ($available<count($members)) throw new DomainException('La salita destino solo posee ' . $available . ' vacantes disponibles y usted ha seleccionado ' . count($members) . ' infantes. Ajuste la selección o el cupo antes de continuar');
            }
            // All members and aggregate capacity validated before the first write.
            $now=$this->clock ?? new DateTimeImmutable(); $auditMembers=[];
            $creator=new InfantMatriculation($this->db);
            foreach ($selected as $infant=>$row) {
                if ($action==='baja') {
                    $this->db->prepare("UPDATE matricula SET estado_matricula='Inactiva', motivo_baja=? WHERE id_matricula=?")->execute([$input['motivo'],$row['id_matricula']]);
                } elseif ($action==='trasladar') {
                    $this->db->prepare("UPDATE matricula SET estado_matricula='Inactiva' WHERE id_matricula=?")->execute([$row['id_matricula']]);
                }
                $new=null;
                if ($action!=='baja') $new=$creator->createInTransaction($infant,$destination,$cycle ?? (int)$row['ciclo_lectivo'],$now->format('Y-m-d'),$offers,$actor);
                else $this->db->prepare("UPDATE infante SET estado_expediente='Baja Logica' WHERE id_infante=? AND NOT EXISTS (SELECT 1 FROM matricula WHERE id_infante=? AND estado_matricula='Vigente')")->execute([$infant,$infant]);
                $auditMembers[]=['id_infante'=>$infant,'origen'=>(int)$row['id_matricula'],'nueva'=>$new];
            }
            ksort($releases,SORT_NUMERIC);
            foreach ($releases as $space=>$amount) {
                $this->db->prepare('UPDATE espacio_formativo SET cupo_disponible=cupo_disponible+? WHERE id_espacio=?')->execute([$amount,$space]);
                $reservations->promoteAvailable($space);
            }
            $auditDetail=['accion'=>$action,'fecha'=>$now->format('Y-m-d H:i:s'),'miembros'=>$auditMembers,'destino'=>$destination,'ciclo'=>$cycle];
            if (($input['individual'] ?? null) === '1') $auditDetail['motivo'] = trim($input['motivo']);
            $detail=json_encode($auditDetail,JSON_THROW_ON_ERROR);
            $this->db->prepare('INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (?,?,?,?,?,?)')->execute([$actor,'Lote de infantes','matricula',null,$detail,$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            $this->db->commit(); return count($members);
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
}
