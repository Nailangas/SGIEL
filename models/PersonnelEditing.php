<?php
declare(strict_types=1);

final class PersonnelEditing
{
    private const FIELDS = ['dni','nombre','apellido','telefono_whatsapp','funcion_operativa','valor_hora'];
    public function __construct(private PDO $db) {}

    public function find(int $id): ?array
    {
        $q=$this->db->prepare('SELECT id_voluntario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,valor_hora,activo FROM personal_voluntario WHERE id_voluntario=?');
        $q->execute([$id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public static function fingerprint(array $row): string
    {
        return hash('sha256',json_encode(array_map(static fn($k)=>(string)$row[$k],self::FIELDS),JSON_THROW_ON_ERROR));
    }
    public function save(int $id, array $input, int $userId): void
    {
        // Reuse the registration rules without accepting or reading any real PIN.
        $values=PersonnelRegistration::validate(array_merge($input,['pin'=>'0000']));
        $this->db->beginTransaction();
        try {
            // Acquire the write lock before reading the optimistic snapshot.
            $lock=$this->db->prepare('UPDATE personal_voluntario SET dni=dni WHERE id_voluntario=?');
            $lock->execute([$id]);
            $row=$this->find($id);
            if (!$row) throw new OutOfBoundsException();
            if (!(int)$row['activo'] || !is_string($input['snapshot']??null) || !hash_equals(self::fingerprint($row),$input['snapshot'])) throw new UnexpectedValueException();
            $changes=[];
            foreach(self::FIELDS as $key) {
                $same=$key==='valor_hora' ? (float)$row[$key]===(float)$values[$key] : (string)$row[$key]===$values[$key];
                if (!$same) $changes[$key]=['before'=>(string)$row[$key],'after'=>$values[$key]];
            }
            if (!$changes) { $this->db->commit(); return; }
            if ($row['funcion_operativa']==='Auxiliar de Sala' && $values['funcion_operativa']!=='Auxiliar de Sala') {
                $q=$this->db->prepare("SELECT COUNT(*) FROM auxiliar_sala a JOIN asignacion_sala_turno s ON s.id_auxiliar=a.id_auxiliar WHERE a.id_voluntario=? AND s.fecha_asignacion>=? AND s.estado_cobertura='Activa'");
                $q->execute([$id,date('Y-m-d')]);
                if ((int)$q->fetchColumn()>0) throw new UnexpectedValueException();
            }
            $q=$this->db->prepare('UPDATE personal_voluntario SET dni=?,nombre=?,apellido=?,telefono_whatsapp=?,funcion_operativa=?,valor_hora=? WHERE id_voluntario=?');
            $q->execute([...array_map(static fn($k)=>$values[$k],self::FIELDS),$id]);
            if ($values['funcion_operativa']==='Auxiliar de Sala') {
                $q=$this->db->prepare('SELECT id_auxiliar FROM auxiliar_sala WHERE id_voluntario=?'); $q->execute([$id]);
                if (!$q->fetchColumn()) { $q=$this->db->prepare('INSERT INTO auxiliar_sala(id_voluntario) VALUES(?)');$q->execute([$id]); }
            }
            $q=$this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
            $q->execute([$userId,'Modificar Personal','personal_voluntario',$id,json_encode($changes,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR']??'127.0.0.1']);
            $this->db->commit();
        } catch(Throwable $e) {
            if($this->db->inTransaction())$this->db->rollBack();
            if($e instanceof PDOException && (($e->errorInfo[1]??null)===1062 || str_contains($e->getMessage(),'UNIQUE constraint failed: personal_voluntario.dni')))throw new DomainException('Duplicate DNI');
            throw $e;
        }
    }
}
