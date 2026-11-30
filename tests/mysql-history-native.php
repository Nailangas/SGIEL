<?php
declare(strict_types=1);
/**
 * Public, synthetic MySQL 8.4.3 proof. No ambient configuration or existing server.
 * Run (long/unknown duration: parent background runner required):
 * php tests/mysql-history-native.php --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe
 * Manifest: this file, fixtures/mysql-history-native-worker.php, models/InsurancePolicy.php,
 * models/AssignmentHistory.php, database/schema.sql and migrations 019/020/021 only.
 */
if (in_array('--historical-only', $argv, true)) {
    if (array_slice($argv, 1) !== ['--historical-only', '--mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe']) {
        fwrite(STDERR, "Invalid historical-only arguments.\n");
        exit(1);
    }
    exit(require __DIR__ . '/fixtures/mysql-history-historical.php');
}
require __DIR__ . '/fixtures/mysql-history-native-worker.php';

$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    ++$checks;
    echo "PASS $label\n";
}
function timed(string $name, callable $call): mixed
{
    $start = hrtime(true);
    try { return $call(); }
    finally { printf("TIME %s %.3fs\n", $name, (hrtime(true) - $start) / 1e9); }
}
/** Read only the two authorized, nonsecret Windows directory variables. */
function serverEnvironment(callable $read): array
{
    $environment = [];
    foreach (['SystemRoot', 'WINDIR'] as $key) {
        $value = $read($key);
        if (!is_string($value) || $value === '' || str_contains($value, "\0") ||
            !preg_match('~^[A-Za-z]:[\\\\/]~', $value)) {
            throw new RuntimeException('Missing or invalid authorized Windows directory variable: ' . $key);
        }
        $environment[$key] = $value;
    }
    return $environment;
}
/** Explicit installation root: never rely on Windows argv[0]/cwd discovery. */
function serverCommand(string $binary, string $dir, array $options): array
{
    $binary = str_replace('\\', '/', $binary);
    $dir = str_replace('\\', '/', $dir);
    $base = dirname(dirname($binary));
    if ($binary === '' || $dir === '' || $base === '.' || !str_ends_with($binary, '/bin/mysqld.exe')) {
        throw new RuntimeException('Invalid explicit server paths.');
    }
    // An empty child environment has no Windows TEMP/TMP fallback. MySQL
    // validates tmpdir even for --help; set it inside our own disposable tree.
    $argv = [$binary, '--no-defaults', '--basedir=' . $base, '--datadir=' . $dir, '--tmpdir=' . dirname($dir)];
    foreach ($options as $option) {
        if (!is_string($option) || $option === '' || !str_starts_with($option, '--')) throw new RuntimeException('Invalid server argument.');
        $argv[] = $option;
    }
    return ['argv'=>$argv, 'cwd'=>$base, 'options'=>['bypass_shell'=>true]];
}
/** Line-oriented mysql client delimiter protocol; no SQL rewriting/ignored errors. */
function applySql(PDO $db, string $source): void
{
    $delimiter = ';';
    $pending = '';
    foreach (explode("\n", $source) as $line) {
        if (preg_match('/^DELIMITER (\S+)\r?$/', $line, $m)) {
            if (trim($pending) !== '') throw new RuntimeException('Unexpected pending SQL before DELIMITER.');
            $delimiter = $m[1];
            continue;
        }
        // Plain standalone comments carry no SQL; executable MySQL comments are retained.
        if ($pending === '' && (trim($line) === '' || str_starts_with(ltrim($line), '--'))) continue;
        $pending .= $line . "\n";
        $trimmed = rtrim($pending);
        if (str_ends_with($trimmed, $delimiter)) {
            $db->exec(substr($trimmed, 0, -strlen($delimiter)));
            $pending = '';
        }
    }
    if (trim($pending) !== '') throw new RuntimeException('Unterminated SQL input.');
}
function snapshot(PDO $db): array
{
    $state = [];
    foreach (['poliza_seguro','poliza_seguro_version','asignacion_sala_turno','asignacion_custodia_version','asistencia_infante','asistencia_evento','log_auditoria'] as $table) {
        $state[$table] = $db->query("SELECT * FROM `$table` ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
function rejected(PDO $db, string $sql, int $code, string $label): void
{
    $before = snapshot($db);
    try { $db->exec($sql); throw new RuntimeException('Accepted invalid SQL: ' . $label); }
    catch (PDOException $e) { check((int)($e->errorInfo[1] ?? 0) === $code, $label . ' exact MySQL error ' . $code); }
    check(snapshot($db) === $before, $label . ' stored rows unchanged');
}
function workerCommand(): array
{
    return ['argv'=>[PHP_BINARY, __DIR__ . '/fixtures/mysql-history-native-worker.php'],
        'cwd'=>__DIR__, 'env'=>serverEnvironment(static fn(string $key): string|false => getenv($key)),
        'options'=>['bypass_shell'=>true]];
}
function workerReady(string|false $line): bool
{
    return $line === "READY\n" || $line === "READY\r\n";
}
function pair(PDO $db, int $port, string $dir, string $mode, array $extra = []): array
{
    $workers = [];
    $command = workerCommand();
    try {
        for ($i = 0; $i < 2; ++$i) {
            $p = proc_open($command['argv'], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes, $command['cwd'], $command['env'], $command['options']);
            if (!is_resource($p)) throw new RuntimeException('Cannot spawn worker.');
            $workers[] = [$p, $pipes];
            fwrite($pipes[0], json_encode(['port'=>$port,'dir'=>$dir,'mode'=>$mode] + $extra, JSON_THROW_ON_ERROR) . "\n");
            fflush($pipes[0]);
        }
        foreach ($workers as [$p, $pipes]) {
            stream_set_timeout($pipes[1], 20);
            $ready = fgets($pipes[1]);
            if (!workerReady($ready)) echo 'WORKER_READY_OBSERVED ' . json_encode($ready) . "\n";
            check(workerReady($ready), "$mode worker ready at pipe barrier");
        }
        // Hold the real contested row before release. Prove both processes are
        // waiting in InnoDB, not merely launched around the same wall-clock time.
        $db->beginTransaction();
        $table = $mode === 'insurance' ? 'usuario' : 'asignacion_sala_turno';
        $db->query("SELECT * FROM `$table` WHERE " . ($mode === 'insurance' ? 'id_usuario' : 'id_asignacion') . '=1 FOR UPDATE')->fetchAll();
        foreach ($workers as [$p, $pipes]) { fwrite($pipes[0], "GO\n"); fflush($pipes[0]); }
        $deadline = microtime(true) + 20;
        do {
            $waiting = (int)$db->query('SELECT COUNT(DISTINCT REQUESTING_ENGINE_TRANSACTION_ID) FROM performance_schema.data_lock_waits')->fetchColumn();
            if ($waiting >= 2) break;
            usleep(10000); // Poll an observable lock condition; never evidence by sleep.
        } while (microtime(true) < $deadline);
        check($waiting >= 2, "$mode two distinct native transactions observed blocked before release");
        $db->commit();
        $results = [];
        foreach ($workers as [$p, $pipes]) {
            $out = stream_get_contents($pipes[1]);
            $err = stream_get_contents($pipes[2]);
            foreach ($pipes as $pipe) fclose($pipe);
            $exit = proc_close($p);
            if ($exit !== 0 || $err !== '') {
                echo "WORKER_FAILURE_STDOUT BEGIN\n$out\nWORKER_FAILURE_STDOUT END\nWORKER_FAILURE_STDERR BEGIN\n$err\nWORKER_FAILURE_STDERR END\nWORKER_FAILURE_EXIT $exit\n";
            }
            check($exit === 0 && $err === '', "$mode worker exit0 stderr empty");
            $results[] = json_decode(trim($out), true, 512, JSON_THROW_ON_ERROR);
        }
        $workers = [];
        return $results;
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        foreach ($workers as [$p, $pipes]) {
            if (!is_resource($p)) continue;
            // Close input to release READY workers; terminate only our direct child.
            if (is_resource($pipes[0])) fclose($pipes[0]);
            $status = proc_get_status($p);
            if ($status['running']) proc_terminate($p);
            foreach ([1=>'STDOUT',2=>'STDERR'] as $index=>$label) {
                if (!is_resource($pipes[$index])) continue;
                echo "WORKER_FAILURE_$label BEGIN\n" . stream_get_contents($pipes[$index]) . "\nWORKER_FAILURE_$label END\n";
                fclose($pipes[$index]);
            }
            $code = proc_close($p);
            echo 'WORKER_FAILURE_EXIT ' . json_encode(['observed'=>$status['exitcode'],'close'=>$code,'terminated'=>$status['running']]) . "\n";
        }
    }
}
/** Only fixed logs of this invocation; never scans datadir or ambient paths. */
function ownedServerDiagnostics(string $root): string
{
    $output = "OWNED_SERVER_DIAGNOSTICS_BEGIN\n";
    $canonicalRoot = realpath($root);
    foreach (['server.stdout', 'server.stderr', 'server.log'] as $name) {
        $path = $root . DIRECTORY_SEPARATOR . $name;
        if (!file_exists($path)) { $output .= "$name MISSING\n"; continue; }
        $canonicalPath = realpath($path);
        if ($canonicalRoot === false || $canonicalPath === false || is_link($path) ||
            dirname($canonicalPath) !== $canonicalRoot || !is_file($path)) {
            $output .= "$name REFUSED_NOT_OWNED_REGULAR_LOG\n";
            continue;
        }
        $bytes = file_get_contents($path, false, null, 0, 1048576);
        if ($bytes === false) { $output .= "$name READ_FAILED\n"; continue; }
        $output .= "$name BEGIN bytes=" . strlen($bytes) . "\n" . $bytes . "\n$name END\n";
        if (filesize($path) > strlen($bytes)) $output .= "$name TRUNCATED_AT_1048576_BYTES\n";
    }
    return $output . "OWNED_SERVER_DIAGNOSTICS_END\n";
}
function removeOwned(string $root): void
{
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        if ($item->isLink()) throw new RuntimeException('Refusing cleanup through symlink.');
        if ($item->isDir()) rmdir($item->getPathname()); else unlink($item->getPathname());
    }
    rmdir($root);
}

$root = null;
$server = null;
$db = null;
$cleanupSafe = true;
$exit = 1;
try {
    $args = getopt('', ['mysqld:', 'structural-only']);
    $repo = dirname(__DIR__);
    $schema = file_get_contents($repo . '/database/schema.sql');
    $migrationPaths = ['019_asistencia_custodia_historica.sql','020_poliza_seguro_versiones.sql','021_asignacion_custodia_versiones.sql'];
    $migrations = array_map(static fn($p) => file_get_contents($repo . '/database/migrations/' . $p), $migrationPaths);
    check(str_contains($schema, $migrations[2]), 'schema contains exact complete prepared021 bytes');
    check(strpos($schema, 'CREATE TABLE `asignacion_custodia_version`') > strpos($schema, 'CREATE TABLE `usuario`'), '021 follows its parents');
    $probe = serverCommand('C:\\Public MySQL\\bin\\mysqld.exe', 'C:\\OS Temp\\own fixture\\data', ['--initialize-insecure']);
    check($probe === ['argv'=>['C:/Public MySQL/bin/mysqld.exe','--no-defaults','--basedir=C:/Public MySQL','--datadir=C:/OS Temp/own fixture/data','--tmpdir=C:/OS Temp/own fixture','--initialize-insecure'], 'cwd'=>'C:/Public MySQL', 'options'=>['bypass_shell'=>true]], 'Windows initialize argv paths spaces basedir cwd and no-shell contract');
    $probe = serverCommand('C:/Public MySQL/bin/mysqld.exe', 'C:/OS Temp/own fixture/data', ['--bind-address=127.0.0.1','--port=43307','--mysqlx=OFF']);
    check($probe['argv'] === ['C:/Public MySQL/bin/mysqld.exe','--no-defaults','--basedir=C:/Public MySQL','--datadir=C:/OS Temp/own fixture/data','--tmpdir=C:/OS Temp/own fixture','--bind-address=127.0.0.1','--port=43307','--mysqlx=OFF'], 'startup shares initialize explicit paths without empty or shell-quoted arguments');
    $requestedKeys = [];
    $environmentProbe = serverEnvironment(static function (string $key) use (&$requestedKeys): string {
        $requestedKeys[] = $key;
        return 'C:\\Windows';
    });
    check($requestedKeys === ['SystemRoot','WINDIR'] && $environmentProbe === ['SystemRoot'=>'C:\\Windows','WINDIR'=>'C:\\Windows'], 'mysqld environment reads and contains only SystemRoot WINDIR');
    try {
        serverEnvironment(static fn(string $key): string => '');
        throw new RuntimeException('Missing Windows environment accepted.');
    } catch (RuntimeException $e) {
        check($e->getMessage() === 'Missing or invalid authorized Windows directory variable: SystemRoot', 'missing Windows directory fails closed without fallback environment');
    }
    if (isset($args['structural-only'])) {
        check(workerReady("READY\n") && workerReady("READY\r\n") && !workerReady(false) && !workerReady("READY garbage\n"), 'worker readiness accepts only exact LF or Windows CRLF frames');
        $launch = workerCommand();
        check(array_keys($launch['env']) === ['SystemRoot','WINDIR'] && $launch['options'] === ['bypass_shell'=>true], 'worker launch has narrow Windows environment and no shell');
        $p = proc_open([...$launch['argv'], '--transport-probe'], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes, $launch['cwd'], $launch['env'], $launch['options']);
        if (!is_resource($p)) throw new RuntimeException('Cannot launch worker transport probe.');
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        $code = proc_close($p);
        check($code === 0 && $err === '' && workerReady($out), 'real worker entry dependencies stdout framing exit0 stderr empty without DB');
        // No scratch required: test the missing-log path against an absent synthetic root.
        $absent = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sgiel-absent-' . bin2hex(random_bytes(12));
        check(ownedServerDiagnostics($absent) === "OWNED_SERVER_DIAGNOSTICS_BEGIN\nserver.stdout MISSING\nserver.stderr MISSING\nserver.log MISSING\nOWNED_SERVER_DIAGNOSTICS_END\n", 'owned diagnostic labels missing logs without reading ambient paths');
        echo "CHECKS: $checks\nFAILURES: 0\n"; exit(0);
    }
    $binary = str_replace('\\', '/', (string)($args['mysqld'] ?? ''));
    if ($binary !== 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe' || !is_file($binary)) throw new RuntimeException('Explicit authorized mysqld binary required.');
    if (!extension_loaded('pdo_mysql')) throw new RuntimeException('pdo_mysql required.');
    $serverEnvironment = serverEnvironment(static fn(string $key): string|false => getenv($key));
    foreach ($serverEnvironment as $key => $directory) {
        if (!is_dir($directory)) throw new RuntimeException('Authorized Windows directory does not exist: ' . $key);
    }
    $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sgiel-native-' . bin2hex(random_bytes(12));
    if (!mkdir($root, 0700)) throw new RuntimeException('Cannot create fresh OS temp directory.');
    echo "OWNED_TEMP $root\n";
    $dir = $root . '/data';
    mkdir($dir, 0700);
    $listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$listener) throw new RuntimeException('Cannot reserve free port.');
    $endpoint = stream_socket_get_name($listener, false);
    $port = (int)substr($endpoint, strrpos($endpoint, ':') + 1);
    fclose($listener);
    if ($port === 3306) throw new RuntimeException('Forbidden port.');
    timed('initialize', function () use ($binary, $dir, $root, $serverEnvironment): void {
        $command = serverCommand($binary, $dir, ['--initialize-insecure']);
        $p = proc_open($command['argv'], [0=>['pipe','r'],1=>['file',$root . '/init.stdout','w'],2=>['file',$root . '/init.stderr','w']], $pipes, $command['cwd'], $serverEnvironment, $command['options']);
        if (!is_resource($p)) throw new RuntimeException('Cannot initialize server.');
        fclose($pipes[0]);
        $code = proc_close($p);
        echo 'INIT_STDOUT ' . file_get_contents($root . '/init.stdout');
        echo 'INIT_STDERR ' . file_get_contents($root . '/init.stderr');
        check($code === 0, 'mysqld initialize exit0');
    });
    $command = serverCommand($binary, $dir, ['--bind-address=127.0.0.1','--port=' . $port,'--mysqlx=OFF','--pid-file=' . str_replace('\\', '/', $root) . '/owned.pid','--log-error=' . str_replace('\\', '/', $root) . '/server.log']);
    $server = proc_open($command['argv'], [0=>['pipe','r'],1=>['file',$root . '/server.stdout','w'],2=>['file',$root . '/server.stderr','w']], $pipes, $command['cwd'], $serverEnvironment, $command['options']);
    if (!is_resource($server)) throw new RuntimeException('Cannot start owned server.');
    fclose($pipes[0]);
    echo 'OWNED_PID ' . proc_get_status($server)['pid'] . " PORT $port\n";
    timed('startup-identity', function () use (&$db, $port, $dir, $server): void {
        $deadline = microtime(true) + 90;
        do {
            $status = proc_get_status($server);
            if (!$status['running']) throw new RuntimeException('Owned server exited during startup; exitcode=' . $status['exitcode'] . '; diagnostics emitted before cleanup.');
            try { $db = nativeConnection($port, $dir); break; }
            catch (PDOException $e) { if (microtime(true) >= $deadline) throw $e; usleep(50000); }
        } while (true);
        check(true, 'datadir port VERSION guard before all DDL');
    });
    timed('full-schema-rebuild', function () use ($db, $schema): void {
        $db->exec('CREATE DATABASE native_rebuild');
        $db->exec('USE native_rebuild');
        applySql($db, $schema);
        check((int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='native_rebuild' AND table_name='asignacion_custodia_version'")->fetchColumn() === 1, 'full rebuild has021 table');
        check((int)$db->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema='native_rebuild' AND trigger_name IN ('asignacion_version_no_update','asignacion_version_no_delete')")->fetchColumn() === 2, 'full rebuild has both021 triggers');
        check((int)$db->query('SELECT @@foreign_key_checks')->fetchColumn() === 1, 'full rebuild restores FK checks');
        // The dump intentionally disables FK checks for its pre-existing forward references.
        $missing = $db->query("SELECT k.REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE k LEFT JOIN information_schema.TABLES t ON t.TABLE_SCHEMA=k.REFERENCED_TABLE_SCHEMA AND t.TABLE_NAME=k.REFERENCED_TABLE_NAME WHERE k.TABLE_SCHEMA='native_rebuild' AND k.REFERENCED_TABLE_NAME IS NOT NULL AND t.TABLE_NAME IS NULL")->fetchAll();
        check($missing === [], 'rebuild FK dependency targets all exist');
    });
    $db->exec('CREATE DATABASE native_migrations');
    $db->exec('USE native_migrations');
    // Minimal synthetic parents, not a substitute for the separately tested full schema.
    applySql($db, "CREATE TABLE rol (id_rol INT PRIMARY KEY,nombre_rol VARCHAR(50));\nCREATE TABLE usuario (id_usuario INT PRIMARY KEY,id_rol INT,activo INT);\nCREATE TABLE auxiliar_sala (id_auxiliar INT PRIMARY KEY);\nCREATE TABLE espacio_formativo (id_espacio INT PRIMARY KEY);\nCREATE TABLE asignacion_sala_turno (id_asignacion INT PRIMARY KEY,id_auxiliar INT,id_espacio INT,fecha_asignacion DATE,turno VARCHAR(10),estado_cobertura VARCHAR(30),asignado_por_directora INT);\nCREATE TABLE asistencia_infante (id_asistencia INT PRIMARY KEY,estado_presentismo VARCHAR(30));\nCREATE TABLE poliza_seguro (id_poliza INT PRIMARY KEY,numero_poliza VARCHAR(60) UNIQUE,compania_aseguradora VARCHAR(100),tipo_cobertura VARCHAR(80),fecha_vigencia_desde DATE,fecha_vencimiento DATE,estado_poliza VARCHAR(30));\nCREATE TABLE log_auditoria (id_log BIGINT AUTO_INCREMENT PRIMARY KEY,id_usuario INT,accion VARCHAR(100),tabla_afectada VARCHAR(60),id_registro_afectado INT,detalle_cambio TEXT,ip_origen VARCHAR(45));\n");
    timed('actual-migrations019020021', function () use ($db, $migrations): void { foreach ($migrations as $sql) applySql($db, $sql); check(true, 'actual migration bytes applied without rewriting'); });
    $db->exec("INSERT INTO rol VALUES (1,'SuperAdmin'); INSERT INTO usuario VALUES (1,1,1); INSERT INTO auxiliar_sala VALUES (1); INSERT INTO espacio_formativo VALUES (1); INSERT INTO asignacion_sala_turno VALUES (1,1,1,'2030-01-01','Manana','Activa',1); INSERT INTO asistencia_infante VALUES (1,'Presente'); INSERT INTO poliza_seguro VALUES (1,'SYNTHETIC','Synthetic','Edilicio EBY','2030-01-01','2030-12-31','Vigente')");
    $event = "INSERT INTO asistencia_evento (id_asistencia,id_usuario,fecha,hora_registro,estado_presentismo,id_asignacion,id_auxiliar,id_espacio,fecha_asignacion,turno,estado_cobertura) VALUES (1,1,'2030-01-01','10:00:00','Presente',1,1,1,'2030-01-01','Manana','Activa')";
    $db->exec($event);
    check((int)$db->query('SELECT COUNT(*) FROM asistencia_evento')->fetchColumn() === 1, '019 valid append');
    rejected($db, str_replace("VALUES (1,1,", "VALUES (1,999,", $event), 1452, '019 actor FK');
    foreach (['asistencia_evento'=>'Attendance events are immutable','poliza_seguro_version'=>'Insurance versions are immutable','asignacion_custodia_version'=>'Assignment versions are immutable'] as $table=>$message) {
        if ($table !== 'asistencia_evento') {
            $sql = $table === 'poliza_seguro_version'
                ? "INSERT INTO $table (id_poliza,version,id_usuario,operacion,origen_anterior,anterior,posterior,capturado_en) VALUES (1,1,1,'Actualizar','Baseline','{}','{}',NOW())"
                : "INSERT INTO $table (id_asignacion,version,id_usuario,origen_anterior,anterior,posterior,capturado_en) VALUES (1,1,1,'Desconocido','{}','{}',NOW())";
            $db->exec($sql);
            rejected($db, str_replace("'{}','{}'", "'{}','invalid-json'", str_replace('VALUES (1,1,1,', 'VALUES (1,2,1,', $sql)), 3140, "$table JSON");
            rejected($db, $sql, 1062, "$table uniqueness");
            rejected($db, str_replace('VALUES (1,1,1,', 'VALUES (1,0,1,', $sql), 3819, "$table positive version");
            rejected($db, str_replace('VALUES (1,1,1,', 'VALUES (999,2,1,', $sql), 1452, "$table parent FK");
            rejected($db, str_replace('VALUES (1,1,1,', 'VALUES (1,2,999,', $sql), 1452, "$table actor FK");
        }
        foreach (["UPDATE $table SET id_usuario=id_usuario", "DELETE FROM $table"] as $sql) {
            $before = snapshot($db);
            try { $db->exec($sql); throw new RuntimeException('Immutable trigger did not reject.'); }
            catch (PDOException $e) { check(($e->errorInfo[1] ?? 0) === 1644 && ($e->errorInfo[2] ?? '') === $message, "$table exact immutable trigger message"); }
            check(snapshot($db) === $before, "$table immutable rows unchanged");
        }
    }
    $data = ['numero_poliza'=>'SYNTHETIC','compania_aseguradora'=>'Native update','tipo_cobertura'=>'Edilicio EBY','fecha_vigencia_desde'=>'2030-01-01','fecha_vencimiento'=>'2030-12-31'];
    timed('insurance-concurrency', function () use ($db, $port, $dir, $data): void {
        $model = new InsurancePolicy($db);
        $beforeAudit = (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
        $results = pair($db, $port, $dir, 'insurance', ['data'=>$data,'revision'=>$model->revision(1)]);
        $kinds = array_column($results, 'result'); sort($kinds);
        check($kinds === ['stale','updated'], 'public InsurancePolicy exactly one update one exact stale rejection');
        check(count($model->versions(1)) === 2 && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() === $beforeAudit + 1, 'insurance exactly one new version and audit');
    });
    timed('assignment-concurrency', function () use ($db, $port, $dir): void {
        $before = $db->query('SELECT * FROM asignacion_sala_turno WHERE id_asignacion=1')->fetch(PDO::FETCH_ASSOC);
        $results = pair($db, $port, $dir, 'assignment');
        check(array_column($results, 'result') === ['assigned','assigned'], 'both caller-locked public helper transactions commit');
        $versions = (new AssignmentHistory($db))->versions(1);
        check(array_map('intval', array_column($versions, 'version')) === [1,2,3], 'assignment versions serialized unique consecutive');
        check(json_decode($versions[2]['anterior'], true) === json_decode($versions[1]['posterior'], true), 'assignment snapshots form serialized chain');
        check($db->query('SELECT * FROM asignacion_sala_turno WHERE id_asignacion=1')->fetch(PDO::FETCH_ASSOC) === $before, 'two assignment transitions restore initial row');
    });
    timed('audit-rollback', function () use ($db, $data): void {
        $db->exec("CREATE TRIGGER synthetic_audit_failure BEFORE INSERT ON log_auditoria FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic audit failure'");
        $before = snapshot($db);
        $model = new InsurancePolicy($db);
        try { $model->update(1, $data, 1, $model->revision(1)); throw new RuntimeException('Expected audit rollback.'); }
        catch (PDOException $e) { check(($e->errorInfo[2] ?? '') === 'synthetic audit failure', 'insurance audit failure observed'); }
        check(snapshot($db) === $before && !$db->inTransaction(), 'insurance row history audit rollback atomic');
        $db->beginTransaction();
        try {
            $row = $db->query('SELECT * FROM asignacion_sala_turno WHERE id_asignacion=1 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);
            $after = $row; $after['estado_cobertura'] = 'Finalizada';
            $db->exec("UPDATE asignacion_sala_turno SET estado_cobertura='Finalizada' WHERE id_asignacion=1");
            (new AssignmentHistory($db))->append($row, $after, 1);
            $db->exec("INSERT INTO log_auditoria (accion) VALUES ('synthetic')");
            throw new RuntimeException('Expected caller audit failure.');
        } catch (PDOException $e) { $db->rollBack(); check(($e->errorInfo[2] ?? '') === 'synthetic audit failure', 'assignment caller audit failure observed'); }
        check(snapshot($db) === $before, 'assignment row history audit rollback atomic');
        $db->exec('DROP TRIGGER synthetic_audit_failure');
    });
    echo "LIMIT: assignment caller is synthetic; not all five application owners. InnoDB AUTO_INCREMENT reservations are not transactional; rollback checks rows, not gap-free counters. No production deployment or complete migration inventory proof.\n";
    $exit = 0;
} catch (Throwable $e) {
    fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n");
} finally {
    if (is_resource($server)) {
        timed('owned-server-cleanup', function () use (&$db, &$server, &$exit, &$cleanupSafe, $root): void {
            if ($db instanceof PDO) {
                try { $db->exec('SHUTDOWN'); } catch (PDOException $e) { echo 'SHUTDOWN ' . $e->getMessage() . "\n"; }
                $db = null;
            }
            $deadline = microtime(true) + 20;
            while (proc_get_status($server)['running'] && microtime(true) < $deadline) usleep(50000);
            if (proc_get_status($server)['running']) proc_terminate($server); // Only our direct proc handle.
            $status = proc_get_status($server);
            echo 'OWNED_SERVER_FINAL_STATUS ' . json_encode(['pid'=>$status['pid'],'running'=>$status['running'],'exitcode'=>$status['exitcode']], JSON_THROW_ON_ERROR) . "\n";
            proc_close($server);
            if ($status['running']) { $exit = 1; $cleanupSafe = false; fwrite(STDERR, "Cleanup not proven; retain owned temp: $root\n"); $server = null; return; }
            $server = null;
            echo "CLEANUP owned server stopped\n";
        });
    }
    if ($root !== null && is_dir($root)) {
        // Capture after process teardown and before any removal, on success or failure.
        echo ownedServerDiagnostics($root);
    }
    if ($root !== null && $server === null && $cleanupSafe && is_dir($root)) {
        // No cleanup of any earlier run, repository scratch or ambient data.
        try { removeOwned($root); echo "CLEANUP owned temp removed\n"; }
        catch (Throwable $e) { $exit = 1; fwrite(STDERR, "Residual $root: {$e->getMessage()}\n"); }
    }
}
echo "CHECKS: $checks\nFAILURES: " . ($exit === 0 ? '0' : '1') . "\n";
exit($exit);
