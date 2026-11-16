<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/SeedManifest.php';
if(($argv[1]??'')==='--probe') {
    try { SeedManifest::parse(stream_get_contents(STDIN)); echo "{\"status\":\"valid\"}\n"; }
    catch(Throwable $e){$out=['error'=>'invalid_manifest'];if(($argv[2]??'')==='--diagnose')$out['diagnostic']=SeedManifest::diagnostic($e);fwrite(STDERR,json_encode($out,JSON_THROW_ON_ERROR)."\n");exit(2);}exit(0);
}
$n=0;function diagnosticCheck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('diagnostic_contract');++$n;}
function diagnosticCli(string $input,bool $diagnose):array{$args=[PHP_BINARY,__FILE__,'--probe'];if($diagnose)$args[]='--diagnose';$p=proc_open($args,[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);fwrite($pipes[0],$input);fclose($pipes[0]);$o=stream_get_contents($pipes[1]);$e=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return[proc_close($p),$o,$e];}
try{
    diagnosticCheck(method_exists(SeedManifest::class,'diagnostic'));
    $secret=bin2hex(random_bytes(16));$input=json_encode(['private_'.$secret=>$secret],JSON_THROW_ON_ERROR);
    diagnosticCheck(diagnosticCli($input,false)===[2,'',"{\"error\":\"invalid_manifest\"}\n"]);
    $caught=null;try{SeedManifest::parse($input);}catch(InvalidArgumentException $e){$caught=$e;}
    diagnosticCheck($caught!==null && get_class($caught)===InvalidArgumentException::class && $caught->getMessage()==='invalid_manifest');
    $diag=SeedManifest::diagnostic($caught);
    diagnosticCheck(array_keys($diag)===['class','source','line','function'] && $diag['class']==='InvalidArgumentException' && $diag['source']==='SeedManifest.php' && $diag['function']==='requireRule' && is_int($diag['line']));
    // Static source oracle, never input fields/values or trace arguments.
    $source=file(__DIR__.'/../lib/Seed/SeedManifest.php');
    diagnosticCheck(str_contains($source[$diag['line']-1],'self::requireRule($actual===$keys)'));
    $expected=json_encode(['error'=>'invalid_manifest','diagnostic'=>$diag],JSON_THROW_ON_ERROR)."\n";
    diagnosticCheck(diagnosticCli($input,true)===[2,'',$expected] && !str_contains($expected,$secret));
    diagnosticCheck(SeedManifest::diagnostic(new RuntimeException($secret))===['code'=>'diagnostic_unavailable']);
    $malformed=diagnosticCli('{'.$secret,true);$decoded=json_decode($malformed[2],true,32,JSON_THROW_ON_ERROR);
    diagnosticCheck($malformed[0]===2 && $malformed[1]==='' && $decoded['diagnostic']['class']==='JsonException' && !str_contains($malformed[2],$secret));
    $d=['version'=>1,'seed_id'=>'synthetic','as_of'=>'2026-11-16','director_id'=>2,'families'=>array_fill_keys(array_keys(SeedManifest::SHAPES),[]),'secrets'=>['passwords'=>[],'pins'=>[]]];
    $d['families']['usuario'][]=['key'=>'private'.$secret,'id_rol'=>$secret,'username'=>$secret,'email'=>$secret,'activo'=>1,'creado_en'=>'2026-11-16 00:00:00','debe_cambiar_password'=>0];
    $fieldInput=json_encode($d,JSON_THROW_ON_ERROR);$fieldError=null;try{SeedManifest::parse($fieldInput);}catch(InvalidArgumentException $e){$fieldError=$e;}
    $fieldDiag=SeedManifest::diagnostic($fieldError);
    diagnosticCheck(($fieldDiag['rule']??null)==='field_value_type' && ($fieldDiag['family']??null)==='usuario' && ($fieldDiag['field']??null)==='id_rol' && ($fieldDiag['type']??null)==='role');
    diagnosticCheck(array_keys($fieldDiag)===['class','source','line','function','rule','family','field','type'] && !str_contains(json_encode($fieldDiag),$secret));
    diagnosticCheck(diagnosticCli($fieldInput,false)===[2,'',"{\"error\":\"invalid_manifest\"}\n"]);
    diagnosticCheck(diagnosticCli($fieldInput,true)===[2,'',json_encode(['error'=>'invalid_manifest','diagnostic'=>$fieldDiag])."\n"]);
    $again=null;try{SeedManifest::parse($input);}catch(InvalidArgumentException $e){$again=$e;}
    diagnosticCheck(SeedManifest::diagnostic($again)===$diag);
    $d['families']['usuario'][0][$secret]=$secret;
    $unknown=diagnosticCli(json_encode($d),true);
    diagnosticCheck(!str_contains($unknown[2],$secret) && !array_key_exists('family',json_decode($unknown[2],true)['diagnostic']));
    echo "PASS $n checks\n";
}catch(Throwable){fwrite(STDERR,"FAIL: diagnostic_contract\n");exit(1);}
