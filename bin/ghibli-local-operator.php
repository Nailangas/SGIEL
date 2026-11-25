<?php
declare(strict_types=1);
require_once __DIR__.'/../database/preflight/ghibli_local_import.php';
final class GhibliOperatorFlow {
    public function __construct(private Closure $step) {}
    public function run(string $phase):void {
        if(!in_array($phase,['backup','align'],true))throw new RuntimeException('phase');
        ($this->step)('guard');($this->step)('recover');
        if($phase==='align'){($this->step)('guard');($this->step)('ddl');($this->step)('recover');}
        ($this->step)('publish');
    }
}
/** Bounded parser for the two read-only migration sources, not arbitrary SQL. */
function ghibliStatements(string $sql):array {
    $delimiter=';';$buffer='';$out=[];
    foreach(explode("\n",str_replace("\r\n","\n",$sql)) as $line){
        if(preg_match('/^\s*--/',$line)||trim($line)==='')continue;
        if(preg_match('/^DELIMITER (\S+)$/',trim($line),$m)){
            if(trim($buffer)!=='')throw new RuntimeException('migration_parse');$delimiter=$m[1];continue;
        }
        $buffer.=$line."\n";
        if(str_ends_with(rtrim($buffer),$delimiter)){$out[]=trim(substr(rtrim($buffer),0,-strlen($delimiter)));$buffer='';}
    }
    if(trim($buffer)!=='')throw new RuntimeException('migration_parse');return $out;
}
function ghibliSupervisorScript(int $milliseconds=280000):string {
    if($milliseconds<100||$milliseconds>280000)throw new InvalidArgumentException('supervisor_limit');
    $script= <<<'PS'
$ErrorActionPreference='Stop'
try {
Add-Type -TypeDefinition @'
using System;
using System.Runtime.InteropServices;
public static class GhibliJob {
 [StructLayout(LayoutKind.Sequential)] public struct Basic {public long PerProcess,PerJob;public uint Flags;public UIntPtr Min,Max;public uint Active;public UIntPtr Affinity;public uint Priority,Scheduling;}
 [StructLayout(LayoutKind.Sequential)] public struct IO {public ulong ReadOps,WriteOps,OtherOps,ReadBytes,WriteBytes,OtherBytes;}
 [StructLayout(LayoutKind.Sequential)] public struct Extended {public Basic Basic;public IO IO;public UIntPtr ProcessMemory,JobMemory,PeakProcess,PeakJob;}
 [DllImport("kernel32.dll",CharSet=CharSet.Unicode)] public static extern IntPtr CreateJobObject(IntPtr a,string n);
 [DllImport("kernel32.dll")] public static extern bool SetInformationJobObject(IntPtr j,int c,ref Extended x,uint s);
 [DllImport("kernel32.dll")] public static extern bool AssignProcessToJobObject(IntPtr j,IntPtr p);
 [DllImport("kernel32.dll")] public static extern IntPtr OpenProcess(uint a,bool i,int p);
 [DllImport("kernel32.dll")] public static extern bool CloseHandle(IntPtr h);
}
'@
$j=[GhibliJob]::CreateJobObject([IntPtr]::Zero,$null)
if($j -eq [IntPtr]::Zero){throw 'job'}
try {
 $x=New-Object GhibliJob+Extended;$x.Basic.Flags=0x2000
 if(![GhibliJob]::SetInformationJobObject($j,9,[ref]$x,[Runtime.InteropServices.Marshal]::SizeOf($x))){throw 'limits'}
 $p=[GhibliJob]::OpenProcess(0x501,$false,[int]$env:GHIBLI_PARENT)
 if($p -eq [IntPtr]::Zero){throw 'process'}
 try {if(![GhibliJob]::AssignProcessToJobObject($j,$p)){throw 'assign'}} finally {[void][GhibliJob]::CloseHandle($p)}
 [Console]::Out.WriteLine('READY');[Console]::Out.Flush()
 $parent=[Diagnostics.Process]::GetProcessById([int]$env:GHIBLI_PARENT)
 $read=[Console]::In.ReadLineAsync();$clock=[Diagnostics.Stopwatch]::StartNew()
 while(!$parent.HasExited -and $clock.ElapsedMilliseconds -lt 280000){
  if($read.IsCompleted){
   if($read.Result -eq 'DONE'){$x.Basic.Flags=0;if(![GhibliJob]::SetInformationJobObject($j,9,[ref]$x,[Runtime.InteropServices.Marshal]::SizeOf($x))){throw 'disarm'}}
   break
  };Start-Sleep -Milliseconds 20
 }
} finally {[void][GhibliJob]::CloseHandle($j)}
} catch {[Console]::Error.WriteLine('supervisor_failed');exit 2}
PS;
    return str_replace('280000',(string)$milliseconds,$script);
}
/** Process-wide containment established BEFORE config or any runtime state. */
function ghibliSupervise(int $milliseconds=280000):mixed {
    if(PHP_OS_FAMILY!=='Windows')throw new RuntimeException('supervisor_platform');
    $root=getenv('SystemRoot');if(!is_string($root)||!preg_match('~^[A-Za-z]:[\\\\/]~',$root))throw new RuntimeException('supervisor_environment');
    $env=['SystemRoot'=>$root,'WINDIR'=>$root,'GHIBLI_PARENT'=>(string)getmypid()];
    $p=proc_open([$root.'/System32/WindowsPowerShell/v1.0/powershell.exe','-NoLogo','-NoProfile','-NonInteractive','-EncodedCommand',base64_encode(iconv('UTF-8','UTF-16LE',ghibliSupervisorScript($milliseconds)))],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,$env,['bypass_shell'=>true]);
    if(!is_resource($p))throw new RuntimeException('supervisor_spawn');stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);
    $until=microtime(true)+8;$out='';
    do{$out.=stream_get_contents($pipes[1]);if($out==="READY\r\n"||$out==="READY\n")return [$p,$pipes];if(!proc_get_status($p)['running'])break;usleep(10000);}while(microtime(true)<$until);
    proc_terminate($p);foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($p);throw new RuntimeException('supervisor_handshake');
}
function ghibliDumpGuard(string $sql,string $database):void {
    // Generated by our fixed --no-defaults mysqldump argv, restored only into an
    // empty owned server. Lex strings/comments before checking executable tokens.
    $plain=ghibliSqlTokens($sql);
    if(preg_match('/\\\\|\b(?:OUTFILE|INFILE|LOAD|GRANT|SOURCE|SYSTEM|CONNECT|INSTALL|UNINSTALL|SONAME|SHUTDOWN|USE|DATABASE|EVENT|DIRECTORY|TABLESPACE|FEDERATED|CONNECTION)\b/i',$plain))throw new RuntimeException('dump_scope');
    // Quoted identifiers become ID; decimals are not qualified identifiers.
    if(preg_match('/(?:\b[A-Za-z_][A-Za-z0-9_]*|ID)\s*\.\s*(?:[A-Za-z_]|ID|\*)/',$plain))throw new RuntimeException('dump_qualifier');
    $delimiter=';';$buffer='';$statements=[];
    foreach(explode("\n",$plain) as $line){
        if(preg_match('/^\s*DELIMITER\s+(;;|;)\s*$/iD',$line,$m)){if(trim($buffer)!=='')throw new RuntimeException('dump_delimiter');$delimiter=$m[1];continue;}
        $buffer.=$line."\n";
        while(($end=strpos($buffer,$delimiter))!==false){$s=trim(substr($buffer,0,$end));if($s!=='')$statements[]=$s;$buffer=substr($buffer,$end+strlen($delimiter));}
    }
    if(trim($buffer)!==''||!$statements)throw new RuntimeException('dump_incomplete');
    // Each top-level statement is a fixed mysqldump family. Semicolons in quoted
    // values cannot introduce statements; trigger bodies use explicit ;; delimiter.
    foreach($statements as $s){
        $s=preg_replace('/\s+/',' ',trim($s));
        if(!preg_match('/^(?:SET\s+(?:@|NAMES\b|(?:character_set_client|character_set_results|collation_connection|SQL_MODE|TIME_ZONE|UNIQUE_CHECKS|FOREIGN_KEY_CHECKS|SQL_NOTES)\b)|CREATE\s+(?:TABLE\s+ID\s*\(|(?:DEFINER\s*=\s*ID\s*@\s*ID\s+)?(?:PROCEDURE\s+ID\s*\(|TRIGGER\s+ID\s+))|INSERT\s+INTO\s+ID\s+VALUES\s*\(|LOCK\s+TABLES\s+ID\s+WRITE|UNLOCK\s+TABLES$|ALTER\s+TABLE\s+ID\s+(?:DISABLE|ENABLE)\s+KEYS$|DROP\s+PROCEDURE\s+IF\s+EXISTS\s+ID$)/i',$s))throw new RuntimeException('dump_grammar_unsupported');
    }
}
/** Preserve token structure, replacing only strings/identifiers, expanding version comments. */
function ghibliSqlTokens(string $sql):string {
    $out='';$n=strlen($sql);
    for($i=0;$i<$n;$i++){
        $c=$sql[$i];$next=$sql[$i+1]??'';
        if($c==="'"||$c==='"'||$c==='`'){
            $quote=$c;$closed=false;
            while(++$i<$n){$v=$sql[$i];if($v==='\\'&&$quote!=='`'){++$i;continue;}if($v===$quote){if(($sql[$i+1]??'')===$quote){++$i;continue;}$closed=true;break;}}
            if(!$closed)throw new RuntimeException('dump_quote');$out.=$quote==='`'?' ID ':" 'value' ";continue;
        }
        if($c==='#'||($c==='-'&&$next==='-'&&isset($sql[$i+2])&&ord($sql[$i+2])<=32)){$end=strpos($sql,"\n",$i);$i=$end===false?$n:$end;$out.="\n";continue;}
        if($c==='/'&&$next==='*'){$end=strpos($sql,'*/',$i+2);if($end===false)throw new RuntimeException('dump_comment');$body=substr($sql,$i+2,$end-$i-2);if(str_starts_with($body,'!'))$out.=' '.ghibliSqlTokens(preg_replace('/^!\d{5,6}\s*/','',$body)).' ';$i=$end+1;continue;}
        $out.=$c;
    }return $out;
}
final class GhibliOperator {
    private const BIN='C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/';
    private float $deadline;private string $stage='prerequisites';private string $root;private string $run;
    private array $env;private array $c;private PDO $db;private mixed $server=null;private ?PDO $isolated=null;
    private int $pid=0;private int $port=0;private int $serverId=0;private string $token='';
    private array $proof=[];private array $hashes=[];private string $key='';private bool $ddlStarted=false;
    private static bool $contained=false;
    public static function contained():void {self::$contained=true;}
    public function stage():string{return $this->stage;}
    private function tick(string $stage):void {$this->stage=$stage;if(microtime(true)>$this->deadline)throw new RuntimeException('deadline');}
    private function process(array $args,array $descriptors,array $env):array {
        $this->tick($this->stage);$p=proc_open($args,$descriptors,$pipes,null,$env,['bypass_shell'=>true]);
        if(!is_resource($p))throw new RuntimeException('spawn');
        foreach($pipes as $i=>$pipe){if($i===0)fclose($pipe);else stream_set_blocking($pipe,false);}
        $output='';$diagnostic='';
        try{do{
            foreach($pipes as $i=>$pipe)if($i>0){$chunk=stream_get_contents($pipe);if($chunk===false)throw new RuntimeException('pipe');if($i===1)$output.=$chunk;else $diagnostic.=$chunk;}
            if(strlen($output)>65536||strlen($diagnostic)>65536)throw new RuntimeException('diagnostic_size');
            $status=proc_get_status($p);if(!$status['running'])break;
            $this->tick($this->stage);usleep(10000);
        }while(true);
        foreach($pipes as $i=>$pipe)if($i>0){$chunk=stream_get_contents($pipe);if($i===1)$output.=$chunk;else $diagnostic.=$chunk;}
        if($status['exitcode']!==0||$diagnostic!=='')throw new RuntimeException('child_failed');return [$output,$status['exitcode']];
        }finally{
            $s=proc_get_status($p);if($s['running'])proc_terminate($p);
            foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($p);
        }
    }
    private function ps(string $script,string $path):string {
        $env=$this->env;$env['GHIBLI_PATH']=$path;
        [$out]=$this->process([$this->env['SystemRoot'].'/System32/WindowsPowerShell/v1.0/powershell.exe','-NoLogo','-NoProfile','-NonInteractive','-EncodedCommand',base64_encode(iconv('UTF-8','UTF-16LE',"$".'ErrorActionPreference=\'Stop\';'.$script))],[['pipe','r'],['pipe','w'],['pipe','w']],$env);return trim($out);
    }
    private function safePath(string $path):void {
        $this->ps('$p=Get-Item -LiteralPath $env:GHIBLI_PATH -Force; while($null -ne $p){if(($p.Attributes -band [IO.FileAttributes]::ReparsePoint) -ne 0){throw "reparse"};$p=$p.Parent}', $path);
    }
    private function protect(string $path):void {
        $this->safePath($path);
        $this->ps('$sid=[Security.Principal.WindowsIdentity]::GetCurrent().User; $item=Get-Item -LiteralPath $env:GHIBLI_PATH -Force; $a=Get-Acl -LiteralPath $env:GHIBLI_PATH; if($a.Owner -ne $sid.Value -and ([Security.Principal.NTAccount]$a.Owner).Translate([Security.Principal.SecurityIdentifier]).Value -ne $sid.Value){throw "owner"}; $a.SetAccessRuleProtection($true,$false); foreach($r in @($a.Access)){$a.RemoveAccessRuleSpecific($r)}; $inherit=if($item.PSIsContainer){[Security.AccessControl.InheritanceFlags]"ContainerInherit,ObjectInherit"}else{[Security.AccessControl.InheritanceFlags]::None}; $r=[Security.AccessControl.FileSystemAccessRule]::new($sid,[Security.AccessControl.FileSystemRights]::FullControl,$inherit,[Security.AccessControl.PropagationFlags]::None,[Security.AccessControl.AccessControlType]::Allow); $a.AddAccessRule($r);Set-Acl -LiteralPath $env:GHIBLI_PATH -AclObject $a; $v=Get-Acl -LiteralPath $env:GHIBLI_PATH;if(!$v.AreAccessRulesProtected){throw "inheritance"};foreach($r in $v.Access){if($r.IdentityReference.Translate([Security.Principal.SecurityIdentifier]).Value -ne $sid.Value -or $r.AccessControlType -ne "Allow"){throw "foreign_access"}};if(@($v.Access).Count -ne 1 -or ($v.Access[0].FileSystemRights -band [Security.AccessControl.FileSystemRights]::FullControl) -ne [Security.AccessControl.FileSystemRights]::FullControl){throw "rights"}', $path);
    }
    private function directory(string $path):void {
        if(!file_exists($path)&&!mkdir($path,0700))throw new RuntimeException('mkdir');
        if(!is_dir($path))throw new RuntimeException('directory');$this->protect($path);
    }
    private function write(string $path,string $data,bool $existing=false):void {
        if(file_exists($path)){if(!$existing)throw new RuntimeException('collision');$this->protect($path);}
        else {$h=fopen($path,'x');if(!$h)throw new RuntimeException('create');fclose($h);$this->protect($path);}
        if(file_put_contents($path,$data)!==strlen($data))throw new RuntimeException('write');
    }
    public function __construct(){
        if(!self::$contained)throw new RuntimeException('supervisor_required');
        $this->deadline=microtime(true)+285;
        if(PHP_OS_FAMILY!=='Windows'||!extension_loaded('pdo_mysql'))throw new RuntimeException('platform');
        $this->env=[];foreach(['SystemRoot','WINDIR'] as $name){$v=getenv($name);if(!is_string($v)||!preg_match('~^[A-Za-z]:[\\/]~',$v))throw new RuntimeException('environment');$this->env[$name]=$v;}
        foreach(['mysql.exe','mysqldump.exe','mysqld.exe'] as $file)if(!is_file(self::BIN.$file)||is_link(self::BIN.$file))throw new RuntimeException('binary');
        $base=str_replace('\\','/',(string)realpath(dirname(__DIR__)));$this->safePath($base.'/storage');
        $this->root=$base.'/storage/ghibli-local-import';$this->directory($this->root);
        foreach(['backup','restore'] as $dir)$this->directory($this->root.'/'.$dir);
        $this->tick('configuration');
        // Contract D: intentional boundary duplication, identical precedence/defaults.
        $path=$base.'/config/local.php';$local=is_file($path)?require $path:[];
        if(!is_array($local))throw new RuntimeException('configuration');
        $get=static function(string $k,string $default='')use($local):string{$v=getenv($k);return $v!==false?$v:(string)($local[$k]??$default);};
        $this->c=['host'=>$get('SGIEL_DB_HOST','127.0.0.1'),'port'=>$get('SGIEL_DB_PORT','3306'),'database'=>$get('SGIEL_DB_NAME','SGIEL'),'user'=>$get('SGIEL_DB_USER'),'password'=>$get('SGIEL_DB_PASSWORD')];
        $c=$this->c;
        if($c['host']!=='127.0.0.1'||!ctype_digit($c['port'])||(int)$c['port']<1||(int)$c['port']>65535||!preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/D',$c['database'])||trim($c['user'])===''||strtolower(trim($c['user']))==='root'||$c['password']==='')throw new RuntimeException('configuration');
        $this->tick('target_connection');$this->db=$this->connect((int)$c['port'],$c['database'],$c['user'],$c['password']);
        if(strtolower(explode('@',(string)$this->db->query('SELECT CURRENT_USER()')->fetchColumn())[0])==='root')throw new RuntimeException('dedicated_account');
        $this->db->exec('SET SESSION lock_wait_timeout=5');$this->db->exec('SET SESSION innodb_lock_wait_timeout=5');$this->db->exec('SET SESSION MAX_EXECUTION_TIME=10000');
        foreach(['018_matricula_motivo_baja.sql','021_asignacion_custodia_versiones.sql'] as $file){$p=$base.'/database/migrations/'.$file;$this->safePath($p);$this->hashes[$file]=hash_file('sha256',$p);}
        $key=$this->root.'/verification.key';
        if(!file_exists($key))$this->write($key,random_bytes(32));else $this->protect($key);
        $this->key=(string)file_get_contents($key);if(strlen($this->key)!==32)throw new RuntimeException('key');
    }
    private function connect(int $port,string $schema,string $user,string $password):PDO {
        return new PDO('mysql:host=127.0.0.1;port='.$port.';'.($schema!==''?'dbname='.$schema.';':'').'charset=utf8mb4',$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>2]);
    }
    private function guard():void {
        $this->tick('target_guard');
        if($this->db->query('SELECT VERSION()')->fetchColumn()!=='8.4.3')throw new RuntimeException('version');
        // PROCESS visibility is mandatory, not a possibly filtered empty result.
        $grants=implode("\n",$this->db->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN));
        if(!preg_match('/GRANT (?:ALL PRIVILEGES|[^\n]*\bPROCESS\b[^\n]*) ON \*\.\*/',$grants))throw new RuntimeException('process_visibility');
        if((int)$this->db->query('SELECT COUNT(*) FROM information_schema.processlist WHERE ID<>CONNECTION_ID() AND USER<>\'event_scheduler\'')->fetchColumn()!==0)throw new RuntimeException('exclusive_window');
        if((int)$this->db->query('SELECT COUNT(*) FROM information_schema.innodb_trx')->fetchColumn()!==0)throw new RuntimeException('active_transactions');
        $this->routines($this->db);
        if((int)$this->db->query('SELECT COUNT(*) FROM information_schema.events WHERE EVENT_SCHEMA=DATABASE()')->fetchColumn()!==0)throw new RuntimeException('unsupported_events');
        if((int)$this->db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND (TABLE_TYPE<>'BASE TABLE' OR ENGINE<>'InnoDB')")->fetchColumn()!==0)throw new RuntimeException('unsupported_table');
    }
    /** Additional routine evidence: shared snapshot intentionally remains frozen. */
    private function routines(PDO $db):array {
        $names=$db->query('SELECT ROUTINE_NAME,ROUTINE_TYPE,ROUTINE_DEFINITION FROM information_schema.routines WHERE ROUTINE_SCHEMA=DATABASE() ORDER BY ROUTINE_NAME')->fetchAll();
        if(!$names)return [];
        if(count($names)!==1||$names[0]['ROUTINE_NAME']!=='sgiel_migrate_018'||$names[0]['ROUTINE_TYPE']!=='PROCEDURE')throw new RuntimeException('unexpected_routine');
        $parts=ghibliStatements((string)file_get_contents(dirname(__DIR__).'/database/migrations/018_matricula_motivo_baja.sql'));
        $body=substr($parts[1],strpos($parts[1],'BEGIN'));
        if($names[0]['ROUTINE_DEFINITION']!==$body)throw new RuntimeException('routine_definition_not_exact');
        // SHOW CREATE includes SQL mode, definer, charset and database collation.
        return $db->query('SHOW CREATE PROCEDURE sgiel_migrate_018')->fetch(PDO::FETCH_ASSOC);
    }
    private function ownership():void {
        $this->safePath($this->run);$s=proc_get_status($this->server);$p=$this->run.'/owned.pid';
        if(!$s['running']||$s['pid']!==$this->pid||!is_file($p)||is_link($p)||trim((string)file_get_contents($p))!==(string)$this->pid||!hash_equals($this->token,(string)file_get_contents($this->run.'/owner')))throw new RuntimeException('owned_process');
    }
    private function serverIdentity():void {
        $this->ownership();$id=$this->isolated->query('SELECT @@datadir dir,@@port port,@@pid_file pid,@@server_id server,@@event_scheduler events,@@server_uuid uuid,VERSION() version')->fetch();
        $norm=static fn($s)=>strtolower(rtrim(str_replace('\\','/',$s),'/'));
        if($norm($id['dir'])!==$norm($this->run.'/data')||$norm($id['pid'])!==$norm($this->run.'/owned.pid')||(int)$id['port']!==$this->port||(int)$id['server']!==$this->serverId||$id['events']!=='OFF'||$id['version']!=='8.4.3'||$id['uuid']===$this->db->query('SELECT @@server_uuid')->fetchColumn())throw new RuntimeException('isolated_identity');
    }
    private function start():void {
        $this->tick('isolated_initialize');$this->run=$this->root.'/restore/'.gmdate('YmdHis').'_'.bin2hex(random_bytes(8));$this->directory($this->run);
        $this->token=bin2hex(random_bytes(32));$this->write($this->run.'/owner',$this->token);
        foreach(['data','tmp'] as $dir)$this->directory($this->run.'/'.$dir);
        $common=[self::BIN.'mysqld.exe','--no-defaults','--basedir='.dirname(rtrim(self::BIN,'/')),'--datadir='.$this->run.'/data','--tmpdir='.$this->run.'/tmp'];
        $this->process([...$common,'--initialize-insecure'],[['pipe','r'],['file',$this->run.'/init.out','w'],['file',$this->run.'/init.err','w']],$this->env);
        $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$err);if(!$socket)throw new RuntimeException('port');$address=stream_socket_get_name($socket,false);$this->port=(int)substr($address,strrpos($address,':')+1);fclose($socket);
        if($this->port<1024||$this->port===(int)$this->c['port'])throw new RuntimeException('port');$this->serverId=random_int(100000,2000000000);
        $this->tick('isolated_start');
        $args=[...$common,'--no-monitor','--bind-address=127.0.0.1','--port='.$this->port,'--mysqlx=OFF','--event-scheduler=OFF','--skip-log-bin','--server-id='.$this->serverId,'--pid-file='.$this->run.'/owned.pid','--log-error='.$this->run.'/server.log'];
        $this->server=proc_open($args,[['pipe','r'],['file',$this->run.'/server.out','w'],['file',$this->run.'/server.err','w']],$pipes,null,$this->env,['bypass_shell'=>true]);
        if(!is_resource($this->server))throw new RuntimeException('server_spawn');fclose($pipes[0]);$this->pid=proc_get_status($this->server)['pid'];
        $until=min($this->deadline,microtime(true)+25);
        do{if(!proc_get_status($this->server)['running'])throw new RuntimeException('server_start');
            if(is_file($this->run.'/owned.pid')){ $this->ownership();try{$this->isolated=$this->connect($this->port,'','root','');break;}catch(PDOException){} }
            usleep(50000);
        }while(microtime(true)<$until);
        if(!$this->isolated)throw new RuntimeException('startup_timeout');$this->serverIdentity();
    }
    private function stop():void {
        if(!is_resource($this->server))return;
        $this->stage='isolated_shutdown';$s=proc_get_status($this->server);$clean=!$s['running'];
        if($s['running']){
            try{$this->serverIdentity();$this->isolated->exec('SHUTDOWN');$until=microtime(true)+8;do{$s=proc_get_status($this->server);if(!$s['running']){$clean=true;break;}usleep(50000);}while(microtime(true)<$until);}catch(Throwable){}
            if(!$clean){$s=proc_get_status($this->server);if($s['running']&&$s['pid']===$this->pid)proc_terminate($this->server);}
        }
        $s=proc_get_status($this->server);if(!$s['running'])proc_close($this->server);$this->server=null;$this->isolated=null;
        if(!$clean||$s['running'])throw new RuntimeException('shutdown_not_proven');
    }
    private function recovery():void {
        $this->guard();$this->tick('backup_snapshot');$before=GhibliLocalPreflight::snapshot($this->db);$routineBefore=$this->routines($this->db);$target=GhibliLocalPreflight::target($this->db);
        $file=$this->root.'/backup/'.gmdate('YmdHis').'_'.bin2hex(random_bytes(8)).'.sql';$this->write($file,'');
        $this->tick('backup_client');$env=$this->env;$env['MYSQL_PWD']=$this->c['password'];
        $args=[self::BIN.'mysqldump.exe','--no-defaults','--protocol=TCP','--host=127.0.0.1','--port='.$this->c['port'],'--user='.$this->c['user'],'--default-character-set=utf8mb4','--single-transaction','--skip-routines','--triggers','--events','--hex-blob','--no-tablespaces','--set-gtid-purged=OFF','--skip-add-drop-table',$this->c['database']];
        $this->process($args,[['pipe','r'],['file',$file,'w'],['pipe','w']],$env);unset($env);
        $this->tick('dump_scope');$dump=file_get_contents($file);if($dump===false||!str_contains($dump,'-- Dump completed on '))throw new RuntimeException('dump_incomplete');ghibliDumpGuard($dump,$this->c['database']);unset($dump);$sha=hash_file('sha256',$file);
        $this->guard();if($this->routines($this->db)!==$routineBefore||GhibliLocalPreflight::snapshot($this->db)!==$before)throw new RuntimeException('target_changed');
        // A complete backup is dump + protected routine sidecar; the receipt retains
        // the existing dump SHA contract and the local evidence binds the sidecar.
        $this->write($file.'.routine.json',json_encode($routineBefore,JSON_THROW_ON_ERROR));
        $success=false;
        try{
            $this->start();$this->tick('isolated_database');$ddl=$this->db->query('SHOW CREATE DATABASE `'.$this->c['database'].'`')->fetch(PDO::FETCH_NUM)[1];
            if(!str_starts_with($ddl,'CREATE DATABASE `'.$this->c['database'].'`'))throw new RuntimeException('database_ddl');$this->isolated->exec($ddl);
            $this->serverIdentity();$this->tick('restore_client');
            $this->process([self::BIN.'mysql.exe','--no-defaults','--protocol=TCP','--host=127.0.0.1','--port='.$this->port,'--user=root','--default-character-set=utf8mb4','--batch',$this->c['database']],[['file',$file,'r'],['file',$this->run.'/restore.out','w'],['file',$this->run.'/restore.err','w']],$this->env);
            if(filesize($this->run.'/restore.out')!==0||filesize($this->run.'/restore.err')!==0)throw new RuntimeException('restore_diagnostics');
            $this->serverIdentity();$this->isolated->exec('USE `'.$this->c['database'].'`');
            // Only exact018 is permitted; preserve SHOW CREATE, definer and session
            // metadata without executing arbitrary dumped routine/client syntax.
            $savedRoutine=json_decode((string)file_get_contents($file.'.routine.json'),true,32,JSON_THROW_ON_ERROR);
            if($savedRoutine!==$routineBefore)throw new RuntimeException('routine_sidecar_changed');
            if($savedRoutine){
                $routineBefore=$savedRoutine;
                $this->isolated->exec('SET SESSION sql_mode='.$this->isolated->quote($routineBefore['sql_mode']));
                foreach(['character_set_client','collation_connection'] as $setting){$value=$routineBefore[$setting];if(!preg_match('/^[A-Za-z0-9_]+$/D',$value))throw new RuntimeException('routine_charset');$this->isolated->exec('SET SESSION '.$setting.'='.$this->isolated->quote($value));}
                $this->isolated->exec($routineBefore['Create Procedure']);
            }
            $this->tick('restore_parity');
            $restored=GhibliLocalPreflight::snapshot($this->isolated);$this->guard();
            if($this->routines($this->isolated)!==$routineBefore||$this->routines($this->db)!==$routineBefore||$restored!==$before||GhibliLocalPreflight::snapshot($this->db)!==$before||GhibliLocalPreflight::target($this->db)!==$target||hash_file('sha256',$file)!==$sha)throw new RuntimeException('parity');
            $this->proof=['target'=>$target,'snapshot'=>$before,'backup_sha256'=>$sha,'restored_snapshot'=>$restored,'backup'=>$file,'routine'=>$routineBefore,'routine_sha256'=>hash_file('sha256',$file.'.routine.json')];$success=true;
        }finally{$failedStage=$this->stage;$this->stop();if(!$success)$this->stage=$failedStage;}
        $this->tick('recovery_evidence');$this->write($this->run.'/verified.json',json_encode(['proof'=>$this->proof,'migrations'=>$this->hashes,'shutdown_verified'=>true],JSON_THROW_ON_ERROR));
    }
    /** Compare original columns only, so new nullable motivo_baja is not a row edit. */
    private function rows(array $columns=[]):array {
        $out=[];$counters=$this->db->query('SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() ORDER BY TABLE_NAME')->fetchAll(PDO::FETCH_NUM);
        if(!$columns){foreach($this->db->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) as $table){if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D',$table))throw new RuntimeException('identifier');$columns[$table]=$this->db->query('SHOW COLUMNS FROM `'.$table.'`')->fetchAll(PDO::FETCH_COLUMN);}}
        foreach($columns as $table=>$cols){$names=implode(',',array_map(static function($col){if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D',$col))throw new RuntimeException('identifier');return '`'.$col.'`';},$cols));$rows=$this->db->query('SELECT '.$names.' FROM `'.$table.'`')->fetchAll();$hash=array_map(static fn($r)=>hash('sha256',serialize($r)),$rows);sort($hash);$out[$table]=$hash;}
        return [$columns,$out,$counters];
    }
    private function align():void {
        $this->tick('ddl_guard');$r=$this->proof;
        if($this->routines($this->db)!==[])throw new RuntimeException('018_routine_already_exists');
        if(!$r||$this->routines($this->db)!==$r['routine']||GhibliLocalPreflight::snapshot($this->db)!==$r['snapshot']||hash_file('sha256',$r['backup'])!==$r['backup_sha256'])throw new RuntimeException('stale_backup');
        if((int)$this->db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='matricula' AND column_name='motivo_baja'")->fetchColumn()!==0||(int)$this->db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='asignacion_custodia_version'")->fetchColumn()!==0)throw new RuntimeException('partial_or_already_applied');
        [$cols,$rows,$counters]=$this->rows();$this->ddlStarted=true;
        // Persistent one-shot marker stops blind rerun after implicit DDL commits.
        $marker=$this->root.'/backup/alignment-started.json';$this->write($marker,json_encode(['target'=>$r['target'],'snapshot'=>$r['snapshot'],'migrations'=>$this->hashes],JSON_THROW_ON_ERROR));
        foreach($this->hashes as $file=>$hash){
            $this->tick('migration_'.$file);$path=dirname(__DIR__).'/database/migrations/'.$file;$this->safePath($path);if(hash_file('sha256',$path)!==$hash)throw new RuntimeException('migration_changed');
            foreach(ghibliStatements((string)file_get_contents($path)) as $sql){$this->tick('migration_'.$file);$this->db->exec($sql);}
            // Migration018 explicitly retains its procedure; never drop it.
        }
        $this->tick('ddl_preservation');[, $after,$next]=$this->rows($cols);
        $oldCounters=array_filter($next,static fn($row)=>array_key_exists($row[0],$cols));
        if($rows!==$after||$counters!==array_values($oldCounters)||(int)$this->db->query('SELECT COUNT(*) FROM asignacion_custodia_version')->fetchColumn()!==0||(int)$this->db->query('SELECT COUNT(*) FROM matricula WHERE motivo_baja IS NOT NULL')->fetchColumn()!==0)throw new RuntimeException('preservation');
    }
    public function run(string $phase):void {
        try{(new GhibliOperatorFlow(function(string $step){
            if($step==='guard')$this->guard();elseif($step==='recover')$this->recovery();elseif($step==='ddl')$this->align();else {
                $this->guard();$this->tick('receipt_publish');$r=$this->proof;
                if(hash_file('sha256',$r['backup'].'.routine.json')!==$r['routine_sha256']||$this->routines($this->db)!==$r['routine']||GhibliLocalPreflight::snapshot($this->db)!==$r['snapshot']||hash_file('sha256',$r['backup'])!==$r['backup_sha256'])throw new RuntimeException('stale');
                $receipt=GhibliLocalPreflight::attest($r['target'],$r['snapshot'],$r['backup_sha256'],$r['restored_snapshot'],time(),$this->key);
                $this->write($this->root.'/receipt.json',json_encode($receipt,JSON_THROW_ON_ERROR),true);
            }
        }))->run($phase);}catch(Throwable $e){throw $e;}
    }
    public function ddlStarted():bool{return $this->ddlStarted;}
}
function ghibliOperatorMain(array $argv):int {
    $help="Uso: php bin/ghibli-local-operator.php --help|--backup|--align [--exclusive-window]\n--backup --exclusive-window: respaldo fresco y restauración en mysqld propio, recibo seed-local.\n--align --exclusive-window: respaldo/restore, SOLO018/021, preservación, nuevo respaldo/restore.\nSupervisor Job Object kill-on-close antes de configuración; límite kernel280s después de handshake.\nSTDIN debe contener exactamente GHIBLI EXCLUSIVE WINDOW CONFIRMED seguido de LF.\nParent solamente tras revisión independiente; ventana exclusiva sin otros clientes.\nWindows/MySQL8.4.3; ACL owner-only; sin retries, grants, setup, import ni restore live.\nConfig en memoria, secretos solo MYSQL_PWD hijo; docs/evidencias/ghibli-local-import.md\n";
    if(count($argv)===2&&$argv[1]==='--help'){echo $help;return 0;}
    if(count($argv)!==3||!in_array($argv[1],['--backup','--align'],true)||$argv[2]!=='--exclusive-window'){fwrite(STDERR,"{\"error\":\"invalid_option\"}\n");return 2;}
    if(stream_get_contents(STDIN,128)!=="GHIBLI EXCLUSIVE WINDOW CONFIRMED\n"){fwrite(STDERR,"{\"error\":\"exclusive_confirmation_required\"}\n");return 2;}
    $op=null;$supervisor=null;
    try{
        $supervisor=ghibliSupervise();GhibliOperator::contained();$op=new GhibliOperator();$op->run(substr($argv[1],2));
        [$process,$pipes]=$supervisor;fwrite($pipes[0],"DONE\n");fclose($pipes[0]);
        // Supervisor disarms kill-on-close only after successful operation and clean
        // isolated shutdown; on failure/abrupt exit it retains containment.
        foreach([1,2] as $i)fclose($pipes[$i]);if(proc_close($process)!==0)throw new RuntimeException('supervisor_exit');$supervisor=null;
        echo json_encode(['status'=>'recovery_verified','target_ddl'=>$op->ddlStarted()])."\n";return 0;
    }catch(Throwable){
        fwrite(STDERR,json_encode(['error'=>'operator_stopped','stage'=>$op?->stage()??'supervisor_or_initialization','target_ddl_may_have_changed'=>$op?->ddlStarted()??false])."\n");fflush(STDERR);
        if($supervisor){[$process,$pipes]=$supervisor;fclose($pipes[0]);foreach([1,2] as $i)if(is_resource($pipes[$i]))fclose($pipes[$i]);proc_close($process);}
        return 2;
    }
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__)exit(ghibliOperatorMain($argv));
