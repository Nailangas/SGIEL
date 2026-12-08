<?php
declare(strict_types=1);
foreach (['AnnualReportAI','Usuario','DirectorPolicy','ProtectedEvidence','ReportAttachment'] as $class) require dirname(__DIR__,2).'/models/'.$class.'.php';
try {
    [$script,$port,$root,$server,$slot,$mode,$reportToken,$selectionToken]=$argv;
    $db=new PDO('mysql:host=127.0.0.1;port='.(int)$port.';dbname=evidence_fixture;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_TIMEOUT=>2,PDO::ATTR_EMULATE_PREPARES=>false]);
    $id=$db->query('SELECT @@datadir,@@server_id')->fetch(PDO::FETCH_NUM);
    $norm=static fn($s)=>strtolower(rtrim(str_replace('\\','/',(string)$s),'/'));
    if ($norm($id[0])!==$norm($root.'/data') || (int)$id[1] !== (int)$server) throw new RuntimeException('identity');
    $barrier=$root.'/'.$mode;
    if (file_put_contents($barrier.'/ready'.$slot,'1')!==1) throw new RuntimeException('barrier');
    $deadline=microtime(true)+10;
    while (!is_file($barrier.'/go')) { if (microtime(true)>$deadline) throw new RuntimeException('barrier_timeout'); usleep(20000); }
    $model=new ReportAttachment($db);
    try {
        if ($mode==='store') $model->store(1,1,'race.pdf',"%PDF-1.4\nsynthetic\n%%EOF",$reportToken);
        elseif ($mode==='select') $model->saveSelection(1,1,[(int)$argv[8+(int)$slot]],$reportToken,$selectionToken);
        else throw new RuntimeException('mode');
        exit(0);
    } catch (OverflowException $e) { if ($mode!=='store' || $e->getMessage()!=='Límite de adjuntos alcanzado.') throw $e; exit(10); }
      catch (DomainException $e) { if ($mode!=='select' || $e->getMessage()!=='El informe o la selección cambió.') throw $e; exit(10); }
} catch (Throwable $e) { fwrite(STDERR,"worker_failed ".get_class($e)."\n"); exit(20); }
