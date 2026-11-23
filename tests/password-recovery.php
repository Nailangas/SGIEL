<?php
declare(strict_types=1);
foreach (['Dni','Usuario','LogAuditoria','PasswordRecovery'] as $class) require_once __DIR__.'/../models/'.$class.'.php';
const NOTICE = 'Si los datos coinciden con una cuenta activa, recibirá un código en su correo';
const INVALID = 'El código ingresado es inválido o ha expirado';
$checks = 0;
function check(bool $ok, string $label): void { global $checks; if (!$ok) throw new RuntimeException('FAIL '.$label); ++$checks; }
function connection(string $path): PDO { return new PDO('sqlite:'.$path, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); }
function snapshot(PDO $db): array { $out=[]; foreach (['usuario','password_recovery_state','password_recovery_request','log_auditoria'] as $t) $out[$t]=$db->query('SELECT * FROM '.$t)->fetchAll(PDO::FETCH_ASSOC); return $out; }
// A subprocess uses the same durable database, not inherited PHP object state.
if (($argv[1] ?? '') === 'child') {
 $db=connection($argv[2]); $service=new PasswordRecovery($db, fn()=>1000, function(): void { throw new RuntimeException('must not send'); });
 echo $service->request('00000001','one@example.test','changed-ip'); exit;
}
if (($argv[1] ?? '') === 'race') {
 $input=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
 $db=connection($argv[2]); $db->exec('PRAGMA busy_timeout=5000');
 $s=new PasswordRecovery($db,fn()=>9000,static function(string $email,string $code):void {});
 echo $input['kind']==='request' ? $s->request(...$input['args']) : $s->consume(...$input['args']); exit;
}
function race(string $path, array $jobs): array {
 $running=[]; $results=[];
 foreach($jobs as $job) {
  $p=proc_open([PHP_BINARY,'-d','max_execution_time=30',__FILE__,'race',$path],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
  fwrite($pipes[0],json_encode($job)); fclose($pipes[0]); $running[]=[$p,$pipes];
 }
 foreach($running as [$p,$pipes]) { $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $results[]=[$out,$err,proc_close($p)]; }
 return $results;
}
$dir=sys_get_temp_dir().'/sgiel-recovery-'.bin2hex(random_bytes(6)); mkdir($dir,0700); $path=$dir.'/test.sqlite';
try {
 $db=connection($path); $db->exec(file_get_contents(__DIR__.'/fixtures/password-recovery-schema.sql'));
 $old=password_hash('original-password',PASSWORD_DEFAULT);
 for($i=1;$i<=7;++$i) {
  $q=$db->prepare('INSERT INTO usuario VALUES (?,?,?,?,?,1,1,NULL,NULL)'); $q->execute([$i, $i===3?3:($i===4?4:($i===5?5:1)), 'user'.$i, $i===1?'one@example.test':"$i@example.test", $old]);
  $db->prepare('INSERT INTO personal_voluntario VALUES (?,?,?,1,?)')->execute([$i,$i,sprintf('%08d',$i),'Directora']);
 }
 $time=1000; $sent=[]; $fail=false; $hook=null;
 $send=function(string $email,string $code) use (&$sent,&$fail,&$hook): void { $sent[]=[$email,$code]; if($hook) { $h=$hook; $hook=null; $h(); } if($fail) throw new RuntimeException('PRIVATE provider failure'); };
 $make=function(PDO $c)use(&$time,$send):PasswordRecovery { return new PasswordRecovery($c, function()use(&$time):int{return $time;}, $send); };
 $s=$make($db); $identity=['dni'=>'00000001','email'=>'one@example.test'];
 $consume=fn(string $code,string $password='replacement-password',?string $confirm=null)=>$s->consume($identity,$code,$password,$confirm??$password);
 check($s->request('00000001','one@example.test','ip-a')===NOTICE,'exact uniform request'); $first=$sent[0][1];
 check(preg_match('/\A[0-9]{6}\z/',$first)===1,'six ASCII digit code');
 $rows=snapshot($db); check($rows['usuario'][0]['token_recuperacion']===hash('sha256',$first) && !str_contains(json_encode($rows),$first),'only verifier stored');
 check(count($rows['password_recovery_request'])===1 && $rows['password_recovery_state'][0]['revision']===1 && !$rows['log_auditoria'],'request effects');
 $before=snapshot($db); check($consume($first,'short')==='Mínimo 8 caracteres' && snapshot($db)===$before,'short password no effects');
 check($consume($first,'abcdefgh','different')==='Las contraseñas no coinciden' && snapshot($db)===$before,'mismatch no effects');
 $fail=true; check($s->request('00000001','one@example.test','ip-b')===NOTICE,'failed send uniform'); $fail=false;
 check($db->query('SELECT token_recuperacion FROM usuario WHERE id_usuario=1')->fetchColumn()===hash('sha256',$first),'failed send preserves active token');
 check($consume($first)==='','old token works after failed send'); $after=snapshot($db);
 check(password_verify('replacement-password',$after['usuario'][0]['password_hash']) && $after['usuario'][0]['password_hash']!==$old && $after['usuario'][0]['debe_cambiar_password']===0,'password and session binding changed');
 check($after['usuario'][0]['token_recuperacion']===null && count($after['log_auditoria'])===1 && $after['log_auditoria'][0]['accion']==='Recuperar contraseña' && $after['password_recovery_state'][0]['attempts']===0,'atomic consume effects');
 check($consume($first)===INVALID && snapshot($db)===$after,'single use no effects');
 check($s->request('00000001','one@example.test','ip-c')===NOTICE,'third request'); $third=end($sent)[1]; $before=snapshot($db); $count=count($sent);
 check($make(connection($path))->request('00000001','wrong@example.test','ip-d')===NOTICE && snapshot($db)===$before && count($sent)===$count,'account quota cannot bypass with email or connection');
 $proc=proc_open([PHP_BINARY,'-d','max_execution_time=30',__FILE__,'child',$path],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
 fclose($pipes[0]); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
 check(proc_close($proc)===0 && $out===NOTICE && $err==='' && snapshot($db)===$before,'quota persists in new process exact output');
 $time=1899; check($consume($third)==='','valid before 900 second boundary');
 $time=1900; check($s->request('00000001','one@example.test','ip-a')===NOTICE,'sliding window boundary released'); $code=end($sent)[1];
 $time=2800; $before=snapshot($db); check($consume($code)===INVALID && snapshot($db)===$before,'expiry at exact boundary');
 $s->request('00000001','one@example.test','ip-a'); $code=end($sent)[1];
 for($i=1;$i<=5;++$i) { check($consume('wrong')===INVALID,'wrong code '.$i); $r=snapshot($db); check($r['password_recovery_state'][0]['attempts']===$i && $r['usuario'][0]['password_hash']===$before['usuario'][0]['password_hash'] && count($r['log_auditoria'])===2,'attempt effects '.$i); }
 $before=snapshot($db); check($consume($code)===INVALID && snapshot($db)===$before && $before['usuario'][0]['token_recuperacion']===null,'fifth failure invalidates');
 $time=4000; $s->request('00000001','one@example.test','ip-a'); $code=end($sent)[1];
 $db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'PRIVATE audit failure'); END");
 $before=snapshot($db); check($consume($code)===INVALID && snapshot($db)===$before,'audit failure rolls everything back'); $db->exec('DROP TRIGGER fail_audit');
 $db->exec('UPDATE usuario SET activo=0 WHERE id_usuario=1'); $before=snapshot($db); check($consume($code)===INVALID && snapshot($db)===$before,'consume revalidates active account'); $db->exec('UPDATE usuario SET activo=1 WHERE id_usuario=1');
 $db->exec('UPDATE personal_voluntario SET activo=0 WHERE id_usuario=1'); $before=snapshot($db); check($consume($code)===INVALID && snapshot($db)===$before,'consume revalidates active personnel'); $db->exec('UPDATE personal_voluntario SET activo=1 WHERE id_usuario=1');
 $db->prepare('UPDATE usuario SET password_hash=? WHERE id_usuario=1')->execute([$old]); $before=snapshot($db); check($consume($code)===INVALID && snapshot($db)===$before,'admin reset snapshot revokes token');
 $time=5000; $count=count($sent);
 foreach ([['99999999','unknown@example.test'],['bad','bad'],['00000003','3@example.test']] as [$dni,$email]) check($s->request($dni,$email,'privacy-ip')===NOTICE,'unknown malformed or unsupported role uniform');
 check(count($sent)===$count && $db->query('SELECT COUNT(*) FROM password_recovery_request WHERE ip_key IS NOT NULL AND requested_at=5000')->fetchColumn()===3,'invalid requests consume durable quota without sending');
 $before=snapshot($db); check($s->request('00000002','2@example.test','privacy-ip')===NOTICE && snapshot($db)===$before && count($sent)===$count,'invalid requests exhaust IP quota');
 $db->exec('UPDATE usuario SET activo=0 WHERE id_usuario=2'); check($s->request('00000002','2@example.test','inactive-ip')===NOTICE && count($sent)===$count,'inactive no code'); $db->exec('UPDATE usuario SET activo=1 WHERE id_usuario=2');
 foreach ([4,5] as $id) { check($s->request(sprintf('%08d',$id),"$id@example.test",'role-'.$id)===NOTICE && count($sent)===++$count,'canonical role alias eligible'); }
 // Deterministic interleaving on independent connections: newer send activates first.
 $time=6000; $newer=null; $other=$make(connection($path));
 $hook=function()use($other,&$sent,&$newer):void { $other->request('00000001','one@example.test','newer-ip'); $newer=end($sent)[1]; };
 $s->request('00000001','one@example.test','older-ip'); $older=$sent[count($sent)-2][1];
 check($db->query('SELECT token_recuperacion FROM usuario WHERE id_usuario=1')->fetchColumn()===hash('sha256',$newer),'older delivery cannot overwrite newer revision');
 check($consume($older)===INVALID && $consume($newer,'original-password')==='','newer token only and same credential allowed');
 check($db->query('SELECT password_hash FROM usuario WHERE id_usuario=1')->fetchColumn()!==$old,'same credential rehash revokes old session binding');
 // A failed newer candidate does not publish either candidate or remove the old token.
 $time=7000; $s->request('00000001','one@example.test','stable'); $stable=end($sent)[1];
 $hook=function()use($other,&$fail):void { $fail=true; $other->request('00000001','one@example.test','nested-fail'); $fail=false; };
 $s->request('00000001','one@example.test','stale');
 check($consume($stable)==='','failed newer send preserves old active token');
 // Two independent processes contend for consumption: exactly one commits the audit.
 $time=9000; $s->request('00000006','6@example.test','consume-race'); $code=end($sent)[1];
 $job=['kind'=>'consume','args'=>[['dni'=>'00000006','email'=>'6@example.test'],$code,'race-password','race-password']];
 $before=snapshot($db); $results=race($path,[$job,$job]); $outputs=array_column($results,0); sort($outputs);
 check($outputs===['',INVALID] && array_column($results,1)===['',''] && array_column($results,2)===[0,0],'concurrent consumption one winner exact results');
 $after=snapshot($db); check(count($after['log_auditoria'])===count($before['log_auditoria'])+1 && $after['usuario'][5]['token_recuperacion']===null && password_verify('race-password',$after['usuario'][5]['password_hash']) && $after['password_recovery_request']===$before['password_recovery_request'],'concurrent consumption atomic rows');
 // Four simultaneous processes: at most three admitted for either quota dimension.
 $jobs=[]; for($i=0;$i<4;++$i) $jobs[]=['kind'=>'request','args'=>['00000007','7@example.test','account-race-'.$i]];
 $before=snapshot($db); $results=race($path,$jobs); $after=snapshot($db);
 check(array_column($results,0)===array_fill(0,4,NOTICE) && array_column($results,1)===array_fill(0,4,'') && array_column($results,2)===array_fill(0,4,0),'concurrent account request results');
 check(count($after['password_recovery_request'])===count($before['password_recovery_request'])+3 && (int)$db->query('SELECT revision FROM password_recovery_state WHERE id_usuario=7')->fetchColumn()===3 && $after['log_auditoria']===$before['log_auditoria'],'concurrent account quota atomic');
 $jobs=[]; for($i=10;$i<14;++$i) $jobs[]=['kind'=>'request','args'=>[sprintf('%08d',$i),'unknown@example.test','shared-race-ip']];
 $before=snapshot($db); $results=race($path,$jobs); $after=snapshot($db);
 check(array_column($results,0)===array_fill(0,4,NOTICE) && array_column($results,1)===array_fill(0,4,'') && array_column($results,2)===array_fill(0,4,0),'concurrent unknown IP request results');
 check(count($after['password_recovery_request'])===count($before['password_recovery_request'])+3 && $after['usuario']===$before['usuario'] && $after['password_recovery_state']===$before['password_recovery_state'] && $after['log_auditoria']===$before['log_auditoria'],'concurrent invalid IP quota only counters change');
 // Rolling, not calendar-aligned: the request at 9000 still counts at 9900-1.
 $time=9899; $before=snapshot($db); $s->request('00000007','7@example.test','rolling-ip');
 check(snapshot($db)===$before,'sliding window retains quota until exact boundary');
 $time=9900; $s->request('00000007','7@example.test','rolling-ip'); $after=snapshot($db);
 check(count($after['password_recovery_request'])===count($before['password_recovery_request'])+1,'sliding window frees exact boundary');
 // Exact ASCII DNI: malformed identities retain uniform notice and quota accounting only.
 $time=11000;
 foreach ([' 00000001','00000001 ',"00000001\n",'0000001','000000001','０００００００１','0000000a'] as $badDni) {
  $before=snapshot($db); $count=count($sent);
  check($s->request($badDni,'one@example.test','exact-dni-'.$time)===NOTICE,'invalid exact DNI uniform notice');
  $after=snapshot($db);
  check(count($sent)===$count && $after['usuario']===$before['usuario'] && $after['password_recovery_state']===$before['password_recovery_state']
   && $after['log_auditoria']===$before['log_auditoria'] && count($after['password_recovery_request'])===count($before['password_recovery_request'])+1,'invalid DNI only consumes documented request quota');
  $time+=1000;
 }
 $s->request('00000001','one@example.test','exact-valid'); $code=end($sent)[1];
 foreach ([' 00000001','00000001 ',"00000001\n",'0000001','000000001','０００００００１'] as $badDni) {
  $before=snapshot($db);
  check($s->consume(['dni'=>$badDni,'email'=>'one@example.test'],$code,'exact-password','exact-password')===INVALID && snapshot($db)===$before,'invalid consume DNI leaves token attempts credentials audit and quotas unchanged');
 }
 $before=snapshot($db);
 check($s->consume(['dni'=>'00000001','email'=>'wrong@example.test'],$code,'exact-password','exact-password')===INVALID && snapshot($db)===$before,'registered email remains mandatory');
 check($consume($code)==='','leading-zero DNI consumes successfully');
 $db->exec("UPDATE personal_voluntario SET dni='00000000' WHERE id_usuario=2");
 $time+=1000; $count=count($sent);
 check($s->request('00000000','2@example.test','zero-dni')===NOTICE && count($sent)===$count+1,'all-zero DNI eligible without integer conversion');
 $code=end($sent)[1];
 check($s->consume(['dni'=>'00000000','email'=>'2@example.test'],$code,'zero-password','zero-password')==='','all-zero DNI reset succeeds');
 // Deterministic seam exercises endpoints without probabilistic assertions.
 $time+=1000;
 foreach ([0, 7, 999999] as $number) {
  $s=new PasswordRecovery($db,fn()=>$time,$send,fn()=>$number);
  $before=snapshot($db); $count=count($sent);
  check($s->request('00000001',ip:'optional-'.$time)===NOTICE && count($sent)===$count+1 && end($sent)[0]==='one@example.test','DNI-only resolves registered recipient');
  $code=end($sent)[1]; $after=snapshot($db);
  check($code===sprintf('%06d',$number) && $after['usuario'][0]['token_recuperacion']===hash('sha256',$code),'deterministic six digits including leading zeros and upper boundary');
  check($s->consume(['dni'=>'00000001'],$code,'optional-password','optional-password')==='' && password_verify('optional-password',snapshot($db)['usuario'][0]['password_hash']),'DNI-only consume continuity');
  $time+=1000;
 }
 $s=$make($db); $count=count($sent);
 foreach ([['99999999',''],['00000001','wrong@example.test'],['00000001',' one@example.test']] as [$dni,$email]) {
  $before=snapshot($db);
  check($s->request($dni,$email,'optional-reject-'.$time)===NOTICE && count($sent)===$count,'optional unknown and explicit mismatch uniform without send');
  $after=snapshot($db);
  check($after['usuario']===$before['usuario'] && $after['password_recovery_state']===$before['password_recovery_state'] && $after['log_auditoria']===$before['log_auditoria'] && count($after['password_recovery_request'])===count($before['password_recovery_request'])+1,'rejected identity only consumes request quota');
  $time+=1000;
 }
 foreach (['usuario','personal_voluntario'] as $table) {
  $db->exec('UPDATE '.$table.' SET activo=0 WHERE id_usuario=1'); $before=snapshot($db);
  check($s->request('00000001','','optional-inactive-'.$time)===NOTICE && count($sent)===$count,'DNI-only inactive identity no delivery');
  $after=snapshot($db); check($after['usuario']===$before['usuario'] && $after['password_recovery_state']===$before['password_recovery_state'] && $after['log_auditoria']===$before['log_auditoria'],'inactive optional leaves credentials state audit unchanged');
  $db->exec('UPDATE '.$table.' SET activo=1 WHERE id_usuario=1'); $time+=1000;
 }
 $s->request('00000001','','optional-shape'); $code=end($sent)[1];
 foreach (['12345','1234567','１２３４５６',"123456\n",' 123456'] as $badCode) {
  $before=snapshot($db); check($s->consume(['dni'=>'00000001'],$badCode,'optional-password','optional-password')===INVALID,'malformed OTP rejected');
  $after=snapshot($db); check($after['password_recovery_state'][0]['attempts']===$before['password_recovery_state'][0]['attempts']+1 && $after['log_auditoria']===$before['log_auditoria'] && $after['password_recovery_request']===$before['password_recovery_request'],'malformed OTP counts toward five attempts');
 }
 $time+=1000; $before=snapshot($db);
 $hook=function()use($db):void { $db->exec('UPDATE personal_voluntario SET id_usuario=NULL WHERE id_voluntario=2'); $db->exec('UPDATE personal_voluntario SET id_usuario=2 WHERE id_voluntario=1'); };
 $s->request('00000001','','optional-relink'); $after=snapshot($db);
 check($after['usuario']===$before['usuario'] && $after['log_auditoria']===$before['log_auditoria'],'delivery relink cannot activate another account');
 $db->exec('UPDATE personal_voluntario SET id_usuario=1 WHERE id_voluntario=1');
 $db->exec('UPDATE personal_voluntario SET id_usuario=2 WHERE id_voluntario=2');
 $time+=1000; $before=snapshot($db);
 $hook=function()use($db):void { $db->exec("UPDATE usuario SET email='changed@example.test' WHERE id_usuario=1"); };
 $s->request('00000001','','optional-email-change'); $after=snapshot($db);
 check($after['usuario'][0]['token_recuperacion']===$before['usuario'][0]['token_recuperacion'] && $after['usuario'][0]['password_hash']===$before['usuario'][0]['password_hash'] && $after['log_auditoria']===$before['log_auditoria'],'changed recipient during delivery cannot activate');
 $db->exec("UPDATE usuario SET email='one@example.test' WHERE id_usuario=1");
 $time+=1000; $s->request('00000001','','optional-revalidate'); $code=end($sent)[1];
 foreach (['usuario','personal_voluntario'] as $table) {
  $db->exec('UPDATE '.$table.' SET activo=0 WHERE id_usuario=1'); $before=snapshot($db);
  check($s->consume(['dni'=>'00000001'],$code,'optional-password','optional-password')===INVALID && snapshot($db)===$before,'DNI-only consume revalidates active identity without effects');
  $db->exec('UPDATE '.$table.' SET activo=1 WHERE id_usuario=1');
 }
 $db->exec('UPDATE personal_voluntario SET id_usuario=NULL WHERE id_voluntario=2');
 $db->exec('UPDATE personal_voluntario SET id_usuario=2 WHERE id_voluntario=1'); $before=snapshot($db);
 check($s->consume(['dni'=>'00000001'],$code,'optional-password','optional-password')===INVALID && snapshot($db)===$before,'relinked DNI cannot consume original account code on other account');
 $db->exec('UPDATE personal_voluntario SET id_usuario=1 WHERE id_voluntario=1');
 $db->exec('UPDATE personal_voluntario SET id_usuario=2 WHERE id_voluntario=2');
 $db->prepare('UPDATE usuario SET password_hash=? WHERE id_usuario=1')->execute([$old]); $before=snapshot($db);
 check($s->consume(['dni'=>'00000001'],$code,'optional-password','optional-password')===INVALID && snapshot($db)===$before,'DNI-only consume revalidates password snapshot');
 // S70: public sanitized confirmation API, independent synthetic identities and clock.
 $confirmationDb=connection(':memory:');
 $confirmationDb->exec(file_get_contents(__DIR__.'/fixtures/password-recovery-schema.sql'));
 $confirmationDb->prepare('INSERT INTO usuario VALUES (1,1,?,?,?,1,1,NULL,NULL)')->execute(['confirmation','fulanito@example.test',$old]);
 $confirmationDb->exec("INSERT INTO personal_voluntario VALUES (1,1,'00000001',1,'Directora')");
 $confirmationTime=1000; $deliveries=[]; $deliveryFailure=false; $casLoss=false;
 $confirm=new PasswordRecovery($confirmationDb,function()use(&$confirmationTime):int{return $confirmationTime;},
  function(string $recipient,string $otp)use(&$deliveries,&$deliveryFailure,&$casLoss,$confirmationDb):void {
   $deliveries[]=[$recipient,$otp];
   if($deliveryFailure) throw new RuntimeException('PRIVATE delivery');
   if($casLoss) $confirmationDb->exec('UPDATE password_recovery_state SET revision=revision+1');
  },fn()=>123456);
 $result=$confirm->requestWithConfirmation('00000001',ip:'confirmation');
 check($result==='fu***@example.test' && $deliveries[0]===['fulanito@example.test','123456'],'confirmed DNI-only result contains only deterministic mask and sends registered recipient');
 check(!str_contains(json_encode($result),'fulanito@example.test') && !str_contains(json_encode($result),'123456'),'sanitized result has neither email nor OTP');
 check($confirmationDb->query('SELECT token_recuperacion FROM usuario')->fetchColumn()===hash('sha256','123456'),'confirmation follows committed activation');
 foreach (['f@example.test'=>'f***@example.test','fu@example.test'=>'fu***@example.test','"quoted"@example.test'=>'"q***@example.test'] as $address=>$mask) {
  $confirmationTime+=1000; $confirmationDb->prepare('UPDATE usuario SET email=?')->execute([$address]);
  check($confirm->requestWithConfirmation('00000001',ip:'short')===$mask && end($deliveries)[0]===$address,'short and quoted local parts mask without edge crashes');
 }
 $confirmationDb->exec("UPDATE usuario SET email='fulanito@example.test'");
 foreach (['unknown','inactive-user','inactive-person','mismatch','failure','cas','quota'] as $case) {
  $confirmationTime+=1000; $dni=$case==='unknown'?'99999999':'00000001'; $email=$case==='mismatch'?'wrong@example.test':'';
  if($case==='inactive-user') $confirmationDb->exec('UPDATE usuario SET activo=0');
  if($case==='inactive-person') $confirmationDb->exec('UPDATE personal_voluntario SET activo=0');
  $deliveryFailure=$case==='failure'; $casLoss=$case==='cas';
  if($case==='quota') for($i=0;$i<3;$i++) $confirm->request('00000001',ip:'quota');
  $before=snapshot($confirmationDb); $count=count($deliveries);
  check($confirm->requestWithConfirmation($dni,$email,'rejection')===null,'non-confirmed result contains no mask: '.$case);
  $after=snapshot($confirmationDb);
  check($after['usuario']===$before['usuario'] && $after['log_auditoria']===$before['log_auditoria'],'non-confirmed preserves credentials active token and audit: '.$case);
  if(in_array($case,['unknown','inactive-user','inactive-person','mismatch','quota'],true)) {
   check(count($deliveries)===$count && $after['password_recovery_state']===$before['password_recovery_state'],'identity and quota rejection never sends or changes activation state: '.$case);
  }
  check(count($after['password_recovery_request'])===count($before['password_recovery_request'])+($case==='quota'?0:1),'admission accounting preserved: '.$case);
  $confirmationDb->exec('UPDATE usuario SET activo=1'); $confirmationDb->exec('UPDATE personal_voluntario SET activo=1');
 }
 $confirmationDb->beginTransaction(); $before=snapshot($confirmationDb);
 check($confirm->requestWithConfirmation('00000001')===null && snapshot($confirmationDb)===$before,'transaction refusal returns no confirmation or effects');
 $confirmationDb->rollBack(); $confirmationDb=null; $confirm=null;
 echo "PASS $checks checks\n";
} finally {
 $consume=null; $s=null; $other=null; $make=null; $send=null; $hook=null; $db=null; $q=null;
 foreach(glob($dir.'/*') as $file) unlink($file); rmdir($dir);
}
