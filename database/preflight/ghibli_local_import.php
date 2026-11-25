<?php
declare(strict_types=1);
/** Recibo autenticado: el operador T2 debe acreditar backup y restauración antes de firmarlo. */
final class GhibliLocalPreflight
{
    /** Digest portable de contenido/esquema/contadores; identidad se vincula por separado. */
    public static function snapshot(PDO $db):string {
        $driver=$db->getAttribute(PDO::ATTR_DRIVER_NAME);$state=[];
        if($driver==='sqlite'){
            $tables=$db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
        }elseif($driver==='mysql'){
            $tables=$db->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(PDO::FETCH_COLUMN);
            sort($tables);
            $state['counters']=$db->query('SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() ORDER BY TABLE_NAME')->fetchAll(PDO::FETCH_NUM);
        }else throw new DomainException('preflight_required');
        foreach($tables as $table){
            if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D',$table))throw new DomainException('preflight_required');
            if($driver==='mysql'){
                $ddl=$db->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM);
                $state['schema'][$table]=$ddl[1];
            }
            $rows=$db->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC);
            $encoded=array_map(static fn($r)=>json_encode($r,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE),$rows);sort($encoded);
            $state['tables'][$table]=$encoded;
        }
        if($driver==='mysql')$state['triggers']=$db->query('SELECT TRIGGER_NAME,ACTION_TIMING,EVENT_MANIPULATION,EVENT_OBJECT_TABLE,ACTION_STATEMENT FROM information_schema.triggers WHERE trigger_schema=DATABASE() ORDER BY TRIGGER_NAME')->fetchAll(PDO::FETCH_NUM);
        return hash('sha256',serialize($state));
    }
    public static function target(PDO $db):string {
        if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite')return 'synthetic-local';
        if($db->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql')throw new DomainException('preflight_required');
        $identity=$db->query('SELECT DATABASE(),@@hostname,@@port,@@server_uuid')->fetch(PDO::FETCH_NUM);
        return 'mysql:'.hash('sha256',json_encode($identity,JSON_THROW_ON_ERROR));
    }
    public static function attest(string $target,string $snapshot,string $backupSha256,string $restoredSnapshot,int $now,string $key):array {
        if(strlen($key)<32||$target===''||!preg_match('/^[a-f0-9]{64}$/D',$backupSha256)||!preg_match('/^[a-f0-9]{64}$/D',$snapshot)||!hash_equals($snapshot,$restoredSnapshot))throw new DomainException('preflight_required');
        $r=['version'=>1,'target'=>$target,'snapshot'=>$snapshot,'backup_sha256'=>$backupSha256,'restored_snapshot'=>$restoredSnapshot,'verified_at'=>$now];
        $r['signature']=hash_hmac('sha256',json_encode($r,JSON_THROW_ON_ERROR),$key);return $r;
    }
    public static function verify(array $receipt,string $target,string $snapshot,int $now,string $key):void {
        try{
            if(array_keys($receipt)!==['version','target','snapshot','backup_sha256','restored_snapshot','verified_at','signature']||!is_int($receipt['verified_at'])||$receipt['version']!==1||$receipt['target']!==$target||$receipt['snapshot']!==$snapshot||$now<$receipt['verified_at']||$now-$receipt['verified_at']>900)throw new DomainException();
            $expected=self::attest($target,$snapshot,$receipt['backup_sha256'],$receipt['restored_snapshot'],$receipt['verified_at'],$key);
            if(!is_string($receipt['signature'])||!hash_equals($expected['signature'],$receipt['signature']))throw new DomainException();
        }catch(Throwable){throw new DomainException('preflight_required');}
    }
}
