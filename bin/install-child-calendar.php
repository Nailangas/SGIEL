<?php
declare(strict_types=1);

$help = "Usage: php bin/install-child-calendar.php --dry-run --actor USER | --apply --actor USER --backup PATH --journal PATH | --help\n"
    . "  --dry-run  Read-only preflight; connects to the project database.\n"
    . "  --actor    Actual operator username (not password authentication).\n"
    . "  --apply    Apply the provisional calendar; backup and journal must be new files under storage.\n"
    . "  --help     Show help without connecting.\n";
$args=array_slice($argv,1);
if ($args===['--help']) { echo $help; exit(0); }
if ($args===[]) { echo $help; exit(2); }
$apply=false; $backup=null; $journal=null; $actor=null;
if (count($args)===3 && $args[0]==='--dry-run' && $args[1]==='--actor' && $args[2]!=='') {
    $actor=$args[2];
    // Explicitly read-only.
} elseif (count($args)===7 && $args[0]==='--apply') {
    for ($i=1;$i<7;$i+=2) {
        if ($args[$i]==='--backup' && $backup===null) $backup=$args[$i+1];
        elseif ($args[$i]==='--journal' && $journal===null) $journal=$args[$i+1];
        elseif ($args[$i]==='--actor' && $actor===null && $args[$i+1]!=='') $actor=$args[$i+1];
        else { fwrite(STDERR,"Invalid option; use --help.\n"); exit(2); }
    }
    $storage=realpath(__DIR__.'/../storage');
    $safe=static function (?string $path) use ($storage): bool {
        if ($path===null || $path==='' || $storage===false || is_link(__DIR__.'/../storage') || is_link($path) || file_exists($path)) return false;
        $parent=realpath(dirname($path));
        if ($parent===false || is_link(dirname($path))) return false;
        $normalize=static fn(string $p):string => strtolower(str_replace('\\','/',rtrim($p,'/\\')));
        return ($normalize($parent)===$normalize($storage) || str_starts_with($normalize($parent),$normalize($storage).'/')) && !in_array(basename($path),['.','..'],true);
    };
    if ($actor===null || !$safe($backup) || !$safe($journal) || $backup===$journal) { fwrite(STDERR,"Invalid backup or journal path; use new files under storage.\n"); exit(2); }
    $apply=true;
} else { fwrite(STDERR,"Invalid option; use --help.\n"); exit(2); }
try {
    require_once __DIR__.'/../lib/Seed/ChildCalendarInstaller.php';
    require_once __DIR__.'/../config/Database.php';
    $plan=json_decode(file_get_contents(__DIR__.'/../tests/fixtures/garden-period-plan.json'),true,512,JSON_THROW_ON_ERROR);
    $evidence=json_decode(file_get_contents(__DIR__.'/../tests/fixtures/garden-period-calendar.json'),true,512,JSON_THROW_ON_ERROR);
    $installer=new ChildCalendarInstaller(Database::getConexion(),$actor);
    $result=$apply ? $installer->apply($plan,$evidence,$backup,$journal) : $installer->preflight($plan,$evidence);
    echo ($apply ? 'Apply: ' : 'Read-only preflight: ').json_encode($result,JSON_THROW_ON_ERROR)."\n";
} catch (Throwable $e) {
    fwrite(STDERR,($apply ? 'Apply failed: '.$e->getMessage() : 'Preflight failed; no changes made.')."\n");
    exit(1);
}
