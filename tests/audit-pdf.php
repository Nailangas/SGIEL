<?php
declare(strict_types=1);
// Synthetic SQLite + real dispatcher/auth/PdfService; no private configuration.
$root=dirname(__DIR__);
if (PHP_SAPI==='cli-server') {
    if (($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1') { http_response_code(403); exit; }
    require $root.'/config/Database.php';
    $db=new PDO('sqlite:'.getenv('AUDIT_TEST_DB'),null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    (new ReflectionProperty(Database::class,'instancia'))->setValue(null,$db);
    session_set_save_handler(new class implements SessionHandlerInterface {
        public function open(string $p,string $n):bool{return true;}
        public function close():bool{return true;}
        public function read(string $id):string { return in_array($id,['director','aux','inactive'],true)?'user_id|i:'.(['director'=>1,'aux'=>2,'inactive'=>3][$id]).';password_binding|s:64:"'.hash('sha256','synthetic-hash').'";':''; }
        public function write(string $id,string $data):bool{return true;}
        public function destroy(string $id):bool{return true;}
        public function gc(int $age):int|false{return 0;}
    },true);
    require $root.'/index.php'; exit;
}
$checks=0;
function auditCheck(bool $ok,string $label):void { global $checks; if(!$ok)throw new RuntimeException($label); ++$checks; }
function auditHttp(int $port,string $path,string $who='director',string $method='GET'):array {
    $context=stream_context_create(['http'=>['method'=>$method,'header'=>'Connection: close'."\r\n".'Cookie: SGIELSESSID='.$who,'ignore_errors'=>true,'follow_location'=>0,'timeout'=>120]]);
    $http_response_header=[]; $body=file_get_contents('http://127.0.0.1:'.$port.$path,false,$context);
    preg_match('/HTTP\/\S+ (\d+)/',$http_response_header[0],$m); $headers=[];
    foreach(array_slice($http_response_header,1) as $line){[$k,$v]=explode(':',$line,2);$headers[strtolower($k)]=trim($v);}
    return [(int)$m[1],$body,$headers];
}
function auditState(PDO $db):array {
    return [$db->query('SELECT * FROM log_auditoria ORDER BY id_log')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM parametro_sistema')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM sqlite_sequence')->fetchAll(PDO::FETCH_ASSOC)];
}
$tmp=sys_get_temp_dir().'/sgiel-audit-'.bin2hex(random_bytes(6)); mkdir($tmp,0700);
$db=new PDO('sqlite:'.$tmp.'/audit.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico'); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER); INSERT INTO usuario VALUES(1,1,'Actor & <tag>','synthetic-hash',1),(2,2,'aux','synthetic-hash',1),(3,1,'inactive','synthetic-hash',0); CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER); INSERT INTO personal_voluntario VALUES(1,1,'Directora',1); CREATE TABLE parametro_sistema(id INTEGER,version INTEGER,tarifa_hora TEXT,paginacion_filas INTEGER); INSERT INTO parametro_sistema VALUES(1,1,NULL,25); CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,fecha_hora TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT)");
$q=$db->prepare('INSERT INTO log_auditoria(id_usuario,accion,fecha_hora,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen) VALUES(1,?,\'2026-01-02 12:00:00\',\'usuario\',?, ?,\'127.0.0.1\')');
for($i=1;$i<=56;$i++) $q->execute([$i===56?'Other':'Action & exact',$i,'MARKER'.str_pad((string)$i,4,'0',STR_PAD_LEFT).' <script>alert(1)</script>']);
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);$address=stream_socket_get_name($socket,false);$port=(int)substr($address,strrpos($address,':')+1);fclose($socket);
$env=['AUDIT_TEST_DB'=>$tmp.'/audit.sqlite'];foreach(['SystemRoot','WINDIR'] as $key)if(getenv($key)!==false)$env[$key]=getenv($key);
$process=proc_open([PHP_BINARY,'-d','xdebug.mode=off','-d','display_errors=0','-d','log_errors=1','-d','error_log=','-d','max_execution_time=120','-S','127.0.0.1:'.$port,__FILE__],[['pipe','r'],['file',$tmp.'/stdout','w'],['file',$tmp.'/stderr','w']],$pipes,$root,$env,['bypass_shell'=>true]);fclose($pipes[0]);$exit=0;
try {
    $deadline=microtime(true)+5;do{$ready=@stream_socket_client('tcp://127.0.0.1:'.$port,$errno,$error,0.1);if($ready){fclose($ready);break;}usleep(20000);}while(microtime(true)<$deadline);
    auditCheck((bool)$ready,'server ready');
    $filters=['usuario'=>'Actor & <tag>','accion'=>'Action & exact','desde'=>'2026-01-02','hasta'=>'2026-01-02'];
    $before=auditState($db);
    foreach([10,20,25,50,100] as $size){
        [$status,$html]=auditHttp($port,'/auditoria?'.http_build_query($filters+['per_page'=>$size,'pagina'=>2]));
        $doc=new DOMDocument();@$doc->loadHTML($html);$xp=new DOMXPath($doc);$rows=$xp->query('//tr[@data-audit-row]');
        auditCheck($status===200 && $rows->length===min($size,max(0,55-$size)) && str_contains($html,'Total: 55 · Página 2'),'server rows/count '.$size);
        if($rows->length){
            $detailBtn=$xp->query('.//button[@data-audit-detail]',$rows->item(0));
            $detailAttr=$detailBtn->length ? $detailBtn->item(0)->getAttribute('data-audit-detail') : '';
            auditCheck(str_contains($detailAttr,'MARKER'.str_pad((string)(55-$size),4,'0',STR_PAD_LEFT)),'newest stable '.$size);
        }
        auditCheck(!str_contains($html,'applyAuditPageSize') && !str_contains($html,'<script>alert(1)</script>'),'no hiding and escaped HTML '.$size);
        foreach($xp->query('//a[contains(@href,"auditoria?") and contains(@href,"usuario=") or contains(@href,"auditoria/pdf?")]') as $link){
            parse_str((string)parse_url($link->getAttribute('href'),PHP_URL_QUERY),$query);
            auditCheck(array_intersect_key($query,$filters)===$filters && ($query['per_page']??'')===(string)$size,'exact link filters '.$size);
        }
        auditCheck($xp->query('//select[@name="per_page"]/option[@selected and @value="'.$size.'"]')->length===1,'selected size '.$size);
    }
    foreach([25=>25,5=>20,100=>100] as $configured=>$expected){$db->exec('UPDATE parametro_sistema SET paginacion_filas='.$configured);[$s,$h]=auditHttp($port,'/auditoria');auditCheck($s===200 && substr_count($h,'data-audit-row')===min(56,$expected),'configured fallback '.$configured);}
    $db->exec('UPDATE parametro_sistema SET paginacion_filas=25'); $before=auditState($db);
    foreach(['per_page=','per_page=5','per_page=11','per_page=010','per_page=%2020','per_page=101','per_page[]=20','per_page[x]=20','pagina=0','pagina=1000001','desde=2026-02-30','desde=2026-02-02&hasta=2026-01-01','accion[]=bad'] as $invalid){
        foreach(['/auditoria?','/auditoria/pdf?'] as $path){[$s,$b]=auditHttp($port,$path.$invalid);auditCheck($s===400 && $b==='Filtros de auditoría inválidos.' && auditState($db)===$before,'invalid immutable '.$path.$invalid);}
    }
    foreach(['guest'=>303,'aux'=>403,'inactive'=>303] as $who=>$expected){[$s,$b,$h]=auditHttp($port,'/auditoria/pdf',$who);auditCheck($s===$expected && ($expected===403?$b==='Acceso denegado.':($b==='' && $h['location']==='/login?next='.rawurlencode('/auditoria/pdf'))) && auditState($db)===$before,'export authorization '.$who);}
    [$s,$b,$h]=auditHttp($port,'/auditoria/pdf','director','POST');auditCheck($s===405 && $b==='Método no permitido.' && $h['allow']==='GET','export GET only');
    [$s,$pdf,$headers]=auditHttp($port,'/auditoria/pdf?'.http_build_query($filters+['per_page'=>10,'pagina'=>3]));
    auditCheck($s===200 && str_starts_with($pdf,'%PDF-') && $headers['content-type']==='application/pdf' && $headers['content-disposition']==='attachment; filename="auditoria.pdf"','PDF signature type filename');
    auditCheck($headers['cache-control']==='private, no-store, no-cache, must-revalidate, max-age=0' && $headers['pragma']==='no-cache' && isset($headers['expires']),'PDF no cache');
    $text=$pdf;preg_match_all('~stream\r?\n(.*?)\r?\nendstream~s',$pdf,$streams);foreach($streams[1] as $stream){$decoded=@gzuncompress($stream);if($decoded!==false)$text.=$decoded;}
    auditCheck(str_contains($text,'MARKER0001') && str_contains($text,'MARKER0055') && !str_contains($text,'MARKER0056'),'whole filtered export not page');
    auditCheck(preg_match('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+595\.\d+\s+841\.\d+~',$pdf)===1,'A4 portrait');
    auditCheck(auditState($db)===$before,'all reads no rows audit counters changed');
    [$s,$empty]=auditHttp($port,'/auditoria/pdf?accion=Absent&per_page=10');auditCheck($s===200 && str_starts_with($empty,'%PDF-'),'empty filtered PDF');
    // View contract independently checks exact escaping and absence of interactive/remote assets.
    define('BASE_PATH',''); require $root.'/config/bootstrap.php';
    ob_start();renderView('audit/pdf',['filters'=>$filters,'result'=>(new LogAuditoria($db))->history(['usuario'=>'','accion'=>'','desde'=>'','hasta'=>''],1,10)]);$markup=ob_get_clean();
    auditCheck(str_contains($markup,'&lt;script&gt;alert(1)&lt;/script&gt;') && str_contains($markup,'Actor &amp; &lt;tag&gt;') && !preg_match('~<(script|form|input|select|button|link)\b|https?://~i',$markup),'PDF safe escaped dedicated template');
    for($i=57;$i<=1000;$i++)$q->execute(['Cap',$i,'Bounded synthetic']);
    $before=auditState($db);[$s,$boundary]=auditHttp($port,'/auditoria/pdf');auditCheck($s===200 && str_starts_with($boundary,'%PDF-') && auditState($db)===$before,'cap boundary allowed immutable');
    $q->execute(['Cap',1001,'Bounded synthetic']);
    $before=auditState($db);[$s,$b]=auditHttp($port,'/auditoria/pdf');auditCheck($s===422 && $b==='La exportación de auditoría supera el límite de 1000 registros. Acotá los filtros.' && auditState($db)===$before,'cap fails safely without mutations');
    echo "PASS audit_pdf CHECKS=$checks FAILURES=0\n";
} catch(Throwable $e){$exit=1;fwrite(STDERR,'FAIL audit_pdf CHECKS='.$checks.' '.$e->getMessage()."\n");}
finally {
    if(proc_get_status($process)['running'])proc_terminate($process);proc_close($process);$q=null;$db=null;
    $diagnostics=(string)file_get_contents($tmp.'/stderr');if(preg_match('/PHP (Warning|Fatal|Notice|Deprecated)|SQLSTATE|Stack trace/',$diagnostics)){fwrite(STDERR,"FAIL server diagnostics\n");$exit=1;}
    foreach(scandir($tmp) as $file)if($file!=='.'&&$file!=='..')unlink($tmp.'/'.$file);rmdir($tmp);
}
exit($exit);
