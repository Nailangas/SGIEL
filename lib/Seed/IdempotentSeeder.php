<?php
declare(strict_types=1);
require_once __DIR__.'/SeedManifest.php';
require_once __DIR__.'/../../models/DirectorPolicy.php';
require_once __DIR__.'/../../models/Usuario.php';

/** Only factory-owned fresh SQLite memory; deliberately no PDO/DSN injection API. */
final class IdempotentSeeder
{
    private PDO $db;
    private function __construct() {
        $this->db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec('CREATE TABLE rol(id_rol INTEGER PRIMARY KEY, nombre_rol TEXT UNIQUE NOT NULL, descripcion TEXT NOT NULL)');
        $this->db->exec("INSERT INTO rol VALUES(1,'SuperAdmin','Fixture'),(2,'Personal Pedagogico','Fixture')");
        // Reduced normalized DDL, NOT a translation/proof of the production MySQL schema.
        $unique=[
            'usuario'=>[['username'],['email']], 'personal_voluntario'=>[['dni'],['id_usuario']],
            'auxiliar_sala'=>[['id_voluntario']], 'tutor_responsable'=>[['dni']], 'infante'=>[['dni']],
            'ficha_medica'=>[['id_infante']], 'vacuna_infante'=>[['id_ficha','nombre_vacuna','dosis']],
            'asistencia_infante'=>[['id_matricula','fecha']], 'poliza_seguro'=>[['numero_poliza']],
            'asignacion_custodia_version'=>[['id_asignacion','version']],
        ];
        foreach (SeedManifest::SHAPES as $family=>[$pk,$_]) {
            $columns=["$pk INTEGER PRIMARY KEY AUTOINCREMENT"]; $constraints=[];
            foreach (SeedManifest::fields($family) as $field=>$type) {
                $base=ltrim($type,'?');
                $integer=str_starts_with($base,'@') || in_array($base,['role','actor','positive','nonnegativeInt','year','bit'],true);
                $sqlType=$integer?'INTEGER':(in_array($base,['number','hours','nonnegative'],true)?'REAL':'TEXT');
                $columns[]="$field $sqlType".(str_starts_with($type,'?') || $type==='null'?'':' NOT NULL');
                if (str_starts_with($base,'@')) { $ref=substr($base,1); $refPk=SeedManifest::SHAPES[$ref][0]; $constraints[]="FOREIGN KEY($field) REFERENCES $ref($refPk)"; }
                if ($base==='actor') $constraints[]="FOREIGN KEY($field) REFERENCES usuario(id_usuario)";
            }
            if ($family==='usuario') { $columns[]='password_hash TEXT NOT NULL'; $constraints[]='FOREIGN KEY(id_rol) REFERENCES rol(id_rol)'; }
            if ($family==='personal_voluntario') $columns[]='pin_fichaje TEXT NOT NULL';
            if ($family==='asignacion_custodia_version') $columns[]='posterior TEXT NOT NULL';
            foreach ($unique[$family]??[] as $cols) $constraints[]='UNIQUE('.implode(',',$cols).')';
            $this->db->exec("CREATE TABLE $family (".implode(',',[...$columns,...$constraints]).')');
        }
        $this->db->exec('CREATE TABLE seed_run(seed_id TEXT PRIMARY KEY, fingerprint TEXT NOT NULL)');
        $this->db->exec('CREATE TABLE seed_owned(seed_id TEXT NOT NULL REFERENCES seed_run(seed_id), family TEXT NOT NULL, entity_key TEXT NOT NULL, row_id INTEGER NOT NULL, PRIMARY KEY(seed_id,family,entity_key), UNIQUE(family,row_id))');
        $this->db->exec('CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER NOT NULL REFERENCES usuario(id_usuario),accion TEXT NOT NULL,tabla_afectada TEXT NOT NULL,id_registro_afectado INTEGER,detalle_cambio TEXT NOT NULL,ip_origen TEXT NOT NULL,fecha_hora TEXT NOT NULL)');
        $this->syntheticDirector();
    }
    private function syntheticDirector():void {
        // Pre-existing synthetic director. Generated secrets and identities never printed.
        $tag=bin2hex(random_bytes(8));
        $this->insert('usuario',['id_usuario'=>2,'id_rol'=>1,'username'=>$tag,'email'=>$tag.'@example.invalid','activo'=>1,'creado_en'=>'2026-11-16 00:00:00','debe_cambiar_password'=>0,'password_hash'=>password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
        $this->insert('personal_voluntario',['id_usuario'=>2,'dni'=>(string)random_int(10000000,19999999),'nombre'=>$tag,'apellido'=>$tag,'telefono_whatsapp'=>(string)random_int(1000000000,1999999999),'funcion_operativa'=>'Directora','valor_hora'=>0,'activo'=>1,'pin_fichaje'=>password_hash(sprintf('%04d',random_int(0,9999)),PASSWORD_DEFAULT)]);
    }
    public static function fixture(): self { return new self(); }
    /** Only the factory that created and still owns the live isolated process can supply PDO. */
    public static function native(NativeMysqlFactory $owner):self {
        $s=(new ReflectionClass(self::class))->newInstanceWithoutConstructor();$s->db=$owner->connection();$s->owner=$owner;
        $s->db->exec('CREATE TABLE seed_run(seed_id VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,fingerprint CHAR(64) NOT NULL) ENGINE=InnoDB');
        $s->db->exec('CREATE TABLE seed_owned(seed_id VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,family VARCHAR(64) NOT NULL,entity_key VARCHAR(40) NOT NULL,row_id INT NOT NULL,PRIMARY KEY(seed_id,family,entity_key),UNIQUE(family,row_id),FOREIGN KEY(seed_id) REFERENCES seed_run(seed_id)) ENGINE=InnoDB');
        $s->db->exec("INSERT INTO rol(id_rol,nombre_rol,descripcion) VALUES(1,'SuperAdmin','Fixture'),(2,'Personal Pedagogico','Fixture')");
        $s->syntheticDirector();
        return $s;
    }
    private ?NativeMysqlFactory $owner=null;
    private function insert(string $family, array $row): int {
        // All identifiers originate in the closed contract or literals in this class, never input keys.
        $sql='INSERT INTO '.$family.' ('.implode(',',array_keys($row)).') VALUES ('.implode(',',array_fill(0,count($row),'?')).')';
        $this->db->prepare($sql)->execute(array_values($row)); return (int)$this->db->lastInsertId();
    }
    /** failAtInsert is an isolated fixture fault seam, not a CLI option. */
    public function apply(SeedManifest $manifest, ?int $failAtInsert=null): string {
        if($this->owner)$this->owner->connection();
        return $this->insertManifest($manifest,$failAtInsert);
    }
    /** Frontera existente: solo el importador que ya acreditó sus guardas delega inserción. */
    public static function insertAdditive(LocalAdditiveImporter $owner,SeedManifest $manifest): string {
        return $owner->insertUsing(static function(PDO $db) use($manifest): string {
            $s=(new ReflectionClass(self::class))->newInstanceWithoutConstructor();$s->db=$db;
            return $s->insertManifest($manifest,null,true);
        });
    }
    private function insertManifest(SeedManifest $manifest,?int $failAtInsert,bool $existingDestination=false):string {
        $d=$manifest->data; $fingerprint=$manifest->fingerprint();
        $ownsTransaction=!$this->db->inTransaction();
        if($ownsTransaction)$this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT u.activo,r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol WHERE u.id_usuario=?'); $q->execute([$d['director_id']]); $actor=$q->fetch(PDO::FETCH_ASSOC);
            $actorRole=$existingDestination?(new Usuario($this->db))->byId($d['director_id'])['role']??null:($actor['nombre_rol']??null);
            if (!$actor || (int)$actor['activo']!==1 || $actorRole!=='SuperAdmin' || !(new DirectorPolicy($this->db))->isDirector($d['director_id'])) throw new DomainException('director_conflict');
            $q=$this->db->prepare('SELECT fingerprint FROM seed_run WHERE seed_id=?'); $q->execute([$d['seed_id']]); $old=$q->fetchColumn();
            if ($old!==false) { if (!hash_equals($old,$fingerprint)) throw new DomainException('seed_conflict'); if($ownsTransaction)$this->db->commit(); return 'skipped'; }
            $this->insert('seed_run',['seed_id'=>$d['seed_id'],'fingerprint'=>$fingerprint]);
            $ids=[]; $inserted=[]; $n=0;
            foreach (SeedManifest::SHAPES as $family=>[$pk,$_]) foreach ($d['families'][$family] as $r) {
                $key=$r['key']; $row=[];
                foreach (SeedManifest::fields($family) as $field=>$type) {
                    $value=$r[$field]; $base=ltrim($type,'?');
                    if (str_starts_with($base,'@') && $value!==null) $value=$ids[substr($base,1)][$value];
                    if ($base==='role') {
                        if($existingDestination)$value=LocalAdditiveImporter::resolveRole($this->db,$value);
                        else { $q=$this->db->prepare('SELECT id_rol FROM rol WHERE nombre_rol=?'); $q->execute([$value]); $value=(int)$q->fetchColumn(); }
                    }
                    $row[$field]=$value;
                }
                if ($family==='usuario') $row['password_hash']=password_hash($d['secrets']['passwords'][$key],PASSWORD_DEFAULT);
                if ($family==='personal_voluntario') $row['pin_fichaje']=password_hash($d['secrets']['pins'][$key],PASSWORD_DEFAULT);
                if ($family==='asignacion_custodia_version') {
                    $assignment=$inserted['asignacion_sala_turno'][$r['id_asignacion']];
                    $row['posterior']=json_encode($assignment,JSON_THROW_ON_ERROR);
                }
                if (++$n===$failAtInsert) throw new RuntimeException('controlled_insert_failure');
                $id=$this->insert($family,$row); $row[$pk]=$id; $ids[$family][$key]=$id; $inserted[$family][$key]=$row;
                $this->insert('seed_owned',['seed_id'=>$d['seed_id'],'family'=>$family,'entity_key'=>$key,'row_id'=>$id]);
            }
            // One import audit, never simulated clinical/attendance application events.
            $this->insert('log_auditoria',['id_usuario'=>$d['director_id'],'accion'=>'Importar fixture','tabla_afectada'=>'seed_run','id_registro_afectado'=>null,'detalle_cambio'=>'Carga sintetica normalizada','ip_origen'=>'127.0.0.1','fecha_hora'=>$d['as_of'].' 00:00:00']);
            if($ownsTransaction)$this->db->commit(); return 'created';
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) $this->db->rollBack();
            if ($e instanceof DomainException) throw $e;
            throw new DomainException('fixture_conflict');
        }
    }
    /** Public test observation only; no secrets, fingerprints or ownership digest exposed. */
    public function snapshot(): array {
        $out=[];
        if($this->owner)$this->owner->connection();
        foreach (['rol',...array_keys(SeedManifest::SHAPES),'log_auditoria','seed_owned',...($this->owner?['asistencia_evento','poliza_seguro_version','apto_fisico','disponibilidad_auxiliar','alerta_sistema','liquidacion_jornada']:['sqlite_sequence'])] as $table) $out[$table]=$this->db->query("SELECT * FROM $table ORDER BY ".($this->owner?'1,2':'rowid'))->fetchAll(PDO::FETCH_ASSOC);
        if($this->owner)$out['native_counters']=$this->db->query("SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
        $out['seed_runs']=(int)$this->db->query('SELECT COUNT(*) FROM seed_run')->fetchColumn();
        return $out;
    }
}
