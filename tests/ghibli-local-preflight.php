<?php
declare(strict_types=1);
try {
 require_once __DIR__.'/../database/preflight/ghibli_local_import.php';
 $db=new PDO('sqlite::memory:');$db->exec('CREATE TABLE sample(id INTEGER PRIMARY KEY AUTOINCREMENT, value TEXT)');
 $key=random_bytes(32);$target='synthetic-local';$snapshot=GhibliLocalPreflight::snapshot($db);$now=time();
 $receipt=GhibliLocalPreflight::attest($target,$snapshot,str_repeat('a',64),$snapshot,$now,$key);
 GhibliLocalPreflight::verify($receipt,$target,$snapshot,$now,$key);$n=1;
 foreach(['missing','stale','target','snapshot','signature'] as $case){$r=$receipt;$t=$target;$s=$snapshot;$clock=$now;
 if($case==='missing')$r=[];if($case==='stale')$clock+=901;if($case==='target')$t='other';if($case==='snapshot')$s=str_repeat('b',64);if($case==='signature')$r['signature']=str_repeat('0',64);
 $caught=false;try{GhibliLocalPreflight::verify($r,$t,$s,$clock,$key);}catch(DomainException $e){$caught=$e->getMessage()==='preflight_required';}
 if(!$caught||GhibliLocalPreflight::snapshot($db)!==$snapshot)throw new RuntimeException();++$n;
 }
 $caught=false;try{GhibliLocalPreflight::attest($target,$snapshot,str_repeat('a',64),str_repeat('b',64),$now,$key);}catch(DomainException){$caught=true;}
 if(!$caught)throw new RuntimeException();++$n;
 echo "PASS $n checks\n";
}catch(Throwable){fwrite(STDERR,"FAIL local_preflight\n");exit(1);}
