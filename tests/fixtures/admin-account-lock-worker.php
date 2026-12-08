<?php
declare(strict_types=1);
try {
    stream_set_timeout(STDIN, 20);
    $cap=json_decode((string)fgets(STDIN),true,512,JSON_THROW_ON_ERROR);
    if (!is_array($cap) || !is_int($cap['port']??null) || $cap['port']<1024 || $cap['port']>65535 || $cap['port']===3306 || ($cap['database']??'')!=='seed_fixture' || !is_string($cap['dir']??null) || !is_string($cap['pid']??null) || !is_int($cap['server']??null) || !in_array($cap['case']??null,['insurance','kiosk'],true)) throw new RuntimeException('invalid_capability');
    $db=new PDO('mysql:host=127.0.0.1;port='.$cap['port'].';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>2]);
    $id=$db->query('SELECT @@datadir AS dir,@@port AS port,VERSION() AS version,@@pid_file AS pid,@@server_id AS server')->fetch(PDO::FETCH_ASSOC);
    $norm=static fn($s)=>strtolower(rtrim(str_replace('\\','/',(string)$s),'/'));
    if ($norm($id['dir'])!==$norm($cap['dir']) || $norm($id['pid'])!==$norm($cap['pid']) || (int)$id['port']!==$cap['port'] || (int)$id['server']!==$cap['server'] || $id['version']!=='8.4.3') throw new RuntimeException('identity_mismatch');
    $db->exec('USE seed_fixture');
    if ($db->query('SELECT DATABASE()')->fetchColumn()!=='seed_fixture') throw new RuntimeException('database_mismatch');
    require dirname(__DIR__,2).'/models/InsurancePolicy.php'; require dirname(__DIR__,2).'/models/KioskAttendance.php';
    echo json_encode(['ready'=>true,'connection'=>(int)$db->query('SELECT CONNECTION_ID()')->fetchColumn()],JSON_THROW_ON_ERROR)."\n"; flush();
    if (rtrim((string)fgets(STDIN),"\r\n")!=='GO') throw new RuntimeException('barrier_timeout');
    try {
        if ($cap['case']==='insurance') (new InsurancePolicy($db))->save(['numero_poliza'=>'SYN','compania_aseguradora'=>'Synthetic','tipo_cobertura'=>'Responsabilidad Civil','fecha_vigencia_desde'=>'2030-01-01','fecha_vencimiento'=>'2030-12-31'],1);
        else (new KioskAttendance($db))->regularize(1,'10:00','synthetic',1);
        echo "{\"result\":\"accepted\"}\n";
    } catch (Throwable $e) { echo json_encode(['result'=>'rejected','class'=>get_class($e),'message'=>$e->getMessage()],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n"; }
    exit(0);
} catch (Throwable $e) { fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n"); exit(1); }
