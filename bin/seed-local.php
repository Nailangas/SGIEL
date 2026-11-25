<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/GhibliManifest.php';
$help="Uso: php bin/seed-local.php [--help|--narrative|--import|--setup-control-tables]\nSin opciones: valida manifest JSON por STDIN; sin conexión ni escrituras.\n--narrative: valida narrativa sintética por STDIN con política explícita omitWaitingList; capacidad 15, FIFO pendiente.\n--import: requiere sobre JSON por STDIN y evidencia T2 protegida vigente; solo MySQL local.\n--setup-control-tables: solo crea seed_run/seed_owned tras evidencia de respaldo/restauración; exige nueva evidencia antes de --import.\nNunca pasar credenciales por argumentos. Procedimiento: docs/evidencias/ghibli-local-import.md\n";
if($argc===2&&$argv[1]==='--help'){echo $help;exit(0);}
$mode=$argv[1]??'';
if($argc>2||!in_array($mode,['','--narrative','--import','--setup-control-tables'],true)){fwrite(STDERR,"{\"error\":\"invalid_option\"}\n");exit(2);}
try{
    $operational=in_array($mode,['--import','--setup-control-tables'],true);
    if($operational){
        // Precondición local ANTES de leer conexión o intentar abrir PDO.
        $root=dirname(__DIR__).'/storage/ghibli-local-import';
        $receiptPath=$root.'/receipt.json';$keyPath=$root.'/verification.key';
        foreach([$root,$receiptPath,$keyPath] as $path)if(is_link($path)||!file_exists($path))throw new DomainException('preflight_required');
        if(!is_file($receiptPath)||!is_file($keyPath)||filesize($receiptPath)>8192||filesize($keyPath)!==32)throw new DomainException('preflight_required');
        $receipt=json_decode(file_get_contents($receiptPath),true,16,JSON_THROW_ON_ERROR);$key=file_get_contents($keyPath);
    }
    $input=stream_get_contents(STDIN,1048577);if($input===false||strlen($input)>1048576)throw new InvalidArgumentException();
    if(!$operational){
        $manifest=$mode==='--narrative'?GhibliManifest::parse($input,omitWaitingList:true):SeedManifest::parse($input);
        echo "{\"status\":\"valid\",\"writes\":false}\n";exit(0);
    }
    $envelope=json_decode($input,true,64,JSON_THROW_ON_ERROR);
    if(!is_array($envelope)||array_keys($envelope)!==($mode==='--import'?['connection','manifest']:['connection']))throw new DomainException('preflight_required');
    $c=$envelope['connection'];
    if(!is_array($c)||array_keys($c)!==['host','port','database','username','password']||$c['host']!=='127.0.0.1'||!is_int($c['port'])||$c['port']<1||$c['port']>65535||!is_string($c['database'])||!preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/D',$c['database'])||!is_string($c['username'])||!is_string($c['password']))throw new DomainException('preflight_required');
    if($mode==='--import')$manifest=SeedManifest::parse(json_encode($envelope['manifest'],JSON_THROW_ON_ERROR));
    require_once __DIR__.'/../lib/Seed/LocalAdditiveImporter.php';
    $target=$receipt['target']??'';
    if(!is_string($target)||!preg_match('/^mysql:[a-f0-9]{64}$/D',$target))throw new DomainException('preflight_required');
    // Firma/edad/destino se acreditan antes de conectar; snapshot se revalida transaccionalmente.
    GhibliLocalPreflight::verify($receipt,$target,$receipt['snapshot']??'',time(),$key);
    $db=new PDO('mysql:host=127.0.0.1;port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4',$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
    $importer=new LocalAdditiveImporter($db,$target,$key);
    $status=$mode==='--import'?$importer->apply($manifest,$receipt):$importer->setupControlTables($receipt);
    echo json_encode(['status'=>$status,'writes'=>in_array($status,['created','control_tables_created'],true)],JSON_THROW_ON_ERROR)."\n";
}catch(Throwable $e){
    $allowed=['preflight_required','director_conflict','seed_conflict','identity_conflict','role_conflict','control_tables_exist','control_setup_failed_state_may_change','import_failed_counters_may_advance'];
    $code=in_array($mode,['--import','--setup-control-tables'],true)?($e instanceof DomainException&&in_array($e->getMessage(),$allowed,true)?$e->getMessage():'preflight_required'):'invalid_manifest';
    fwrite(STDERR,json_encode(['error'=>$code])."\n");exit(2);
}
