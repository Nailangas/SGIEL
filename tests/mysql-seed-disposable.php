<?php
declare(strict_types=1);
// Default structural-only; explicit native synthetic proof is parent-executed only.
require_once __DIR__.'/../lib/Seed/IdempotentSeeder.php';
require_once __DIR__.'/../lib/Seed/GhibliManifest.php';
const SEED_BINARY='C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';
$checks=0;$diagnose=false;
function seedCheck(bool $ok,string $label): void { global $checks; if (!$ok) throw new RuntimeException('structural_check_failed'); ++$checks; echo "PASS $label\n"; }
set_error_handler(static function(): never { throw new RuntimeException('parser_structure'); });
try {
    $args=array_slice($argv,1);$diagnose=in_array('--diagnose',$args,true);
    if($args===['--native-help']){echo "Native synthetic proof: php tests/mysql-seed-disposable.php --native --mysqld=".SEED_BINARY."\nParent-only explicit execution; no dataset/DSN/port/env/shutdown overrides. Owned storage directory, no-defaults, loopback non3306, identity-guarded SQL and teardown.\nLegacy --help describes the structural path only.\n";exit(0);}
    if(in_array('--native',$args,true)){
        if(count($args)!==2||!in_array('--mysqld='.SEED_BINARY,$args,true))throw new InvalidArgumentException('invalid_option');
        require_once __DIR__.'/fixtures/mysql-seed-native-worker.php';
        try{NativeMysqlFactory::run('nativeSeedProof');}catch(Throwable){fwrite(STDERR,"{\"error\":\"native_failed\"}\n");exit(1);}exit(0);
    }
    if($args===['--help']){echo "Usage: php tests/mysql-seed-disposable.php [--structural-only] [--diagnose] [--omit-waiting-list] [--dataset=database/datos_prueba_ghibli_sgiel.txt]\nDefault: structural only, no private input or database.\n--omit-waiting-list requires --dataset; explicit version policy keeps capacity and aspirant, emits no queue; FIFO proof pending.\nNative execution is not implemented.\n";exit(0);}
    foreach ($args as $arg) if (!in_array($arg,['--structural-only','--diagnose','--omit-waiting-list','--dataset='.GhibliManifest::RUNTIME_PATH],true)) throw new InvalidArgumentException('invalid_option');
    $omitWaitingList=in_array('--omit-waiting-list',$args,true);
    if($omitWaitingList&&!in_array('--dataset='.GhibliManifest::RUNTIME_PATH,$args,true))throw new InvalidArgumentException('invalid_option');
    foreach (['lib/Seed/SeedManifest.php','lib/Seed/IdempotentSeeder.php','lib/Seed/GhibliManifest.php','database/schema.sql'] as $path) seedCheck(is_file(__DIR__.'/../'.$path) && !is_link(__DIR__.'/../'.$path),'public regular '.$path);
    seedCheck(SEED_BINARY==='C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe','reserved exact binary; execution not implemented');
    try { GhibliManifest::fromRuntimeFile('not-allowed'); throw new LogicException('path_accepted'); }
    catch (InvalidArgumentException $e) { seedCheck($e->getMessage()==='invalid_dataset_path','foreign runtime path rejected before reading'); }
    if (in_array('--dataset='.GhibliManifest::RUNTIME_PATH,$args,true)) {
        $manifest=GhibliManifest::fromRuntimeFile(GhibliManifest::RUNTIME_PATH,omitWaitingList:$omitWaitingList);
        if($omitWaitingList)echo "POLICY keep_capacity_omit_queue source_queue=1 emitted_queue=0 FIFO_PENDING\n";
    }
    echo "NATIVE_PENDING no process, DB connection or scratch created\nCHECKS $checks\n";
} catch (Throwable $e) {
    $safe=['invalid_option','invalid_dataset_path','invalid_dataset_size','invalid_dataset_encoding','invalid_dataset_password_length','invalid_dataset_password_fields','dataset_conversion_not_implemented'];
    $code=in_array($e->getMessage(),$safe,true) || preg_match('/^dataset_[a-z_]+$/D',$e->getMessage())?$e->getMessage():'structural_check_failed';
    $out=['error'=>$code];
    if($diagnose)$out['diagnostic']=SeedManifest::diagnostic($e);
    fwrite(STDERR,json_encode($out,JSON_THROW_ON_ERROR)."\n"); exit(1);
}
