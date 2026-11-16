<?php
declare(strict_types=1);
require_once __DIR__.'/../../lib/Seed/NativeMysqlFactory.php';
require_once __DIR__.'/../../lib/Seed/IdempotentSeeder.php';
/** Synthetic closed-contract manifest, no private runtime file ever read. */
function nativeSeedManifest():SeedManifest{
    $f=[];$tag=bin2hex(random_bytes(6));
    foreach(SeedManifest::SHAPES as $family=>[$pk,$_]){
        $r=['key'=>'k'];foreach(SeedManifest::fields($family) as $field=>$type){
            $r[$field]=match(true){$type==='dni8'=>'01234567',str_starts_with($type,'?'),$type==='null'=>null,str_starts_with($type,'@')=>'k',str_contains($type,'|')=>str_replace('_',' ',explode('|',$type)[0]),str_starts_with($type,'s'),str_starts_with($type,'bytes')=>'S'.$tag,$type==='role'=>'Personal Pedagogico',$type==='actor'=>2,$type==='date'=>'2026-11-16',$type==='datetime'=>'2026-11-16 08:00:00',$type==='time'=>'08:00:00',$type==='year'=>2026,$type==='Inexistente'=>'Inexistente',$type==='En_Cola_FIFO'=>'En Cola FIFO',default=>1};
        }$f[$family]=[$r];
    }
    $f['usuario'][0]['email']=$tag.'@example.invalid';$f['personal_voluntario'][0]['id_usuario']='k';$f['personal_voluntario'][0]['funcion_operativa']='Auxiliar de Sala';
    $f['espacio_formativo'][0]['cupo_maximo']=15;$f['espacio_formativo'][0]['cupo_disponible']=14;
    $f['infante'][0]['estado_expediente']='Activo';$f['infante'][0]['fecha_nacimiento']='2020-01-01';
    $f['vacuna_infante'][0]['fecha_aplicacion']='2026-11-10';
    $f['lista_espera']=[]; // Synthetic omission; private S60 narrative policy has separate16-check coverage.
    $f['asignacion_sala_turno'][0]['estado_cobertura']='Activa';$f['asignacion_custodia_version'][0]['capturado_en']='2026-11-16 08:00:00';
    $f['orden_comedor'][0]['raciones_estandar']=0;$f['orden_comedor'][0]['detalle_alertas_nominales']=null;
    $f['jornada'][0]=array_replace($f['jornada'][0],['fecha'=>'2026-11-09','hora_entrada'=>'08:00:00','hora_salida'=>'09:00:00','estado_jornada'=>'Cerrada']);
    $f['poliza_seguro'][0]['fecha_vencimiento']='2027-01-01';
    return SeedManifest::parse(json_encode(['version'=>1,'seed_id'=>'synthetic'.$tag,'as_of'=>'2026-11-16','director_id'=>2,'families'=>$f,'secrets'=>['passwords'=>['k'=>bin2hex(random_bytes(12))],'pins'=>['k'=>sprintf('%04d',random_int(0,9999))]]],JSON_THROW_ON_ERROR));
}
function nativeSeedProof(NativeMysqlFactory $owner):void{
    $n=0;$check=static function(bool $ok)use(&$n){if(!$ok)throw new RuntimeException('native_proof');++$n;};
    $s=IdempotentSeeder::native($owner);$m=nativeSeedManifest();$before=$s->snapshot();
    $check($s->apply($m)==='created');$after=$s->snapshot();
    foreach(SeedManifest::SHAPES as $family=>$_)$check(count($after[$family])===count($before[$family])+count($m->data['families'][$family]));
    $check($after['usuario'][0]===$before['usuario'][0]&&$after['personal_voluntario'][0]===$before['personal_voluntario'][0]);
    $check(password_verify($m->data['secrets']['passwords']['k'],$after['usuario'][1]['password_hash'])&&password_verify($m->data['secrets']['pins']['k'],$after['personal_voluntario'][1]['pin_fichaje']));
    $check($s->apply($m)==='skipped'&&$s->snapshot()===$after); // hashes/audit/counters included
    $rows=static function(array $snap){unset($snap['native_counters']);return $snap;};
    foreach(['late','collision','changed'] as $kind){
        $bad=$kind==='late'?nativeSeedManifest():$m;$d=$bad->data;if($kind==='collision')$d['seed_id']='collision';if($kind==='changed')$d['secrets']['passwords']['k']=bin2hex(random_bytes(12));$bad=SeedManifest::parse(json_encode($d,JSON_THROW_ON_ERROR));
        try{$s->apply($bad,$kind==='late'?16:null);$check(false);}catch(DomainException $e){$check($e->getMessage()===($kind==='changed'?'seed_conflict':'fixture_conflict')&&$rows($s->snapshot())===$rows($after));}
    }
    $db=$owner->connection();
    $check((int)$db->query("SELECT COUNT(*) FROM information_schema.referential_constraints WHERE constraint_schema=DATABASE() AND table_name='liquidacion_jornada'")->fetchColumn()===2);
    $check((int)$db->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema=DATABASE() AND trigger_name IN('liquidacion_jornada_no_update','liquidacion_jornada_no_delete')")->fetchColumn()===2);
    $vol=(int)$after['jornada'][0]['id_voluntario'];$journey=(int)$after['jornada'][0]['id_jornada'];
    $db->exec("INSERT INTO liquidacion(id_voluntario,fecha_desde,fecha_hasta,total_horas_liquidadas,tarifa_hora_congelada,monto_total) VALUES($vol,'2026-11-09','2026-11-09',1,1,1)");$liq=(int)$db->lastInsertId();
    $db->exec("INSERT INTO liquidacion_jornada SELECT $liq,id_jornada,fecha,hora_entrada,hora_salida,horas_trabajadas,estado_jornada FROM jornada WHERE id_jornada=$journey");
    foreach([['UPDATE liquidacion_jornada SET horas_trabajadas=2',1644],['DELETE FROM liquidacion_jornada',1644],["INSERT INTO liquidacion_jornada SELECT * FROM liquidacion_jornada",1062],["INSERT INTO liquidacion_jornada VALUES($liq,999999,'2026-11-09','08:00',NULL,1,'Cerrada')",1452]] as [$sql,$code]){
        $snap=$s->snapshot();try{$db->exec($sql);$check(false);}catch(PDOException $e){$check(($e->errorInfo[1]??0)===$code&&$rows($s->snapshot())===$rows($snap));}
    }
    echo "PASS NATIVE $n checks\nLIMIT rollback may consume InnoDB AUTO_INCREMENT reservations\nMISSING derived attendance events, policy history, aptos, availability, alerts; not complete business integration\n";
}
