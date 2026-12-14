<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/NativeMysqlFactory.php';
$n=0;
function checkNativePaymentGuard(bool $ok,string $label):void { global $n; if(!$ok) throw new RuntimeException($label); ++$n; }
try {
    checkNativePaymentGuard(method_exists(NativeMysqlFactory::class,'runMinimal'),'minimal capability missing');
    $method=new ReflectionMethod(NativeMysqlFactory::class,'runMinimal');
    $params=$method->getParameters();
    checkNativePaymentGuard($method->isPublic()&&$method->isStatic()&&count($params)===1&&$params[0]->getType()->getName()==='callable','bounded API');
    $source=file_get_contents(__DIR__.'/../lib/Seed/NativeMysqlFactory.php');
    checkNativePaymentGuard(str_contains($source,'sys_get_temp_dir()')&&str_contains($source,'realpath($base)')&&str_contains($source,"is_link(\$base)"),'canonical temporary base');
    checkNativePaymentGuard(str_contains($source,"\$minimal?\$self->minimalSchema():\$self->schema()"),'schema branch');
    $minimal=substr($source,strpos($source,'private function minimalSchema()'),strpos($source,'private function spawn(')-strpos($source,'private function minimalSchema()'));
    checkNativePaymentGuard(str_contains($minimal,'$this->connection()')&&str_contains($minimal,'CREATE DATABASE seed_fixture')&&str_contains($minimal,'USE seed_fixture')&&!str_contains($minimal,'schema.sql'),'fixed empty schema');
    checkNativePaymentGuard(str_contains($minimal,"SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"),'strict mode');
    checkNativePaymentGuard(str_contains($source,'$self->connection();echo "OWNED_IDENTITY yes\\n";')&&str_contains($source,'}finally{$self->close();}'),'identity and cleanup');
    // Exercise the real cleanup on exclusively test-owned paths, without starting MySQL.
    $base=str_replace('\\','/',(string)realpath(sys_get_temp_dir())).'/payment-cleanup-'.bin2hex(random_bytes(12));
    if(!mkdir($base,0700))throw new RuntimeException('test root creation');
    $paths=[];
    try {
        $close=static function(string $root,string $token,bool $unproven=false):array {
            $class=new ReflectionClass(NativeMysqlFactory::class);$factory=$class->newInstanceWithoutConstructor();
            foreach(['root'=>$root,'token'=>$token,'processIdentityUnproven'=>$unproven] as $name=>$value)$class->getProperty($name)->setValue($factory,$value);
            ob_start();$error=null;
            try{$class->getMethod('close')->invoke($factory);}catch(Throwable $e){$error=$e->getMessage();}
            return [$error,ob_get_clean()];
        };
        foreach(['valid','bad-token','missing-owner','unproven','descendant'] as $name){
            $root=$base.'/'.$name;$paths[]=$root;
            if(!mkdir($root,0700))throw new RuntimeException('test fixture creation');
            if($name!=='missing-owner')file_put_contents($root.'/owner','owned');
            mkdir($root.'/nested',0700);file_put_contents($root.'/nested/sentinel','keep');
        }
        [$error,$output]=$close($base.'/valid','owned');
        checkNativePaymentGuard($error===null&&!file_exists($base.'/valid')&&str_contains($output,"OWNED_PROCESS_STOPPED yes\n")&&str_contains($output,"OWNED_CLEANUP yes\n"),'owned cleanup: '.($error??'none').' '.str_replace("\n",' ', $output));
        foreach(['bad-token','missing-owner','unproven'] as $name){
            [$error,$output]=$close($base.'/'.$name,$name==='bad-token'?'wrong':'owned',$name==='unproven');
            checkNativePaymentGuard($error==='native_residual'&&file_get_contents($base.'/'.$name.'/nested/sentinel')==='keep'&&($name!=='unproven'||str_contains($output,"OWNED_PROCESS_STOPPED no\n")),'cleanup rejection '.$name);
        }
        $link=$base.'/descendant/nested/link';
        if(function_exists('symlink')&&@symlink($base.'/bad-token/nested/sentinel',$link)){
            [$error]=$close($base.'/descendant','owned');
            checkNativePaymentGuard($error==='native_cleanup_guard'&&file_get_contents($base.'/descendant/nested/sentinel')==='keep'&&file_get_contents($base.'/bad-token/nested/sentinel')==='keep','descendant symlink rejection');
        }else echo "SKIP descendant symlink unavailable\n";
    } finally {
        foreach($paths as $root){
            if(is_link($root.'/nested/link'))unlink($root.'/nested/link');
            if(is_file($root.'/nested/sentinel'))unlink($root.'/nested/sentinel');
            if(is_dir($root.'/nested'))rmdir($root.'/nested');
            if(is_file($root.'/owner'))unlink($root.'/owner');
            if(is_dir($root))rmdir($root);
        }
        rmdir($base);
    }
    echo "PASS $n checks\n";
} catch(Throwable $e) { fwrite(STDERR,"FAIL after $n checks: ".$e->getMessage()."\n"); exit(1); }
