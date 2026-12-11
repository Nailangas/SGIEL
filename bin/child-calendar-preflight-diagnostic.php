<?php
declare(strict_types=1);

$help = "Usage: php bin/child-calendar-preflight-diagnostic.php --read-only | --help\n"
    . "  --read-only  Run database preflight as the human-authorized actor andrea.motte; no password authentication.\n"
    . "  --help       Show this help offline.\n";
$args = array_slice($argv, 1);
if ($args === ['--help']) { echo $help; exit(0); }
if ($args === []) { echo $help; exit(2); }
if ($args !== ['--read-only']) { fwrite(STDERR, "Invalid option; use --help.\n"); exit(2); }

$stage = 'bootstrap';
set_error_handler(static function (): never { throw new ErrorException(); });
try {
    require_once __DIR__.'/../lib/Seed/ChildCalendarInstaller.php';
    require_once __DIR__.'/../config/Database.php';
    $stage = 'manifest';
    $plan = json_decode(file_get_contents(__DIR__.'/../tests/fixtures/garden-period-plan.json'), true, 512, JSON_THROW_ON_ERROR);
    $evidence = json_decode(file_get_contents(__DIR__.'/../tests/fixtures/garden-period-calendar.json'), true, 512, JSON_THROW_ON_ERROR);
    $stage = 'preflight';
    $result = (new ChildCalendarInstaller(Database::getConexion(), 'andrea.motte'))->preflight($plan, $evidence);
    echo json_encode(['status' => 'success', 'preflight' => $result], JSON_THROW_ON_ERROR)."\n";
} catch (Throwable $e) {
    $failure = ['status' => 'failure', 'stage' => $stage, 'code' => 'unclassified'];
    if ($e instanceof PDOException) {
        $failure['code'] = 'database_error';
        $state = $e->errorInfo[0] ?? $e->getCode();
        if (is_string($state) && preg_match('/\A[A-Za-z0-9]{5}\z/D', $state)) $failure['sqlstate'] = $state;
        $driver = $e->errorInfo[1] ?? null;
        if (is_int($driver)) $failure['driver_code'] = $driver;
    } elseif ($e instanceof RuntimeException && in_array($e->getMessage(), [
        'actor_not_authorized', 'incompatible_schema', 'invalid_manifest', 'metadata_unavailable', 'unsupported_database',
    ], true)) {
        $failure['code'] = $e->getMessage();
    }
    fwrite(STDERR, json_encode($failure, JSON_THROW_ON_ERROR)."\n");
    exit(1);
}
