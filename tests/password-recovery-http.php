<?php
declare(strict_types=1);
$checks=0;
function check(bool $ok,string $label):void { global $checks; if(!$ok) throw new RuntimeException('FAIL '.$label); ++$checks; }
$dir=sys_get_temp_dir().'/sgiel-http-'.bin2hex(random_bytes(6)); mkdir($dir,0700);
$server=null; $pipes=[];
try {
 $db=new PDO('sqlite:'.$dir.'/db.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $db->exec(file_get_contents(__DIR__.'/fixtures/password-recovery-schema.sql'));
 $hash=password_hash('original-password',PASSWORD_DEFAULT);
 for($i=1;$i<=2;$i++) {
  $db->prepare('INSERT INTO usuario VALUES (?,1,?,?,?, ?,1,NULL,NULL)')->execute([$i,'user'.$i,$i.'@example.test',$hash,$i===1?1:0]);
  $db->prepare('INSERT INTO personal_voluntario VALUES (?,?,?,1,?)')->execute([$i,$i,sprintf('%08d',$i),'Directora']);
 }
 file_put_contents($dir.'/clock','1000');
 $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); $address=stream_socket_get_name($socket,false); fclose($socket);
 $env=getenv(); $env['RECOVERY_HTTP_DIR']=$dir; $env['RECOVERY_LOCAL_TEST']='1';
 $server=proc_open([PHP_BINARY,'-d','session.save_path='.$dir,'-S',$address,__DIR__.'/fixtures/password-recovery-router.php'],[0=>['pipe','r'],1=>['file',$dir.'/stdout','a'],2=>['file',$dir.'/stderr','a']],$pipes,dirname(__DIR__),$env);
 fclose($pipes[0]);
 for($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if($probe){fclose($probe);break;} usleep(20000); }
 $cookie='';
 $http=function(string $path,string $method='GET',array $data=[])use($address,&$cookie):array {
  $ctx=stream_context_create(['http'=>['method'=>$method,'ignore_errors'=>true,'follow_location'=>0,'timeout'=>3,'header'=>"Content-Type: application/x-www-form-urlencoded\r\nCookie: $cookie\r\nX-Forwarded-For: 203.0.113.99\r\n",'content'=>$method==='POST'?http_build_query($data):'']]);
  $body=file_get_contents('http://'.$address.$path,false,$ctx); $headers=function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : get_defined_vars()['http_response_header'];
  foreach($headers as $h) if(preg_match('/^Set-Cookie: (SGIELSESSID=[^;]+)/i',$h,$m)) $cookie=$m[1];
  preg_match('/\s(\d{3})\s/',$headers[0],$m);
  check(in_array('Cache-Control: no-store',$headers,true),'no-store '.$path);
  return [(int)$m[1],$body,$headers];
 };
 $plainMail=static function(string $text):string {
  if(!preg_match('/boundary="([^"]+)"/',$text,$boundary)) return explode("\n\n",$text,2)[1] ?? '';
  $parts=explode('--'.$boundary[1],$text);
  return quoted_printable_decode(explode("\r\n\r\n",$parts[1],2)[1] ?? '');
 };
 $readMail=static function()use($dir,$db,$plainMail):string { foreach(glob($dir.'/mail_outbox/*.eml') ?: [] as $file) { $text=$plainMail(file_get_contents($file)); if(preg_match('/(?<![0-9])[0-9]{6}(?![0-9])/',$text,$m) && $db->query('SELECT token_recuperacion FROM usuario WHERE id_usuario=1')->fetchColumn()===hash('sha256',$m[0])) return $text; } throw new RuntimeException('No active fallback message'); };
 $csrf=function(string $path)use($http):string { [$status,$body]=$http($path); check($status===200,'form '.$path); preg_match('/name="csrf" value="([^"]+)"/',$body,$m); return $m[1]??''; };
 $token=$csrf('/recuperar-contrasena'); check(strlen($token)===64,'csrf token');
 [$s,$form]=$http('/recuperar-contrasena');
 check(!preg_match('/<(?:input|label)\b[^>]*(?:name="email"|id="email"|for="email")/i',$form) && !str_contains($form,'sessionStorage') && !str_contains($form,'Correo electrónico'),'request visibly asks only DNI without browser persistence');
 foreach(['/restablecer-contrasena','/recuperar-contrasena/restablecer'] as $resetPath) {
  [$s,$resetForm]=$http($resetPath);
  check($s===200 && !preg_match('/<(?:input|label)\b[^>]*(?:name="email"|id="email"|for="email")/i',$resetForm) && !str_contains($resetForm,'sessionStorage'),'reset has no email field or browser persistence');
 }
 foreach(['/recuperar-contrasena','/restablecer-contrasena','/recuperar-contrasena/restablecer'] as $path) {
  [$s,$b,$h]=$http($path,'PUT'); check($s===405 && $b==='Método no permitido.' && in_array('Allow: GET, POST',$h,true),'method');
  [$s,$b]=$http($path,'POST'); check($s===403 && $b==='Solicitud inválida.','csrf rejection');
 }
 check((int)$db->query('SELECT COUNT(*) FROM password_recovery_request')->fetchColumn()===0,'csrf no request effects');
 // Uniformity ignores only escaped echoes of caller-supplied identity, never eligibility.
 $publicResponse=static fn(string $html):string => preg_replace('/(<input id="(?:dni|email)"[^>]*?value=")[^"]*(")/','$1INPUT$2',$html);
 $identity=['dni'=>'00000001','email'=>'1@example.test']; $request=['csrf'=>$token]+$identity;
 [$s,$success]=$http('/recuperar-contrasena','POST',$request); check($s===200 && str_contains($success,'Se envió un código al correo 1***@example.test') && str_contains($success,'Actualizar Contraseña'),'confirmed delivery with one-character local mask');
 $uniform=str_replace('Se envió un código al correo 1***@example.test','Si los datos coinciden con una cuenta activa, recibirá un código en su correo',$success);
 check(str_contains($uniform,'name="dni" value="00000001"') && !str_contains($uniform,'1@example.test'),'DNI retained escaped without JavaScript or explicit API email echoed');
 $dom=new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">'.$success); $xpath=new DOMXPath($dom);
 $status=$xpath->query('//*[@role="status"]');
 check($status->length===1 && trim($status->item(0)->textContent)==='Se envió un código al correo 1***@example.test' && str_contains($status->item(0)->getAttribute('class'),'reset-notice'),'confirmed mask actually rendered prominently in reset status');
 preg_match('/(?<![0-9])[0-9]{6}(?![0-9])/',$readMail(),$m); $code=$m[0];
 check(!str_contains($uniform,$code),'no code rendered');
 check(str_contains($uniform,'storage/mail_outbox/') && str_contains($uniform,'Solo entorno local'),'constant local operator notice');
 foreach([['dni'=>'99999999','email'=>'unknown@example.test'],['dni'=>'00000002','email'=>'2@example.test']] as $id) { [$s,$b]=$http('/recuperar-contrasena','POST',['csrf'=>$token]+$id); check($s===200 && $publicResponse($b)===$publicResponse($uniform),'uniform unknown inactive'); }
 file_put_contents($dir.'/clock','2000'); file_put_contents($dir.'/fail','1');
 $activeBefore=$db->query('SELECT token_recuperacion,expiracion_token,password_hash FROM usuario WHERE id_usuario=1')->fetch(PDO::FETCH_ASSOC);
 $filesBefore=glob($dir.'/mail_outbox/*.eml');
 [$s,$b]=$http('/recuperar-contrasena','POST',$request); check($s===200 && $b===$uniform,'uniform failed mail');
 check($db->query('SELECT token_recuperacion,expiracion_token,password_hash FROM usuario WHERE id_usuario=1')->fetch(PDO::FETCH_ASSOC)===$activeBefore && glob($dir.'/mail_outbox/*.eml')===$filesBefore,'failed file delivery never publishes candidate or changes credentials');
 unlink($dir.'/fail');
 [$s,$b]=$http('/recuperar-contrasena','POST',$request); check($s===200 && $b===$success,'confirmed resend');
 preg_match('/(?<![0-9])[0-9]{6}(?![0-9])/',$readMail(),$m); $code=$m[0];
 $http('/recuperar-contrasena','POST',$request);
 [$s,$b]=$http('/recuperar-contrasena','POST',$request); check($b===$uniform,'uniform throttled');
 preg_match('/(?<![0-9])[0-9]{6}(?![0-9])/',$readMail(),$m); $code=$m[0];
 $reset=['csrf'=>$token]+$identity+['code'=>$code,'password'=>'abcdefgh','confirmation'=>'abcdefgh'];
 foreach([['password'=>'short','confirmation'=>'short','message'=>'Mínimo 8 caracteres'],['confirmation'=>'different','message'=>'Las contraseñas no coinciden'],['code'=>'wrong','message'=>'El código ingresado es inválido o ha expirado']] as $case) {
  $message=$case['message']; unset($case['message']); [$s,$b]=$http('/restablecer-contrasena','POST',array_replace($reset,$case)); check($s===422 && str_contains($b,$message) && !str_contains($b,$code),'validation '.$message);
 }
 [$s,$b,$h]=$http('/recuperar-contrasena/restablecer','POST',$reset); check($s===303 && in_array('Location: /login',$h,true),'successful redirect');
 [$s,$b]=$http('/login'); check($s===200 && str_contains($b,'Iniciar sesión') && str_contains($b,'role="status"'),'one-time flash');
 [$s,$b]=$http('/login'); check(!str_contains($b,'role="status"'),'flash consumed');
 [$s,$b]=$http('/restablecer-contrasena','POST',$reset); check($s===422 && str_contains($b,'El código ingresado es inválido o ha expirado'),'single use');
 [$s,$b,$h]=$http('/'); check($s===303 && in_array('Location: /login?next=%2F',$h,true),'no auto login');
 file_put_contents($dir.'/clock','3000'); $http('/recuperar-contrasena','POST',$request); preg_match('/(?<![0-9])[0-9]{6}(?![0-9])/',$readMail(),$m);
 file_put_contents($dir.'/clock','3900'); [$s,$b]=$http('/restablecer-contrasena','POST',array_replace($reset,['code'=>$m[0]])); check($s===422 && str_contains($b,'El código ingresado es inválido o ha expirado'),'expired');
 [$s,$b]=$http('/restablecer-contrasena','POST',array_replace($reset,['dni'=>'"><script>alert(1)</script>'])); check(!str_contains($b,'<script>alert(1)</script>') && str_contains($b,'&quot;&gt;&lt;script&gt;'),'escaped identity');
 [$s,$b]=$http('/campus/recuperar-contrasena'); check($s===200 && str_contains($b,'action="/campus/recuperar-contrasena"'),'subdir request');
 [$s,$b]=$http('/campus/restablecer-contrasena'); check($s===200 && str_contains($b,'action="/campus/restablecer-contrasena"'),'subdir reset');
 [$s,$b]=$http('/campus/recuperar-contrasena/restablecer'); check($s===200 && str_contains($b,'action="/campus/restablecer-contrasena"'),'subdir reset alias preserves existing form');
 foreach(glob($dir.'/mail_outbox/*.eml') as $message) {
  preg_match('/(?<![0-9])[0-9]{6}(?![0-9])/',$plainMail(file_get_contents($message)),$otp);
  check(!str_contains($uniform,$otp[0]) && !str_contains(file_get_contents($dir.'/stderr'),$otp[0]),'every delivered OTP absent from response and logs');
 }
 [$s,$b]=$http('/storage/mail_outbox/example.eml'); check($s===404 && !str_contains($b,$code),'outbox unavailable through front controller');
 foreach(['/logout','/cambiar-contrasena','/personal/pin','/personal/restablecer-cuenta'] as $p) { $expectedLoc = ($p === '/logout' || $p === '/cambiar-contrasena') ? 'Location: /login' : 'Location: /login?next=' . rawurlencode($p); [$s,$b,$h]=$http($p,$p==='/logout'?'POST':'GET'); check($s===303 && in_array($expectedLoc,$h,true),'sibling unauthenticated '.$p); }
 [$s,$b]=$http('/login','POST'); check($s===403 && $b==='Solicitud inválida.','preserve login csrf');
 $before=$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC); $files=glob($dir.'/mail_outbox/*.eml');
 foreach ([' 00000001','00000001 ',"00000001\n",'0000001','000000001','０００００００１'] as $dni) {
  [$s,$b]=$http('/recuperar-contrasena','POST',['csrf'=>$token,'dni'=>$dni,'email'=>'1@example.test']);
  check($s===200 && $publicResponse($b)===$publicResponse($uniform),'malformed DNI public response uniform');
 }
 check($db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC)===$before && glob($dir.'/mail_outbox/*.eml')===$files,'HTTP malformed DNI does not change credentials or deliver');
 check((int)$db->query("SELECT COUNT(*) FROM password_recovery_request WHERE ip_key = '".hash('sha256','ip:127.0.0.1')."'")->fetchColumn()>0,'trusted REMOTE_ADDR');
 foreach(glob($dir.'/sess_*') as $session) check(!str_contains(file_get_contents($session),$code),'no raw code in session');
 check(!str_contains(file_get_contents($dir.'/stderr'),'PRIVATE'),'sanitized logs');
 file_put_contents($dir.'/clock','10000');
 foreach ([[],['email'=>'']] as $optional) {
  [$s,$b]=$http('/recuperar-contrasena','POST',['csrf'=>$token,'dni'=>'00000001']+$optional);
  check($s===200 && $publicResponse($b)===$publicResponse($success) && !str_contains($b,'1@example.test') && str_contains($b,'1***@example.test'),'DNI-only request confirms only masked registered email');
  preg_match('/(?<![0-9])[0-9]{6}(?![0-9])/',$readMail(),$m); $optionalCode=$m[0];
  preg_match('/<input id="code"[^>]*>/',$b,$codeInput);
  check(str_contains($codeInput[0],'inputmode="numeric"') && str_contains($codeInput[0],'pattern="[0-9]{6}"') && str_contains($codeInput[0],'maxlength="6"') && !str_contains($b,'name="email"'),'six digit reset markup DNI-only');
  $before=$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC);
  [$s,$b]=$http('/restablecer-contrasena','POST',['csrf'=>$token,'dni'=>'00000002','code'=>$optionalCode,'password'=>'abcdefgh','confirmation'=>'abcdefgh']);
  check($s===422 && $db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC)===$before,'DNI-only cannot reset another linked account');
  [$s,$b,$h]=$http('/restablecer-contrasena','POST',['csrf'=>$token,'dni'=>'00000001','code'=>$optionalCode,'password'=>'abcdefgh','confirmation'=>'abcdefgh']+$optional);
  check($s===303 && in_array('Location: /login',$h,true),'DNI-only reset continuity');
  foreach(glob($dir.'/sess_*') as $session) check(!str_contains(file_get_contents($session),$optionalCode),'optional OTP absent from sessions');
  check(!str_contains(file_get_contents($dir.'/stderr'),$optionalCode),'optional OTP absent from logs');
  file_put_contents($dir.'/clock','11000');
 }
 // S70: DNI-only rendering and exact generic failures, including delivery/activation separation.
 $db->exec("UPDATE usuario SET email='fulanito@example.test' WHERE id_usuario=1");
 file_put_contents($dir.'/clock','20000');
 [$s,$b,$headers]=$http('/recuperar-contrasena','POST',['csrf'=>$token,'dni'=>'00000001']);
 check($s===200 && str_contains($b,'Se envió un código al correo fu***@example.test') && !str_contains($b,'fulanito@example.test'),'DNI-only registered address mask at most two local characters');
 preg_match('/(?<![0-9])[0-9]{6}(?![0-9])/',$readMail(),$m); $confirmedCode=$m[0];
 check(!str_contains($b,$confirmedCode) && !str_contains(implode('\n',$headers),'fu***@example.test'),'OTP absent and mask not in URL or headers');
 foreach (['unknown','inactive','mismatch','quota','failure','cas'] as $case) {
  file_put_contents($dir.'/clock',(string)(21000+array_search($case,['unknown','inactive','mismatch','quota','failure','cas'],true)*1000));
  $data=['csrf'=>$token,'dni'=>$case==='unknown'?'99999999':'00000001'];
  if($case==='inactive') $db->exec('UPDATE usuario SET activo=0 WHERE id_usuario=1');
  if($case==='mismatch') $data['email']='wrong@elsewhere.test';
  if($case==='quota') for($i=0;$i<3;$i++) $http('/recuperar-contrasena','POST',$data);
  if($case==='failure') file_put_contents($dir.'/fail','1');
  if($case==='cas') file_put_contents($dir.'/cas','1');
  $before=$db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC);
  $requestCount=(int)$db->query('SELECT COUNT(*) FROM password_recovery_request')->fetchColumn();
  $files=glob($dir.'/mail_outbox/*.eml');
  [$s,$b]=$http('/recuperar-contrasena','POST',$data);
  check($s===200 && $publicResponse($b)===$publicResponse($uniform) && !str_contains($b,'***@') && !str_contains($b,'fulanito@example.test') && !str_contains($b,'example.test'),'exact generic non-confirmed body without registered domain: '.$case);
  check($db->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC)===$before,'non-confirmed HTTP preserves credentials and active token: '.$case);
  check((int)$db->query('SELECT COUNT(*) FROM password_recovery_request')->fetchColumn()===$requestCount+($case==='quota'?0:1),'HTTP rejection quota accounting: '.$case);
  check(count(glob($dir.'/mail_outbox/*.eml'))===count($files)+($case==='cas'?1:0),'only delivered CAS loser writes a private message: '.$case);
  if($case==='failure') unlink($dir.'/fail');
  if($case==='cas') unlink($dir.'/cas');
  $db->exec('UPDATE usuario SET activo=1 WHERE id_usuario=1');
 }
 foreach(glob($dir.'/sess_*') as $session) check(!str_contains(file_get_contents($session),'***@') && !str_contains(file_get_contents($session),'fulanito@example.test'),'mask and resolved full email absent from session');
 check(!str_contains(file_get_contents($dir.'/stderr'),'***@') && !str_contains(file_get_contents($dir.'/stderr'),'fulanito@example.test') && !str_contains(file_get_contents($dir.'/stderr'),$confirmedCode),'mask resolved email and OTP absent from logs');
 // Optional caller-prepared previous/current slices; never obtain history inside delivered tests.
 $slices=getenv('RECOVERY_DIFFERENTIAL_DIR');
 if ($slices) {
  $results=[];
  foreach (['previous','current'] as $version) {
   $work=$slices.'/'.$version; $state=$work.'/state-'.bin2hex(random_bytes(4)); mkdir($state,0700);
   $c=new PDO('sqlite:'.$state.'/db.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
   $c->exec(file_get_contents(__DIR__.'/fixtures/password-recovery-schema.sql'));
   $c->exec('ALTER TABLE personal_voluntario ADD COLUMN nombre TEXT; ALTER TABLE personal_voluntario ADD COLUMN apellido TEXT; ALTER TABLE personal_voluntario ADD COLUMN pin_fichaje TEXT');
   foreach([1,2] as $id) { $c->prepare('INSERT INTO usuario VALUES (?,1,?,?,?,1,1,NULL,NULL)')->execute([$id,'user'.$id,$id.'@example.test',$hash]); $c->prepare('INSERT INTO personal_voluntario VALUES (?,?,?,1,?,?,?,NULL)')->execute([$id,$id,sprintf('%08d',$id),'Directora','Synthetic','Fixture']); }
   $sock=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); $addr=stream_socket_get_name($sock,false); fclose($sock);
   $environment=getenv(); $environment['RECOVERY_HTTP_ROOT']=$work; $environment['RECOVERY_HTTP_DIR']=$state;
   $process=proc_open([PHP_BINARY,'-d','session.save_path='.$state,'-S',$addr,__DIR__.'/fixtures/password-recovery-router.php'],[0=>['pipe','r'],1=>['file',$state.'/stdout','a'],2=>['file',$state.'/stderr','a']],$pp,dirname(__DIR__),$environment); fclose($pp[0]);
   try {
    for($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://'.$addr,$errno,$error,0.05); if($probe){fclose($probe);break;} usleep(20000); }
    $sid=''; $csrfValue=''; $transcript=[];
    $call=function(string $label,string $path,string $method='GET',array $input=[]) use($addr,&$sid,&$csrfValue,&$transcript,$c,$state,$hash):void {
     if($method==='POST') $input=['csrf'=>$csrfValue]+$input;
     $context=stream_context_create(['http'=>['method'=>$method,'ignore_errors'=>true,'follow_location'=>0,'timeout'=>3,'header'=>"Content-Type: application/x-www-form-urlencoded\r\nCookie: $sid\r\n",'content'=>$method==='POST'?http_build_query($input):'']]);
     $body=file_get_contents('http://'.$addr.$path,false,$context); $headers=function_exists('http_get_last_response_headers')?http_get_last_response_headers():get_defined_vars()['http_response_header'];
     foreach($headers as $h) if(preg_match('/^Set-Cookie: (SGIELSESSID=[^;]+)/i',$h,$m)) $sid=$m[1];
     if(preg_match('/name="csrf" value="([^"]+)"/',$body,$m)) $csrfValue=$m[1];
     // Normalize only entropy and explicit requested presentation/cache changes.
     $body=preg_replace('/name="csrf" value="[^"]+"/','name="csrf" value="CSRF"',$body);
     $body=preg_replace('/<p><a (?:role="link" aria-disabled="true"[^>]*|href="\/recuperar-contrasena")>.*?<\/p>/s','RECOVERY_LINK',$body);
     $temporary=null; if(preg_match('/Contraseña temporal .*?<strong>([a-f0-9]{32})<\/strong>/s',$body,$m)) { $temporary=$m[1]; $body=str_replace($temporary,'TEMPORARY',$body); }
     $normalized=[]; foreach($headers as $h) {
      if(preg_match('/^(Date:|Host:|Connection:|X-Powered-By:|Expires:|Pragma:|Cache-Control:)/i',$h)) continue;
      $normalized[]=preg_replace('/SGIELSESSID=[^;]*/','SGIELSESSID=SESSION',$h);
     }
     $sessionFile=$state.'/sess_'.substr($sid,strlen('SGIELSESSID=')); $session=is_file($sessionFile)?file_get_contents($sessionFile):'';
     $session=preg_replace('/(csrf|password_binding)\|s:64:"[^"]+";/', '$1|s:64:"ENTROPY";',$session);
     $users=$c->query('SELECT * FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC);
     foreach($users as &$u) { $stored=$u['password_hash']; $u['password_hash']=$stored===$hash?'original':(password_verify('replacement-password',$stored)?'replacement':($temporary && password_verify($temporary,$stored)?'verified-temporary':'changed')); } unset($u);
     $people=$c->query('SELECT * FROM personal_voluntario ORDER BY id_voluntario')->fetchAll(PDO::FETCH_ASSOC);
     foreach($people as &$person) if($person['pin_fichaje']) $person['pin_fichaje']=password_verify('2468',$person['pin_fichaje'])?'verified-2468':'INVALID'; unset($person);
     $audit=$c->query('SELECT id_usuario,accion,tabla_afectada,id_registro_afectado,detalle_cambio,ip_origen FROM log_auditoria ORDER BY id_log')->fetchAll(PDO::FETCH_ASSOC);
     $transcript[$label]=[$normalized,$body,$session,$users,$people,$audit];
    };
    $call('login form','/login');
    $call('login','/login','POST',['username'=>'user1','password'=>'original-password']);
    $call('forced form','/cambiar-contrasena');
    $call('forced save','/cambiar-contrasena','POST',['actual'=>'original-password','nueva'=>'replacement-password','confirmar'=>'replacement-password']);
    $call('PIN form','/personal/pin?id=2');
    $call('PIN save','/personal/pin','POST',['id'=>'2','modo'=>'ingresar','pin'=>'2468','confirmar'=>'1']);
    $call('admin form','/personal/restablecer-cuenta?id=2');
    $call('admin save','/personal/restablecer-cuenta','POST',['id'=>'2','confirmar'=>'1']);
    $call('logout','/logout','POST');
    $results[$version]=$transcript;
   } finally { proc_terminate($process); proc_close($process); unset($call); $c=null; foreach(glob($state.'/*') as $f) unlink($f); rmdir($state); }
  }
  foreach($results['previous'] as $label=>$expected) {
   check($results['current'][$label]===$expected,'authenticated differential '.$label);
   echo 'PASS DIFF '.$label.' '.$expected[0][0].' audit='.count($expected[5])." headers/body/session/rows/audit equal\n";
  }
 }
 echo "PASS HTTP $checks checks\n";
} finally {
 if(is_resource($server)) { proc_terminate($server); proc_close($server); }
 $readMail=null; $db=null;
 foreach(glob($dir.'/mail_outbox/*') ?: [] as $file) unlink($file);
 if(is_dir($dir.'/mail_outbox')) rmdir($dir.'/mail_outbox');
 foreach(glob($dir.'/*') as $file) unlink($file);
 rmdir($dir);
}
