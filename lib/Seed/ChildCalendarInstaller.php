<?php
declare(strict_types=1);

require_once __DIR__.'/ProvisionalChildCalendar.php';
require_once __DIR__.'/../../models/Usuario.php';
require_once __DIR__.'/../../models/ChildActivityCalendar.php';
require_once __DIR__.'/ChildCalendarBackup.php';

/** Read-only preparation; this service cannot install or alter a table. */
final class ChildCalendarInstaller
{
    public function __construct(private PDO $db, private string $operator = '') {}

    public function preflight(array $plan, array $evidence): array
    {
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            throw new RuntimeException('unsupported_database');
        }
        $rows = ProvisionalChildCalendar::build($plan, $evidence);
        if (count($rows) !== 636) throw new RuntimeException('invalid_manifest');
        $actor = (new Usuario($this->db))->byUsername($this->operator);
        if (!$actor || $actor['username'] !== $this->operator || (int)$actor['activo'] !== 1 || $actor['role'] !== 'SuperAdmin') {
            throw new RuntimeException('actor_not_authorized');
        }
        try {
            $columns = $this->db->query('SHOW COLUMNS FROM `child_activity_calendar`')->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if ((string)$e->getCode() !== '42S02') throw $e;
            return ['table' => 'absent', 'schema' => 'not_applicable', 'manifest_rows' => count($rows), 'conflicts' => 0];
        }
        $indexes = $this->db->query('SHOW INDEX FROM `child_activity_calendar`')->fetchAll(PDO::FETCH_ASSOC);
        $q = $this->db->prepare('SHOW TABLE STATUS WHERE Name = ?');
        $q->execute(['child_activity_calendar']);
        $status = $q->fetch(PDO::FETCH_ASSOC);
        $create = $this->db->query('SHOW CREATE TABLE `child_activity_calendar`')->fetch(PDO::FETCH_ASSOC);
        $checks = $this->db->query("SELECT tc.ENFORCED, cc.CHECK_CLAUSE FROM information_schema.TABLE_CONSTRAINTS tc LEFT JOIN information_schema.CHECK_CONSTRAINTS cc ON cc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA AND cc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME WHERE tc.CONSTRAINT_SCHEMA = DATABASE() AND tc.TABLE_NAME = 'child_activity_calendar' AND tc.CONSTRAINT_TYPE = 'CHECK'")->fetchAll(PDO::FETCH_ASSOC);
        self::verifySchema($columns, $indexes, $status, $create, $checks);
        $q = $this->db->prepare('SELECT 1 FROM `child_activity_calendar` WHERE activity_date = ? AND activity = ? LIMIT 1');
        $conflicts = 0;
        foreach ($rows as $row) {
            $q->execute([$row['date'], $row['activity']]);
            if ($q->fetchColumn() !== false) $conflicts++;
        }
        return ['table' => 'present', 'schema' => 'verified', 'manifest_rows' => count($rows), 'conflicts' => $conflicts];
    }

    public function apply(array $plan, array $evidence, string $backupPath, string $journalPath): array
    {
        $preflight=$this->preflight($plan,$evidence);
        if ($preflight['conflicts'] !== 0) throw new RuntimeException('calendar_conflicts');
        $rows=ProvisionalChildCalendar::build($plan,$evidence);
        // Bind the input to the approved fixture, not merely its row count.
        $root=dirname(__DIR__,2);
        $approvedPlan=json_decode((string)file_get_contents($root.'/tests/fixtures/garden-period-plan.json'),true,512,JSON_THROW_ON_ERROR);
        $approvedEvidence=json_decode((string)file_get_contents($root.'/tests/fixtures/garden-period-calendar.json'),true,512,JSON_THROW_ON_ERROR);
        if ($rows !== ProvisionalChildCalendar::build($approvedPlan,$approvedEvidence)) throw new RuntimeException('invalid_manifest');
        $migration=(string)file_get_contents($root.'/database/migrations/049_child_activity_calendar.sql');
        $hash=hash('sha256',$migration);
        if ($hash!=='fa4a5f54ed3bc4f3022c6192ac08014b41a135e142e8efce9de4d567dea8a2e8') throw new RuntimeException('invalid_migration');
        $ddl=$preflight['table']==='present' ? $this->db->query('SHOW CREATE TABLE `child_activity_calendar`')->fetch(PDO::FETCH_ASSOC)['Create Table'] : null;
        $audit=new LogAuditoria($this->db); $auditRows=[]; $page=1;
        do { $history=$audit->history(['entidad'=>'child_activity_calendar'],$page++,100); $auditRows=[...$auditRows,...$history['rows']]; } while (count($auditRows)<$history['total']);
        $backup=new ChildCalendarBackup($this->db);
        $backup->exportCalendarBackup($backupPath,['ddl'=>$ddl,'migration_sha256'=>$hash,'audit'=>$auditRows]);
        $saved=$backup->readValidated($backupPath);
        if ($saved['table']!==$preflight['table'] || $saved['metadata']!==['ddl'=>$ddl,'migration_sha256'=>$hash,'audit'=>$auditRows]) throw new RuntimeException('backup_verification_failed');
        $journal=@fopen($journalPath,'x');
        if ($journal===false) throw new RuntimeException('journal_create_failed');
        $count=0; $ids=[];
        try {
            if ($preflight['table']==='absent') {
                // Refuse a concurrently created table instead of IF NOT EXISTS reuse.
                $this->db->exec(str_replace('CREATE TABLE IF NOT EXISTS','CREATE TABLE',$migration));
                $check=$this->preflight($plan,$evidence);
                if ($check['table']!=='present' || $check['conflicts']!==0) throw new RuntimeException('calendar_conflicts');
            }
            $this->db->beginTransaction();
            $lock=$this->db->prepare('SELECT id_usuario FROM usuario WHERE username=? FOR UPDATE');
            $lock->execute([$this->operator]); $lock->fetchAll();
            $actor=(new Usuario($this->db))->byUsername($this->operator);
            if (!$actor || $actor['username']!==$this->operator || (int)$actor['activo']!==1 || $actor['role']!=='SuperAdmin') throw new RuntimeException('actor_not_authorized');
            $actorId=(int)$actor['id_usuario'];
            $insert=$this->db->prepare('INSERT INTO child_activity_calendar(activity_date,activity,status,label,source,provisional,start_time,end_time,revision,created_by,updated_by) VALUES(?,?,?,?,?,?,?,?,1,?,?)');
            $exists=$this->db->prepare('SELECT id FROM child_activity_calendar WHERE activity_date=? AND activity=?');
            foreach ($rows as $row) {
                $values=[$row['date'],$row['activity'],$row['status'],$row['label'],$row['source'],(int)$row['provisional'],$row['start'],$row['end']];
                $exists->execute([$values[0],$values[1]]); if ($exists->fetchColumn()!==false) throw new DomainException('already_exists');
                $insert->execute([...$values,$actorId,$actorId]);
                $id=(int)$this->db->lastInsertId(); $ids[]=$id; ++$count;
                $audit->record($actorId,'Crear','child_activity_calendar',$id,json_encode(['after'=>$values],JSON_THROW_ON_ERROR));
                $line=json_encode(['prepared'=>$count,'id'=>$id],JSON_THROW_ON_ERROR)."\n";
                if (fwrite($journal,$line)!==strlen($line)) throw new RuntimeException('journal_write_failed');
            }
            if (!fflush($journal) || !fsync($journal)) throw new RuntimeException('journal_write_failed');
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw new RuntimeException('apply_aborted reason='.$e->getMessage(),0,$e);
        } finally { fclose($journal); }
        return ['status'=>'success','committed'=>$count,'ids'=>$ids];
    }

    private static function verifySchema(array $columns, array $indexes, mixed $status, mixed $create, array $checks): void
    {
        $expected = [
            ['id','int','NO',null,'auto_increment'], ['activity_date','date','NO',null,''],
            ['activity',"enum('school','daycare','workshop')",'NO',null,''],
            ['status',"enum('open','closed','pending')",'NO',null,''],
            ['label','varchar(150)','NO',null,''], ['source','varchar(150)','NO',null,''],
            ['provisional','tinyint(1)','NO',null,''], ['start_time','time','YES',null,''],
            ['end_time','time','YES',null,''], ['revision','int','NO','1',''],
            ['created_by','int','NO',null,''], ['updated_by','int','NO',null,''],
            ['created_at','datetime','NO','CURRENT_TIMESTAMP','DEFAULT_GENERATED'],
            ['updated_at','datetime','NO','CURRENT_TIMESTAMP','DEFAULT_GENERATED'],
        ];
        $actual=[];
        foreach ($columns as $column) {
            if (!is_array($column) || count(array_intersect(['Field','Type','Null','Default','Extra'],array_keys($column)))!==5) throw new RuntimeException('metadata_unavailable');
            $actual[]=[$column['Field'],$column['Type'],$column['Null'],$column['Default'],$column['Extra']];
        }
        if ($actual!==$expected || !is_array($status) || ($status['Name']??null)!=='child_activity_calendar' || ($status['Engine']??null)!=='InnoDB') throw new RuntimeException('incompatible_schema');
        $keys=[];
        foreach ($indexes as $index) {
            if (!is_array($index) || !isset($index['Key_name'],$index['Non_unique'],$index['Seq_in_index'],$index['Column_name'],$index['Collation'],$index['Index_type'],$index['Visible']) || !array_key_exists('Sub_part',$index)) throw new RuntimeException('metadata_unavailable');
            if ($index['Sub_part']!==null || $index['Collation']!=='A' || $index['Index_type']!=='BTREE' || $index['Visible']!=='YES') throw new RuntimeException('incompatible_schema');
            $name=$index['Key_name']; $seq=(int)$index['Seq_in_index']; $unique=(int)$index['Non_unique'];
            if (isset($keys[$name]['columns'][$seq]) || (isset($keys[$name]['unique']) && $keys[$name]['unique']!==$unique)) throw new RuntimeException('incompatible_schema');
            $keys[$name]['unique']=$unique; $keys[$name]['columns'][$seq]=$index['Column_name'];
        }
        if (($keys['PRIMARY']??null)!==['unique'=>0,'columns'=>[1=>'id']]) throw new RuntimeException('incompatible_schema');
        unset($keys['PRIMARY']); $actualKeys=[];
        foreach ($keys as $key) { ksort($key['columns']); $actualKeys[]=json_encode($key); }
        $expectedKeys=array_map('json_encode',[
            ['unique'=>0,'columns'=>[1=>'activity_date',2=>'activity']],
            ['unique'=>1,'columns'=>[1=>'created_by']], ['unique'=>1,'columns'=>[1=>'updated_by']],
        ]);
        sort($actualKeys); sort($expectedKeys);
        if ($actualKeys!==$expectedKeys) throw new RuntimeException('incompatible_schema');
        $actualChecks=[];
        foreach ($checks as $check) {
            if (!isset($check['ENFORCED'],$check['CHECK_CLAUSE']) || !is_string($check['CHECK_CLAUSE'])) throw new RuntimeException('metadata_unavailable');
            if ($check['ENFORCED']!=='YES') throw new RuntimeException('incompatible_schema');
            $clause=str_replace("\\'open\\'", '__canonical_open_literal__', $check['CHECK_CLAUSE']);
            if (strpbrk($clause, "'\"\\")!==false) throw new RuntimeException('incompatible_schema');
            $actualChecks[]=str_replace('__canonical_open_literal__', "\\'open\\'", strtolower(preg_replace('/[\s`]+/', '', $clause)));
        }
        $expectedChecks=[
            '(revision>0)', '(provisionalin(0,1))',
            "(((start_timeisnull)and(end_timeisnull)and(status<>_utf8mb4\\'open\\'))or((start_timeisnotnull)and(end_timeisnotnull)and(start_time<end_time)))",
        ];
        sort($actualChecks); sort($expectedChecks);
        if ($actualChecks!==$expectedChecks) throw new RuntimeException('incompatible_schema');
        $ddl=is_array($create) ? ($create['Create Table']??null) : null;
        if (!is_string($ddl)) throw new RuntimeException('metadata_unavailable');
        foreach (['created_by','updated_by'] as $column) {
            if (!preg_match('/FOREIGN KEY \(`'.$column.'`\) REFERENCES `usuario` \(`id_usuario`\)(?: ON UPDATE RESTRICT)?(?: ON DELETE RESTRICT)?(?:[,\\n])/', $ddl)) throw new RuntimeException('incompatible_schema');
        }
    }
}
