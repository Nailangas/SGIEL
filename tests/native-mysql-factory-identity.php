<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/NativeMysqlFactory.php';
// Public API only: the factory alone owns all runtime files and process handles.
$called=false;
try{
    NativeMysqlFactory::run(function(NativeMysqlFactory $factory)use(&$called):void{
        if((int)$factory->connection()->query('SELECT 1')->fetchColumn()!==1)throw new RuntimeException('identity_query');
        $called=true;
        echo "CALLBACK_IDENTITY yes\n";
    });
    if(!$called)throw new RuntimeException('identity_callback');
    echo "PASS native_factory_identity\n";
}catch(Throwable $error){
    $safe=['native_prerequisite','native_storage','native_root','native_port','native_spawn','native_initialize_timeout','native_initialize','native_startup','native_process_identity','native_identity','native_closed','native_schema','native_residual','native_cleanup_guard','identity_query','identity_callback'];
    $code=in_array($error->getMessage(),$safe,true)?$error->getMessage():'redacted';
    fwrite(STDERR,"FAIL native_factory_identity $code callback=".(int)$called."\n");
    exit(1);
}
