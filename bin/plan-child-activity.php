<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/ChildActivityManifest.php';
$help="Usage: php bin/plan-child-activity.php --dry-run --manifest=PATH\n       php bin/plan-child-activity.php --help\nOffline planning only; no data is applied.\n";
$args=array_slice($argv,1);
if ($args===['--help']) { echo $help; exit(0); }
if (count($args)!==2 || !in_array('--dry-run',$args,true)) { fwrite(STDERR,"invalid_options\n"); exit(2); }
$other=$args[0]==='--dry-run'?$args[1]:$args[0];
if (!str_starts_with($other,'--manifest=') || strlen($other)===11) { fwrite(STDERR,"invalid_options\n"); exit(2); }
$path=substr($other,11);
$input=(!str_contains($path,'://') && is_file($path) && ($size=@filesize($path))!==false && $size<=1048576) ? @file_get_contents($path) : false;
try {
    if ($input===false) throw new InvalidArgumentException('invalid_manifest');
    echo json_encode(ChildActivityManifest::plan($input),JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)."\n";
} catch (Throwable $e) { fwrite(STDERR,"invalid_manifest\n"); exit(2); }
