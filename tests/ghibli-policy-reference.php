<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/GhibliManifest.php';
if(($argv[1]??'')==='--probe'){
    try{$d=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);echo json_encode(['state'=>GhibliManifest::extractPolicyState($d['state'])],JSON_THROW_ON_ERROR)."\n";}
    catch(Throwable){fwrite(STDERR,"{\"error\":\"dataset_policy_state\"}\n");exit(2);}exit(0);
}
$n=0;function policyCheck(bool $ok,string $label):void{global $n;if(!$ok)throw new RuntimeException($label);++$n;}
function policyCli(string $s):array{$p=proc_open([PHP_BINARY,__FILE__,'--probe'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);fwrite($pipes[0],json_encode(['state'=>$s]));fclose($pipes[0]);$o=stream_get_contents($pipes[1]);$e=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return[proc_close($p),$o,$e];}
try{
    // Complete synthetic narrative branch: invalid annotation must reject before global family counts.
    $tag=bin2hex(random_bytes(6));$line="- Póliza: policy$tag | Aseguradora: Company$tag | Cobertura: Responsabilidad Civil | Vigencia: 2030-01-01 a 2031-01-01 | Estado: Vigente (anotación (anidada))";
    $caught=false;try{GhibliManifest::parse($line);}catch(InvalidArgumentException $e){$caught=$e->getMessage()==='dataset_policy_state';}
    policyCheck($caught,'full narrative branch applies policy state extraction');
    foreach(['Vigente','Proxima a Vencer','Vencida'] as $state){
        foreach([$state,$state.' (vence en días desde 2030-01-01)'] as $text){$copy=$text;policyCheck(GhibliManifest::extractPolicyState($text)===$state&&$copy===$text,'canonical state annotation no mutation');policyCheck(policyCli($text)===[0,json_encode(['state'=>$state])."\n",''],'state CLI exact');}
    }
    $valid=str_replace('Vigente (anotación (anidada))','Vigente (vence en días desde 2030-01-01)',$line);
    $reached=false;try{GhibliManifest::parse($valid);}catch(InvalidArgumentException $e){$reached=$e->getMessage()==='dataset_personal_voluntario_count';}
    policyCheck($reached,'full valid annotation recognized before unrelated required counts');
    foreach(['Próxima a Vencer','vigente','VigenteExtra','Extra Vigente','Vigente ()','Vigente (nested (note))','Vigente (note','Vigente note)','Vigente (note) extra','Vigente (note) (extra)',"Vigente (note\0)",'Unknown (note)'] as $bad){$copy=$bad;$caught=false;try{GhibliManifest::extractPolicyState($bad);}catch(InvalidArgumentException $e){$caught=$e->getMessage()==='dataset_policy_state';}policyCheck($caught&&$bad===$copy,'invalid annotation safe unchanged');policyCheck(policyCli($bad)===[2,'',"{\"error\":\"dataset_policy_state\"}\n"],'invalid annotation CLI sanitized');}
    echo "PASS $n checks\n";
}catch(Throwable $e){fwrite(STDERR,'FAIL: '.$e->getMessage()."\n");exit(1);}
