<?php
declare(strict_types=1);
// Synthetic views over loopback, without application bootstrap, models or private data.
$root = dirname(__DIR__);
function escape(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
if (PHP_SAPI === 'cli-server') {
    if (($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(403); exit; }
    require $root . '/vendor/autoload.php';
    require $root . '/services/PdfService.php';
    $case = $_GET['case'] ?? '';
    $allowed = ['personal0', 'personal1', 'personal-empty', 'kitchen', 'kitchen-empty'];
    if (!in_array($case, $allowed, true)) { http_response_code(400); exit; }
    $personal = str_starts_with($case, 'personal');
    $filters = ['rol'=>'Cocina', 'estado'=>$case === 'personal0' ? '0' : '1', 'dni'=>'12345678', 'nombre'=>'Ángel <prueba>', 'dia'=>'Lunes', 'turno'=>'Mañana'];
    $result = ['rows'=>$case === 'personal-empty' ? [] : [['dni'=>'12345678','apellido'=>'Pérez','nombre'=>'Ángel <prueba>','funcion_operativa'=>'Cocina','telefono_whatsapp'=>'000','asignaciones'=>'Sala','activo'=>$case === 'personal0' ? 0 : 1]]];
    $date = '2026-01-05'; $shift = 'Manana';
    $empty = $case === 'kitchen-empty';
    $orden = ['total_presentes'=>$empty ? 0 : 3, 'raciones_estandar'=>$empty ? 0 : 2, 'raciones_especiales'=>$empty ? 0 : 1, 'alertas_dieta'=>$empty ? [] : [['infante'=>'Infante Sintético','salita'=>'Sala Azul','alergeno'=>'Leche','gravedad'=>'Alta','dieta_sustituta'=>'Menú vegetal']]];
    $breakdown = $empty ? [] : [['nombre_espacio'=>'Sala Azul','turno'=>'Manana','presentes'=>3,'estandar'=>2,'especiales'=>1]];
    ob_start(); require $root . ($personal ? '/views/personnel/pdf_list.php' : '/views/kitchen/pdf.php'); $html = ob_get_clean();
    $filename = $personal ? 'nomina_personal_20260105_120000.pdf' : 'instructivo_cocina_2026-01-05_manana.pdf';
    PdfService::renderHtml($html, $filename, 'portrait', ($_GET['mode'] ?? '') !== 'inline');
}
$checks=0; $failures=0;
function check(bool $ok, string $label): void { global $checks,$failures; ++$checks; if (!$ok) ++$failures; echo ($ok ? 'PASS: ' : 'FAIL: ').$label."\n"; }
function executable(): string {
    $name = PHP_OS_FAMILY === 'Windows' ? 'pdftotext.exe' : 'pdftotext';
    $paths = explode(PATH_SEPARATOR, (string)getenv('PATH'));
    if (PHP_OS_FAMILY === 'Windows') $paths[] = 'C:\\laragon\\bin\\git\\mingw64\\bin';
    foreach ($paths as $dir) if ($dir !== '' && is_file($p = rtrim($dir, "\\/").DIRECTORY_SEPARATOR.$name) && is_executable($p)) return $p;
    throw new RuntimeException('pdftotext executable not found');
}
$tmp = null; $server = null;
try {
    $extractor = executable();
    if (!is_file($root.'/vendor/autoload.php')) throw new RuntimeException('vendor autoload missing');
    $tmp = sys_get_temp_dir().'/sgiel-pdf-contract-'.bin2hex(random_bytes(8));
    if (!mkdir($tmp,0700)) throw new RuntimeException('temporary directory unavailable');
    $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if (!$socket) throw new RuntimeException($error);
    $address=stream_socket_get_name($socket,false); fclose($socket);
    $server=proc_open([PHP_BINARY,'-S',$address,__FILE__],[['pipe','r'],['file',$tmp.'/out','w'],['file',$tmp.'/err','w']],$pipes,$tmp);
    if (!is_resource($server)) throw new RuntimeException('server unavailable'); fclose($pipes[0]);
    $ready=false; for($i=0;$i<100;$i++){ $s=@stream_socket_client('tcp://'.$address,$errno,$error,.1); if($s){fclose($s);$ready=true;break;} usleep(50000); }
    if (!$ready) throw new RuntimeException('server readiness timeout');
    foreach (['personal0','personal1','personal-empty','kitchen','kitchen-empty'] as $case) {
        foreach (['inline','download'] as $mode) {
            $url='http://'.$address.'/?'.http_build_query(['case'=>$case,'mode'=>$mode]);
            $ch=curl_init($url); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>10,CURLOPT_PROXY=>'']);
            $raw=curl_exec($ch); if ($raw===false) throw new RuntimeException(curl_error($ch));
            $status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE); $size=curl_getinfo($ch,CURLINFO_HEADER_SIZE); curl_close($ch);
            $headers=[]; foreach(explode("\r\n",substr($raw,0,$size)) as $line) if(str_contains($line,':')) {[$k,$v]=explode(':',$line,2);$headers[strtolower($k)]=trim($v);}
            $pdf=substr($raw,$size); $filename=str_starts_with($case,'personal')?'nomina_personal_20260105_120000.pdf':'instructivo_cocina_2026-01-05_manana.pdf';
            check($status===200 && str_starts_with($pdf,'%PDF-') && str_ends_with(trim($pdf),'%%EOF') && !preg_match('/PHP (Warning|Fatal|Notice|Deprecated)|Stack trace/',$pdf), "$case $mode binary complete/no diagnostics");
            check(($headers['content-type']??'')==='application/pdf' && ($headers['content-disposition']??'')===($mode==='inline'?'inline':'attachment').'; filename="'.$filename.'"' && (int)($headers['content-length']??0)===strlen($pdf), "$case $mode headers");
            check(($headers['cache-control']??'')==='private, no-store, no-cache, must-revalidate, max-age=0' && ($headers['pragma']??'')==='no-cache' && isset($headers['expires']), "$case $mode cache");
            preg_match_all('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([\d.]+)\s+([\d.]+)\s*\]~',$pdf,$boxes,PREG_SET_ORDER); $a4=count($boxes)>0; foreach($boxes as $box) $a4=$a4 && abs((float)$box[1]-595.28)<.1 && abs((float)$box[2]-841.89)<.1;
            check($a4,"$case $mode all page boxes A4 portrait");
            file_put_contents($tmp.'/document.pdf',$pdf);
            $p=proc_open([$extractor,'-enc','UTF-8','-layout',$tmp.'/document.pdf','-'],[['pipe','r'],['pipe','w'],['pipe','w']],$pp,$tmp); if(!is_resource($p)) throw new RuntimeException('extractor start failed');
            fclose($pp[0]);$text=stream_get_contents($pp[1]);$err=stream_get_contents($pp[2]);fclose($pp[1]);fclose($pp[2]);$code=proc_close($p);
            if($code!==0 || $err!=='') throw new RuntimeException('extractor failed: '.$err);
            $expected = str_starts_with($case,'personal') ? ['12345678','Ángel <prueba>','Cocina','Lunes','Mañana',$case==='personal0'?'Inactivos':'Activos'] : ['2026-01-05','Mañana','Total Infantes Presentes'];
            if($case==='personal-empty') $expected[]='No se registraron colaboradores';
            if($case==='kitchen') $expected=array_merge($expected,['Sala Azul','Leche','Menú vegetal','3','2','1']);
            if($case==='kitchen-empty') $expected[]='Sin asistencias relevadas';
            $ok=true;foreach($expected as $value)$ok=$ok && str_contains($text,$value);
            check($ok && !str_contains($text,'<script>') && !str_contains($text,'DIAGNOSTICO_PRIVADO'),"$case $mode extracted synthetic content");
        }
    }
    $log=(string)file_get_contents($tmp.'/err'); check(!preg_match('/PHP (Warning|Fatal|Notice|Deprecated)|Uncaught/',$log) && file_get_contents($tmp.'/out')==='', 'server diagnostics');
} catch(Throwable $e) { ++$failures; fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n"); }
finally { if(is_resource($server)){proc_terminate($server);proc_close($server);} if($tmp!==null && is_dir($tmp)){foreach(new DirectoryIterator($tmp) as $f) if(!$f->isDot()) unlink($f->getPathname());rmdir($tmp);} }
echo "CHECKS: $checks\nFAILURES: $failures\n"; exit($failures?1:0);
