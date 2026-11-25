<?php
declare(strict_types=1);

// PREPARED ONLY: independent CU56 slice; not executed/linted during preparation.
// Not a replacement/retry for password-reset.php, nor T1 acceptance/closure.
// Synthetic SQLite + real CGI sessions/controllers/routes/Composer; no bootstrap execution.
$root = dirname(__DIR__);
function resetPathKey(string $path): string {
    $path = str_replace('\\', '/', $path);
    return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
}
function resetOwnedDir(string $parent, string $dir, string $name, string $nonce): string {
    $p = realpath($parent); $d = realpath($dir);
    if ($p === false || $d === false || !is_dir($d) || is_link($dir)
        || resetPathKey($parent) !== resetPathKey($p) || resetPathKey($dir) !== resetPathKey($d)
        || resetPathKey(dirname($d)) !== resetPathKey($p)
        || resetPathKey($p) !== resetPathKey((string)realpath(sys_get_temp_dir()))
        || basename($d) !== $name || !preg_match('/^sgiel-self-reset-[a-f0-9]{16}$/D', $name)
        || !preg_match('/^[a-f0-9]{64}$/D', $nonce)) throw new RuntimeException('Invalid isolated fixture location.');
    $marker = $d . '/owner.json';
    if (is_link($marker) || !is_file($marker)) throw new RuntimeException('Missing fixture ownership.');
    $owner = json_decode(file_get_contents($marker), true, 512, JSON_THROW_ON_ERROR);
    if ($owner !== ['parent'=>resetPathKey($p),'dir'=>resetPathKey($d),'name'=>$name,'nonce'=>$nonce]) {
        throw new RuntimeException('Fixture ownership mismatch.');
    }
    return $d;
}
if (getenv('SGIEL_SELF_RESET_CHILD') === '1') {
    if (PHP_SAPI !== 'cgi-fcgi') throw new RuntimeException('CGI required.');
    $dir = resetOwnedDir((string)getenv('SGIEL_SELF_RESET_PARENT'), (string)getenv('SGIEL_SELF_RESET_DIR'),
        (string)getenv('SGIEL_SELF_RESET_NAME'), (string)getenv('SGIEL_SELF_RESET_NONCE'));
    foreach (['fixture.sqlite','sessions'] as $entry) if (is_link($dir . '/' . $entry)) throw new RuntimeException('Linked fixture denied.');
    require_once $root . '/vendor/autoload.php';
    foreach (['models/Usuario.php','models/LogAuditoria.php','models/DirectorPolicy.php','models/PersonnelWebAccountReset.php',
        'middleware/AuthMiddleware.php','controllers/AuthController.php','controllers/PersonnelWebAccountResetController.php'] as $file) require_once $root . '/' . $file;
    define('BASE_PATH', '');
    // Reuse actual helpers, never the bootstrap includes or Database configuration.
    $source = file_get_contents($root . '/config/bootstrap.php');
    $a = strpos($source, 'function escape('); $b = strpos($source, 'function currentUser(');
    $c = strpos($source, 'function renderView('); $d = strpos($source, 'function renderPdf(');
    if ($a === false || $b === false || $c === false || $d === false || $a >= $b || $c >= $d) throw new RuntimeException('Helper boundary unsupported.');
    eval(substr($source, $a, $b - $a));
    eval(substr($source, $c, $d - $c));
    ini_set('session.save_path', $dir . '/sessions');
    ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
    session_name('SGIELSESSID');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
    header('Cache-Control: no-store');
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $routes = require $root . '/config/routes.php';
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $allowed = ['/login','/cambiar-contrasena','/personal/restablecer-cuenta','/logout'];
    if (!in_array($path, $allowed, true) || !isset($routes[$path][$_SERVER['REQUEST_METHOD']])) {
        http_response_code(404); exit('Página no encontrada.');
    }
    [$action,$roles] = $routes[$path][$_SERVER['REQUEST_METHOD']];
    $users = new Usuario($db); $auth = new AuthController($users, new LogAuditoria($db));
    try {
        if ($action === 'loginForm') { $auth->showLogin(); exit; }
        $user = $roles ? (new AuthMiddleware($users))->requireUser($roles, in_array($action, ['changePassword','changePasswordSave','logout'], true)) : null;
        match ($action) {
            'login' => $auth->login(),
            'logout' => $auth->logout($user),
            'changePassword' => $auth->changePassword($user),
            'changePasswordSave' => $auth->changePassword($user, true),
            'personnelWebReset' => (new PersonnelWebAccountResetController(new PersonnelWebAccountReset($db), new DirectorPolicy($db)))->handle($user),
            'personnelWebResetSave' => (new PersonnelWebAccountResetController(new PersonnelWebAccountReset($db), new DirectorPolicy($db)))->handle($user, true),
            default => throw new RuntimeException('Unsupported fixture action.'),
        };
    } catch (Throwable $error) {
        // Same generic HTTP boundary as index.php, but only sanitized diagnostics in owned scratch.
        // No rollback here: observe whether the real model left a transaction open.
        file_put_contents($dir . '/exception.json', json_encode(['class'=>get_class($error),'in_transaction'=>$db->inTransaction()], JSON_THROW_ON_ERROR));
        error_log('SGIEL self-reset fixture: request failed (' . get_class($error) . ')');
        http_response_code(503); echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.';
    }
    exit;
}
if (PHP_SAPI !== 'cli') throw new RuntimeException('CLI parent required.');
$checks = 0;
function resetCheck(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    $GLOBALS['checks']++; echo 'PASS ' . $label . "\n";
}
function resetSnapshot(PDO $db): array {
    $state = [];
    foreach (['rol','usuario','personal_voluntario','log_auditoria','sqlite_sequence'] as $table) {
        $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
function resetRequest(string $method, string $uri, array &$jar, array $data = [], bool $auditFailure = false): array {
    global $cgi, $dir, $parent, $name, $nonce, $root;
    $body = $method === 'POST' ? http_build_query($data) : '';
    $query = parse_url($uri, PHP_URL_QUERY) ?: '';
    $env = ['SGIEL_SELF_RESET_CHILD'=>'1','SGIEL_SELF_RESET_PARENT'=>$parent,'SGIEL_SELF_RESET_DIR'=>$dir,
        'SGIEL_SELF_RESET_NAME'=>$name,'SGIEL_SELF_RESET_NONCE'=>$nonce,'REDIRECT_STATUS'=>'1','GATEWAY_INTERFACE'=>'CGI/1.1',
        'SCRIPT_FILENAME'=>__FILE__,'SCRIPT_NAME'=>'/account-self-reset-contract.php','REQUEST_METHOD'=>$method,
        'REQUEST_URI'=>$uri,'QUERY_STRING'=>$query,'HTTP_COOKIE'=>isset($jar['id']) ? 'SGIELSESSID=' . $jar['id'] : '',
        'CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>(string)strlen($body),
        'SERVER_PROTOCOL'=>'HTTP/1.1','SERVER_NAME'=>'fixture.invalid','SERVER_PORT'=>'80','REMOTE_ADDR'=>'127.0.0.1',
        'SystemRoot'=>(string)getenv('SystemRoot'),'TEMP'=>$parent,'TMP'=>$parent];
    $process = proc_open([$cgi,'-d','display_errors=stderr','-d','log_errors=1','-d','error_log=' . $dir . '/diagnostic.log'],
        [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, $root, $env);
    if (!is_resource($process)) throw new RuntimeException('CGI unavailable.');
    try {
        fwrite($pipes[0], $body); fclose($pipes[0]);
        $raw = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
    } finally {
        foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
        $exit = proc_close($process);
    }
    resetCheck($exit === 0 && $stderr === '', 'CGI exit zero and stderr empty');
    if (!preg_match('/\r?\n\r?\n/', $raw, $sep, PREG_OFFSET_CAPTURE)) throw new RuntimeException('Missing CGI response headers.');
    $headers = substr($raw, 0, $sep[0][1]); $html = substr($raw, $sep[0][1] + strlen($sep[0][0]));
    $status = preg_match('/^Status: (\d+)/mi', $headers, $m) ? (int)$m[1] : 200;
    $location = preg_match('/^Location: ([^\r\n]+)/mi', $headers, $m) ? trim($m[1]) : '';
    if (preg_match_all('/^Set-Cookie: SGIELSESSID=([^;\r\n]*)/mi', $headers, $cookies)) foreach ($cookies[1] as $id) {
        if ($id === '' || $id === 'deleted') unset($jar['id']); else $jar['id'] = $id;
    }
    resetCheck(stripos($headers, 'Cache-Control: no-store') !== false, 'response no-store');
    $log = is_file($dir . '/diagnostic.log') ? file_get_contents($dir . '/diagnostic.log') : '';
    if (!$auditFailure) resetCheck($log === '', 'ordinary request has no diagnostic log');
    return [$status,$location,$html,$headers];
}
function resetCsrf(string $html): string {
    if (!preg_match('/name="csrf" value="([a-f0-9]{64})"/', $html, $m)) throw new RuntimeException('CSRF absent.');
    return $m[1];
}
function resetLogin(array &$jar, string $password): array {
    $page = resetRequest('GET','/login',$jar);
    return resetRequest('POST','/login',$jar,['csrf'=>resetCsrf($page[2]),'username'=>'synthetic-directora','password'=>$password]);
}
function resetSessionBytes(): string {
    $bytes = '';
    foreach (glob($GLOBALS['dir'] . '/sessions/sess_*') ?: [] as $file) {
        if (is_link($file)) throw new RuntimeException('Linked session denied.');
        $bytes .= file_get_contents($file);
    }
    return $bytes;
}
$name = 'sgiel-self-reset-' . bin2hex(random_bytes(8)); $nonce = bin2hex(random_bytes(32));
$parent = realpath(sys_get_temp_dir()); $dir = ''; $db = null; $created = false; $failed = false;
try {
    if ($parent === false || resetPathKey($parent) === resetPathKey($root)
        || str_starts_with(resetPathKey($parent) . '/', resetPathKey($root) . '/')) throw new RuntimeException('External system temp required.');
    $cgi = null; $binary = 'php-cgi' . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
    foreach (array_merge([dirname(PHP_BINARY)], explode(PATH_SEPARATOR, (string)getenv('PATH'))) as $directory) {
        $candidate = rtrim(trim($directory, " \t\n\r\0\x0B\""), '/\\') . DIRECTORY_SEPARATOR . $binary;
        if (is_file($candidate) && is_executable($candidate)) { $cgi = realpath($candidate); break; }
    }
    if (!$cgi) throw new RuntimeException('php-cgi unavailable; no alternative runner.');
    $dir = $parent . DIRECTORY_SEPARATOR . $name;
    if (!mkdir($dir, 0700)) throw new RuntimeException('Cannot create isolated fixture.');
    $created = true; $dir = realpath($dir);
    file_put_contents($dir . '/owner.json', json_encode(['parent'=>resetPathKey($parent),'dir'=>resetPathKey($dir),'name'=>$name,'nonce'=>$nonce], JSON_THROW_ON_ERROR));
    resetOwnedDir($parent,$dir,$name,$nonce); mkdir($dir . '/sessions',0700);
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    // Minimal schema supported by the inspected public code. Column presence here is NOT migration 006 deployment.
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
        INSERT INTO rol VALUES(1,'Directora');
        CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER DEFAULT 0);
        CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER,nombre TEXT,apellido TEXT);
        INSERT INTO personal_voluntario VALUES(11,7,'Directora',1,'Directora','Sintética');
        CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
        INSERT INTO log_auditoria VALUES(1,7,'Fixture','usuario',7,'Historia sintética','127.0.0.1');");
    // Deterministic view boundary: a leading zero is text, never an attribute/JS/URL copy.
    require_once $root . '/vendor/autoload.php';
    if (!defined('BASE_PATH')) define('BASE_PATH', '');
    function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    $row = ['nombre'=>'<Synthetic>','apellido'=>'Fixture','telefono_whatsapp'=>'+5491100000000'];
    $temporary = '01234567';
    ob_start(); require $root . '/views/personnel/reset_web.php'; $leadingHtml = ob_get_clean();
    resetCheck(substr_count($leadingHtml,$temporary) === 1 && str_contains($leadingHtml,'<strong>01234567</strong>')
        && str_contains($leadingHtml,'&lt;Synthetic&gt;') && !str_contains($leadingHtml,'copyPassword')
        && !str_contains($leadingHtml,'&text='), 'leading-zero view preserves escaped text once, with no credential sharing URL or JS copy');
    $old = 'Synthetic-original-only'; $new = 'Synthetic-replacement-only';
    $oldHash = password_hash($old,PASSWORD_DEFAULT);
    $db->prepare('INSERT INTO usuario VALUES(7,1,?,?,1,0)')->execute(['synthetic-directora',$oldHash]);
    // Direct voluntary change exercises the same owner and CAS as forced change.
    $guest=[]; $before=resetSnapshot($db);
    foreach (['GET','POST'] as $method) {
        $r=resetRequest($method,'/cambiar-contrasena',$guest);
        resetCheck(array_slice($r,0,3)===[303,'/login',''] && resetSnapshot($db)===$before,'unauthenticated change redirects login without effects');
    }
    $voluntary=[]; $otherSession=[];
    resetLogin($voluntary,$old); resetLogin($otherSession,$old);
    $oldSession=$voluntary['id']; $otherId=$otherSession['id'];
    $page=resetRequest('GET','/cambiar-contrasena',$voluntary); $csrf=resetCsrf($page[2]);
    resetCheck($page[0]===200 && $page[1]==='' && str_contains($page[2],'Contraseña actual'),'direct voluntary GET opens view');
    $before=resetSnapshot($db);
    $input=['csrf'=>$csrf,'actual'=>$old,'nueva'=>$new,'confirmar'=>$new];
    $r=resetRequest('POST','/cambiar-contrasena',$voluntary,array_replace($input,['csrf'=>'invalid']));
    resetCheck(array_slice($r,0,3)===[403,'','Solicitud inválida.'] && resetSnapshot($db)===$before,'voluntary CSRF rejection no effects');
    $r=resetRequest('POST','/cambiar-contrasena',$voluntary,array_replace($input,['actual'=>'wrong']));
    resetCheck($r[0]===422 && str_contains($r[2],'Contraseña inválida o confirmación incorrecta.') && resetSnapshot($db)===$before,'voluntary wrong current password no effects');
    $r=resetRequest('POST','/cambiar-contrasena',$voluntary,$input);
    $after=resetSnapshot($db); $expected=$before;
    $expected['usuario'][0]['password_hash']=$after['usuario'][0]['password_hash'];
    $expected['log_auditoria'][]=['id_log'=>count($before['log_auditoria'])+1,'id_usuario'=>7,'accion'=>'Cambiar Contraseña','tabla_afectada'=>'usuario','id_registro_afectado'=>7,'detalle_cambio'=>'{"forzado":false}','ip_origen'=>'127.0.0.1'];
    $expected['sqlite_sequence'][0]['seq']=$before['sqlite_sequence'][0]['seq']+1;
    resetCheck(array_slice($r,0,3)===[303,'/',''] && $after===$expected && password_verify($new,$after['usuario'][0]['password_hash'])
        && !password_verify($old,$after['usuario'][0]['password_hash']),'direct voluntary POST updates password and logs audit atomically');
    resetCheck($voluntary['id']!==$oldSession && !is_file($dir.'/sessions/sess_'.$oldSession),'voluntary change rotates initiating session');
    $r=resetRequest('GET','/cambiar-contrasena',$voluntary);
    resetCheck($r[0]===200,'new binding remains authenticated');
    $r=resetRequest('GET','/cambiar-contrasena',$otherSession);
    resetCheck(array_slice($r,0,3)===[303,'/login',''] && !is_file($dir.'/sessions/sess_'.$otherId) && resetSnapshot($db)===$after,'voluntary change revokes stale session on next request');
    // Restore only synthetic fixture credential for the existing forced/admin suite.
    $db->prepare('UPDATE usuario SET password_hash=? WHERE id_usuario=7')->execute([$oldHash]);
    $db->exec('DELETE FROM log_auditoria WHERE id_log>1; UPDATE sqlite_sequence SET seq=1 WHERE name=\'log_auditoria\'');
    $self = []; $stale = [];
    foreach (['self','stale'] as $which) {
        $r = resetLogin($$which,$old);
        resetCheck(array_slice($r,0,3) === [303,'/',''], 'real login establishes hash-bound session');
    }
    $selfId = $self['id']; $staleId = $stale['id'];
    $page = resetRequest('GET','/personal/restablecer-cuenta?id=11',$self);
    $csrf = resetCsrf($page[2]); $post = ['csrf'=>$csrf,'id'=>'11','confirmar'=>'1'];
    resetCheck($page[0] === 200 && $page[1] === '', 'own active Director account form via real route');
    $db->exec('UPDATE personal_voluntario SET activo=0 WHERE id_voluntario=11');
    $before = resetSnapshot($db); $sessions = resetSessionBytes();
    $r = resetRequest('POST','/personal/restablecer-cuenta',$self,$post);
    resetCheck(array_slice($r,0,3) === [403,'','Solo la Directora activa puede restablecer cuentas.']
        && resetSnapshot($db) === $before && resetSessionBytes() === $sessions, 'inactive personnel actor rejected; full rows/password/audit/counters/session unchanged');
    $db->exec('UPDATE personal_voluntario SET activo=1 WHERE id_voluntario=11');
    $before = resetSnapshot($db);
    $r = resetRequest('POST','/personal/restablecer-cuenta',$self,array_replace($post,['csrf'=>'wrong']));
    resetCheck(array_slice($r,0,3) === [403,'','Solicitud inválida.'] && resetSnapshot($db) === $before, 'CSRF rejection leaves full stored state unchanged');
    $db->exec("CREATE TRIGGER reject_reset_audit BEFORE INSERT ON log_auditoria WHEN NEW.accion='Restablecer cuenta web' BEGIN SELECT RAISE(ABORT,'synthetic audit failure'); END");
    $before = resetSnapshot($db); $sessions = resetSessionBytes();
    $r = resetRequest('POST','/personal/restablecer-cuenta',$self,$post,true);
    $exception = json_decode(file_get_contents($dir . '/exception.json'),true,512,JSON_THROW_ON_ERROR);
    resetCheck(array_slice($r,0,3) === [503,'','Servicio temporalmente no disponible. Intentá nuevamente más tarde.']
        && $exception === ['class'=>'PDOException','in_transaction'=>false] && resetSnapshot($db) === $before
        && resetSessionBytes() === $sessions, 'audit failure rolls back password/flag/full rows/audit/sequences and conserves sessions');
    $log = file_get_contents($dir . '/diagnostic.log');
    resetCheck(preg_match('/^\[[^\]\r\n]+\] SGIEL self-reset fixture: request failed \(PDOException\)\r?\n$/D',$log) === 1,
        'failure diagnostic contains only sanitized exception class');
    // Owned synthetic failure injection only; no application fix or retry budget reset.
    $db->exec('DROP TRIGGER reject_reset_audit');
    file_put_contents($dir . '/diagnostic.log','');
    $before = resetSnapshot($db);
    $r = resetRequest('POST','/personal/restablecer-cuenta',$self,$post);
    resetCheck($r[0] === 200 && $r[1] === '' && preg_match('/<strong>([0-9]{8})<\/strong>/',$r[2],$match) === 1,
        'actual own reset renders one temporary credential without redirect');
    $temporary = $match[1];
    resetCheck(substr_count($r[2],$temporary) === 1 && !str_contains($r[3],$temporary)
        && !str_contains(resetSessionBytes(),$temporary) && !str_contains(file_get_contents($dir . '/diagnostic.log'),$temporary),
        'credential appears once in body, absent headers/location/session/diagnostic');
    resetCheck(!isset($self['id']) && !is_file($dir . '/sessions/sess_' . $selfId), 'own reset actually destroys initiating PHP session and expires cookie');
    $after = resetSnapshot($db); $expected = $before;
    $resetHash = $after['usuario'][0]['password_hash'];
    resetCheck($resetHash !== $oldHash && password_verify($temporary,$resetHash) && !password_verify($old,$resetHash), 'temporary credential replaces old hash');
    $expected['usuario'][0]['password_hash'] = $resetHash; $expected['usuario'][0]['debe_cambiar_password'] = 1;
    $expected['log_auditoria'][] = ['id_log'=>count($before['log_auditoria'])+1,'id_usuario'=>7,'accion'=>'Restablecer cuenta web','tabla_afectada'=>'usuario',
        'id_registro_afectado'=>7,'detalle_cambio'=>'Credencial temporal emitida; cambio obligatorio.','ip_origen'=>'127.0.0.1'];
    $expected['sqlite_sequence'][0]['seq'] = $before['sqlite_sequence'][0]['seq'] + 1;
    resetCheck($after === $expected && !str_contains(json_encode($after['log_auditoria'],JSON_THROW_ON_ERROR),$temporary),
        'exact self actor user=7 target user=7 (personnel=11), one audit event, unrelated rows/counters preserved, no audit credential');
    resetCheck(is_file($dir . '/sessions/sess_' . $staleId), 'other session still exists before next request; no immediate revocation claim');
    $r = resetRequest('GET','/personal/restablecer-cuenta?id=11',$stale);
    resetCheck(array_slice($r,0,3) === [303,'/login',''] && !is_file($dir . '/sessions/sess_' . $staleId)
        && resetSnapshot($db) === $after, 'old-hash session rejected/destroyed on next real middleware request without stored changes');
    $r = resetRequest('GET','/personal/restablecer-cuenta?id=11',$self);
    resetCheck(array_slice($r,0,3) === [303,'/login',''] && !str_contains($r[2],$temporary), 'credential not replayed by subsequent GET');
    $r = resetLogin($self,$old);
    resetCheck($r[0] === 422 && $r[1] === '' && str_contains($r[2],'Credenciales inválidas.') && resetSnapshot($db) === $after, 'old credential rejected through login without audit/counter change');
    $r = resetLogin($self,$temporary);
    resetCheck(array_slice($r,0,3) === [303,'/cambiar-contrasena',''], 'temporary login requires password change via real AuthController');
    $r = resetRequest('GET','/personal/restablecer-cuenta?id=11',$self);
    resetCheck(array_slice($r,0,3) === [303,'/cambiar-contrasena',''], 'ordinary reset route blocked while change mandatory');
    $page = resetRequest('GET','/cambiar-contrasena',$self); $csrf = resetCsrf($page[2]);
    $before = resetSnapshot($db);
    $r = resetRequest('POST','/cambiar-contrasena',$self,['csrf'=>$csrf,'actual'=>$temporary,'nueva'=>$new,'confirmar'=>'mismatch']);
    resetCheck($r[0] === 422 && str_contains($r[2],'Contraseña inválida o confirmación incorrecta.')
        && resetSnapshot($db) === $before && !str_contains($r[2],$temporary), 'invalid change preserves full state and does not echo credential');
    $r = resetRequest('POST','/cambiar-contrasena',$self,['csrf'=>$csrf,'actual'=>$temporary,'nueva'=>$new,'confirmar'=>$new]);
    $after = resetSnapshot($db); $expected = $before;
    $expected['usuario'][0]['password_hash'] = $after['usuario'][0]['password_hash']; $expected['usuario'][0]['debe_cambiar_password'] = 0;
    $expected['log_auditoria'][] = ['id_log'=>count($before['log_auditoria'])+1,'id_usuario'=>7,'accion'=>'Cambiar Contraseña','tabla_afectada'=>'usuario','id_registro_afectado'=>7,'detalle_cambio'=>'{"forzado":true}','ip_origen'=>'127.0.0.1'];
    $expected['sqlite_sequence'][0]['seq'] = $before['sqlite_sequence'][0]['seq'] + 1;
    resetCheck(array_slice($r,0,3) === [303,'/',''] && $after === $expected
        && password_verify($new,$after['usuario'][0]['password_hash']) && !password_verify($temporary,$after['usuario'][0]['password_hash']),
        'public mandatory change clears flag, rotates hash, and logs audit atomically');
    $page = resetRequest('GET','/personal/restablecer-cuenta?id=11',$self);
    resetCheck($page[0] === 200 && !str_contains($page[2],$temporary) && !str_contains($page[2],'<strong>'), 'new session binding admits protected form without redisplaying credential');
    $fresh = []; $before = resetSnapshot($db); $r = resetLogin($fresh,$temporary);
    resetCheck($r[0] === 422 && resetSnapshot($db) === $before, 'temporary credential rejected after real password change');
    $fresh = []; $r = resetLogin($fresh,$new);
    resetCheck(array_slice($r,0,3) === [303,'/',''], 'replacement password retains ordinary login contract');
    resetCheck(!str_contains(resetSessionBytes(),$temporary) && file_get_contents($dir . '/diagnostic.log') === '', 'final sessions/log contain no temporary credential');
} catch (Throwable $error) {
    $failed = true;
    // Fixed labels only: never dump responses, hashes, cookies, credentials or exceptions from CGI.
    echo 'FAIL preparation contract run: ' . (str_starts_with($error->getMessage(),'FAIL ') ? substr($error->getMessage(),5) : get_class($error)) . "\n";
} finally {
    $db = null;
    if ($created) {
        try {
            resetOwnedDir($parent,$dir,$name,$nonce);
            foreach (glob($dir . '/sessions/sess_*') ?: [] as $file) {
                if (is_link($file) || !is_file($file)) throw new RuntimeException('Unexpected session entry.');
                unlink($file);
            }
            if (is_dir($dir . '/sessions')) rmdir($dir . '/sessions');
            foreach (['fixture.sqlite','fixture.sqlite-journal','fixture.sqlite-wal','fixture.sqlite-shm','exception.json','diagnostic.log'] as $file) {
                if (is_link($dir . '/' . $file)) throw new RuntimeException('Linked cleanup entry.');
                if (is_file($dir . '/' . $file)) unlink($dir . '/' . $file);
            }
            // Refuse unexpected entries before removing the cooperative ownership marker.
            if (array_values(array_diff(scandir($dir),['.','..','owner.json'])) !== []) throw new RuntimeException('Unexpected fixture entry.');
            unlink($dir . '/owner.json'); rmdir($dir);
            resetCheck(!file_exists($dir),'owned temporary directory removed');
        } catch (Throwable $cleanupError) { $failed = true; echo 'FAIL cleanup; parent must inspect owned scratch: ' . $dir . "\n"; }
    }
}
echo 'CHECKS ' . $checks . ' FAILURES ' . ($failed ? '1' : '0') . "\n";
exit($failed ? 1 : 0);
