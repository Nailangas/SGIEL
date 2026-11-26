<?php
declare(strict_types=1);
// Synthetic direct-controller HTTP fixture: no dispatcher, middleware or bootstrap execution.
$source = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    $dir = getenv('AUDIT_FIXTURE');
    require $dir . '/config/helpers.php';
    require $source . '/vendor/autoload.php';
    require $source . '/models/LogAuditoria.php';
    require $source . '/controllers/AuditController.php';
    require $source . '/services/PdfService.php';
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    (new AuditController(new LogAuditoria($db)))->exportPdf([]);
    return;
}
$dir = sys_get_temp_dir() . '/sgiel-audit-pdf-' . bin2hex(random_bytes(8));
mkdir($dir, 0700); mkdir($dir.'/config'); mkdir($dir.'/views'); mkdir($dir.'/views/audit');
$bootstrap = file_get_contents($source.'/config/bootstrap.php');
$start = strpos($bootstrap, 'function escape(');
if ($start === false) throw new RuntimeException('Helper marker missing');
file_put_contents($dir.'/config/helpers.php', "<?php\n" . substr($bootstrap, $start));
copy($source.'/views/audit/pdf.php', $dir.'/views/audit/pdf.php');
$db = new PDO('sqlite:'.$dir.'/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY, username TEXT, id_rol INTEGER); INSERT INTO usuario VALUES(1,'Actor & <tag>',1); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,fecha_hora TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT)");
$insert = $db->prepare("INSERT INTO log_auditoria(id_usuario,accion,fecha_hora,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(1,?,'2026-01-02 12:00:00','fixture',?,?,'127.0.0.1')");
for ($i=1; $i<=56; $i++) $insert->execute([$i===56?'Other':'Match',$i,'MARKER'.str_pad((string)$i,4,'0',STR_PAD_LEFT).' <script>alert(1)</script>']);
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!$socket) throw new RuntimeException('Socket: '.$error);
$address = stream_socket_get_name($socket, false); fclose($socket);
$env = ['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(), 'AUDIT_FIXTURE'=>$dir];
$process = proc_open([PHP_BINARY,'-S',$address,__FILE__], [['pipe','r'],['file',$dir.'/stdout.log','a'],['file',$dir.'/stderr.log','a']], $pipes, $dir, $env);
if (!is_resource($process)) throw new RuntimeException('Server unavailable');
fclose($pipes[0]); $checks=0; $exit=0;
function checkAudit(bool $ok, string $label): void { global $checks; ++$checks; if (!$ok) throw new RuntimeException($label); echo "PASS $label\n"; }
function requestAudit(string $address, string $query): array {
    $curl=curl_init('http://'.$address.'/?'.$query);
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>25]);
    $raw=curl_exec($curl); if ($raw===false) throw new RuntimeException(curl_error($curl));
    $size=curl_getinfo($curl,CURLINFO_HEADER_SIZE); return [curl_getinfo($curl,CURLINFO_HTTP_CODE),substr($raw,0,$size),substr($raw,$size)];
}
function pdfTextStreams(string $pdf): string {
    $text=$pdf; preg_match_all('~stream\r?\n(.*?)\r?\nendstream~s',$pdf,$streams);
    foreach ($streams[1] as $stream) { $decoded=@gzuncompress($stream); if ($decoded!==false) $text.=$decoded; }
    return $text;
}
try {
    for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); break; } usleep(20000); }
    [$status,$headers,$pdf]=requestAudit($address,'accion=Match&per_page=10&pagina=3');
    file_put_contents($dir.'/filtered.pdf',$pdf);
    checkAudit($status===200 && str_starts_with($pdf,'%PDF-') && str_contains($pdf,'%%EOF'),'filtered binary signature and EOF');
    checkAudit((bool)preg_match('/^Content-Type: application\/pdf\s*$/mi',$headers) && (bool)preg_match('/^Content-Disposition: attachment; filename="auditoria.pdf"\s*$/mi',$headers) && (bool)preg_match('/^Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0\s*$/mi',$headers),'attachment and cache headers');
    checkAudit((bool)preg_match('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+595\.\d+\s+841\.\d+~',$pdf),'A4 portrait');
    $text=pdfTextStreams($pdf);
    $allMarkers=true;
    for ($i=1;$i<=55;$i++) $allMarkers=$allMarkers && str_contains($text,'MARKER'.str_pad((string)$i,4,'0',STR_PAD_LEFT));
    checkAudit($allMarkers && !str_contains($text,'MARKER0056'),'filtered full export independent of page');
    [$status,$headers,$empty]=requestAudit($address,'accion=Absent&per_page=10'); file_put_contents($dir.'/empty.pdf',$empty);
    checkAudit($status===200 && str_starts_with($empty,'%PDF-') && str_contains(pdfTextStreams($empty),'No hay registros para estos filtros.'),'empty filtered PDF');
    [$status,$headers,$inline]=requestAudit($address,'accion=Match&inline=1&per_page=10'); file_put_contents($dir.'/inline.pdf',$inline);
    checkAudit($status===200 && str_starts_with($inline,'%PDF-') && (bool)preg_match('/^Content-Disposition: inline; filename="auditoria.pdf"\s*$/mi',$headers) && (bool)preg_match('/^X-Frame-Options: SAMEORIGIN\s*$/mi',$headers),'inline PDF headers');
    require $dir.'/config/helpers.php'; require $source.'/models/LogAuditoria.php';
    $filters=['usuario'=>'Actor & <tag>','accion'=>'Match','entidad'=>'','desde'=>'','hasta'=>''];
    ob_start(); renderView('audit/pdf',['filters'=>$filters,'result'=>(new LogAuditoria($db))->history($filters,1,10)]); $markup=ob_get_clean();
    checkAudit(str_contains($markup,'&lt;script&gt;alert(1)&lt;/script&gt;') && str_contains($markup,'Actor &amp; &lt;tag&gt;') && !str_contains($markup,'<script>alert(1)</script>'),'template escapes synthetic values');
    for ($i=57;$i<=1000;$i++) $insert->execute(['Cap',$i,'Bounded synthetic']);
    $snapshot=static function() use ($db): array {
        return [$db->query('SELECT * FROM log_auditoria ORDER BY id_log')->fetchAll(PDO::FETCH_ASSOC),
            $db->query('SELECT * FROM sqlite_sequence ORDER BY name')->fetchAll(PDO::FETCH_ASSOC)];
    };
    $beforeCap=$snapshot();
    [$status,$headers,$atCap]=requestAudit($address,'per_page=10'); file_put_contents($dir.'/cap-1000.pdf',$atCap);
    checkAudit($status===200 && str_starts_with($atCap,'%PDF-') && str_contains($atCap,'%%EOF') && $snapshot()===$beforeCap,'1000 records allowed and read-only');
    $insert->execute(['Cap',1001,'Bounded synthetic']);
    $before=$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
    [$status,$headers,$body]=requestAudit($address,'per_page=10'); file_put_contents($dir.'/cap-response.txt',$body);
    $after=$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
    checkAudit($status===422 && $body==='La exportación de auditoría supera el límite de 1000 registros. Acotá los filtros.' && $before===$after,'cap rejection and unchanged count');
    echo "CHECKS=$checks FAILURES=0\n";
} catch (Throwable $e) { $exit=1; fwrite(STDERR,"FAIL after $checks checks: ".$e->getMessage()."\n"); }
finally { proc_terminate($process); proc_close($process); echo "ARTIFACTS: $dir\n"; }
exit($exit);
