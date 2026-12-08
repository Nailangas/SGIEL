<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/AnnualReportAI.php';
require dirname(__DIR__).'/models/Usuario.php';
require dirname(__DIR__).'/models/DirectorPolicy.php';
require dirname(__DIR__).'/models/ProtectedEvidence.php';
require dirname(__DIR__).'/services/EvidenceAppendix.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,anio_ejercicio INTEGER,tipo_plantilla TEXT,periodo_mes INTEGER,estado_documento TEXT);
CREATE TABLE annual_report_reopenings(id INTEGER PRIMARY KEY,report_id INTEGER,year INTEGER,report_json TEXT);
CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY);
CREATE TABLE insurance_policy_attachment(id INTEGER PRIMARY KEY,policy_id INTEGER,filename TEXT,mime TEXT,payload BLOB,created_at TEXT);
CREATE TABLE report_evidence(report_id INTEGER,epoch INTEGER,attachment_id INTEGER);
CREATE TABLE report_attachment(id INTEGER PRIMARY KEY,report_id INTEGER,epoch INTEGER,filename TEXT,mime TEXT,payload BLOB);
CREATE TABLE report_attachment_selection(report_id INTEGER,epoch INTEGER,attachment_id INTEGER);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Admin'); INSERT INTO usuario VALUES(1,1,1),(2,1,1),(3,2,1),(4,1,0),(5,2,1);
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1);
INSERT INTO memoria_anual_ia VALUES(1,2025,'memoria_anual_dgpjrp',0,'Aprobado Oficial'),(2,2025,'memoria_anual_dgpjrp',0,'Aprobado Oficial'),(3,2025,'memoria_anual_dgpjrp',0,'Borrador Preliminar');
INSERT INTO poliza_seguro VALUES(1);");
function check(bool $ok,string $name):void { if(!$ok) throw new RuntimeException('FAIL '.$name); echo "PASS $name\n"; }
function state(PDO $db):array { $out=[]; foreach(['memoria_anual_ia','annual_report_reopenings','insurance_policy_attachment','report_evidence','report_attachment','report_attachment_selection','log_auditoria','sqlite_sequence'] as $table) $out[$table]=$db->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC); return $out; }
function rejection(PDO $db,callable $f,string $class):void { $before=state($db); $error=null; try {$f();} catch(Throwable $e) {$error=$e;} check($error instanceof $class && state($db)===$before,'reject '.$class); }
$service=new EvidenceAppendix($db);
check($service->build(1,1)==='', 'empty selection exactly empty');
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII=',true);
$pdf="%PDF-1.4\nSynthetic\n%%EOF";
$q=$db->prepare('INSERT INTO insurance_policy_attachment VALUES(?,?,?,?,?,?)');
$q->execute([1,1,'<policy>.png','image/png',$png,'2025']); $q->execute([2,1,'hidden.png','image/png',$png,'2025']);
$q=$db->prepare('INSERT INTO report_attachment VALUES(?,?,?,?,?,?)');
$q->execute([1,1,0,'document.pdf','application/pdf',$pdf]); $q->execute([2,1,0,'hidden-direct.png','image/png',$png]);
$db->exec('INSERT INTO report_evidence VALUES(1,0,1); INSERT INTO report_attachment_selection VALUES(1,0,1)');
$before=state($db); $html=$service->build(1,1);
check(str_contains($html,'Anexo de evidencias') && str_contains($html,'&lt;policy&gt;.png') && str_contains($html,'data:image/png;base64,'.base64_encode($png)),'selected image and escaped filename');
check(str_contains($html,'Documento PDF adjunto disponible en el sistema') && !str_contains($html,base64_encode($pdf)) && !str_contains($html,'hidden') && !str_contains($html,'http'), 'pdf inventory and no unselected or remote');
check(state($db)===$before,'build is read only');
$snapshot=json_encode(['id_memoria'=>1,'anio_ejercicio'=>2025,'tipo_plantilla'=>'memoria_anual_dgpjrp','periodo_mes'=>0,'estado_documento'=>'Aprobado Oficial'],JSON_THROW_ON_ERROR);
$q=$db->prepare('INSERT INTO annual_report_reopenings VALUES(?,?,?,?)'); $q->execute([10,1,2025,$snapshot]); $q->execute([11,2,2025,$snapshot]); $q->execute([20,1,2025,$snapshot]);
$db->exec('INSERT INTO report_evidence VALUES(1,10,2);');
check(str_contains($service->build(1,1,10),'&lt;policy&gt;.png') && !str_contains($service->build(1,1,10),'hidden.png'), 'first historical predecessor epoch zero');
check(str_contains($service->build(1,1,20),'hidden.png') && !str_contains($service->build(1,1,20),'&lt;policy&gt;'), 'later historical predecessor same report');
check($service->build(1,1)==='', 'current latest epoch independent');
$db->exec('INSERT INTO report_evidence VALUES(1,20,999)');
$before=state($db); $historic=$service->build(1,1,10);
check(str_contains($historic,'&lt;policy&gt;.png') && state($db)===$before,'historical selection ignores invalid current policy selection without writes');
$db->exec('DELETE FROM report_evidence WHERE report_id=1 AND epoch=20 AND attachment_id=999');
check($service->build(1,2)==='', 'active admin without director personnel');
foreach([3,4,5,99] as $actor) rejection($db,fn()=>$service->build(1,$actor),UnexpectedValueException::class);
rejection($db,fn()=>$service->build(99,1),OutOfBoundsException::class);
rejection($db,fn()=>$service->build(1,1,99),OutOfBoundsException::class);
rejection($db,fn()=>$service->build(1,1,11),OutOfBoundsException::class);
rejection($db,fn()=>$service->build(3,1),DomainException::class);
$db->exec('INSERT INTO report_attachment_selection VALUES(1,20,1)');
rejection($db,fn()=>$service->build(1,1),InvalidArgumentException::class);
$db->exec('DELETE FROM report_attachment_selection WHERE epoch=20');
$large=substr_replace($png,pack('NN',2001,2000),16,8);
$q=$db->prepare('INSERT INTO report_attachment VALUES(?,?,?,?,?,?)'); $q->execute([3,1,20,'big.png','image/png',$large]);
$db->exec('INSERT INTO report_attachment_selection VALUES(1,20,3)');
$html=$service->build(1,1); check(str_contains($html,'big.png') && str_contains($html,'límite de píxeles excedido') && !str_contains($html,base64_encode($large)),'oversized image retained as placeholder');
$bad=json_encode(['id_memoria'=>1,'anio_ejercicio'=>2024,'tipo_plantilla'=>'memoria_anual_dgpjrp','periodo_mes'=>0,'estado_documento'=>'Aprobado Oficial'],JSON_THROW_ON_ERROR);
$q=$db->prepare('INSERT INTO annual_report_reopenings VALUES(?,?,?,?)'); $q->execute([30,1,2025,$bad]);
rejection($db,fn()=>$service->build(1,1,30),DomainException::class);
// PNG chunks and compressed scanlines are complete; no full image decoder is exercised here.
function chunk(string $type,string $data):string { return pack('N',strlen($data)).$type.$data.pack('N',crc32($type.$data)); }
function syntheticPng(int $width,int $height):string {
    $raw=str_repeat("\0".str_repeat("\0",$width),$height);
    return "\x89PNG\r\n\x1a\n".chunk('IHDR',pack('NNCCCCC',$width,$height,8,0,0,0,0)).chunk('IDAT',gzcompress($raw,9)).chunk('IEND','');
}
$jpg=base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABAP/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPxB//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPxB//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxB//9k=',true);
$four=syntheticPng(2000,2000); $over=syntheticPng(2001,2000);
$q=$db->prepare('INSERT INTO report_attachment VALUES(?,?,?,?,?,?)');
foreach ([[4,'one.png','image/png',$four],[5,'two.png','image/png',$four],[6,'three.png','image/png',$four],[7,'over-total.jpg','image/jpeg',$jpg],[8,'over-image.png','image/png',$over]] as [$id,$name,$mime,$bytes]) $q->execute([$id,1,30,$name,$mime,$bytes]);
$db->exec('INSERT INTO report_attachment_selection VALUES(1,30,4),(1,30,5),(1,30,6)');
$before=state($db); $html=$service->build(1,1);
check(substr_count($html,'data:image/png;base64,'.base64_encode($four))===3 && !str_contains($html,'límite de píxeles') && state($db)===$before,'exact 4 MP each and 12 MP total accepted without writes');
$db->exec('INSERT INTO report_attachment_selection VALUES(1,30,7),(1,30,8)');
$before=state($db); $html=$service->build(1,1);
check(substr_count($html,'límite de píxeles excedido')===2 && str_contains($html,'over-total.jpg') && str_contains($html,'over-image.png') && !str_contains($html,base64_encode($jpg)) && !str_contains($html,base64_encode($over)) && state($db)===$before,'over total and per image retained as placeholders');
$db->exec('DELETE FROM report_attachment_selection WHERE report_id=1 AND epoch=30 AND attachment_id IN (4,5,6,8)');
$before=state($db); $html=$service->build(1,1);
check(str_contains($html,'data:image/jpeg;base64,'.base64_encode($jpg)) && state($db)===$before,'selected JPEG exact data and no writes');
$valid=json_decode($snapshot,true,512,JSON_THROW_ON_ERROR); $missing=$valid; unset($missing['id_memoria']);
$wrongStatus=$valid; $wrongStatus['estado_documento']='Borrador Preliminar'; $wrongReport=$valid; $wrongReport['id_memoria']=2;
foreach (['null','[]',json_encode($missing,JSON_THROW_ON_ERROR),json_encode($wrongStatus,JSON_THROW_ON_ERROR),json_encode($wrongReport,JSON_THROW_ON_ERROR),'{'] as $i=>$json) {
    $q=$db->prepare('INSERT INTO annual_report_reopenings VALUES(?,?,?,?)'); $q->execute([40+$i,1,2025,$json]);
    rejection($db,fn()=>$service->build(1,1,40+$i),DomainException::class);
}
