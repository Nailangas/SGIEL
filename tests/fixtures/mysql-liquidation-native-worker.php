<?php
declare(strict_types=1);

// Standalone public model: no bootstrap, autoloader, configuration or ambient DB.
require_once dirname(__DIR__, 2) . '/models/WeeklyLiquidation.php';
const LIQ_EMPTY = 'El colaborador no registra horas pendientes de liquidación en el período seleccionado.';

function liquidationIdentity(array $identity, int $port, string $dir): void
{
    $normalize = static fn(string $s): string => strtolower(rtrim(str_replace('\\', '/', $s), '/'));
    // Compare server-reported paths without resolving/reading an untrusted datadir.
    if ($normalize((string)$identity['dir']) !== $normalize($dir) ||
        (int)$identity['port'] !== $port || $identity['version'] !== '8.4.3') {
        throw new RuntimeException('Owned MySQL identity mismatch.');
    }
}
function liquidationConnection(int $port, string $dir, string $database = ''): PDO
{
    if ($port < 1024 || $port > 65535 || $port === 3306) throw new RuntimeException('Forbidden endpoint.');
    $db = new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_TIMEOUT=>2,
    ]);
    liquidationIdentity($db->query('SELECT @@datadir AS dir, @@port AS port, VERSION() AS version')->fetch(PDO::FETCH_ASSOC), $port, $dir);
    if ($database !== '') {
        if (!in_array($database, ['liq_rebuild','liq_022'], true)) throw new RuntimeException('Forbidden database.');
        $db->exec("USE `$database`");
    }
    return $db;
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== realpath(__FILE__)) return;
try {
    $input = json_decode((string)fgets(STDIN), true, 512, JSON_THROW_ON_ERROR);
    $db = liquidationConnection($input['port'], $input['dir'], 'liq_rebuild');
    echo json_encode(['ready'=>true,'connection'=>(int)$db->query('SELECT CONNECTION_ID()')->fetchColumn()], JSON_THROW_ON_ERROR) . "\n";
    flush();
    if (rtrim((string)fgets(STDIN), "\r\n") !== 'GO') throw new RuntimeException('Missing barrier release.');
    try {
        $id = (new WeeklyLiquidation($db))->emit(3, '2030-03-01', '2030-03-07', 1);
        echo json_encode(['result'=>'emitted','id'=>$id], JSON_THROW_ON_ERROR) . "\n";
    } catch (DomainException $e) {
        if ($e->getMessage() !== LIQ_EMPTY) throw $e;
        echo json_encode(['result'=>'rejected','class'=>get_class($e),'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    }
    exit(0);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n");
    exit(1);
}
