<?php
declare(strict_types=1);
try {
 require_once __DIR__.'/../lib/Seed/LocalAdditiveImporter.php';
 $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico')");
 foreach(SeedManifest::SHAPES as $family=>[$pk,$_]){
 $cols=["$pk INTEGER PRIMARY KEY AUTOINCREMENT"];foreach(SeedManifest::fields($family) as $field=>$type)$cols[]="$field ".(in_array(ltrim($type,'?'),['actor','bit','positive','nonnegativeInt','year'],true)||str_contains($type,'@')?'INTEGER':'TEXT');
 if($family==='usuario')$cols[]='password_hash TEXT';if($family==='personal_voluntario')$cols[]='pin_fichaje TEXT';if($family==='asignacion_custodia_version')$cols[]='posterior TEXT';$db->exec("CREATE TABLE $family (".implode(',',$cols).')');}
 $db->exec("INSERT INTO usuario(id_usuario,id_rol,activo,username,email)VALUES(2,1,1,'existing','existing@example.invalid');INSERT INTO personal_voluntario(id_usuario,dni,funcion_operativa,activo)VALUES(2,'12345678','Directora',1)");
 $db->exec('CREATE TABLE seed_run(seed_id TEXT PRIMARY KEY,fingerprint TEXT);CREATE TABLE seed_owned(seed_id TEXT,family TEXT,entity_key TEXT,row_id INTEGER,PRIMARY KEY(seed_id,family,entity_key),UNIQUE(family,row_id));CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT,fecha_hora TEXT)');
 $families=array_fill_keys(array_keys(SeedManifest::SHAPES),[]);
 $families['usuario'][]=['key'=>'test','id_rol'=>'Personal Pedagogico','username'=>'synthetic','email'=>'synthetic@example.invalid','activo'=>1,'creado_en'=>'2026-11-17 00:00:00','debe_cambiar_password'=>0];
 $data=['version'=>1,'seed_id'=>'syntheticLocal','as_of'=>'2026-11-17','director_id'=>2,'families'=>$families,'secrets'=>['passwords'=>['test'=>'synthetic-only'],'pins'=>[]]];
 $m=SeedManifest::parse(json_encode($data));$key=random_bytes(32);$target='synthetic-local';$n=0;
 $receipt=function()use($db,$target,$key){$s=GhibliLocalPreflight::snapshot($db);return GhibliLocalPreflight::attest($target,$s,str_repeat('a',64),$s,time(),$key);};
 $importer=new LocalAdditiveImporter($db,$target,$key);
 $before=GhibliLocalPreflight::snapshot($db);$caught=false;try{$importer->apply($m,[]);}catch(DomainException $e){$caught=$e->getMessage()==='preflight_required';}if(!$caught||$before!==GhibliLocalPreflight::snapshot($db))throw new RuntimeException();++$n;
 if($importer->apply($m,$receipt())!=='created')throw new RuntimeException();++$n;
 if(!password_verify('synthetic-only',$db->query("SELECT password_hash FROM usuario WHERE username='synthetic'")->fetchColumn()))throw new RuntimeException();++$n;
 $before=GhibliLocalPreflight::snapshot($db);if($importer->apply($m,$receipt())!=='skipped'||$before!==GhibliLocalPreflight::snapshot($db))throw new RuntimeException();++$n;
 $data['seed_id']='collision';$conflict=SeedManifest::parse(json_encode($data));$caught=false;try{$importer->apply($conflict,$receipt());}catch(DomainException $e){$caught=$e->getMessage()==='identity_conflict';}if(!$caught||$before!==GhibliLocalPreflight::snapshot($db))throw new RuntimeException();++$n;
 if($db->query('SELECT username FROM usuario WHERE id_usuario=2')->fetchColumn()!=='existing')throw new RuntimeException();++$n;
 function cli(array $args,string $input=''):array{$p=proc_open([PHP_BINARY,__DIR__.'/../bin/seed-local.php',...$args],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);fwrite($pipes[0],$input);fclose($pipes[0]);$o=stream_get_contents($pipes[1]);$e=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return[proc_close($p),$o,$e];}
 if(cli([],json_encode($data))!==[0,"{\"status\":\"valid\",\"writes\":false}\n",''])throw new RuntimeException();++$n;
 if(cli(['--import'])!==[2,'',"{\"error\":\"preflight_required\"}\n"])throw new RuntimeException();++$n;
 if(cli(['--unknown'])!==[2,'',"{\"error\":\"invalid_option\"}\n"])throw new RuntimeException();++$n;
 if(cli(['--narrative'],'Fecha: 2026-02-30')!==[2,'',"{\"error\":\"invalid_manifest\"}\n"])throw new RuntimeException();++$n;
 $help=cli(['--help']);if($help[0]!==0||$help[2]!==''||!str_contains($help[1],'sin conexión ni escrituras')||!str_contains($help[1],'FIFO pendiente'))throw new RuntimeException();++$n;
 $caught=false;try{$importer->insertUsing(static fn($pdo)=>'unsafe');}catch(DomainException $e){$caught=$e->getMessage()==='preflight_required';}if(!$caught||$before!==GhibliLocalPreflight::snapshot($db))throw new RuntimeException();++$n;
 $data['seed_id']='syntheticLocal';$data['families']['usuario'][0]['email']='changed@example.invalid';$caught=false;try{$importer->apply(SeedManifest::parse(json_encode($data)),$receipt());}catch(DomainException $e){$caught=$e->getMessage()==='seed_conflict';}if(!$caught||$before!==GhibliLocalPreflight::snapshot($db))throw new RuntimeException();++$n;
 $saved=$n;ob_start();require __DIR__.'/ghibli-waiting-list-policy.php';$preserved=ob_get_clean();$n=$saved;
 if($preserved!=="PASS 16 checks\n")throw new RuntimeException();++$n;
 $full=GhibliManifest::parse(narrative(),omitWaitingList:true);$fullBefore=$db->query('SELECT * FROM usuario WHERE id_usuario=2')->fetch(PDO::FETCH_ASSOC);
 if($importer->apply($full,$receipt())!=='created'||$fullBefore!==$db->query('SELECT * FROM usuario WHERE id_usuario=2')->fetch(PDO::FETCH_ASSOC))throw new RuntimeException();++$n;
 $before=GhibliLocalPreflight::snapshot($db);if($importer->apply($full,$receipt())!=='skipped'||$before!==GhibliLocalPreflight::snapshot($db))throw new RuntimeException();++$n;
 $db->exec("UPDATE personal_voluntario SET activo=0 WHERE id_usuario=2");$before=GhibliLocalPreflight::snapshot($db);$caught=false;
 try{$importer->apply($full,$receipt());}catch(DomainException $e){$caught=$e->getMessage()==='director_conflict';}if(!$caught||$before!==GhibliLocalPreflight::snapshot($db))throw new RuntimeException();++$n;
 $db->exec("UPDATE personal_voluntario SET activo=1 WHERE id_usuario=2;UPDATE rol SET nombre_rol='Directora' WHERE id_rol=1;UPDATE rol SET nombre_rol='Auxiliar de Sala' WHERE id_rol=2");
 $data['seed_id']='mappedRoles';$data['families']['usuario'][0]['username']='mapped';$data['families']['usuario'][0]['email']='mapped@example.invalid';
 if($importer->apply(SeedManifest::parse(json_encode($data)),$receipt())!=='created')throw new RuntimeException();++$n;
 $empty=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$setup=new LocalAdditiveImporter($empty,$target,$key);$snap=GhibliLocalPreflight::snapshot($empty);$r=GhibliLocalPreflight::attest($target,$snap,str_repeat('a',64),$snap,time(),$key);
 $caught=false;try{$setup->setupControlTables([]);}catch(DomainException $e){$caught=$e->getMessage()==='preflight_required';}if(!$caught||$snap!==GhibliLocalPreflight::snapshot($empty))throw new RuntimeException();++$n;
 if($setup->setupControlTables($r)!=='control_tables_created')throw new RuntimeException();++$n;
 $tables=$empty->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);if($tables!==['seed_owned','seed_run'])throw new RuntimeException();++$n;
 $snap=GhibliLocalPreflight::snapshot($empty);$r=GhibliLocalPreflight::attest($target,$snap,str_repeat('a',64),$snap,time(),$key);$caught=false;
 try{$setup->setupControlTables($r);}catch(DomainException $e){$caught=$e->getMessage()==='control_tables_exist';}if(!$caught||$snap!==GhibliLocalPreflight::snapshot($empty))throw new RuntimeException();++$n;
 if(cli(['--setup-control-tables'])!==[2,'',"{\"error\":\"preflight_required\"}\n"])throw new RuntimeException();++$n;
 echo "PASS $n checks\n";
}catch(Throwable){fwrite(STDERR,"FAIL local_import\n");exit(1);}
