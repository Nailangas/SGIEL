<?php
declare(strict_types=1);
$root=dirname(__DIR__);
require $root.'/vendor/autoload.php';
require $root.'/services/PdfService.php';
$doc=['year'=>2025,'approved_at'=>'fixed','body'=>'<script>x</script>'];
if (($argv[1] ?? '')==='render') {
    PdfService::renderInstitutionalDocumentWithEvidence($doc,'<section><h2>Anexo de evidencias</h2><p>documento.pdf</p><p>Documento PDF adjunto disponible en el sistema</p></section>');
}
function check(bool $ok,string $label):void { if (!$ok) throw new RuntimeException('FAIL '.$label); echo "PASS $label\n"; }
$html=PdfService::buildInstitutionalHtml($doc);
check(hash('sha256',preg_replace('/Emisi&oacute;n: [^<]*/','Emisi&oacute;n: TIME',$html))==='eecb27904d0c5349c1312828c8b14f445342bdd4a5f5ad382b1564555a4144c8','existing institutional HTML unchanged except timestamp');
$p=proc_open([PHP_BINARY,__FILE__,'render'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
if (!is_resource($p)) throw new RuntimeException('Cannot start PDF subprocess');
fclose($pipes[0]); $pdf=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $code=proc_close($p);
check($code===0 && $err==='' && str_starts_with($pdf,'%PDF-') && str_ends_with(trim($pdf),'%%EOF'),'trusted appendix renders real PDF');
$exe=PHP_OS_FAMILY==='Windows'?'C:/Program Files/Git/ucrt64/bin/pdftotext.exe':'pdftotext';
$tmp=tempnam(sys_get_temp_dir(),'sgiel-pdf-');
try {
    file_put_contents($tmp,$pdf);
    $p=proc_open([$exe,'-enc','UTF-8',$tmp,'-'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
    if (!is_resource($p)) throw new RuntimeException('Cannot start pdftotext');
    fclose($pipes[0]); $text=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $code=proc_close($p);
} finally { unlink($tmp); }
check($code===0 && $err==='' && str_contains($text,'Anexo de evidencias') && str_contains($text,'documento.pdf') && str_contains($text,'Documento PDF adjunto disponible en el sistema') && str_contains($text,'<script>x</script>'),'appendix text and escaped body survive PDF rendering');

function pngChunk(string $type,string $data):string { return pack('N',strlen($data)).$type.$data.pack('N',crc32($type.$data)); }
function pngImage(int $w,int $h):string { return "\x89PNG\r\n\x1a\n".pngChunk('IHDR',pack('NNCCCCC',$w,$h,8,0,0,0,0)).pngChunk('IDAT',gzcompress(str_repeat("\0".str_repeat("\x80",$w),$h))).pngChunk('IEND',''); }
function httpPdf(string $url,int $actor=1):array {
    $ch=curl_init($url); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>10,CURLOPT_PROXY=>'',CURLOPT_HTTPHEADER=>['X-Actor: '.$actor]]);
    $raw=curl_exec($ch); if ($raw===false) throw new RuntimeException(curl_error($ch));
    $size=curl_getinfo($ch,CURLINFO_HEADER_SIZE); $status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
    return [$status,substr($raw,0,$size),substr($raw,$size)];
}
function pdfText(string $pdf,string $exe,string $tmp):string {
    file_put_contents($tmp.'/document.pdf',$pdf);
    $p=proc_open([$exe,'-enc','UTF-8',$tmp.'/document.pdf','-'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
    fclose($pipes[0]); $text=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
    if (proc_close($p)!==0 || $err!=='') throw new RuntimeException('pdftotext: '.$err); return $text;
}
function dbState(PDO $db):string {
    $state=[]; foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) $state[$table]=$db->query('SELECT * FROM "'.$table.'" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    return serialize($state);
}
$tmp=sys_get_temp_dir().'/sgiel-evidence-pdf-'.bin2hex(random_bytes(8)); mkdir($tmp,0700); $server=null; $db=null;
try {
    $db=new PDO('sqlite:'.$tmp.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER); CREATE TABLE personal_voluntario(id_usuario INTEGER); CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,anio_ejercicio INTEGER,tipo_plantilla TEXT,periodo_mes INTEGER,estado_documento TEXT,texto_final_editado TEXT,fecha_hora_aprobacion TEXT); CREATE TABLE annual_report_reopenings(id INTEGER PRIMARY KEY,report_id INTEGER,year INTEGER,report_json TEXT); CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY); CREATE TABLE insurance_policy_attachment(id INTEGER PRIMARY KEY,policy_id INTEGER,filename TEXT,mime TEXT,payload BLOB,created_at TEXT); CREATE TABLE report_evidence(report_id INTEGER,epoch INTEGER,attachment_id INTEGER); CREATE TABLE report_attachment(id INTEGER PRIMARY KEY,report_id INTEGER,epoch INTEGER,filename TEXT,mime TEXT,payload BLOB); CREATE TABLE report_attachment_selection(report_id INTEGER,epoch INTEGER,attachment_id INTEGER); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'); INSERT INTO usuario VALUES(1,1,1,'synthetic-hash',0),(2,2,1,'synthetic-hash',0); INSERT INTO memoria_anual_ia VALUES(1,2025,'memoria_anual_dgpjrp',0,'Aprobado Oficial','CUERPO ACTUAL <script>literal</script>','2025-01-01'); INSERT INTO poliza_seguro VALUES(1)");
    $db->exec("INSERT INTO rol VALUES(3,'Admin'),(4,'Personal Pedagogico'); INSERT INTO usuario VALUES(3,3,1,'synthetic-hash',0),(4,4,1,'synthetic-hash',0),(5,1,0,'synthetic-hash',0); CREATE TABLE log_auditoria(id INTEGER PRIMARY KEY AUTOINCREMENT,detalle TEXT); INSERT INTO log_auditoria(detalle) VALUES('fixture')");
    $snapshot=['id_memoria'=>1,'anio_ejercicio'=>2025,'tipo_plantilla'=>'memoria_anual_dgpjrp','periodo_mes'=>0,'estado_documento'=>'Aprobado Oficial','texto_final_editado'=>'CUERPO HISTORICO','fecha_hora_aprobacion'=>'2024-01-01'];
    $q=$db->prepare('INSERT INTO annual_report_reopenings VALUES(?,?,?,?)'); $q->execute([10,1,2025,json_encode($snapshot,JSON_THROW_ON_ERROR)]);
    $q=$db->prepare('INSERT INTO insurance_policy_attachment VALUES(?,?,?,?,?,?)'); $q->execute([1,1,'historica.png','image/png',pngImage(7,5),'2025']);
    $q=$db->prepare('INSERT INTO report_attachment VALUES(?,?,?,?,?,?)');
    foreach ([[1,1,10,'actual.png','image/png',pngImage(10,6)],[2,1,10,'actual.pdf','application/pdf',"%PDF-1.4\n%%EOF"],[3,1,10,'oculta.png','image/png',pngImage(2,1)]] as $row) $q->execute($row);
    $jpeg=base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABAP/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPxB//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPxB//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxB//9k=',true);
    $q->execute([4,1,10,'actual.jpg','image/jpeg',$jpeg]);
    $q->execute([5,1,10,'grande.png','image/png',pngImage(2001,2000)]);
    $db->exec('INSERT INTO report_evidence VALUES(1,0,1); INSERT INTO report_attachment_selection VALUES(1,10,1),(1,10,2),(1,10,4),(1,10,5)');
    $initial=dbState($db);
    $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if (!$socket) throw new RuntimeException($error); $address=stream_socket_get_name($socket,false); fclose($socket);
    $env=['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'WINDIR'=>getenv('WINDIR') ?: '', 'TEMP'=>$tmp, 'TMP'=>$tmp, 'EVIDENCE_PDF_DB'=>$tmp.'/fixture.sqlite'];
    $server=proc_open([PHP_BINARY,'-S',$address,$root.'/tests/fixtures/evidence-appendix-pdf-router.php'],[['pipe','r'],['file',$tmp.'/out','a'],['file',$tmp.'/err','a']],$pipes,$tmp,$env);
    if (!is_resource($server)) throw new RuntimeException('Cannot start server'); fclose($pipes[0]);
    $ready=false; for ($i=0;$i<100;$i++) { $s=@stream_socket_client('tcp://'.$address,$e,$m,.1); if ($s) { fclose($s); $ready=true; break; } usleep(50000); } if (!$ready) throw new RuntimeException('Server timeout');
    foreach ([['/memoria-anual/pdf?anio=2025&id=1','actual.png','historica.png',10,6,'CUERPO ACTUAL'],['/memoria-anual/version/pdf?id=10','historica.png','actual.png',7,5,'CUERPO HISTORICO']] as [$url,$selected,$other,$w,$h,$body]) {
        [$status,$headers,$pdf]=httpPdf('http://'.$address.$url); $text=pdfText($pdf,$exe,$tmp);
        check($status===200 && stripos($headers,'Content-Type: application/pdf')!==false && str_starts_with($pdf,'%PDF-') && str_ends_with(trim($pdf),'%%EOF'),'controller real PDF '.$selected);
        check(str_contains($text,'Anexo de evidencias') && str_contains($text,$selected) && str_contains($text,$body) && !str_contains($text,$other) && !str_contains($text,'oculta.png'),'epoch selection '.$selected);
        check((bool)preg_match('~/Subtype\s*/Image\b(?:(?!endobj).)*?/Width\s+'.$w.'\b(?:(?!endobj).)*?/Height\s+'.$h.'\b~s',$pdf) && !preg_match('~/Subtype\s*/Image\b(?:(?!endobj).)*?/Width\s+2\b(?:(?!endobj).)*?/Height\s+1\b~s',$pdf),'selected image XObject dimensions '.$selected);
        if ($selected==='actual.png') {
            check(str_contains($text,'actual.pdf') && str_contains($text,'Documento PDF adjunto disponible en el sistema') && str_contains($text,'<script>literal</script>'),'PDF inventory and escaped body');
            check(str_contains($text,'actual.jpg') && (bool)preg_match('~/Subtype\s*/Image\b(?:(?!endobj).)*?/Width\s+1\b(?:(?!endobj).)*?/Height\s+1\b(?:(?!endobj).)*?/DCTDecode~s',$pdf),'selected JPEG embedded as DCT image');
            check(str_contains($text,'grande.png') && str_contains($text,'límite de píxeles excedido') && !preg_match('~/Subtype\s*/Image\b(?:(?!endobj).)*?/Width\s+2001\b~s',$pdf),'oversized image placeholder not embedded');
        }
        check(dbState($db)===$initial,'successful download preserves all rows and counters');
        [$s,$headers2,$b]=httpPdf('http://'.$address.$url,2);
        check($s===200 && str_starts_with($b,'%PDF-') && str_contains(pdfText($b,$exe,$tmp),$selected) && dbState($db)===$initial,'Directora active without personnel '.$selected);
        foreach ([3=>303,4=>403,5=>303] as $actor=>$expected) {
            [$s,$h2,$b]=httpPdf('http://'.$address.$url,$actor);
            check($s===$expected && $b===($expected===403?'Acceso denegado.':'') && ($expected!==303 || stripos($h2,'Location: /login')!==false) && dbState($db)===$initial,'rejected actor '.$actor.' '.$selected.' status='.$s.' body='.json_encode($b));
        }
    }
    $db->exec("INSERT INTO memoria_anual_ia VALUES(2,2024,'memoria_anual_dgpjrp',0,'Aprobado Oficial','SIN ANEXO','2024-01-01')"); $initial=dbState($db);
    [$s,$h,$empty]=httpPdf('http://'.$address.'/memoria-anual/pdf?anio=2024&id=2'); $text=pdfText($empty,$exe,$tmp);
    check($s===200 && str_contains($text,'SIN ANEXO') && !str_contains($text,'Anexo de evidencias') && !preg_match('~/Subtype\s*/Image\b~',$empty) && dbState($db)===$initial,'empty selection preserves legacy PDF without images');
    [$legacyStatus,$legacyHeaders,$legacy]=httpPdf('http://'.$address.'/fixture-legacy-pdf');
    check($legacyStatus===200 && stripos($legacyHeaders,'Content-Type: application/pdf')!==false && str_starts_with($legacy,'%PDF-') && dbState($db)===$initial,'legacy fixture returns PDF without state changes');
    $legacyText=pdfText($legacy,$exe,$tmp);
    $normalize=static function(string $value):string {
        $result=preg_replace('/(Emisión:\s*)\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}:\d{2}/u','$1TIME',$value,-1,$count);
        if ($count!==1) throw new RuntimeException('Expected exactly one emission timestamp');
        return $result;
    };
    check($normalize($text)===$normalize($legacyText),'empty selection exact extracted text equals legacy except emission timestamp');
    check(preg_match_all('~/Subtype\s*/Image\b~',$empty)===preg_match_all('~/Subtype\s*/Image\b~',$legacy),'empty selection image-object count equals legacy');
    $missing=new PDO('sqlite:'.$tmp.'/missing.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    foreach ($db->query("SELECT name,sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC) as $table) {
        if ($table['name']==='report_attachment_selection') continue;
        $missing->exec($table['sql']); $rows=$db->query('SELECT * FROM "'.$table['name'].'"')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) { $insert=$missing->prepare('INSERT INTO "'.$table['name'].'" VALUES('.implode(',',array_fill(0,count($row),'?')).')'); $insert->execute(array_values($row)); }
    }
    $missingBefore=dbState($missing); $insert=null; $missing=null;
    $env['EVIDENCE_PDF_DB']=$tmp.'/missing.sqlite';
    proc_terminate($server); proc_close($server);
    $server=proc_open([PHP_BINARY,'-S',$address,$root.'/tests/fixtures/evidence-appendix-pdf-router.php'],[['pipe','r'],['file',$tmp.'/out','a'],['file',$tmp.'/err','a']],$pipes,$tmp,$env); fclose($pipes[0]);
    $ready=false; for ($i=0;$i<100;$i++) { $s=@stream_socket_client('tcp://'.$address,$e,$m,.1); if ($s) { fclose($s); $ready=true; break; } usleep(50000); } if (!$ready) throw new RuntimeException('Server restart timeout');
    $missing=new PDO('sqlite:'.$tmp.'/missing.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    foreach (['/memoria-anual/pdf?anio=2025&id=1','/memoria-anual/version/pdf?id=10'] as $url) {
        [$s,$h,$b]=httpPdf('http://'.$address.$url);
        check($s===503 && $b==='Anexo de evidencias no disponible. Intentá nuevamente más tarde.' && stripos($h,'application/pdf')===false && !str_contains($b,'%PDF-') && dbState($missing)===$missingBefore,'missing schema generic 503 '.$url);
    }
    $missing=null;
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); } $q=null; $db=null;
    foreach (new DirectoryIterator($tmp) as $file) if (!$file->isDot()) unlink($file->getPathname()); rmdir($tmp);
}
