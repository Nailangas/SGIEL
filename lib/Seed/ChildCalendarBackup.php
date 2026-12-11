<?php
declare(strict_types=1);

/** Calendar-only logical export; never applies a backup. SHA-256 detects corruption, not forgery. */
final class ChildCalendarBackup
{
    private const COLUMNS = ['id','activity_date','activity','status','label','source','provisional','start_time','end_time','revision','created_by','updated_by','created_at','updated_at'];
    public function __construct(private PDO $db) {}
    private static function encode(array $value): string { return json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); }
    public function exportCalendarBackup(string $path, ?array $metadata = null): void
    {
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql') throw new RuntimeException('unsupported_database');
        try {
            $rows=$this->db->query('SELECT `'.implode('`,`',self::COLUMNS).'` FROM `child_activity_calendar` ORDER BY `id`')->fetchAll(PDO::FETCH_ASSOC);
            $payload=['format_version'=>1,'table'=>'present','columns'=>self::COLUMNS,'rows'=>$rows];
        } catch (PDOException $e) {
            if ((string)$e->getCode()!=='42S02') throw $e;
            $payload=['format_version'=>1,'table'=>'absent','columns'=>self::COLUMNS,'rows'=>[]];
        }
        if ($metadata !== null) $payload['metadata']=$metadata;
        self::validatePayload($payload);
        $bytes=self::encode(['payload'=>$payload,'sha256'=>hash('sha256',self::encode($payload))])."\n";
        $file=@fopen($path,'x');
        if ($file===false) throw new RuntimeException('backup_create_failed');
        try {
            $length=strlen($bytes); $offset=0;
            while ($offset<$length) { $n=fwrite($file,substr($bytes,$offset)); if ($n===false || $n===0) throw new RuntimeException('backup_write_failed'); $offset+=$n; }
            if (!fflush($file)) throw new RuntimeException('backup_write_failed');
        } finally { fclose($file); }
    }
    public function readValidated(string $path): array
    {
        $bytes=@file_get_contents($path); if ($bytes===false) throw new RuntimeException('backup_read_failed');
        try { $manifest=json_decode($bytes,true,512,JSON_THROW_ON_ERROR); } catch (JsonException $e) { throw new RuntimeException('invalid_backup',0,$e); }
        if (!is_array($manifest) || array_keys($manifest)!==['payload','sha256'] || !is_array($manifest['payload']) || !is_string($manifest['sha256']) || !preg_match('/^[a-f0-9]{64}$/D',$manifest['sha256'])) throw new RuntimeException('invalid_backup');
        self::validatePayload($manifest['payload']);
        if (!hash_equals($manifest['sha256'],hash('sha256',self::encode($manifest['payload'])))) throw new RuntimeException('invalid_backup');
        return $manifest['payload'];
    }
    private static function validatePayload(array $payload): void
    {
        $keys=array_keys($payload);
        if ($keys!==['format_version','table','columns','rows'] && $keys!==['format_version','table','columns','rows','metadata']) throw new RuntimeException('invalid_backup');
        if (isset($payload['metadata'])) {
            $m=$payload['metadata'];
            if (!is_array($m) || array_keys($m)!==['ddl','migration_sha256','audit'] || !is_string($m['migration_sha256']) || !preg_match('/^[a-f0-9]{64}$/D',$m['migration_sha256']) || !is_array($m['audit']) || !array_is_list($m['audit']) || ($payload['table']==='present' ? !is_string($m['ddl']) || $m['ddl']==='' : $m['ddl']!==null)) throw new RuntimeException('invalid_backup');
        } elseif (array_key_exists('metadata',$payload)) throw new RuntimeException('invalid_backup');
        if ($payload['format_version']!==1 || !in_array($payload['table'],['present','absent'],true) || $payload['columns']!==self::COLUMNS || !is_array($payload['rows']) || !array_is_list($payload['rows']) || ($payload['table']==='absent' && $payload['rows']!==[])) throw new RuntimeException('invalid_backup');
        $last=0;
        foreach ($payload['rows'] as $row) {
            if (!is_array($row) || array_keys($row)!==self::COLUMNS) throw new RuntimeException('invalid_backup');
            foreach (['id','revision','created_by','updated_by'] as $key) if ((!is_int($row[$key]) && !(is_string($row[$key]) && ctype_digit($row[$key]))) || (int)$row[$key]<1) throw new RuntimeException('invalid_backup');
            if ((int)$row['id']<=$last || !in_array($row['activity'],['school','daycare','workshop'],true) || !in_array($row['status'],['open','closed','pending'],true) || !in_array($row['provisional'],[0,1,'0','1'],true)) throw new RuntimeException('invalid_backup');
            $last=(int)$row['id'];
            foreach (['activity_date','label','source','created_at','updated_at'] as $key) if (!is_string($row[$key]) || $row[$key]==='') throw new RuntimeException('invalid_backup');
            foreach (['start_time','end_time'] as $key) if ($row[$key]!==null && !is_string($row[$key])) throw new RuntimeException('invalid_backup');
        }
    }
}
