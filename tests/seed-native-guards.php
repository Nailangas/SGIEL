<?php
declare(strict_types=1);
$n=0;
function guard(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('guard_failed');++$n;}
try{
    guard(is_file(__DIR__.'/../lib/Seed/NativeMysqlFactory.php'));
    require_once __DIR__.'/../lib/Seed/NativeMysqlFactory.php';
    guard(!(new ReflectionClass(NativeMysqlFactory::class))->getConstructor()->isPublic());
    foreach([[],['--native'],['--native','--structural-only','--mysqld='.NativeMysqlFactory::BINARY],['--dsn=mysql:host=external'],['--port=3306'],['--env=PATH'],['--shutdown=123'],['--native','--mysqld=other'],['--native','--mysqld='.NativeMysqlFactory::BINARY,'--dataset=database/datos_prueba_ghibli_sgiel.txt']] as $args){
        $p=proc_open([PHP_BINARY,__DIR__.'/mysql-seed-disposable.php',...$args],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);fclose($pipes[0]);$o=stream_get_contents($pipes[1]);$e=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($p);
        if($args===[])guard($code===0&&$e===''&&str_contains($o,'NATIVE_PENDING'));else guard($code===1&&$o===''&&$e==="{\"error\":\"invalid_option\"}\n");
    }
    $keys=[];$env=NativeMysqlFactory::environment(function($key)use(&$keys){$keys[]=$key;return 'C:/Windows';});guard($keys===['SystemRoot','WINDIR']&&array_keys($env)===$keys);
    try{NativeMysqlFactory::environment(fn($key)=>'relative');guard(false);}catch(InvalidArgumentException){guard(true);}
    $cmd=NativeMysqlFactory::command('C:/owned',[]);guard($cmd[1]==='--no-defaults'&&in_array('--tmpdir=C:/owned/tmp',$cmd,true));
    $extra=['--port=43307','--pid-file=C:/owned/owned.pid'];
    guard(NativeMysqlFactory::serverCommand('C:/owned',$extra,'Windows')===[...NativeMysqlFactory::command('C:/owned',[]),'--no-monitor',...$extra]);
    guard(NativeMysqlFactory::serverCommand('C:/owned',$extra,'Linux')===NativeMysqlFactory::command('C:/owned',$extra));
    guard(NativeMysqlFactory::serverCommand('C:/owned',$extra)===NativeMysqlFactory::serverCommand('C:/owned',$extra,PHP_OS_FAMILY));
    $id=['dir'=>'C:/owned/data/','port'=>43307,'version'=>'8.4.3','pid'=>'C:/owned/owned.pid','server'=>12345];
    NativeMysqlFactory::identity($id,43307,'C:/owned',12345);guard(true);
    foreach(['dir'=>'C:/foreign/data','port'=>3306,'version'=>'8.4.30','pid'=>'C:/foreign.pid','server'=>54321] as $k=>$v){try{NativeMysqlFactory::identity(array_replace($id,[$k=>$v]),43307,'C:/owned',12345);guard(false);}catch(RuntimeException){guard(true);}}
    $schema=file_get_contents(__DIR__.'/../database/schema.sql');
    foreach(['021_asignacion_custodia_versiones.sql','022_liquidacion_jornadas.sql'] as $f){$sql=file_get_contents(__DIR__.'/../database/migrations/'.$f);$ddl=substr($sql,strpos($sql,'CREATE TABLE'));guard(substr_count($schema,$ddl)===1);}
    guard(substr_count($schema,'`motivo_baja` varchar(255) DEFAULT NULL')===1);
    require_once __DIR__.'/fixtures/mysql-seed-native-worker.php';
    $m=nativeSeedManifest();guard($m instanceof SeedManifest&&count($m->data['families'])===count(SeedManifest::SHAPES));
    guard((new ReflectionMethod(IdempotentSeeder::class,'native'))->getParameters()[0]->getType()->getName()===NativeMysqlFactory::class);
    echo "PASS $n checks\n";
}catch(Throwable){fwrite(STDERR,"FAIL native_guards after $n checks\n");exit(1);}
