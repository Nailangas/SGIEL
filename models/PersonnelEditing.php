<?php
declare(strict_types=1);

final class PersonnelEditing
{
    private const FIELDS = ['dni','nombre','apellido','telefono_whatsapp','funcion_operativa','valor_hora'];
    public function __construct(private PDO $db) {}

    public function find(int $id): ?array
    {
        try {
            $q=$this->db->prepare('SELECT id_voluntario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,valor_hora,fecha_nacimiento,fecha_ingreso,activo,id_usuario FROM personal_voluntario WHERE id_voluntario=?');
            $q->execute([$id]);
            return $q->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException) {
            $q=$this->db->prepare('SELECT id_voluntario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,valor_hora,activo,id_usuario FROM personal_voluntario WHERE id_voluntario=?');
            $q->execute([$id]);
            return $q->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    }
    public function credentials(int $id): ?array
    {
        $q=$this->db->prepare('SELECT u.id_usuario,u.username,u.email FROM personal_voluntario p JOIN usuario u ON u.id_usuario=p.id_usuario WHERE p.id_voluntario=?');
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
            $hasDateCols = array_key_exists('fecha_nacimiento', $row) || array_key_exists('fecha_ingreso', $row);
            if ($hasDateCols) {
                foreach (['fecha_nacimiento', 'fecha_ingreso'] as $dKey) {
                    if (!array_key_exists($dKey, $input)) continue;
                    $beforeDate = (string)($row[$dKey] ?? '');
                    $afterDate = (string)($values[$dKey] ?? '');
                    if ($beforeDate !== $afterDate) {
                        $changes[$dKey] = ['before' => $beforeDate !== '' ? $beforeDate : null, 'after' => $afterDate !== '' ? $afterDate : null];
                    }
                }
            }
            $credentialChange=false;
            if (array_key_exists('web_credentials',$input) && PersonnelWebCredentials::eligible($values['funcion_operativa'])) {
                if (!is_array($input['web_credentials'])) throw new InvalidArgumentException('Formato inválido en las credenciales de acceso web.');
                $account=$this->credentials($id);
                $credentials=PersonnelWebCredentials::validate($input['web_credentials'],$values,$account!==null);
                if ($account) {
                    $q=$this->db->prepare('SELECT id_usuario FROM usuario WHERE username=? AND id_usuario<>?');
                    $q->execute([$credentials['username'],$account['id_usuario']]);
                    if ($q->fetchColumn()!==false) throw new InvalidArgumentException('El nombre de usuario ingresado ya está en uso por otra cuenta.');
                    $credentialChange=$account['username']!==$credentials['username'] || $account['email']!==$credentials['email'] || $credentials['password']!=='';
                    if ($credentialChange) {
                        $q=$this->db->prepare('UPDATE usuario SET username=?,email=? WHERE id_usuario=?');
                        $q->execute([$credentials['username'],$credentials['email'],$account['id_usuario']]);
                        if ($credentials['password']!=='') {
                            $q=$this->db->prepare('UPDATE usuario SET password_hash=?,debe_cambiar_password=1 WHERE id_usuario=?');
                            $q->execute([password_hash($credentials['password'],PASSWORD_DEFAULT),$account['id_usuario']]);
                        }
                    }
                } else {
                    $accountId=PersonnelWebCredentials::create($this->db,$values['funcion_operativa'],$credentials);
                    $q=$this->db->prepare('UPDATE personal_voluntario SET id_usuario=? WHERE id_voluntario=? AND id_usuario IS NULL');
                    $q->execute([$accountId,$id]);
                    if ($q->rowCount()!==1) throw new UnexpectedValueException();
                    $credentialChange=true;
                }
            }
            if (!$changes && !$credentialChange) { $this->db->commit(); return; }
            if ($credentialChange) $changes['cuenta_web']='Credenciales modificadas; valores excluidos.';
            if ($row['funcion_operativa']==='Auxiliar de Sala' && $values['funcion_operativa']!=='Auxiliar de Sala') {
                $q=$this->db->prepare("SELECT COUNT(*) FROM auxiliar_sala a JOIN asignacion_sala_turno s ON s.id_auxiliar=a.id_auxiliar WHERE a.id_voluntario=? AND s.fecha_asignacion>=? AND s.estado_cobertura='Activa'");
                $q->execute([$id,date('Y-m-d')]);
                if ((int)$q->fetchColumn()>0) throw new UnexpectedValueException('No se puede cambiar la función de Auxiliar de Sala mientras tenga asignaciones vigentes.');
            }
            if ($hasDateCols && (array_key_exists('fecha_nacimiento', $input) || array_key_exists('fecha_ingreso', $input))) {
                $dobVal = array_key_exists('fecha_nacimiento', $input) ? ($values['fecha_nacimiento'] ?? null) : ($row['fecha_nacimiento'] ?? null);
                $ingVal = array_key_exists('fecha_ingreso', $input) ? ($values['fecha_ingreso'] ?? null) : ($row['fecha_ingreso'] ?? null);
                $q=$this->db->prepare('UPDATE personal_voluntario SET dni=?,nombre=?,apellido=?,telefono_whatsapp=?,funcion_operativa=?,valor_hora=?,fecha_nacimiento=?,fecha_ingreso=? WHERE id_voluntario=?');
                $q->execute([...array_map(static fn($k)=>$values[$k],self::FIELDS), $dobVal, $ingVal, $id]);
            } else {
                $q=$this->db->prepare('UPDATE personal_voluntario SET dni=?,nombre=?,apellido=?,telefono_whatsapp=?,funcion_operativa=?,valor_hora=? WHERE id_voluntario=?');
                $q->execute([...array_map(static fn($k)=>$values[$k],self::FIELDS),$id]);
            }
            if ($values['funcion_operativa']==='Auxiliar de Sala') {
                $q=$this->db->prepare('SELECT id_auxiliar FROM auxiliar_sala WHERE id_voluntario=?'); $q->execute([$id]);
                if (!$q->fetchColumn()) { $q=$this->db->prepare('INSERT INTO auxiliar_sala(id_voluntario) VALUES(?)');$q->execute([$id]); }
            }
            $q=$this->db->prepare('INSERT INTO log_auditoria(id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(?,?,?,?,?,?)');
            $q->execute([$userId,'Modificar Personal','personal_voluntario',$id,json_encode($changes,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR']??'127.0.0.1']);
            $this->db->commit();
        } catch(Throwable $e) {
            if($this->db->inTransaction())$this->db->rollBack();
            if($e instanceof PDOException) {
                $code1062 = ($e->errorInfo[1] ?? null) === 1062;
                $msg = $e->getMessage();
                if (($code1062 && str_contains($msg, 'email')) || str_contains($msg, 'UNIQUE constraint failed: usuario.email')) {
                    throw new DomainException('La base MySQL todavía tiene restricción única en usuario.email. Ejecutá: ALTER TABLE usuario DROP INDEX email, ADD INDEX email (email);');
                }
                if (($code1062 && str_contains($msg, 'username')) || str_contains($msg, 'UNIQUE constraint failed: usuario.username')) {
                    throw new DomainException('El nombre de usuario ingresado ya está en uso por otra cuenta.');
                }
                if ($code1062 || str_contains($msg, 'UNIQUE constraint failed: personal_voluntario.dni')) {
                    throw new DomainException('El DNI ingresado ya pertenece a otro colaborador registrado.');
                }
            }
            throw $e;
        }
    }
}
