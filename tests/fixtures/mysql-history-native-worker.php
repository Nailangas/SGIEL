<?php
declare(strict_types=1);

// Explicit public dependencies; never loads bootstrap, environment or local config.
require_once dirname(__DIR__, 2) . '/models/InsurancePolicy.php';
require_once dirname(__DIR__, 2) . '/models/AssignmentHistory.php';

function nativeConnection(int $port, string $dir, string $database = ''): PDO
{
    if ($port < 1024 || $port > 65535 || $port === 3306 || !is_dir($dir)) {
        throw new RuntimeException('Invalid disposable endpoint.');
    }
    $db = new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 2,
    ]);
    $identity = $db->query('SELECT @@datadir AS dir, @@port AS port, VERSION() AS version')->fetch(PDO::FETCH_ASSOC);
    $normalize = static fn(string $s): string => strtolower(rtrim(str_replace('\\', '/', $s), '/'));
    if ($normalize((string)realpath($identity['dir'])) !== $normalize((string)realpath($dir)) ||
        (int)$identity['port'] !== $port || !str_starts_with($identity['version'], '8.4.3')) {
        throw new RuntimeException('Disposable server identity mismatch; no DDL permitted.');
    }
    if ($database !== '') {
        if (!in_array($database, ['native_rebuild', 'native_migrations'], true)) throw new RuntimeException('Invalid fixture database.');
        $db->exec("USE `$database`");
    }
    return $db;
}

// Compare canonical paths on both sides: Windows realpath uses native separators.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== realpath(__FILE__)) return;

// Public transport-only probe: no connection, database or synthetic mutation.
if (($argv[1] ?? '') === '--transport-probe') {
    echo "READY\n";
    exit(0);
}

try {
    $input = json_decode(trim((string)fgets(STDIN)), true, 512, JSON_THROW_ON_ERROR);
    $db = nativeConnection((int)$input['port'], $input['dir'], 'native_migrations');
    echo "READY\n";
    flush();
    if (trim((string)fgets(STDIN)) !== 'GO') throw new RuntimeException('Missing barrier release.');
    if ($input['mode'] === 'insurance') {
        try {
            $version = (new InsurancePolicy($db))->update(1, $input['data'], 1, $input['revision']);
            echo json_encode(['result'=>'updated', 'version'=>$version], JSON_THROW_ON_ERROR) . "\n";
        } catch (DomainException $e) {
            if ($e->getMessage() !== 'La póliza cambió. Recargue e intente nuevamente.') throw $e;
            echo json_encode(['result'=>'stale', 'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        }
    } elseif ($input['mode'] === 'assignment') {
        $db->beginTransaction();
        $before = $db->query('SELECT * FROM asignacion_sala_turno WHERE id_asignacion=1 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);
        $after = $before;
        $after['estado_cobertura'] = $before['estado_cobertura'] === 'Activa' ? 'Finalizada' : 'Activa';
        $q = $db->prepare('UPDATE asignacion_sala_turno SET estado_cobertura=? WHERE id_asignacion=1');
        $q->execute([$after['estado_cobertura']]);
        (new AssignmentHistory($db))->append($before, $after, 1);
        $db->exec("INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES (1,'Synthetic caller','asignacion_sala_turno',1,'synthetic','127.0.0.1')");
        $db->commit();
        echo "{\"result\":\"assigned\"}\n";
    } else throw new RuntimeException('Unknown worker mode.');
    exit(0);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n");
    exit(1);
}
