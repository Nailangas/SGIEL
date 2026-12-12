<?php
declare(strict_types=1);

require_once __DIR__.'/../lib/Seed/ChildCalendarComparison.php';

/** The injectable connection permits isolated command tests without configurable live targets. */
function childCalendarCompareMain(array $args, ?callable $connection = null): int
{
    $help="Usage: php bin/child-calendar-compare.php --read-only [--details] | --help\n"
        ."  --read-only  Compare the child calendar without writing.\n"
        ."  --details    Include bounded aggregate difference categories.\n"
        ."  --help       Show this help offline.\n";
    if ($args===['--help']) { echo $help; return 0; }
    if ($args===[]) { echo $help; return 2; }
    if ($args!==['--read-only'] && $args!==['--read-only','--details']) { fwrite(STDERR,"Invalid option; use --help.\n"); return 2; }
    $details=count($args)===2;
    $stage='bootstrap';
    set_error_handler(static function (): never { throw new ErrorException(); });
    try {
        if ($connection===null) {
            require_once __DIR__.'/../config/Database.php';
            $connection=static fn(): PDO => Database::getConexion();
        }
        $stage='manifest';
        $plan=json_decode(file_get_contents(__DIR__.'/../tests/fixtures/garden-period-plan.json'),true,512,JSON_THROW_ON_ERROR);
        $evidence=json_decode(file_get_contents(__DIR__.'/../tests/fixtures/garden-period-calendar.json'),true,512,JSON_THROW_ON_ERROR);
        $rows=ProvisionalChildCalendar::build($plan,$evidence);
        $stage='connection'; $db=$connection();
        $stage='comparison'; $counts=(new ChildCalendarComparison($db))->compare($rows,$details);
        echo json_encode(['status'=>'success','comparison'=>$counts],JSON_THROW_ON_ERROR)."\n";
        return 0;
    } catch (Throwable $e) {
        fwrite(STDERR,json_encode(['status'=>'failure','stage'=>$stage,'code'=>$e instanceof PDOException?'database_error':'unclassified'],JSON_THROW_ON_ERROR)."\n");
        return 1;
    } finally { restore_error_handler(); }
}

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME'])===__FILE__) exit(childCalendarCompareMain(array_slice($argv,1)));
