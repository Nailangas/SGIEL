<?php
declare(strict_types=1);
foreach (['Dni','Usuario','LogAuditoria','PasswordRecovery'] as $c) require_once __DIR__.'/../models/'.$c.'.php';
require_once __DIR__.'/../lib/Seed/NativeMysqlFactory.php';
const NOTICE = 'Si los datos coinciden con una cuenta activa, recibirá un código en su correo';
const INVALID = 'El código ingresado es inválido o ha expirado';
$checks=0;
function check(bool $ok,string $label):void { global $checks; if(!$ok)throw new RuntimeException('FAIL '.$label); ++$checks; }
function rows(PDO $db):array {
 $out=[]; foreach(['usuario','personal_voluntario','password_recovery_quota','password_recovery_state','password_recovery_request','log_auditoria'] as $t)
 $out[$t]=$db->query('SELECT * FROM '.$t.' ORDER BY 1,2')->fetchAll(PDO::FETCH_ASSOC); return $out;
}
// Only the parent holding the factory capability supplies this transient owned-server endpoint.
if(($argv[1]??'')==='worker') {
 $in=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
 if($in['port']<1024||$in['port']===3306)throw new RuntimeException('owned_port');
 $db=new PDO('mysql:host=127.0.0.1;port='.(int)$in['port'].';dbname=seed_fixture;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
 $db->exec('SET SESSION innodb_lock_wait_timeout=3');
 $s=new PasswordRecovery($db,fn()=>$in['time'],static function():void {});
 echo $in['kind']==='request'?$s->request(...$in['args']):$s->consume(...$in['args']); exit;
}
function race(PDO $db,array $jobs,int $time):array {
 $port=(int)$db->query('SELECT @@port')->fetchColumn(); $running=[];$out=[];
 foreach($jobs as $job){
  $p=proc_open([PHP_BINARY,'-d','max_execution_time=10',__FILE__,'worker'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
  if(!is_resource($p))throw new RuntimeException('worker_spawn');
  fwrite($pipes[0],json_encode($job+['port'=>$port,'time'=>$time],JSON_THROW_ON_ERROR));fclose($pipes[0]);$running[]=[$p,$pipes];
 }
 foreach($running as [$p,$pipes]){$stdout=stream_get_contents($pipes[1]);$stderr=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$out[]=[$stdout,$stderr,proc_close($p)];}return $out;
}
function outputs(array $results,array $expected):bool {
 $actual=array_column($results,0);sort($actual);sort($expected);
 return $actual===$expected&&array_column($results,1)===array_fill(0,count($expected),'')&&array_column($results,2)===array_fill(0,count($expected),0);
}
NativeMysqlFactory::run(static function(NativeMysqlFactory $owner):void {
 $db=$owner->connection();
 $db->exec('DROP TABLE IF EXISTS password_recovery_request, password_recovery_state, password_recovery_quota');
 $db->exec(file_get_contents(__DIR__.'/../database/migrations/026_password_recovery.sql'));
 echo 'MYSQL_VERSION '.$db->query('SELECT VERSION()')->fetchColumn()."\n";
 // Constructor must accept MySQL before any synthetic writes: intended RED on SQLite-only model.
 $time=1700000000;$sent=[];$fail=false;
 $s=new PasswordRecovery($db,function()use(&$time):int{return $time;},function(string $email,string $code)use(&$sent,&$fail):void{$sent[]=[$email,$code];if($fail)throw new RuntimeException('synthetic_transport');});
 $db->exec("INSERT INTO rol(nombre_rol,descripcion) VALUES ('Directora','Synthetic recovery fixture') ON DUPLICATE KEY UPDATE nombre_rol=nombre_rol");
 $role=(int)$db->query("SELECT id_rol FROM rol WHERE nombre_rol='Directora'")->fetchColumn();$ids=[];
 for($i=1;$i<=4;++$i){
  $q=$db->prepare('INSERT INTO usuario(id_rol,username,email,password_hash,debe_cambiar_password) VALUES (?,?,?,?,1)');$q->execute([$role,'recovery'.$i,"recovery$i@example.test",password_hash('original-password',PASSWORD_DEFAULT)]);$ids[$i]=(int)$db->lastInsertId();
  $db->prepare("INSERT INTO personal_voluntario(id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje) VALUES (?,?,'Synthetic','Recovery','000','Directora','unused')")->execute([$ids[$i],sprintf('%08d',80000000+$i)]);
 }
 $identity=static fn(int $i):array=>['dni'=>sprintf('%08d',80000000+$i),'email'=>"recovery$i@example.test"];
 $request=static function(int $i,string $ip)use($s,$identity):string{$v=$identity($i);return $s->request($v['dni'],$v['email'],$ip);};
 $consume=static fn(int $i,string $code):string=>$s->consume($identity($i),$code,'replacement-password','replacement-password');
 $db->exec("SET SESSION time_zone='+09:00'");date_default_timezone_set('Pacific/Honolulu');
 check($request(1,'expiry')===NOTICE,'request exact');$code=end($sent)[1];$snap=rows($db);
 $u=$db->query('SELECT * FROM usuario WHERE id_usuario='.$ids[1])->fetch(PDO::FETCH_ASSOC);
 check($u['expiracion_token']===gmdate('Y-m-d H:i:s',$time+900)&&$u['token_recuperacion']===hash('sha256',$code)&&!str_contains(json_encode($snap),$code),'DATETIME UTC and verifier only');
 check($s->consume($identity(1),$code,'short','short')==='Mínimo 8 caracteres'&&rows($db)===$snap,'short unchanged');
 check($s->consume($identity(1),$code,'abcdefgh','different')==='Las contraseñas no coinciden'&&rows($db)===$snap,'confirmation unchanged');
 $time+=899;check($consume(1,$code)==='','valid at 899');
 $time+=1;$request(1,'expiry');$code=end($sent)[1];$time+=900;$before=rows($db);
 check($consume(1,$code)===INVALID&&rows($db)===$before,'expired at 900 unchanged');
 $request(1,'rollback');$code=end($sent)[1];$before=rows($db);
 $db->exec("CREATE TRIGGER recovery_fail_audit BEFORE INSERT ON log_auditoria FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic fault'");
 check($consume(1,$code)===INVALID&&rows($db)===$before,'audit failure full rollback');$db->exec('DROP TRIGGER recovery_fail_audit');
 $fail=true;check($request(1,'failed')===NOTICE,'failed delivery uniform');$fail=false;
 check($db->query('SELECT token_recuperacion FROM usuario WHERE id_usuario='.$ids[1])->fetchColumn()===hash('sha256',$code),'failed delivery preserves verifier');
 check($consume(1,$code)==='','previous verifier usable');
 $time+=1000;$request(2,'consume');$code=end($sent)[1];$before=rows($db);
 $job=['kind'=>'consume','args'=>[$identity(2),$code,'replacement-password','replacement-password']];
 check(outputs(race($db,[$job,$job],$time),['',INVALID]),'consume one winner exact outputs');$after=rows($db);
 check(count($after['log_auditoria'])===count($before['log_auditoria'])+1&&$after['password_recovery_request']===$before['password_recovery_request'],'one audit no quota mutation');
 $u=$db->query('SELECT * FROM usuario WHERE id_usuario='.$ids[2])->fetch(PDO::FETCH_ASSOC);
 check(password_verify('replacement-password',$u['password_hash'])&&$u['token_recuperacion']===null&&$u['expiracion_token']===null&&(int)$u['debe_cambiar_password']===0,'consume stored credential effects');
 $request(3,'attempts');$code=end($sent)[1];$before=rows($db);
 for($i=0;$i<2;++$i){$job=['kind'=>'consume','args'=>[$identity(3),'wrong','replacement-password','replacement-password']];check(outputs(race($db,[$job,$job,$job],$time),[INVALID,INVALID,INVALID]),'attempt race outputs');}
 $state=$db->query('SELECT * FROM password_recovery_state WHERE id_usuario='.$ids[3])->fetch(PDO::FETCH_ASSOC);
 $u=$db->query('SELECT * FROM usuario WHERE id_usuario='.$ids[3])->fetch(PDO::FETCH_ASSOC);
 check((int)$state['attempts']===5&&$u['token_recuperacion']===null&&$u['expiracion_token']===null&&rows($db)['log_auditoria']===$before['log_auditoria'],'attempts capped five invalidation no audit');
 $before=rows($db);check($consume(3,$code)===INVALID&&rows($db)===$before,'fifth invalidation unchanged');
 // Two waves of two independent workers contend across the three-admission boundary.
 $before=rows($db);
 for($wave=0;$wave<2;++$wave){$jobs=[];for($i=0;$i<2;++$i){$v=$identity(4);$jobs[]=['kind'=>'request','args'=>[$v['dni'],$v['email'],'account-'.$wave.'-'.$i]];}check(outputs(race($db,$jobs,$time),[NOTICE,NOTICE]),'account race exact outputs');}
 $after=rows($db);check(count($after['password_recovery_request'])===count($before['password_recovery_request'])+3&&(int)$db->query('SELECT revision FROM password_recovery_state WHERE id_usuario='.$ids[4])->fetchColumn()===3&&$after['log_auditoria']===$before['log_auditoria'],'account quota durable three');
 $before=rows($db);
 for($wave=0;$wave<2;++$wave){$jobs=[];for($i=0;$i<2;++$i)$jobs[]=['kind'=>'request','args'=>[(string)(90000000+$wave*2+$i),'unknown@example.test','unknown-shared']];check(outputs(race($db,$jobs,$time),[NOTICE,NOTICE]),'unknown IP race outputs');}
 $after=rows($db);check(count($after['password_recovery_request'])===count($before['password_recovery_request'])+3&&$after['usuario']===$before['usuario']&&$after['password_recovery_state']===$before['password_recovery_state']&&$after['log_auditoria']===$before['log_auditoria'],'unknown quota no credential bypass');
 foreach($after['password_recovery_quota'] as $row)check(strlen($row['quota_key'])===64&&ctype_xdigit($row['quota_key']),'mutex hash only');
 global $checks;echo "PASS MYSQL $checks checks\n";
});
