<?php
declare(strict_types=1);

require_once __DIR__ . '/AssignmentHistory.php';

final class AuxiliaryAvailability
{
    public const DAYS=['Lunes','Martes','Miercoles','Jueves','Viernes'];
    public const SHIFTS=['Manana','Tarde'];
    public function __construct(private PDO $db,private ?Closure $clock=null){}
    private function now(): DateTimeImmutable
    {
        return $this->clock ? ($this->clock)() : new DateTimeImmutable('now',new DateTimeZone('America/Argentina/Buenos_Aires'));
    }
    public static function slots(): array
    {
        $slots=[];foreach(self::DAYS as $day)foreach(self::SHIFTS as $shift)$slots[]=$day.'_'.$shift;return $slots;
    }
    public static function parse(array $input): array
    {
        $slots=$input['slots']??[];
        if(!is_array($slots)||count($slots)>10)throw new InvalidArgumentException();
        foreach($slots as $slot)if(!is_string($slot)||!in_array($slot,self::slots(),true))throw new InvalidArgumentException();
        if(count(array_unique($slots))!==count($slots))throw new InvalidArgumentException();
        sort($slots);return $slots;
    }
    public function forUser(int $userId): ?array
    {
        $q=$this->db->prepare("SELECT a.id_auxiliar,p.id_voluntario,p.nombre,p.apellido FROM auxiliar_sala a JOIN personal_voluntario p ON p.id_voluntario=a.id_voluntario JOIN usuario u ON u.id_usuario=p.id_usuario WHERE p.id_usuario=? AND p.activo=1 AND u.activo=1 AND p.funcion_operativa IN ('Auxiliar de Sala', 'Directora')");
        $q->execute([$userId]);$row=$q->fetch(PDO::FETCH_ASSOC);if(!$row)return null;
        $q=$this->db->prepare('SELECT dia_semana,turno,disponible FROM disponibilidad_auxiliar WHERE id_auxiliar=? ORDER BY dia_semana,turno');$q->execute([$row['id_auxiliar']]);
        $row['slots']=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $s)if((int)$s['disponible']===1)$row['slots'][]=$s['dia_semana'].'_'.$s['turno'];sort($row['slots']);
        $q=$this->db->prepare("SELECT s.id_asignacion,s.fecha_asignacion,s.turno,e.nombre_espacio FROM asignacion_sala_turno s JOIN espacio_formativo e ON e.id_espacio=s.id_espacio WHERE s.id_auxiliar=? AND s.estado_cobertura='Activa' AND s.fecha_asignacion>=? ORDER BY s.id_asignacion");
        $q->execute([$row['id_auxiliar'],$this->now()->format('Y-m-d')]);$row['assignments']=$q->fetchAll(PDO::FETCH_ASSOC);
        $row['policy']=(new ParametroSistema($this->db))->current();
        return $row;
    }
    public static function snapshot(array $row): string{return hash('sha256',json_encode($row,JSON_THROW_ON_ERROR));}
    public static function releaseAllowed(DateTimeImmutable $now,string $date,?string $start,int $hours): bool
    {
        if($start===null||!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$start))throw new DomainException('Configurá el horario de inicio del turno antes de liberar una asignación.');
        $shift=new DateTimeImmutable($date.' '.$start,$now->getTimezone());
        return $shift->getTimestamp()-$now->getTimestamp()>=$hours*3600;
    }
    public function save(int $userId,array $input): void
    {
        $slots=self::parse($input);$this->db->beginTransaction();
        try{
            $mysql=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
            // Same account -> personnel -> auxiliary -> assignment order as CU09.
            $q=$this->db->prepare('SELECT id_usuario FROM usuario WHERE id_usuario=?'.($mysql?' FOR UPDATE':''));$q->execute([$userId]);$q->fetchAll();
            if(!$mysql)$this->db->exec('UPDATE disponibilidad_auxiliar SET disponible=disponible WHERE 1=0');
            $q=$this->db->prepare('SELECT id_voluntario FROM personal_voluntario WHERE id_usuario=?'.($mysql?' FOR UPDATE':''));$q->execute([$userId]);$ids=$q->fetchAll(PDO::FETCH_COLUMN);
            foreach($ids as $id){$q=$this->db->prepare('SELECT id_auxiliar FROM auxiliar_sala WHERE id_voluntario=?'.($mysql?' FOR UPDATE':''));$q->execute([$id]);foreach($q->fetchAll(PDO::FETCH_COLUMN) as $aux){foreach(['asignacion_sala_turno'=>'id_asignacion','disponibilidad_auxiliar'=>'id_auxiliar'] as $table=>$column){$q=$this->db->prepare("SELECT $column FROM $table WHERE id_auxiliar=?".($mysql?' FOR UPDATE':''));$q->execute([$aux]);$q->fetchAll();}}}
            $this->db->query('SELECT id FROM parametro_sistema WHERE id=1'.($mysql?' FOR UPDATE':''))->fetchAll();
            $row=$this->forUser($userId);if(!$row)throw new OutOfBoundsException();
            if(!is_string($input['snapshot']??null)||!hash_equals(self::snapshot($row),$input['snapshot']))throw new UnexpectedValueException();
            if($slots===$row['slots']){$this->db->commit();return;}
            $now=$this->now();$hours=(int)$row['policy']['disponibilidad_horas'];$release=[];
            foreach($row['assignments'] as $a){
                $day=(int)(new DateTimeImmutable($a['fecha_asignacion'],$now->getTimezone()))->format('N');
                if($day>5)continue;$key=self::DAYS[$day-1].'_'.$a['turno'];
                if(in_array($key,$slots,true))continue;
                $start=$row['policy'][$a['turno']==='Manana'?'manana_inicio':'tarde_inicio'];
                if(!self::releaseAllowed($now,$a['fecha_asignacion'],$start,$hours))throw new DomainException('No es posible modificar la disponibilidad a menos de '.$hours.' hs de un turno con salita asignada. Por favor, registre un Aviso de Inasistencia');
                $release[]=$a;
            }
            foreach(self::slots() as $key){[$day,$shift]=explode('_',$key);$value=in_array($key,$slots,true)?1:0;
                $q=$this->db->prepare('SELECT disponible FROM disponibilidad_auxiliar WHERE id_auxiliar=? AND dia_semana=? AND turno=?');$q->execute([$row['id_auxiliar'],$day,$shift]);$old=$q->fetchColumn();
                if($old===false){$q=$this->db->prepare('INSERT INTO disponibilidad_auxiliar(id_auxiliar,dia_semana,turno,disponible) VALUES(?,?,?,?)');$q->execute([$row['id_auxiliar'],$day,$shift,$value]);}
                elseif((int)$old!==$value){$q=$this->db->prepare('UPDATE disponibilidad_auxiliar SET disponible=?,actualizado_en=CURRENT_TIMESTAMP WHERE id_auxiliar=? AND dia_semana=? AND turno=?');$q->execute([$value,$row['id_auxiliar'],$day,$shift]);}
            }
            foreach($release as $a){
                $snapshot=$this->db->prepare('SELECT * FROM asignacion_sala_turno WHERE id_asignacion=?');$snapshot->execute([$a['id_asignacion']]);$before=$snapshot->fetch(PDO::FETCH_ASSOC);
                $q=$this->db->prepare("UPDATE asignacion_sala_turno SET estado_cobertura='Requiere Suplente' WHERE id_asignacion=? AND estado_cobertura='Activa'");$q->execute([$a['id_asignacion']]);if($q->rowCount()!==1)throw new UnexpectedValueException();
                $snapshot->execute([$a['id_asignacion']]);
                (new AssignmentHistory($this->db))->append($before,$snapshot->fetch(PDO::FETCH_ASSOC),$userId);
                $q=$this->db->prepare("INSERT INTO alerta_sistema(tipo_alerta,prioridad,mensaje) VALUES('Sala Descubierta','Critica',?)");$q->execute(['Cambio de disponibilidad: '.$a['nombre_espacio'].'; '.$a['fecha_asignacion'].'; '.$a['turno']]);}
            $q=$this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
            $q->execute([$userId,'Modificar Disponibilidad','disponibilidad_auxiliar',$row['id_auxiliar'],json_encode(['antes'=>$row['slots'],'despues'=>$slots],JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR']??'127.0.0.1']);$this->db->commit();
        }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
