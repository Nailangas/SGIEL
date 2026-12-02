<?php
declare(strict_types=1);
if ($argc===2 && $argv[1]==='--help') {
    echo "Uso: php bin/reconcile-local-personnel-accounts.php --protected-admin=ID --andrea-personnel=ID [--apply --expected-digest=SHA256 --backup=RUTA --credentials=RUTA --backup-sha256=SHA256 --backup-validated]\n";
    echo "Sin --apply genera un plan sin escrituras. ID Andrea debe identificar la única Andrea Motte directora activa vinculada; el duplicado inactivo no se reactiva. Se conserva su cuenta y se corrigen permisos. Directora tiene acceso SuperAdmin efectivo.\n";
    echo "Aplicación real requiere respaldo privado validado y salida privada nueva. --test-sqlite=RUTA es solo para pruebas sintéticas.\n"; exit(0);
}
// Windows ACL checks fail closed if PowerShell or any SID translation fails.
function windowsPrivatePath(string $path, bool $file): bool {
    $script = <<<'PS'
$ErrorActionPreference = 'Stop'
$path = $env:SGIEL_ACL_PATH
$sid = [System.Security.Principal.WindowsIdentity]::GetCurrent().User.Value
$system = 'S-1-5-18'
$item = Get-Item -LiteralPath $path -Force
if (($item.Attributes -band [IO.FileAttributes]::ReparsePoint) -ne 0) { exit 1 }
$dir = if ($item -is [IO.DirectoryInfo]) { $item } else { $item.Directory }
for ($p = $dir; $null -ne $p.Parent; $p = $p.Parent) {
    if (($p.Attributes -band [IO.FileAttributes]::ReparsePoint) -ne 0) { exit 1 }
}
foreach ($target in @($dir, $item)) {
    $acl = Get-Acl -LiteralPath $target.FullName
    $owner = ([System.Security.Principal.NTAccount]$acl.Owner).Translate([System.Security.Principal.SecurityIdentifier]).Value
    if ($owner -ne $sid) { exit 1 }
    if ($target -is [IO.DirectoryInfo] -and -not $acl.AreAccessRulesProtected) { exit 1 }
    foreach ($rule in $acl.Access) {
        if ($rule.AccessControlType -eq [System.Security.AccessControl.AccessControlType]::Allow) {
            $who = $rule.IdentityReference.Translate([System.Security.Principal.SecurityIdentifier]).Value
            if ($who -ne $sid -and $who -ne $system) { exit 1 }
        }
    }
}
PS;
    $encoded=base64_encode(iconv('UTF-8','UTF-16LE',$script));
    $env=getenv(); $env['SGIEL_ACL_PATH']=$path;
    $process=@proc_open(['powershell.exe','-NoProfile','-NonInteractive','-EncodedCommand',$encoded],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,$env);
    if (!is_resource($process)) return false;
    fclose($pipes[0]); stream_get_contents($pipes[1]); fclose($pipes[1]); stream_get_contents($pipes[2]); fclose($pipes[2]);
    return proc_close($process)===0;
}
try {
    $opts=[];
    foreach (array_slice($argv,1) as $arg) {
        if (!preg_match('/^--([a-z-]+)(?:=(.*))?$/D',$arg,$m)) throw new InvalidArgumentException('invalid_option');
        $key=$m[1]; if (!in_array($key,['protected-admin','apply','expected-digest','backup','credentials','backup-sha256','backup-validated','test-sqlite','andrea-personnel','test-fail-cleanup','test-commit-throw','test-fail-publication'],true) || isset($opts[$key])) throw new InvalidArgumentException('invalid_option');
        $opts[$key]=$m[2]??true;
    }
    if (!is_string($opts['protected-admin']??null) || !preg_match('/^[1-9][0-9]*$/D',$opts['protected-admin'])) throw new InvalidArgumentException('protected_admin_required');
    if (!is_string($opts['andrea-personnel']??null) || !preg_match('/^[1-9][0-9]*$/D',$opts['andrea-personnel'])) throw new InvalidArgumentException('andrea_personnel_required');
    foreach (['apply','backup-validated'] as $flag) if (isset($opts[$flag]) && $opts[$flag]!==true) throw new InvalidArgumentException('invalid_option');
    $test=isset($opts['test-sqlite']);
    foreach (['test-fail-cleanup','test-commit-throw','test-fail-publication'] as $flag) if (isset($opts[$flag]) && (!$test || $opts[$flag]!==true)) throw new InvalidArgumentException('invalid_option');
    if ($test) {
        $path=$opts['test-sqlite'];
        if (!is_string($path) || is_link($path) || !is_file($path)) throw new InvalidArgumentException('invalid_test_database');
        $real=realpath($path); $dir=realpath(dirname($path)); $temp=realpath(sys_get_temp_dir());
        if (!$real || !$dir || !$temp || dirname($real)!==$dir || dirname($dir)!==$temp || is_link(dirname($path))) throw new InvalidArgumentException('invalid_test_database');
        if (PHP_OS_FAMILY==='Windows' ? !windowsPrivatePath($path,true) : (!function_exists('posix_geteuid') || fileowner($dir)!==posix_geteuid() || fileowner($real)!==posix_geteuid() || (fileperms($dir)&0077)!==0 || (fileperms($real)&0077)!==0)) throw new InvalidArgumentException('invalid_test_database');
        $db=new PDO('sqlite:'.$real,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        try { $marker=$db->query('SELECT marker FROM synthetic_fixture_marker')->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) { throw new InvalidArgumentException('invalid_test_database'); }
        if ($marker!==['sgiel-reconcile-synthetic-v1']) throw new InvalidArgumentException('invalid_test_database');
    } else { require_once __DIR__.'/../config/Database.php'; $db=Database::getConexion(); }
    require_once __DIR__.'/../lib/LocalPersonnelAccountReconciler.php';
    $operator=new LocalPersonnelAccountReconciler($db,(int)$opts['protected-admin'],(int)$opts['andrea-personnel']);
    if (!isset($opts['apply'])) { $plan=$operator->plan(); $counts=[]; foreach ($plan['actions'] as $action) $counts[$action['type']]=($counts[$action['type']]??0)+1; echo json_encode(['digest'=>$plan['digest'],'counts'=>$counts],JSON_THROW_ON_ERROR)."\n"; exit(0); }
    foreach (['expected-digest','backup','credentials'] as $k) if (!is_string($opts[$k]??null) || $opts[$k]==='') throw new InvalidArgumentException('apply_arguments_required');
    if (!preg_match('/^[a-f0-9]{64}$/D',$opts['expected-digest'])) throw new InvalidArgumentException('invalid_digest');
    if ($test && (realpath(dirname($opts['backup']))!==$dir || realpath(dirname($opts['credentials']))!==$dir)) throw new InvalidArgumentException('invalid_test_path');
    $backup=$opts['backup'];
    if (is_link($backup) || !is_file($backup) || !is_readable($backup) || filesize($backup)<1 || (PHP_OS_FAMILY==='Windows' ? !windowsPrivatePath($backup,true) : (!$test && (fileperms($backup)&0077)!==0))) throw new DomainException('invalid_backup');
    if (!$test) {
        if (!isset($opts['backup-validated']) || !is_string($opts['backup-sha256']??null) || !hash_equals(hash_file('sha256',$backup),$opts['backup-sha256'])) throw new DomainException('backup_validation_required');
        $dir=dirname($opts['credentials']); if (!is_dir($dir) || (PHP_OS_FAMILY==='Windows' ? !windowsPrivatePath($dir,false) : (fileperms($dir)&0077)!==0)) throw new DomainException('private_credentials_directory_required');
    }
    if (file_exists($opts['credentials']) || is_link($opts['credentials'])) throw new DomainException('credentials_file_unavailable');
    $dir=dirname($opts['credentials']); $identity=@stat($dir);
    $private=static function () use ($dir,$identity): bool {
        clearstatcache(true,$dir); $now=@stat($dir);
        return $identity && $now && $identity['dev']===$now['dev'] && $identity['ino']===$now['ino'] && !is_link($dir)
            && (PHP_OS_FAMILY==='Windows' ? windowsPrivatePath($dir,false) : function_exists('posix_geteuid') && $now['uid']===posix_geteuid() && ($now['mode']&0077)===0);
    };
    if (!$private()) throw new DomainException('private_credentials_directory_required');
    $stage=$opts['credentials'].'.staging-'.bin2hex(random_bytes(16));
    $old=umask(0077); try { $file=@fopen($stage,'x+b'); } finally { umask($old); }
    if (!$file) throw new RuntimeException('credential_stage_unavailable');
    $committed=false; $outcome='not_started'; $manifest=$stage.'.manifest';
    try {
        try {
            $result=$operator->apply($opts['expected-digest'],$file,static function () use ($file,$private,$stage,$manifest): void {
                if (!$private() || !fflush($file) || (function_exists('fsync') && !fsync($file))) throw new RuntimeException('credential_stage_failed');
                $hash=hash_file('sha256',$stage);
                $old=umask(0077); try { $mf=@fopen($manifest,'x+b'); } finally { umask($old); }
                if (!$mf) throw new RuntimeException('credential_manifest_failed');
                try { $json=json_encode(['stage'=>$stage,'sha256'=>$hash],JSON_THROW_ON_ERROR); if (fwrite($mf,$json)!==strlen($json) || !fflush($mf) || (function_exists('fsync') && !fsync($mf))) throw new RuntimeException('credential_manifest_failed'); } finally { fclose($mf); }
            },$outcome,isset($opts['test-commit-throw']) ? static function (): void { throw new RuntimeException('synthetic_commit_throw'); } : null);
        } catch (Throwable $e) {
            if ($outcome==='unknown') throw new RuntimeException('commit_outcome_unknown:'.(is_file($manifest)?$manifest:$stage));
            throw $e;
        }
        $committed=true;
        if (!fclose($file)) throw new RuntimeException('committed_credentials_recovery:'.$stage);
        $file=null;
        if (!$private() || isset($opts['test-fail-publication']) || !@link($stage,$opts['credentials'])) throw new RuntimeException('committed_credentials_recovery:'.$stage);
        if (isset($opts['test-fail-cleanup']) || !@unlink($stage)) throw new RuntimeException('committed_credentials_cleanup_required:'.$stage);
        if (!@unlink($manifest)) throw new RuntimeException('committed_credentials_cleanup_required:'.$manifest);
        echo json_encode($result,JSON_THROW_ON_ERROR)."\n";
    } finally {
        if (is_resource($file) && !fclose($file)) throw new RuntimeException(($committed?'committed_credentials_recovery:':($outcome==='unknown'?'commit_outcome_unknown:':'credential_stage_cleanup_required:')).($outcome==='unknown' && is_file($manifest)?$manifest:$stage));
        if (!$committed && $outcome!=='unknown') {
            if (file_exists($stage) && !@unlink($stage)) throw new RuntimeException('credential_stage_cleanup_required:'.$stage);
            if (file_exists($manifest) && !@unlink($manifest)) throw new RuntimeException('credential_stage_cleanup_required:'.$manifest);
        }
    }
} catch (Throwable $e) { fwrite(STDERR,json_encode(['error'=>$e->getMessage()],JSON_INVALID_UTF8_SUBSTITUTE)."\n"); exit(1); }
