<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/GhibliManifest.php';
function narrative(int $capacity=15):string{
    $tag=bin2hex(random_bytes(6));$s="Fecha: 2026-11-16\n";
    for($i=0;$i<6;$i++){
        $s.="- DNI: ".(70000000+$i)." | Nombre: Staff$i | Apellido: Generic$tag | WhatsApp: 000\n";
        if($i<3){$s.="- Función Operativa: Auxiliar de Sala | Especialidad: Generic\n- Usuario web: user$tag$i | Email: user$tag$i@example.invalid | Contraseña web: ".bin2hex(random_bytes(8))." | Rol: Personal Pedagogico\n- PIN Fichaje: ".sprintf('%04d',random_int(0,9999))." | Valor Hora: 10 | Estado: Activo\n";}
        else $s.="- Función Operativa: Cocina y Comedor | PIN Fichaje: ".sprintf('%04d',random_int(0,9999))." | Valor Hora: 10 | Estado: Activo\n";
    }
    for($i=0;$i<3;$i++)$s.="- Sala: Room$i | Tipo: Salita Maternal | Turno: Manana | Cupo Máximo: ".($i===0?$capacity:5)." | Ratio Auxiliar: 10\n";
    for($i=0;$i<6;$i++){
        if($i!==1)$s.="- Tutor: Responsible Generic$i | DNI: ".(60000000+$i)." | Parentesco: Responsable | WhatsApp: 000 | Domicilio: Generic\n";
        $s.="- DNI: ".(80000000+$i)." | Nombre: Child$i | Apellido: Generic | Fecha Nac: 2020-01-01 | Estado: ".($i===5?'Aspirante':'Activo')."\n";
        if($i<5){$room=$i<2?0:($i<4?1:2);$s.="- Matrícula: Room$room | Turno: Manana | Ciclo: 2026 | Fecha Alta: 2026-11-02 | Estado: Vigente\n- Ficha Médica (Actualizada: 2026-11-16): Grupo O | Factor + | Peso: 20 kg | Talla: 100 cm\n- Cardiograma: 2026-11-10 | Cardiólogo: Generic | Matrícula: Generic | Resultado: Normal | Indicaciones: Ninguna\n";}
        else $s.="- Lista Espera: Room0 | Turno: Manana | Inscripción: 2026-11-03 08:00:00 | Estado: En Cola FIFO\n";
    }
    foreach(['Edilicio EBY','Responsabilidad Civil','Accidentes Personales Voluntariado'] as $i=>$coverage)$s.="- Póliza: Policy$tag$i | Aseguradora: Generic | Cobertura: $coverage | Vigencia: 2026-01-01 a 2027-01-01 | Estado: Vigente\n";
    return $s;
}
$n=0;function waitingCheck(bool $ok,string $label):void{global $n;if(!$ok)throw new RuntimeException($label);++$n;}
function runner(array $args):array{$p=proc_open([PHP_BINARY,__DIR__.'/mysql-seed-disposable.php',...$args],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);fclose($pipes[0]);$o=stream_get_contents($pipes[1]);$e=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return[proc_close($p),$o,$e];}
try{
    $text=narrative();$before=$text;$m=GhibliManifest::parse($text,omitWaitingList:true);$f=$m->data['families'];
    waitingCheck($f['lista_espera']===[],'explicit omit emits no queue');
    waitingCheck(count($f['infante'])===6 && $f['infante'][5]['estado_expediente']==='Aspirante' && count($f['matricula'])===5 && !in_array('i5',array_column($f['matricula'],'id_infante'),true),'aspirant kept unenrolled without new records');
    waitingCheck($f['espacio_formativo'][0]['cupo_maximo']===15 && $f['espacio_formativo'][0]['cupo_disponible']===13 && count(array_filter($f['matricula'],fn($r)=>$r['id_espacio']==='s0'))===2 && $text===$before,'capacity and source unchanged');
    $strict=GhibliManifest::parse(narrative(2));waitingCheck(count($strict->data['families']['lista_espera'])===1,'strict default preserves valid FIFO');
    $rejected=false;try{GhibliManifest::parse($text);}catch(InvalidArgumentException $e){$rejected=$e->getMessage()==='invalid_manifest';}waitingCheck($rejected,'strict default still rejects queue with vacancy');
    waitingCheck($m->data['seed_id']===$strict->data['seed_id'],'stable seed identity policy change conflicts not duplicate seed');
    foreach([str_replace('Lista Espera: Room0','Lista Espera: Unknown',$text),str_replace('2026-11-03 08:00:00','2026-02-30 08:00:00',$text),str_replace('Estado: En Cola FIFO','Estado: Unknown',$text),$text."- Lista Espera: Room0 | Turno: Manana | Inscripción: 2026-11-03 08:00:00 | Estado: En Cola FIFO\n",str_replace('Estado: Aspirante','Estado: Activo',$text),str_replace('Cupo Máximo: 15','Cupo Máximo: 14',$text),str_replace('Lista Espera: Room0 | Turno: Manana','Lista Espera: Room0 | Turno: Tarde',$text)] as $bad){$copy=$bad;$caught=false;try{GhibliManifest::parse($bad,omitWaitingList:true);}catch(InvalidArgumentException){$caught=true;}waitingCheck($caught&&$copy===$bad,'bad source queue not silently omitted');}
    waitingCheck(runner(['--omit-waiting-list'])===[1,'',"{\"error\":\"invalid_option\"}\n"],'omit flag requires explicit dataset');
    waitingCheck(runner(['--unknown'])===[1,'',"{\"error\":\"invalid_option\"}\n"],'unknown CLI option exact');
    $help=runner(['--help']);waitingCheck($help===[0,"Usage: php tests/mysql-seed-disposable.php [--structural-only] [--diagnose] [--omit-waiting-list] [--dataset=database/datos_prueba_ghibli_sgiel.txt]\nDefault: structural only, no private input or database.\n--omit-waiting-list requires --dataset; explicit version policy keeps capacity and aspirant, emits no queue; FIFO proof pending.\nNative execution is not implemented.\n",''],'help exact policy');
    echo "PASS $n checks\n";
}catch(Throwable $e){fwrite(STDERR,'FAIL: '.$e->getMessage()."\n");exit(1);}
