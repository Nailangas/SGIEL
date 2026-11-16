<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/GhibliManifest.php';
// Synthetic extraction only: no dataset, DB, temporary files or full manifest parsing.
if (($argv[1]??'')==='--probe') {
    try {
        $d=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);
        $r=GhibliManifest::extractAssignment($d['line'],$d['rooms'],$d['staff']);
        echo json_encode($r,JSON_THROW_ON_ERROR)."\n";
    } catch (Throwable) { fwrite(STDERR,"{\"error\":\"dataset_assignment_reference\"}\n"); exit(2); }
    exit(0);
}
$n=0;
function assignmentCheck(bool $ok,string $label): void { global $n; if(!$ok)throw new RuntimeException($label); ++$n; }
function assignmentCli(array $d): array {
    $p=proc_open([PHP_BINARY,__FILE__,'--probe'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);
    fwrite($pipes[0],json_encode($d,JSON_THROW_ON_ERROR));fclose($pipes[0]);
    $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return [proc_close($p),$out,$err];
}
try {
    $tag=bin2hex(random_bytes(6));$room='Sala'.$tag;$name='Auxiliar'.$tag.' Apellido'.$tag;
    $d=['line'=>"$room | Fecha: 2026-11-16 | Turno: Manana -> $name",'rooms'=>[['name'=>$room,'key'=>'s0']],'staff'=>[['name'=>$name,'key'=>'p0']]];
    $expected=['room'=>'s0','staff'=>'p0','date'=>'2026-11-16','shift'=>'Manana'];$before=$d;
    assignmentCheck(method_exists(GhibliManifest::class,'extractAssignment'),'public extraction API required');
    assignmentCheck(GhibliManifest::extractAssignment($d['line'],$d['rooms'],$d['staff'])===$expected && $d===$before,'exact segment extraction and input unchanged');
    assignmentCheck(assignmentCli($d)===[0,json_encode($expected)."\n",''],'CLI exact success');
    $spaced=$d;$spaced['line']="  $room  | Fecha: 2026-11-16 | Turno: Tarde  ->  $name  ";
    assignmentCheck(GhibliManifest::extractAssignment($spaced['line'],$spaced['rooms'],$spaced['staff'])===array_replace($expected,['shift'=>'Tarde']),'trim formatting and canonical afternoon');
    $marked=$d;$marked['line']="- Sala Genérica $tag | Fecha: 2026-11-16 | Turno: Manana -> Persona Genérica $tag";
    $marked['rooms']=[['name'=>"Sala Genérica $tag",'key'=>'s0']];$marked['staff']=[['name'=>"Persona Genérica $tag",'key'=>'p0']];$markedBefore=$marked;
    assignmentCheck(GhibliManifest::extractAssignment($marked['line'],$marked['rooms'],$marked['staff'])===$expected && $marked===$markedBefore,'documented list marker exact accented names unchanged');
    assignmentCheck(assignmentCli($marked)===[0,json_encode($expected)."\n",''],'marked narrative CLI exact success');
    $hyphen=$d;$hyphen['rooms'][0]['name']='-'.$room;$hyphen['line']='-'.$d['line'];
    assignmentCheck(GhibliManifest::extractAssignment($hyphen['line'],$hyphen['rooms'],$hyphen['staff'])===$expected,'legitimate leading hyphen without space preserved');
    // Runtime grammar uses a coverage annotation, not part of the auxiliary identity.
    $annotated=$marked;$annotated['line'].=' (Titular, Activa)';$annotatedBefore=$annotated;
    assignmentCheck(GhibliManifest::extractAssignment($annotated['line'],$annotated['rooms'],$annotated['staff'])===$expected && $annotated===$annotatedBefore,'documented coverage suffix separated exact name');
    assignmentCheck(assignmentCli($annotated)===[0,json_encode($expected)."\n",''],'annotated CLI exact success');
    $literal=$annotated;$literal['staff'][]=['name'=>"Persona Genérica $tag (Titular, Activa)",'key'=>'p9'];
    assignmentCheck(GhibliManifest::extractAssignment($literal['line'],$literal['rooms'],$literal['staff'])===array_replace($expected,['staff'=>'p9']),'literal full identity takes precedence over annotation');
    $parenthesized=$d;$parenthesized['staff'][0]['name'].=' (Genérica)';$parenthesized['line'].=' (Genérica)';
    assignmentCheck(GhibliManifest::extractAssignment($parenthesized['line'],$parenthesized['rooms'],$parenthesized['staff'])===$expected,'legitimate parentheses retained by exact identity');
    $cases=[];
    $b=$annotated;$b['staff'][]=['name'=>"Persona Genérica $tag",'key'=>'p1'];$cases['annotated ambiguous base identity']=$b;
    $b=$literal;$b['staff'][]=['name'=>"Persona Genérica $tag (Titular, Activa)",'key'=>'p8'];$cases['ambiguous literal cannot fall back']=$b;
    $b=$annotated;$b['staff']=[];$cases['annotated unknown identity']=$b;
    $b=$annotated;$b['line']=str_replace('(Titular, Activa)','(Unknown, Activa)',$b['line']);$cases['unrecognized annotation']=$b;
    $b=$annotated;$b['line']=str_replace('(Titular, Activa)','(Titular, Activa',$b['line']);$cases['unclosed annotation']=$b;
    $b=$annotated;$b['line'].=' (Titular, Activa)';$cases['multiple annotations rejected']=$b;
    $b=$marked;$b['rooms'][]=['name'=>"Sala Genérica $tag",'key'=>'s1'];$cases['marked duplicate room']=$b;
    $b=$marked;$b['staff'][]=['name'=>"Persona Genérica $tag",'key'=>'p1'];$cases['marked duplicate staff']=$b;
    $b=$marked;$b['line']='- '.$b['line'];$cases['only one marker removed']=$b;
    $b=$d;$b['line']='-- '.$b['line'];$cases['not broad hyphen stripping']=$b;
    $b=$marked;$b['rooms'][0]['name']="Sala Generica $tag";$cases['marker preserves accents']=$b;
    $b=$d;$b['staff']=[];$cases['unknown staff']=$b;
    $b=$d;$b['rooms']=[];$cases['unknown room']=$b;
    $b=$d;$b['staff'][]=['name'=>$name,'key'=>'p1'];$cases['ambiguous staff']=$b;
    $b=$d;$b['rooms'][]=['name'=>$room,'key'=>'s1'];$cases['ambiguous room']=$b;
    $b=$d;$b['staff'][0]['name']=$name.' Extra';$cases['no staff substring']=$b;
    $b=$d;$b['rooms'][0]['name']=$room.' Extra';$cases['no room substring']=$b;
    $b=$d;$b['line']=str_replace(' -> ',' => ',$b['line']);$cases['wrong arrow']=$b;
    $b=$d;$b['line'].=' -> Extra';$cases['multiple arrows']=$b;
    $b=$d;$b['line'].=' | Extra: data';$cases['extra segment']=$b;
    $b=$d;$b['line']=str_replace('2026-11-16','2026-02-30',$b['line']);$cases['invalid date']=$b;
    $b=$d;$b['line']=str_replace('Manana','Mañana',$b['line']);$cases['no enum coercion']=$b;
    $b=$d;$b['line']=str_replace('Fecha:','Dia:',$b['line']);$cases['wrong label']=$b;
    $b=$d;$b['staff'][0]['name']=strtolower($name);$cases['no case normalization']=$b;
    foreach($cases as $label=>$bad){$original=$bad;$caught=false;try{GhibliManifest::extractAssignment($bad['line'],$bad['rooms'],$bad['staff']);}catch(InvalidArgumentException $e){$caught=$e->getMessage()==='dataset_assignment_reference';}
        assignmentCheck($caught && $bad===$original,$label.' API safe unchanged');
        assignmentCheck(assignmentCli($bad)===[2,'',"{\"error\":\"dataset_assignment_reference\"}\n"],$label.' CLI exact sanitized');
    }
    echo "PASS $n checks\n";
} catch(Throwable $e){fwrite(STDERR,'FAIL: '.$e->getMessage()."\n");exit(1);}
