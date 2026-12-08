<?php
declare(strict_types=1);
require dirname(__DIR__, 2).'/models/ProtectedEvidence.php';
try {
    [$script,$port,$root,$server,$slot]=$argv;
    $db=new PDO('mysql:host=127.0.0.1;port='.(int)$port.';dbname=evidence_fixture;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>2,PDO::ATTR_EMULATE_PREPARES=>false]);
    $id=$db->query('SELECT @@datadir, @@server_id')->fetch(PDO::FETCH_NUM);
    $norm=static fn($s)=>strtolower(rtrim(str_replace('\\','/',(string)$s),'/'));
    if ($norm($id[0])!==$norm($root.'/data') || (int)$id[1] !== (int)$server) throw new RuntimeException('identity');
    if (file_put_contents($root.'/ready'.$slot,'1')!==1) throw new RuntimeException('barrier');
    $deadline=microtime(true)+30;
    while (!is_file($root.'/go')) { if (microtime(true)>$deadline) throw new RuntimeException('barrier_timeout'); usleep(20000); }
    try { (new ProtectedEvidence($db))->store(1,1,'race.pdf',"%PDF-1.4\nsynthetic\n%%EOF"); $code=0; }
    catch (OverflowException) { $code=10; }
    $db=null;
    exit($code);
} catch (Throwable $e) { fwrite(STDERR,"worker_failed\n"); exit(20); }
