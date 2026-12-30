<?php
declare(strict_types=1);
require_once __DIR__.'/IdempotentSeeder.php';
require_once __DIR__.'/../../database/preflight/ghibli_local_import.php';
/** Separado de factories descartables. Solo setup explícito crea dos tablas de control. */
final class LocalAdditiveImporter
{
    private bool $authorized=false;
    public function __construct(private PDO $db,private string $target,private string $evidenceKey) {}
    /** Alias exactos de Usuario::fetch; ambigüedad de dos aliases existentes rechaza. */
    public static function resolveRole(PDO $db,string $role):int {
        $aliases=match($role){'SuperAdmin'=>['SuperAdmin','Directora'],'Personal Pedagogico'=>['Personal Pedagogico','Auxiliar de Sala'],default=>throw new DomainException('role_conflict')};
        $q=$db->prepare('SELECT id_rol FROM rol WHERE nombre_rol IN (?,?)');$q->execute($aliases);$ids=$q->fetchAll(PDO::FETCH_COLUMN);
        if(count($ids)!==1)throw new DomainException('role_conflict');return (int)$ids[0];
    }
    /** DDL no transaccional MySQL: separado de import y sin ALTER/IF NOT EXISTS. */
    public function setupControlTables(array $receipt):string {
        if($this->db->inTransaction()||$this->target!==GhibliLocalPreflight::target($this->db))throw new DomainException('preflight_required');
        GhibliLocalPreflight::verify($receipt,$this->target,GhibliLocalPreflight::snapshot($this->db),time(),$this->evidenceKey);
        $driver=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        if($driver==='mysql')$names=$this->db->query("SELECT TABLE_NAME FROM information_schema.tables WHERE table_schema=DATABASE() AND TABLE_NAME IN ('seed_run','seed_owned')")->fetchAll(PDO::FETCH_COLUMN);
        elseif($driver==='sqlite')$names=$this->db->query("SELECT name FROM sqlite_master WHERE name IN ('seed_run','seed_owned')")->fetchAll(PDO::FETCH_COLUMN);
        else throw new DomainException('preflight_required');
        if($names)throw new DomainException('control_tables_exist');
        try{
            $ascii=$driver==='mysql'?' CHARACTER SET ascii COLLATE ascii_bin':'';$engine=$driver==='mysql'?' ENGINE=InnoDB':'';
            $this->db->exec('CREATE TABLE seed_run(seed_id VARCHAR(40)'.$ascii.' PRIMARY KEY,fingerprint CHAR(64) NOT NULL)'.$engine);
            $this->db->exec('CREATE TABLE seed_owned(seed_id VARCHAR(40)'.$ascii.' NOT NULL,family VARCHAR(64) NOT NULL,entity_key VARCHAR(40) NOT NULL,row_id INT NOT NULL,PRIMARY KEY(seed_id,family,entity_key),UNIQUE(family,row_id),FOREIGN KEY(seed_id) REFERENCES seed_run(seed_id))'.$engine);
            return 'control_tables_created';
        }catch(Throwable){throw new DomainException('control_setup_failed_state_may_change');}
    }
    /** Capability efímera: no permite obtener ni reutilizar PDO sin preflight vigente. */
    public function insertUsing(Closure $insert):string {
        if(!$this->authorized)throw new DomainException('preflight_required');
        $this->authorized=false;return $insert($this->db);
    }
    public function apply(SeedManifest $manifest,array $receipt):string {
        if($this->db->inTransaction())throw new DomainException('preflight_required');
        $driver=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        if(!in_array($driver,['mysql','sqlite'],true))throw new DomainException('preflight_required');
        if($this->target!==GhibliLocalPreflight::target($this->db))throw new DomainException('preflight_required');
        $written=false;
        try {
            if($driver==='mysql')$this->db->exec('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            $this->db->beginTransaction();
            // Lectura completa en SERIALIZABLE bloquea cambios concurrentes antes de DML.
            GhibliLocalPreflight::verify($receipt,$this->target,GhibliLocalPreflight::snapshot($this->db),time(),$this->evidenceKey);
            $d=$manifest->data;
            $q=$this->db->prepare('SELECT u.activo,r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol WHERE u.id_usuario=?');$q->execute([$d['director_id']]);$actor=$q->fetch(PDO::FETCH_ASSOC);
            if(!$actor||(int)$actor['activo']!==1||((new Usuario($this->db))->byId($d['director_id'])['role']??null)!=='SuperAdmin'||!(new DirectorPolicy($this->db))->isDirector($d['director_id']))throw new DomainException('director_conflict');
            // Metadata debe existir previamente: nunca DDL en destino.
            $q=$this->db->prepare('SELECT fingerprint FROM seed_run WHERE seed_id=?');$q->execute([$d['seed_id']]);$old=$q->fetchColumn();
            $this->db->query('SELECT seed_id,family,entity_key,row_id FROM seed_owned WHERE 1=0');
            if($old!==false){
                if(!hash_equals($old,$manifest->fingerprint()))throw new DomainException('seed_conflict');
                // No se adopta ni repara una ejecución previa: propiedad incompleta rechaza.
                $q=$this->db->prepare('SELECT family,entity_key,row_id FROM seed_owned WHERE seed_id=?');$q->execute([$d['seed_id']]);$owned=$q->fetchAll(PDO::FETCH_ASSOC);$expected=0;
                foreach(SeedManifest::SHAPES as $family=>[$pk,$_])foreach($d['families'][$family] as $row){++$expected;$matches=array_values(array_filter($owned,static fn($o)=>$o['family']===$family&&$o['entity_key']===$row['key']));if(count($matches)!==1)throw new DomainException('seed_conflict');$check=$this->db->prepare("SELECT COUNT(*) FROM $family WHERE $pk=?");$check->execute([$matches[0]['row_id']]);if((int)$check->fetchColumn()!==1)throw new DomainException('seed_conflict');}
                if(count($owned)!==$expected)throw new DomainException('seed_conflict');
                $this->db->commit();return 'skipped';
            }
            foreach(['usuario'=>['username','email'],'personal_voluntario'=>['dni'],'tutor_responsable'=>['dni'],'infante'=>['dni'],'poliza_seguro'=>['numero_poliza'],'espacio_formativo'=>['nombre_espacio']] as $family=>$fields)foreach($d['families'][$family] as $row)foreach($fields as $field){
                $q=$this->db->prepare("SELECT COUNT(*) FROM $family WHERE $field=?");$q->execute([$row[$field]]);if((int)$q->fetchColumn()>0)throw new DomainException('identity_conflict');
            }
            foreach($d['families']['usuario'] as $row)self::resolveRole($this->db,$row['id_rol']);
            // Validación estructural de todas las columnas antes de primer INSERT.
            foreach(SeedManifest::SHAPES as $family=>[$pk,$_]){
                $fields=[$pk,...array_keys(SeedManifest::fields($family))];
                if($family==='usuario')$fields[]='password_hash';if($family==='personal_voluntario')$fields[]='pin_fichaje';if($family==='asignacion_custodia_version')$fields[]='posterior';
                $this->db->query('SELECT '.implode(',',$fields)." FROM $family WHERE 1=0");
            }
            $this->db->query('SELECT id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen,fecha_hora FROM log_auditoria WHERE 1=0');
            if($driver==='mysql'){
                $engines=$this->db->query('SELECT ENGINE FROM information_schema.tables WHERE table_schema=DATABASE() AND TABLE_TYPE=\'BASE TABLE\'')->fetchAll(PDO::FETCH_COLUMN);
                foreach($engines as $engine)if($engine!=='InnoDB')throw new DomainException('preflight_required');
            }
            $written=true;$this->authorized=true;$result=IdempotentSeeder::insertAdditive($this,$manifest);$this->db->commit();return $result;
        }catch(Throwable $e){
            /** @phpstan-ignore if.alwaysFalse */
            $this->authorized=false;if($this->db->inTransaction())$this->db->rollBack();
            if($written)throw new DomainException('import_failed_counters_may_advance');
            if($e instanceof DomainException)throw $e;
            throw new DomainException('preflight_required');
        }
    }
}
