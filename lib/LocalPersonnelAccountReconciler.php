<?php
declare(strict_types=1);
require_once __DIR__.'/../models/PersonnelWebCredentials.php';
require_once __DIR__.'/../models/LogAuditoria.php';
require_once __DIR__.'/../models/Usuario.php';

final class LocalPersonnelAccountReconciler
{
    public function __construct(private PDO $db, private int $admin, private int $andreaPersonnel) {}

    public function plan(): array
    {
        $roles = $this->db->query('SELECT id_rol,nombre_rol FROM rol ORDER BY id_rol')->fetchAll(PDO::FETCH_ASSOC);
        $users = $this->db->query('SELECT id_usuario,id_rol,username,email,password_hash,activo,debe_cambiar_password FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC);
        $people = $this->db->query('SELECT id_voluntario,id_usuario,nombre,apellido,funcion_operativa,activo FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC);
        $ids=[]; foreach ($roles as $r) $ids[$r['nombre_rol']][]=(int)$r['id_rol'];
        foreach (['Directora','SuperAdmin','Auxiliar de Sala'] as $name) if (count($ids[$name] ?? []) > 1) throw new DomainException('ambiguous_role');
        if (count($ids['Auxiliar de Sala'] ?? []) !== 1 || (!isset($ids['Directora']) && !isset($ids['SuperAdmin']))) throw new DomainException('ambiguous_role');
        $adminRole=($ids['Directora'] ?? $ids['SuperAdmin'])[0];
        $byId=[]; $names=[]; foreach ($users as $u) { $byId[(int)$u['id_usuario']]=$u; $names[strtolower($u['username'])]=true; }
        $admin=$byId[$this->admin] ?? null;
        if (!$admin || !(int)$admin['activo'] || (new Usuario($this->db))->byId($this->admin)['role'] !== 'SuperAdmin') throw new DomainException('invalid_protected_admin');
        $andrea=array_values(array_filter($people, fn($p)=>mb_strtolower(trim($p['nombre']))==='andrea' && mb_strtolower(trim($p['apellido']))==='motte' && $p['funcion_operativa']==='Directora' && (int)$p['activo']===1));
        if (count($andrea)!==1 || (int)$andrea[0]['id_voluntario']!==$this->andreaPersonnel || $andrea[0]['id_usuario']===null) throw new DomainException('ambiguous_andrea');
        $andreaId=(int)$andrea[0]['id_voluntario']; $keep=[$this->admin=>true]; $actions=[]; $linked=[];
        foreach ($people as $p) {
            $pid=(int)$p['id_voluntario']; $uid=$p['id_usuario']===null ? null : (int)$p['id_usuario'];
            if ($uid !== null) { if (isset($linked[$uid]) || !isset($byId[$uid])) throw new DomainException('invalid_person_link'); $linked[$uid]=true; }
            $isAndrea=$pid===$andreaId;
            $aux=(int)$p['activo']===1 && $p['funcion_operativa']==='Auxiliar de Sala';
            $director=(int)$p['activo']===1 && $p['funcion_operativa']==='Directora';
            if (!$isAndrea && !$aux && !$director) continue;
            if ($uid !== null) {
                $keep[$uid]=true;
                if ($aux && (int)$byId[$uid]['id_rol']!==$ids['Auxiliar de Sala'][0]) throw new DomainException('auxiliary_role_mismatch');
                if ($aux && !(int)$byId[$uid]['activo']) throw new DomainException('inactive_auxiliary_account');
                if ($isAndrea && (!(int)$byId[$uid]['activo'] || (new Usuario($this->db))->byId($uid)['role'] !== 'SuperAdmin')) $actions[]=['type'=>'andrea','person'=>$pid,'user'=>$uid,'role'=>$adminRole];
                if ($aux) {
                    $email=$this->localName($p).'@localhost.test';
                    if ($byId[$uid]['email'] !== $email) $actions[]=['type'=>'email','person'=>$pid,'user'=>$uid,'email'=>$email];
                }
            } elseif ($aux) {
                $name=$this->localName($p);
                if (isset($names[strtolower($name)])) throw new DomainException('username_collision');
                $names[strtolower($name)]=true;
                $actions[]=['type'=>'create','person'=>$pid,'username'=>$name,'email'=>$name.'@localhost.test','role'=>$isAndrea?'Directora':'Auxiliar de Sala'];
            }
        }
        foreach ($users as $u) if ((int)$u['activo'] && !isset($keep[(int)$u['id_usuario']])) $actions[]=['type'=>'deactivate','user'=>(int)$u['id_usuario']];
        $snapshot=['admin'=>$this->admin,'andrea_personnel'=>$this->andreaPersonnel,'roles'=>$roles,'users'=>$users,'people'=>$people,'actions'=>$actions];
        return ['digest'=>hash('sha256',json_encode($snapshot,JSON_THROW_ON_ERROR)), 'actions'=>$actions];
    }
    private function localName(array $p): string
    {
        $name=PersonnelWebCredentials::defaultUsername($p['nombre'],$p['apellido']);
        if (strlen($name)>50 || !preg_match('/^[a-z0-9]+\.[a-z0-9]+$/D',$name)) throw new DomainException('invalid_local_name');
        return $name;
    }
    /** @param-out string $outcome */
    public function apply(string $expected, $credentials, ?callable $beforeCommit=null, ?string &$outcome=null, ?callable $afterCommit=null): array
    {
        $outcome='not_started';
        $this->db->beginTransaction();
        $outcome='active';
        try {
            if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql') {
                foreach (['rol','usuario','personal_voluntario'] as $table) $this->db->query("SELECT * FROM $table FOR UPDATE")->fetchAll();
            }
            $plan=$this->plan();
            if (!hash_equals($plan['digest'],$expected)) throw new DomainException('digest_mismatch');
            $audit=new LogAuditoria($this->db); $count=0;
            foreach ($plan['actions'] as $a) {
                switch ($a['type']) {
                    case 'create':
                        $password=bin2hex(random_bytes(24));
                        $input=PersonnelWebCredentials::validate(['username'=>$a['username'],'email'=>$a['email'],'password'=>$password],['funcion_operativa'=>$a['role']]);
                        $id=PersonnelWebCredentials::create($this->db,$a['role'],$input);
                        $this->db->prepare('UPDATE personal_voluntario SET id_usuario=?,activo=1 WHERE id_voluntario=?')->execute([$id,$a['person']]);
                        $actual=(new UsuarioForReconcile($this->db))->username($id);
                        $line=json_encode(['username'=>$actual,'password'=>$password],JSON_THROW_ON_ERROR)."\n";
                        if (fwrite($credentials,$line)!==strlen($line) || !fflush($credentials)) throw new RuntimeException('credential_write_failed');
                        $audit->record($this->admin,'Reconciliación local','usuario',$id,'Cuenta creada y vinculada'); break;
                    case 'andrea':
                        $this->db->prepare('UPDATE usuario SET activo=1,id_rol=? WHERE id_usuario=?')->execute([$a['role'],$a['user']]);
                        $audit->record($this->admin,'Reconciliación local','usuario',$a['user'],'Permisos de directora actualizados'); break;
                    case 'email':
                        $this->db->prepare('UPDATE usuario SET email=? WHERE id_usuario=?')->execute([$a['email'],$a['user']]);
                        $audit->record($this->admin,'Reconciliación local','usuario',$a['user'],'Correo local actualizado'); break;
                    case 'deactivate':
                        $this->db->prepare('UPDATE usuario SET activo=0 WHERE id_usuario=?')->execute([$a['user']]);
                        $audit->record($this->admin,'Reconciliación local','usuario',$a['user'],'Cuenta desactivada'); break;
                } ++$count;
            }
            if ($beforeCommit !== null) $beforeCommit();
            $outcome='unknown';
            if (!$this->db->commit()) throw new RuntimeException('commit_failed');
            if ($afterCommit !== null) $afterCommit();
            $outcome='committed'; return ['applied'=>$count,'digest'=>$plan['digest']];
        } catch (Throwable $e) {
            if ($outcome==='active') {
                try { if ($this->db->inTransaction() && $this->db->rollBack()) $outcome='rolled_back'; else $outcome='unknown'; } catch (Throwable $rollbackError) { $outcome='unknown'; }
            } elseif ($outcome==='unknown') {
                try { if ($this->db->inTransaction()) $this->db->rollBack(); } catch (Throwable $rollbackError) { /* Outcome remains unknown. */ }
            }
            throw $e;
        }
    }
}
final class UsuarioForReconcile
{
    public function __construct(private PDO $db) {}
    public function username(int $id): string { $q=$this->db->prepare('SELECT username FROM usuario WHERE id_usuario=?'); $q->execute([$id]); return (string)$q->fetchColumn(); }
}
