<?php
declare(strict_types=1);

require_once __DIR__ . '/AssignmentHistory.php';

final class PersonnelDeactivation
{
    public function __construct(private PDO $db) {}
    public function preview(int $id): ?array
    {
        $q=$this->db->prepare('SELECT id_voluntario,id_usuario,nombre,apellido,activo FROM personal_voluntario WHERE id_voluntario=?');$q->execute([$id]);
        $row=$q->fetch(PDO::FETCH_ASSOC);if(!$row)return null;
        $q=$this->db->prepare("SELECT s.id_asignacion,s.id_espacio,e.nombre_espacio,s.fecha_asignacion,s.turno FROM auxiliar_sala a JOIN asignacion_sala_turno s ON s.id_auxiliar=a.id_auxiliar JOIN espacio_formativo e ON e.id_espacio=s.id_espacio WHERE a.id_voluntario=? AND s.fecha_asignacion>=? AND s.estado_cobertura='Activa' ORDER BY s.id_asignacion");
        $q->execute([$id,date('Y-m-d')]);$row['assignments']=$q->fetchAll(PDO::FETCH_ASSOC);
        $monday=date('Y-m-d',strtotime('monday this week'));$sunday=date('Y-m-d',strtotime('sunday this week'));
        $q=$this->db->prepare("SELECT j.id_jornada,j.fecha,j.estado_jornada,j.horas_trabajadas FROM jornada j WHERE j.id_voluntario=? AND ((j.fecha=? AND j.estado_jornada='Abierta') OR (j.fecha BETWEEN ? AND ? AND NOT EXISTS(SELECT 1 FROM liquidacion l WHERE l.id_voluntario=j.id_voluntario AND j.fecha BETWEEN l.fecha_desde AND l.fecha_hasta))) ORDER BY j.id_jornada");
        $q->execute([$id,date('Y-m-d'),$monday,$sunday]);$row['jornadas']=$q->fetchAll(PDO::FETCH_ASSOC);
        return $row;
    }
    public static function snapshot(array $row): string{return hash('sha256',json_encode($row,JSON_THROW_ON_ERROR));}
    public function deactivate(int $id,array $input,int $actor): void
    {
        $reason=$input['motivo']??null;
        if(!is_string($reason)||trim($reason)===''||mb_strlen(trim($reason))>500||preg_match('/[\x00-\x1F\x7F]/',$reason)||($input['confirmar']??null)!=='1')throw new InvalidArgumentException();
        $this->db->beginTransaction();
        try {
            // Lock all account rows in stable order to serialize last-admin decisions (lock usuario only, never rol).
            if($this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'){
                $this->db->query('SELECT id_usuario FROM usuario ORDER BY id_usuario FOR UPDATE')->fetchAll();
            }else{
                $this->db->exec('UPDATE usuario SET activo=activo WHERE 1=0');
            }
            $accounts=$this->db->query('SELECT u.id_usuario,u.activo,r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol ORDER BY u.id_usuario')->fetchAll(PDO::FETCH_ASSOC);
            $q=$this->db->prepare('UPDATE personal_voluntario SET activo=activo WHERE id_voluntario=?');$q->execute([$id]);
            if($this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'){
                // Lock auxiliary identity and its complete assignment index ranges, including gaps.
                // FK checks on a concurrent insert also need the locked auxiliary parent row.
                $q=$this->db->prepare('SELECT id_auxiliar FROM auxiliar_sala WHERE id_voluntario=? FOR UPDATE');$q->execute([$id]);
                foreach($q->fetchAll(PDO::FETCH_COLUMN) as $aux){
                    $range=$this->db->prepare('SELECT id_asignacion FROM asignacion_sala_turno WHERE id_auxiliar=? FOR UPDATE');$range->execute([$aux]);$range->fetchAll();
                }
            }
            $row=$this->preview($id);if(!$row)throw new OutOfBoundsException();
            if(!(int)$row['activo']||!is_string($input['snapshot']??null)||!hash_equals(self::snapshot($row),$input['snapshot']))throw new UnexpectedValueException();
            $linked=(int)($row['id_usuario']??0);
            if($linked===$actor)throw new UnexpectedValueException();
            $admins=array_filter($accounts,static fn($u)=>(int)$u['activo']===1&&in_array($u['nombre_rol'],['Directora','SuperAdmin'],true));
            foreach($admins as $admin)if((int)$admin['id_usuario']===$linked&&count($admins)<=1)throw new UnexpectedValueException();
            $q=$this->db->prepare('UPDATE personal_voluntario SET activo=0 WHERE id_voluntario=?');$q->execute([$id]);
            if($linked){$q=$this->db->prepare('UPDATE usuario SET activo=0 WHERE id_usuario=?');$q->execute([$linked]);}
            foreach($row['assignments'] as $a){
                $snapshot=$this->db->prepare('SELECT * FROM asignacion_sala_turno WHERE id_asignacion=?');$snapshot->execute([$a['id_asignacion']]);$before=$snapshot->fetch(PDO::FETCH_ASSOC);
                $q=$this->db->prepare("UPDATE asignacion_sala_turno SET estado_cobertura='Requiere Suplente' WHERE id_asignacion=? AND estado_cobertura='Activa'");$q->execute([$a['id_asignacion']]);
                if($q->rowCount()!==1)throw new UnexpectedValueException();
                $snapshot->execute([$a['id_asignacion']]);
                (new AssignmentHistory($this->db))->append($before,$snapshot->fetch(PDO::FETCH_ASSOC),$actor);
                $q=$this->db->prepare("INSERT INTO alerta_sistema(tipo_alerta,prioridad,mensaje) VALUES('Sala Descubierta','Critica',?)");
                $q->execute(['Sala sin Auxiliar Asignado: '.$a['nombre_espacio'].'; '.$a['fecha_asignacion'].'; '.$a['turno'].'; baja de legajo '.$id]);
            }
            $q=$this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
            $q->execute([$actor,'Baja Personal','personal_voluntario',$id,'Baja lógica. Motivo: '.trim($reason),$_SERVER['REMOTE_ADDR']??'127.0.0.1']);
            $this->db->commit();
        }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
