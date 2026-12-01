<?php
declare(strict_types=1);
try {
 require_once __DIR__.'/../lib/Seed/LocalAdditiveImporter.php';
 require_once __DIR__.'/../lib/Seed/GhibliManifest.php';
 function narrative(): string {
  $tag = bin2hex(random_bytes(6));
  $s = "Fecha: 2026-11-16\n";
  for ($i = 0; $i < 6; $i++) {
   $s .= "- DNI: " . (70000000 + $i) . " | Nombre: Staff$i | Apellido: Generic$tag | WhatsApp: 000\n";
   if ($i < 3) {
    $s .= "- Función Operativa: Auxiliar de Sala | Especialidad: Generic\n"
     . "- Usuario web: user$tag$i | Email: user$tag$i@example.invalid | Contraseña web: " . bin2hex(random_bytes(8)) . " | Rol: Personal Pedagogico\n"
     . "- PIN Fichaje: " . sprintf('%04d', random_int(0, 9999)) . " | Valor Hora: 10 | Estado: Activo\n";
   } else {
    $s .= "- Función Operativa: Cocina y Comedor | PIN Fichaje: " . sprintf('%04d', random_int(0, 9999)) . " | Valor Hora: 10 | Estado: Activo\n";
   }
  }
  for ($i = 0; $i < 3; $i++) {
   $s .= "- Sala: Room$i | Tipo: Salita Maternal | Turno: Manana | Cupo Máximo: " . ($i === 0 ? 15 : 5) . " | Ratio Auxiliar: 10\n";
  }
  for ($i = 0; $i < 6; $i++) {
   if ($i !== 1) {
    $s .= "- Tutor: Responsible Generic$i | DNI: " . (60000000 + $i) . " | Parentesco: Responsable | WhatsApp: 000 | Domicilio: Generic\n";
   }
   $s .= "- DNI: " . (80000000 + $i) . " | Nombre: Child$i | Apellido: Generic | Fecha Nac: 2020-01-01 | Estado: " . ($i === 5 ? 'Aspirante' : 'Activo') . "\n";
   if ($i < 5) {
    $room = $i < 2 ? 0 : ($i < 4 ? 1 : 2);
    $s .= "- Matrícula: Room$room | Turno: Manana | Ciclo: 2026 | Fecha Alta: 2026-11-02 | Estado: Vigente\n"
     . "- Ficha Médica (Actualizada: 2026-11-16): Grupo O | Factor + | Peso: 20 kg | Talla: 100 cm\n"
     . "- Cardiograma: 2026-11-10 | Cardiólogo: Generic | Matrícula: Generic | Resultado: Normal | Indicaciones: Ninguna\n";
   } else {
    $s .= "- Lista Espera: Room0 | Turno: Manana | Inscripción: 2026-11-03 08:00:00 | Estado: En Cola FIFO\n";
   }
  }
  foreach (['Edilicio EBY', 'Responsabilidad Civil', 'Accidentes Personales Voluntariado'] as $i => $coverage) {
   $s .= "- Póliza: Policy$tag$i | Aseguradora: Generic | Cobertura: $coverage | Vigencia: 2026-01-01 a 2027-01-01 | Estado: Vigente\n";
  }
  return $s;
 }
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
 $p=proc_open([PHP_BINARY,__DIR__.'/ghibli-manifest-contract.php'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);fclose($pipes[0]);$preserved=stream_get_contents($pipes[1]);fclose($pipes[1]);fclose($pipes[2]);
 if(proc_close($p)!==0||!preg_match('/^PASS \d+ checks$/',trim($preserved)))throw new RuntimeException('manifest contract failed');++$n;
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
