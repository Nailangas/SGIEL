<?php
declare(strict_types=1);
/** Unforgeable live-process capability. No DSN, PDO, directory or port input API. */
final class NativeMysqlFactory
{
    public const BINARY='C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
    private string $root; private string $token; private int $port; private int $serverId;
    private mixed $process=null; private ?PDO $db=null; private int $pid=0;
    private bool $processIdentityUnproven=false;
    private function __construct(){}
    public static function environment(callable $read):array{
        $env=[];foreach(['SystemRoot','WINDIR'] as $key){$v=$read($key);if(!is_string($v)||!preg_match('~^[A-Za-z]:[\\\\/]~',$v)||str_contains($v,"\0"))throw new InvalidArgumentException('native_environment');$env[$key]=$v;}return $env;
    }
    public static function command(string $root,array $extra):array{
        return [self::BINARY,'--no-defaults','--basedir='.dirname(dirname(self::BINARY)),'--datadir='.$root.'/data','--tmpdir='.$root.'/tmp',...$extra];
    }
    /** Windows monitor forks the server; retain the actual server handle instead. */
    public static function serverCommand(string $root,array $extra,string $osFamily=PHP_OS_FAMILY):array{
        return self::command($root,$osFamily==='Windows'?['--no-monitor',...$extra]:$extra);
    }
    public static function identity(array $id,int $port,string $root,int $server):void{
        $norm=static fn($s)=>strtolower(rtrim(str_replace('\\','/',(string)$s),'/'));
        if($port<1024||$port>65535||$port===3306||$norm($id['dir']??'')!==$norm($root.'/data')||($id['version']??'')!=='8.4.3'||(int)($id['port']??0)!==$port||$norm($id['pid']??'')!==$norm($root.'/owned.pid')||(int)($id['server']??0)!==$server)throw new RuntimeException('native_identity');
    }
    private function processGuard():void{
        $status=is_resource($this->process)?proc_get_status($this->process):null;
        $rootSafe=!is_link($this->root);$owner=$this->root.'/owner';$pidFile=$this->root.'/owned.pid';
        $ownerMatches=$rootSafe&&is_file($owner)&&!is_link($owner)&&hash_equals($this->token,(string)file_get_contents($owner));
        $pidSafe=$rootSafe&&is_file($pidFile)&&!is_link($pidFile);
        $pidText=$pidSafe?trim((string)file_get_contents($pidFile)):'';
        $pidValid=preg_match('/^[1-9][0-9]*$/D',$pidText)===1;
        if(!$status||!$status['running']||$status['pid']!==$this->pid||!$ownerMatches||!$pidSafe||!$pidValid||(int)$pidText!==$this->pid){
            $this->processIdentityUnproven=true;
            echo 'PROCESS_IDENTITY running='.(int)($status['running']??false).' handle_pid='.(int)($status['pid']??0).' expected_pid='.$this->pid.' root_safe='.(int)$rootSafe.' owner_matches='.(int)$ownerMatches.' pid_safe='.(int)$pidSafe.' pid_valid='.(int)$pidValid.' file_pid='.($pidValid?(int)$pidText:0)."\n";
            throw new RuntimeException('native_process_identity');
        }
    }
    public function connection():PDO{
        $this->processGuard();if(!$this->db)throw new RuntimeException('native_closed');
        self::identity($this->db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC),$this->port,$this->root,$this->serverId);return $this->db;
    }
    /** Fixed canonical schema only, never caller SQL. No migration applied twice. */
    private function schema():void{
        $db=$this->connection();$db->exec('CREATE DATABASE seed_fixture CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');$db->exec('USE seed_fixture');
        $path=dirname(__DIR__,2).'/database/schema.sql';if(is_link($path))throw new RuntimeException('native_schema');
        $pending='';$delimiter=';';foreach(explode("\n",(string)file_get_contents($path)) as $line){
            if(preg_match('/^DELIMITER (\S+)\r?$/',$line,$m)){if(trim($pending)!=='')throw new RuntimeException('native_schema');$delimiter=$m[1];continue;}
            if($pending===''&&(trim($line)===''||str_starts_with(ltrim($line),'--')))continue;
            $pending.=$line."\n";if(str_ends_with(rtrim($pending),$delimiter)){$db->exec(substr(rtrim($pending),0,-strlen($delimiter)));$pending='';}
        }
        if(trim($pending)!==''||(int)$db->query('SELECT @@foreign_key_checks')->fetchColumn()!==1)throw new RuntimeException('native_schema');
        $db->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    }
    /** Empty fixed fixture for the separately authorized payment proof. */
    private function minimalSchema():void{
        $db=$this->connection();
        $db->exec('CREATE DATABASE seed_fixture CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');
        $db->exec('USE seed_fixture');
        $db->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    }
    private function spawn(array $extra,string $label,array $env):mixed{
        $command=$label==='server'?self::serverCommand($this->root,$extra):self::command($this->root,$extra);
        $p=proc_open($command,[['pipe','r'],['file',$this->root.'/'.$label.'.stdout','w'],['file',$this->root.'/'.$label.'.stderr','w']],$pipes,dirname(dirname(self::BINARY)),$env,['bypass_shell'=>true]);if(!is_resource($p))throw new RuntimeException('native_spawn');fclose($pipes[0]);return $p;
    }
    /** Parent-only opt-in entry. Missing prerequisites create no process or directory. */
    public static function run(callable $proof):void{self::runOwned($proof,false);}
    public static function runMinimal(callable $proof):void{self::runOwned($proof,true);}
    private static function runOwned(callable $proof,bool $minimal):void{
        if(PHP_OS_FAMILY!=='Windows'||!extension_loaded('pdo_mysql')||!is_file(self::BINARY)||is_link(self::BINARY))throw new RuntimeException('native_prerequisite');
        $env=self::environment(static fn($k)=>getenv($k));$self=new self();
        if($minimal){
            $base=sys_get_temp_dir();$canonical=realpath($base);
            if(!is_dir($base)||is_link($base)||$canonical===false)throw new RuntimeException('native_storage');
            $storage=str_replace('\\','/',$canonical);
        }else{
            $repo=str_replace('\\','/',(string)realpath(dirname(__DIR__,2)));$storage=$repo.'/storage';
            if(!is_dir($storage)||is_link($storage)||str_replace('\\','/',(string)realpath($storage))!==$storage)throw new RuntimeException('native_storage');
        }
        $self->token=bin2hex(random_bytes(24));$self->root=$storage.'/seed-native-'.bin2hex(random_bytes(12));$self->serverId=random_int(100000,2000000000);
        if(!mkdir($self->root,0700))throw new RuntimeException('native_root');
        try{
            file_put_contents($self->root.'/owner',$self->token);mkdir($self->root.'/data',0700);mkdir($self->root.'/tmp',0700);
            echo "OWNED_ROOT_CREATED yes\n";
            $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);if(!$socket)throw new RuntimeException('native_port');$address=stream_socket_get_name($socket,false);$self->port=(int)substr($address,strrpos($address,':')+1);fclose($socket);
            if($self->port<1024||$self->port===3306)throw new RuntimeException('native_port');
            $self->process=$self->spawn(['--initialize-insecure'],'init',$env);$self->pid=proc_get_status($self->process)['pid'];$deadline=microtime(true)+20;
            do{$status=proc_get_status($self->process);if(!$status['running'])break;usleep(50000);}while(microtime(true)<$deadline);
            if($status['running'])throw new RuntimeException('native_initialize_timeout');$code=$status['exitcode'];proc_close($self->process);$self->process=null;if($code!==0)throw new RuntimeException('native_initialize');
            $self->process=$self->spawn(['--bind-address=127.0.0.1','--port='.$self->port,'--mysqlx=OFF','--server-id='.$self->serverId,'--pid-file='.$self->root.'/owned.pid','--log-error='.$self->root.'/server.log'],'server',$env);$self->pid=proc_get_status($self->process)['pid'];
            $deadline=microtime(true)+20;do{
                if(!proc_get_status($self->process)['running'])throw new RuntimeException('native_startup');
                if(is_file($self->root.'/owned.pid')){
                    $self->processGuard();try{$self->db=new PDO('mysql:host=127.0.0.1;port='.$self->port.';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>1]);break;}catch(PDOException){}
                }usleep(50000);
            }while(microtime(true)<$deadline);
            $self->connection();echo "OWNED_IDENTITY yes\n";$minimal?$self->minimalSchema():$self->schema();$proof($self);
        }finally{$self->close();}
    }
    private function close():void{
        $stopped=true;
        if(is_resource($this->process)){
            $status=proc_get_status($this->process);
            if($status['running']){
                try{$this->connection()->exec('SHUTDOWN');}catch(Throwable){echo "SHUTDOWN_SQL unavailable\n";}
                $deadline=microtime(true)+5;do{$status=proc_get_status($this->process);if(!$status['running'])break;usleep(50000);}while(microtime(true)<$deadline);
                // Only our retained process handle, never a global PID/service kill.
                if($status['running']&&$status['pid']===$this->pid){proc_terminate($this->process);usleep(100000);$status=proc_get_status($this->process);}
            }$stopped=!$status['running'];if($stopped)proc_close($this->process);
        }$this->db=null;
        // A stopped launcher does not prove that a different PID in owned.pid stopped.
        $stopped=$stopped&&!$this->processIdentityUnproven;
        echo 'OWNED_PROCESS_STOPPED '.($stopped?'yes':'no')."\n";
        // Never print raw MySQL logs, exception messages, paths or SQL/data.
        foreach(['init.stdout','init.stderr','server.stdout','server.stderr','server.log'] as $file){$p=$this->root.'/'.$file;echo 'LOG '.$file.' '.(is_file($p)&&!is_link($p)?'captured_redacted':'absent')."\n";}
        if(!$stopped||is_link($this->root)||is_link($this->root.'/owner')||!is_file($this->root.'/owner')||!hash_equals($this->token,(string)file_get_contents($this->root.'/owner')))throw new RuntimeException('native_residual');
        $items=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
        foreach($items as $item)if($item->isLink()||!str_starts_with((string)$item->getRealPath(),(string)realpath($this->root).DIRECTORY_SEPARATOR))throw new RuntimeException('native_cleanup_guard');
        // Keep the capability until every other file has actually been removed.
        $owner=$this->root.'/owner';
        foreach($items as $item){
            if($item->getPathname()===$owner||str_replace('\\','/',$item->getPathname())===$owner)continue;
            $removed=$item->isDir()?@rmdir($item->getPathname()):@unlink($item->getPathname());
            if(!$removed)throw new RuntimeException('native_residual');
        }
        if(!@unlink($owner))throw new RuntimeException('native_residual');
        if(!@rmdir($this->root)){
            // Root removal failed: restore ownership rather than leave unowned residue.
            file_put_contents($owner,$this->token);
            throw new RuntimeException('native_residual');
        }
        echo "OWNED_CLEANUP yes\n";
    }
}
