<?php
declare(strict_types=1);
// Isolated CLI behavior test; fixture and all outputs live in an owned OS temp directory.
$dir = sys_get_temp_dir() . '/sgiel-reconcile-' . bin2hex(random_bytes(12));
if (!mkdir($dir, 0700)) throw new RuntimeException('temp directory');
$native = static function (array $args): string {
    $p=proc_open($args,[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
    if (!is_resource($p)) throw new RuntimeException('native process setup');
    fclose($pipes[0]); $out=stream_get_contents($pipes[1]); fclose($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[2]);
    $code=proc_close($p);
    if ($code!==0 || $err!=='') throw new RuntimeException('native process failed ('.$code.'): '.$err.$out);
    return $out;
};
$acl = static function (bool $broad) use ($dir, $native): void {
    if ($broad) {
        $native(['icacls.exe',$dir,'/grant:r','*S-1-1-0:(OI)(CI)RX']);
    } else {
        $sid=trim($native(['powershell.exe','-NoProfile','-NonInteractive','-Command','[System.Security.Principal.WindowsIdentity]::GetCurrent().User.Value']));
        if (!preg_match('/^S-1-(?:[0-9]+-)*[0-9]+$/D',$sid)) throw new RuntimeException('invalid current SID');
        $native(['icacls.exe',$dir,'/inheritance:r','/grant:r','*'.$sid.':(OI)(CI)F','*S-1-5-18:(OI)(CI)F']);
        $native(['icacls.exe',$dir,'/remove:g','*S-1-1-0','*S-1-5-32-544']);
    }
};
$db=null;
try {
if (PHP_OS_FAMILY==='Windows') $acl(false);
$dbPath = $dir . '/fixture.sqlite';
$db = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,id_rol INTEGER,username TEXT UNIQUE,email TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,funcion_operativa TEXT,activo INTEGER); CREATE TABLE log_auditoria(id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Auxiliar de Sala'),(3,'PersonalVoluntario'); INSERT INTO usuario VALUES(1,1,'admin','admin@example.test','x',1,0),(2,2,'ana.sur','old@example.test','x',1,0),(3,3,'other','other@example.test','x',1,0),(4,3,'andrea.motte','andrea@example.test','hash-andrea',1,0); INSERT INTO personal_voluntario VALUES(1,2,'Ana','Sur','Auxiliar de Sala',1),(2,NULL,'Bea','Norte','Auxiliar de Sala',1),(3,4,'Andrea','Motte','Directora',1);");
$db->exec("CREATE TABLE synthetic_fixture_marker(marker TEXT); INSERT INTO synthetic_fixture_marker VALUES('sgiel-reconcile-synthetic-v1')");
file_put_contents($dir . '/backup', 'synthetic backup'); chmod($dir . '/backup', 0600);
$script = dirname(__DIR__) . '/bin/reconcile-local-personnel-accounts.php';
$run = static function (array $args) use ($script, $dbPath): array {
    $p = proc_open(array_merge([PHP_BINARY,$script,'--test-sqlite='.$dbPath,'--andrea-personnel=3'],$args), [['pipe','r'],['pipe','w'],['pipe','w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('proc_open');
    fclose($pipes[0]); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); return [proc_close($p),$out,$err];
};
$failures = 0; $checks = 0;
$check = static function (bool $ok, string $name) use (&$checks,&$failures): void { ++$checks; if (!$ok) { ++$failures; fwrite(STDERR,"FAIL $name\n"); } };
    // Real-schema role compatibility and the human-selected active duplicate.
    $db->exec("UPDATE rol SET nombre_rol='Directora' WHERE id_rol=1; INSERT INTO personal_voluntario VALUES(4,NULL,'Andrea','Motte','Directora',0)");
    [$c,$o,$e]=$run(['--protected-admin=1']); $realPlan=json_decode($o,true);
    $check($c===0 && $e==='' && ($realPlan['counts']['andrea']??0)===1, 'real roles and active Andrea with inactive duplicate planned');
    // S3 supersedes the former inactive Andrea reactivation fixture; retain real roles throughout.
    $before = $db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC);
    if (PHP_OS_FAMILY==='Windows') {
        [$c,$o,$e]=$run(['--protected-admin=1']);
        $check($c===0 && $e==='' && is_string(json_decode($o,true)['digest']??null), 'private Windows ACL accepted');
        $acl(true);
        [$c,$o,$e]=$run(['--protected-admin=1']);
        $check($c===1 && $o==='' && $e==="{\"error\":\"invalid_test_database\"}\n" && $before===$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC), 'broad Windows ACL rejected');
        $acl(false);
    }
    [$code,$out,$err]=$run(['--protected-admin=1']); $plan=json_decode($out,true);
    $check($code===0 && $err==='' && is_string($plan['digest']??null) && !isset($plan['actions']) && !str_contains($out,'ana.sur') && !str_contains($out,'localhost.test'), 'dry run aggregate only');
    $db->exec("INSERT INTO personal_voluntario VALUES(5,3,'Other','Person','PersonalVoluntario',1)");
    [$c,$o,$e]=$run(['--protected-admin=1']); $linkedPlan=json_decode($o,true);
    $check($c===0 && ($linkedPlan['counts']['deactivate']??0)===1, 'linked non-target deactivated');
    $db->exec('DELETE FROM personal_voluntario WHERE id_voluntario=5');
    $db->exec('UPDATE personal_voluntario SET id_usuario=1 WHERE id_voluntario=1');
    $snapshot=[$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)];
    [$c,$o,$e]=$run(['--protected-admin=1']);
    $check($c===1 && $o==='' && $e==="{\"error\":\"auxiliary_role_mismatch\"}\n" && $snapshot===[$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)], 'protected admin auxiliary mismatch rejected unchanged');
    $db->exec('UPDATE personal_voluntario SET id_usuario=2 WHERE id_voluntario=1');
    $db->exec('UPDATE personal_voluntario SET id_usuario=1 WHERE id_voluntario=3');
    [$c,$o,$e]=$run(['--protected-admin=1']); $andreaPlan=json_decode($o,true);
    $check($c===0 && $e==='' && !isset($andreaPlan['counts']['andrea']), 'protected admin Andrea unchanged');
    $db->exec('UPDATE personal_voluntario SET id_usuario=4 WHERE id_voluntario=3');
    $db->exec('UPDATE usuario SET id_rol=1 WHERE id_usuario=2');
    [$c,$o,$e]=$run(['--protected-admin=1']);
    $check($c===1 && $o==='' && $e==="{\"error\":\"auxiliary_role_mismatch\"}\n", 'privileged auxiliary rejected');
    $db->exec('UPDATE usuario SET id_rol=2 WHERE id_usuario=2');
    $db->exec("UPDATE personal_voluntario SET apellido='Otra' WHERE id_voluntario=3");
    [$c,$o,$e]=$run(['--protected-admin=1']);
    $check($c===1 && $o==='' && $e==="{\"error\":\"ambiguous_andrea\"}\n", 'surname required');
    $db->exec("UPDATE personal_voluntario SET apellido='Motte' WHERE id_voluntario=3");
    $check($before===$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC), 'dry run unchanged');
    [$code,$out,$err]=$run(['--protected-admin=3']); $check($code===1 && $out==='' && $err==="{\"error\":\"invalid_protected_admin\"}\n", 'non-admin rejected');
    $check($before===$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC), 'preflight unchanged');
    $db->exec('UPDATE personal_voluntario SET activo=1 WHERE id_voluntario=4');
    $snapshot=[$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)];
    [$code,$out,$err]=$run(['--protected-admin=1']); $check($code===1 && $out==='' && $err==="{\"error\":\"ambiguous_andrea\"}\n" && $snapshot===[$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)], 'multiple active Andrea rejected unchanged');
    $db->exec('UPDATE personal_voluntario SET activo=0 WHERE id_voluntario=4');
    $db->exec("INSERT INTO usuario VALUES(5,3,'bea.norte','collision@example.test','x',1,0)");
    [$code,$out,$err]=$run(['--protected-admin=1']); $check($code===1 && $out==='' && $err==="{\"error\":\"username_collision\"}\n", 'username collision rejected');
    $db->exec('DELETE FROM usuario WHERE id_usuario=5');
    [$code,$out,$err]=$run(['--protected-admin=1','--apply','--expected-digest='.str_repeat('0',64),'--backup='.$dir.'/backup','--credentials='.$dir.'/stale']);
    $check($code===1 && $out==='' && $err==="{\"error\":\"digest_mismatch\"}\n" && !file_exists($dir.'/stale') && $before===$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC), 'stale digest rejected without changes');
    if (is_string($plan['digest']??null)) {
        $rollbackSnapshot=[$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)];
        $db->exec("CREATE TRIGGER audit_failure BEFORE INSERT ON log_auditoria WHEN NEW.detalle_cambio='Permisos de directora actualizados' BEGIN SELECT RAISE(ABORT,'synthetic audit failure'); END");
        [$code,$out,$err]=$run(['--protected-admin=1','--apply','--expected-digest='.$plan['digest'],'--backup='.$dir.'/backup','--credentials='.$dir.'/failed-credentials']);
        $check($code!==0 && $out==='' && !file_exists($dir.'/failed-credentials') && $rollbackSnapshot===[$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)], 'Andrea audit failure rolls back without credentials');
        $db->exec('DROP TRIGGER audit_failure');
        [$code,$out,$err]=$run(['--protected-admin=1','--apply','--expected-digest='.$plan['digest'],'--backup='.$dir.'/backup','--credentials='.$dir.'/ambiguous','--test-commit-throw']);
        $message=json_decode($err,true)['error']??''; $prefix='commit_outcome_unknown:'; $manifest=str_starts_with($message,$prefix)?substr($message,strlen($prefix)):'';
        $data=$manifest && is_file($manifest) ? json_decode(file_get_contents($manifest),true) : null;
        $stage=$data['stage']??'';
        $check($code===1 && $out==='' && $stage!=='' && is_file($stage) && hash_file('sha256',$stage)===($data['sha256']??null) && (int)$db->query("SELECT COUNT(*) FROM usuario WHERE username='bea.norte'")->fetchColumn()===1 && !file_exists($dir.'/ambiguous'), 'commit then throw preserves private recovery and does not retry');
        if ($stage && is_file($stage)) unlink($stage); if ($manifest && is_file($manifest)) unlink($manifest);
        $db->exec("DELETE FROM usuario WHERE id_usuario>4; UPDATE usuario SET activo=1 WHERE id_usuario=3; UPDATE usuario SET id_rol=3 WHERE id_usuario=4; UPDATE usuario SET email='old@example.test' WHERE id_usuario=2; UPDATE personal_voluntario SET id_usuario=NULL WHERE id_voluntario=2; DELETE FROM log_auditoria");
        [$code,$out,$err]=$run(['--protected-admin=1']); $plan=json_decode($out,true);
        [$code,$out,$err]=$run(['--protected-admin=1','--apply','--expected-digest='.$plan['digest'],'--backup='.$dir.'/backup','--credentials='.$dir.'/credentials','--test-fail-cleanup']);
        $failure=json_decode($err,true); $prefix='committed_credentials_cleanup_required:'; $message=$failure['error']??''; $stage=str_starts_with($message,$prefix)?substr($message,strlen($prefix)):'';
        $check($code===1 && $out==='' && str_starts_with($stage,$dir.'/credentials.staging-') && is_file($stage) && is_file($dir.'/credentials') && hash_file('sha256',$stage)===hash_file('sha256',$dir.'/credentials'), 'cleanup failure reports recoverable credential files');
        if ($stage!=='' && is_file($stage)) unlink($stage); if ($stage!=='' && is_file($stage.'.manifest')) unlink($stage.'.manifest');
        $check((int)$db->query('SELECT activo FROM usuario WHERE id_usuario=3')->fetchColumn()===0, 'other account deactivated');
        $check((int)$db->query('SELECT COUNT(*) FROM personal_voluntario WHERE (id_voluntario=3 AND activo=1 AND id_usuario=4) OR (id_voluntario=4 AND activo=0 AND id_usuario IS NULL)')->fetchColumn()===2 && (int)$db->query("SELECT COUNT(*) FROM usuario WHERE id_usuario=4 AND id_rol=1 AND username='andrea.motte' AND password_hash='hash-andrea' AND activo=1")->fetchColumn()===1 && (int)$db->query("SELECT COUNT(*) FROM log_auditoria WHERE id_registro_afectado=4 AND detalle_cambio='Permisos de directora actualizados'")->fetchColumn()===1, 'Andrea upgraded once preserving account and inactive duplicate');
        $check((int)$db->query("SELECT COUNT(*) FROM personal_voluntario p JOIN usuario u ON u.id_usuario=p.id_usuario WHERE p.funcion_operativa='Auxiliar de Sala' AND u.email LIKE '%@localhost.test' AND u.activo=1")->fetchColumn()===2, 'auxiliary accounts local');
        $check((int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===4, 'one audit per planned action');
        $credentials=file_get_contents($dir.'/credentials');
        $check($out==='' && !str_contains($err,'password') && !str_contains($err,(string)$credentials), 'output contains no credentials');
        $check((int)$db->query('SELECT COUNT(*) FROM usuario WHERE id_usuario IN (1,2) AND activo=1')->fetchColumn()===2, 'protected admin and existing auxiliary remain active');
        $check((int)$db->query('SELECT COUNT(*) FROM usuario WHERE id_usuario=3')->fetchColumn()===1, 'deactivation is logical');
        [$code,$out]=$run(['--protected-admin=1']); $again=json_decode($out,true); $check($code===0 && array_sum($again['counts']??[])===0, 'repeat dry run is idempotent');
        $idempotentSnapshot=[$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)];
        [$code,$out,$err]=$run(['--protected-admin=1','--apply','--expected-digest='.$again['digest'],'--backup='.$dir.'/backup','--credentials='.$dir.'/success']);
        $check($code===0 && $err==='' && is_file($dir.'/success') && glob($dir.'/success.staging-*')===[] && $idempotentSnapshot===[$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC)], 'apply succeeds idempotently without staged residue');
        [$code,$out,$err]=$run(['--protected-admin=1','--apply','--expected-digest='.$again['digest'],'--backup='.$dir.'/backup','--credentials='.$dir.'/publication','--test-fail-publication']);
        $message=json_decode($err,true)['error']??''; $prefix='committed_credentials_recovery:'; $publication=str_starts_with($message,$prefix)?substr($message,strlen($prefix)):'';
        $check($code===1 && $out==='' && $publication!=='' && is_file($publication) && is_file($publication.'.manifest') && !file_exists($dir.'/publication'), 'publication failure retains recovery');
        if ($publication && is_file($publication)) unlink($publication); if ($publication && is_file($publication.'.manifest')) unlink($publication.'.manifest');
        $db->exec('UPDATE personal_voluntario SET id_usuario=1 WHERE id_voluntario=3');
        [$code,$out,$err]=$run(['--protected-admin=1']); $linked=json_decode($out,true);
        [$code,$out,$err]=$run(['--protected-admin=1','--apply','--expected-digest='.$linked['digest'],'--backup='.$dir.'/backup','--credentials='.$dir.'/linked']);
        $check($code===0 && $err==='' && (int)$db->query('SELECT activo FROM personal_voluntario WHERE id_voluntario=3')->fetchColumn()===1 && (int)$db->query('SELECT COUNT(*) FROM usuario WHERE id_usuario=1 AND id_rol=1 AND activo=1')->fetchColumn()===1, 'linked active Andrea applied preserving protected admin');
    }
} finally {
    $db=null; foreach (['fixture.sqlite','fixture.sqlite-journal','fixture.sqlite-wal','fixture.sqlite-shm','backup','stale','failed-credentials','credentials','success','linked'] as $name) { $file=$dir.'/'.$name; if (is_file($file)) unlink($file); } if (is_dir($dir) && !rmdir($dir)) fwrite(STDERR, "Fixture remains: $dir\n");
}
echo "CHECKS $checks FAILURES $failures\n"; exit($failures ? 1 : 0);
