<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/GhibliManifest.php';
$n=0;
function referenceCheck(bool $ok):void { global $n; if(!$ok)throw new RuntimeException('reference_contract');++$n; }
try {
    foreach(['Fecha: 2026-11-17','FECHA DE REFERENCIA DEL SEED: 2026-11-17 (Lunes)','FECHA DE REFERENCIA DEL SEED: 2026-11-17 (Martes)','Fecha: 2024-02-29'] as $heading) {
        $copy=$heading;
        referenceCheck(GhibliManifest::extractReference($heading)===substr($heading,strpos($heading,':')+2,10));
        referenceCheck($copy===$heading);
    }
    foreach(['','Fecha: 2026-02-29','Fecha: 2026-13-01','Fecha: 0999-01-01','Fecha: 2026-11-17 y 2026-11-18','Fecha: 2026-11-17\nFecha: 2026-11-17',"Fecha: 2026-11-17\nFecha: 2026-11-18",'FECHA DE REFERENCIA DEL SEED: desconocida','Fecha: 2026-11-170','Fecha: 2026-11-17 extra','Fecha: 2026-11-17 (Lunes 2026-11-18)'] as $bad) {
        $copy=$bad;$caught=false;
        try { GhibliManifest::extractReference($bad); } catch(InvalidArgumentException $e) { $caught=$e->getMessage()==='dataset_reference_date'; }
        referenceCheck($caught && $bad===$copy);
    }
    // Full public parser must reject an ambiguous reference before interpreting any rows.
    $caught=false;
    try { GhibliManifest::parse("Fecha: 2026-11-17\nFecha: 2026-11-18"); } catch(InvalidArgumentException $e) { $caught=$e->getMessage()==='dataset_reference_date'; }
    referenceCheck($caught);
    $referenceChecks=$n;
    ob_start();require __DIR__.'/ghibli-waiting-list-policy.php';$preserved=ob_get_clean();
    $n=$referenceChecks;referenceCheck($preserved==="PASS 16 checks\n");
    $text=narrative();$copy=$text;
    $old=GhibliManifest::parse($text,omitWaitingList:true);
    $new=GhibliManifest::parse(str_replace('Fecha: 2026-11-16','FECHA DE REFERENCIA DEL SEED: 2026-11-17 (Lunes)',$text),omitWaitingList:true);
    referenceCheck($old->data['as_of']==='2026-11-16' && $new->data['as_of']==='2026-11-17');
    referenceCheck($old->data['families']['infante']===$new->data['families']['infante'] && $old->data['secrets']===$new->data['secrets'] && $copy===$text);
    referenceCheck($new->data['families']['lista_espera']===[] && $new->data['families']['espacio_formativo'][0]['cupo_maximo']===15);
    echo "PASS $n checks\n";
} catch(Throwable) { fwrite(STDERR,"FAIL reference_contract\n");exit(1); }
