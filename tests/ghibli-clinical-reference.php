<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/GhibliManifest.php';
if(($argv[1]??'')==='--probe') {
    try {$d=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);$r=GhibliManifest::extractClinical($d['line'],'f0','i0');echo json_encode($r,JSON_THROW_ON_ERROR)."\n";}
    catch(Throwable){fwrite(STDERR,"{\"error\":\"dataset_clinical_reference\"}\n");exit(2);}exit(0);
}
$n=0;
function clinicalCheck(bool $ok,string $label):void{global $n;if(!$ok)throw new RuntimeException($label);++$n;}
function clinicalCli(string $line):array{$p=proc_open([PHP_BINARY,__FILE__,'--probe'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);fwrite($pipes[0],json_encode(['line'=>$line],JSON_THROW_ON_ERROR));fclose($pipes[0]);$o=stream_get_contents($pipes[1]);$e=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return[proc_close($p),$o,$e];}
try {
    $line='- Ficha Médica (Actualizada: 2026-11-16): Grupo O | Factor + | Peso: 21.25 | Talla: 110.50 | Derivación CAPS 23: Sí';
    $expected=['key'=>'f0','id_infante'=>'i0','grupo_sanguineo'=>'O','factor_rh'=>'+','peso_kg'=>21.25,'talla_cm'=>110.5,'derivacion_caps23'=>1,'seguimiento_escuela45'=>null,'ultima_actualizacion'=>'2026-11-16'];
    // Full recognition path: duplicate clinical records must be rejected before global counts.
    $tag=bin2hex(random_bytes(6));
    $prefix="- Tutor: Responsable $tag | DNI: 60000001 | Parentesco: Responsable | WhatsApp: 000 | Domicilio: Genérico\n- DNI: 80000001 | Nombre: Infante | Apellido: $tag | Fecha Nac: 2020-01-01 | Estado: Activo\n";
    $caught=false;try{GhibliManifest::parse($prefix.$line."\n".$line);}catch(InvalidArgumentException $e){$caught=$e->getMessage()==='dataset_clinical_duplicate';}
    clinicalCheck($caught,'full parser recognizes annotated clinical heading and rejects duplicate');
    $before=$line;clinicalCheck(GhibliManifest::extractClinical($line,'f0','i0')===$expected && $line===$before,'five fields exact mapping unchanged');
    clinicalCheck(clinicalCli($line)===[0,json_encode($expected)."\n",''],'five fields CLI exact');
    $four=substr($line,0,strrpos($line,' |'));$default=array_replace($expected,['derivacion_caps23'=>0]);
    clinicalCheck(GhibliManifest::extractClinical($four,'f0','i0')===$default,'four fields canonical omitted flag default and nullable followup');
    $follow=$four.' | Seguimiento Escuela 45: Nota sintética '.bin2hex(random_bytes(3));
    $followExpected=array_replace($default,['seguimiento_escuela45'=>explode('Seguimiento Escuela 45: ',$follow)[1]]);
    clinicalCheck(GhibliManifest::extractClinical($follow,'f0','i0')===$followExpected,'optional followup explicit text preserved');
    $reordered='- Ficha Médica (Actualizada: 2026-11-16): Talla: 110.50 | Derivación CAPS 23: Sí | Grupo O | Peso: 21.25 | Factor +';
    clinicalCheck(GhibliManifest::extractClinical($reordered,'f0','i0')===$expected,'label order independent');
    $unmarked=substr($line,2);
    clinicalCheck(GhibliManifest::extractClinical($unmarked,'f0','i0')===$expected,'optional marker preserves exact fields');
    clinicalCheck(clinicalCli($unmarked)===[0,json_encode($expected)."\n",''],'unmarked CLI exact');
    foreach(['- '.$line,'-- '.substr($line,2)] as $malformed){
        $copy=$malformed;$rejected=false;try{GhibliManifest::extractClinical($malformed,'f0','i0');}catch(InvalidArgumentException $e){$rejected=$e->getMessage()==='dataset_clinical_reference';}
        clinicalCheck($rejected&&$malformed===$copy,'one marker only no broad ltrim');
        clinicalCheck(clinicalCli($malformed)===[2,'',"{\"error\":\"dataset_clinical_reference\"}\n"],'double marker CLI safe');
        $recognized=false;try{GhibliManifest::parse($prefix.$malformed);}catch(InvalidArgumentException $e){$recognized=$e->getMessage()==='dataset_clinical_reference';}
        clinicalCheck($recognized,'full recognition does not strip multiple markers before helper');
    }
    $units=str_replace(['Peso: 21.25','Talla: 110.50'],['Peso: 21.25 kg','Talla: 110.50 cm'],$line);$unitsBefore=$units;
    clinicalCheck(GhibliManifest::extractClinical($units,'f0','i0')===$expected && $units===$unitsBefore,'known label units canonical numbers without conversion');
    clinicalCheck(clinicalCli($units)===[0,json_encode($expected)."\n",''],'known units CLI exact');
    $recognized=false;try{GhibliManifest::parse($prefix.$units."\n".$units);}catch(InvalidArgumentException $e){$recognized=$e->getMessage()==='dataset_clinical_duplicate';}
    clinicalCheck($recognized,'full narrative unit recognition before duplicate guard');
    foreach(['Peso: 21.25 cm','Peso: 21.25kg extra','Peso: 1.234 kg','Peso: 1000 kg','Peso: 0 kg','Peso: -1 kg','Peso: 2e1 kg','Peso: 21,25 kg','Peso: 21.25 KG'] as $invalidUnit){$bad=str_replace('Peso: 21.25 kg',$invalidUnit,$units);$copy=$bad;$rejected=false;try{GhibliManifest::extractClinical($bad,'f0','i0');}catch(InvalidArgumentException $e){$rejected=$e->getMessage()==='dataset_clinical_reference';}clinicalCheck($rejected&&$bad===$copy,'invalid weight unit precision or shape unchanged');clinicalCheck(clinicalCli($bad)===[2,'',"{\"error\":\"dataset_clinical_reference\"}\n"],'invalid weight unit CLI safe');}
    $swapped=str_replace('Talla: 110.50 cm','Talla: 110.50 kg',$units);$rejected=false;try{GhibliManifest::extractClinical($swapped,'f0','i0');}catch(InvalidArgumentException $e){$rejected=$e->getMessage()==='dataset_clinical_reference';}
    clinicalCheck($rejected,'height rejects kilograms');clinicalCheck(clinicalCli($swapped)===[2,'',"{\"error\":\"dataset_clinical_reference\"}\n"],'height swapped unit CLI safe');
    $cases=[str_replace('Actualizada:','Otra:',$line),str_replace('2026-11-16','2026-02-30',$line),str_replace('Grupo O','Grupo X',$line),str_replace('Factor +','Factor ?',$line),str_replace(' | Peso: 21.25','',$line),str_replace(' | Talla: 110.50','',$line),str_replace(' | Factor +','',$line),str_replace('Peso: 21.25','Peso: 1.234',$line),str_replace('Peso: 21.25','Peso: 1000',$line),str_replace('Peso: 21.25','Peso: 0',$line),$line.' | Peso: 22',str_replace('Derivación CAPS 23: Sí','Otra: x',$line),str_replace('Derivación CAPS 23: Sí','Derivación CAPS 23: Quizás',$line),$four.' | Seguimiento Escuela 45:',$four.' | Seguimiento Escuela 45: NULL',str_replace('):',':',$line)];
    foreach($cases as $bad){$copy=$bad;$rejected=false;try{GhibliManifest::extractClinical($bad,'f0','i0');}catch(InvalidArgumentException $e){$rejected=$e->getMessage()==='dataset_clinical_reference';}clinicalCheck($rejected&&$bad===$copy,'invalid clinical API safe unchanged');clinicalCheck(clinicalCli($bad)===[2,'',"{\"error\":\"dataset_clinical_reference\"}\n"],'invalid clinical CLI exact private');}
    echo "PASS $n checks\n";
}catch(Throwable $e){fwrite(STDERR,'FAIL: '.$e->getMessage()."\n");exit(1);}
