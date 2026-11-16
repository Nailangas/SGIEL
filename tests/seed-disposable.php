<?php
declare(strict_types=1);
// No project bootstrap, configuration, dataset, filesystem fixture or server.
function manifest(): array {
    $tag = bin2hex(random_bytes(6));
    $text = fn(string $kind, int $i = 0): string => $kind . $tag . $i;
    $f = [];
    for ($i=0; $i<3; $i++) {
        $f['usuario'][] = ['key'=>"u$i", 'id_rol'=>'Personal Pedagogico', 'username'=>$text('u',$i), 'email'=>$text('u',$i).'@example.invalid', 'activo'=>1, 'creado_en'=>'2026-11-16 08:00:00', 'debe_cambiar_password'=>1];
        $f['espacio_formativo'][] = ['key'=>"s$i", 'nombre_espacio'=>$text('s',$i), 'tipo_espacio'=>'Salita Maternal', 'turno'=>'Manana', 'cupo_maximo'=>$i===0?2:3, 'cupo_disponible'=>$i===0?0:($i===1?1:2), 'ratio_recomendado_auxiliar'=>10, 'activo'=>1];
        $f['auxiliar_sala'][] = ['key'=>"a$i", 'id_voluntario'=>"p$i", 'especialidad_pedagogica'=>null];
        $f['asignacion_sala_turno'][] = ['key'=>"g$i", 'id_auxiliar'=>"a$i", 'id_espacio'=>"s$i", 'fecha_asignacion'=>'2026-11-16', 'turno'=>'Manana', 'estado_cobertura'=>'Activa', 'asignado_por_directora'=>2];
        $f['poliza_seguro'][] = ['key'=>"z$i", 'numero_poliza'=>$text('policy',$i), 'compania_aseguradora'=>$text('insurer'), 'tipo_cobertura'=>['Edilicio EBY','Responsabilidad Civil','Accidentes Personales Voluntariado'][$i], 'fecha_vigencia_desde'=>'2026-01-01', 'fecha_vencimiento'=>'2027-01-01', 'estado_poliza'=>'Vigente'];
    }
    for ($i=0; $i<6; $i++) {
        $f['personal_voluntario'][] = ['key'=>"p$i", 'id_usuario'=>$i<3?"u$i":null, 'dni'=>(string)(70000000+random_int(1000,999999)), 'nombre'=>$text('staff',$i), 'apellido'=>$text('family'), 'telefono_whatsapp'=>(string)random_int(1000000000,1999999999), 'funcion_operativa'=>$i<3?'Auxiliar de Sala':'Cocina y Comedor', 'valor_hora'=>100.0, 'activo'=>1];
        $f['infante'][] = ['key'=>"i$i", 'id_tutor'=>'t'.min($i,4), 'dni'=>(string)(80000000+random_int(1000,999999)), 'nombre'=>$text('child',$i), 'apellido'=>$text('family'), 'fecha_nacimiento'=>'2020-01-02', 'escuela_contra_turno'=>null, 'estado_expediente'=>$i===5?'Aspirante':'Activo'];
        $f['ficha_medica'][] = ['key'=>"f$i", 'id_infante'=>"i$i", 'grupo_sanguineo'=>'O', 'factor_rh'=>'+', 'peso_kg'=>20.0, 'talla_cm'=>100.0, 'derivacion_caps23'=>0, 'seguimiento_escuela45'=>null, 'ultima_actualizacion'=>'2026-11-16'];
        $f['vacuna_infante'][] = ['key'=>"v$i", 'id_ficha'=>"f$i", 'nombre_vacuna'=>$text('vaccine'), 'dosis'=>'1', 'estado_vacunacion'=>$i===5?'Pendiente':'Aplicada', 'fecha_aplicacion'=>$i===5?null:'2026-11-10', 'lote'=>null, 'centro_salud_efector'=>null];
        $f['jornada'][] = ['key'=>"j$i", 'id_voluntario'=>"p$i", 'fecha'=>'2026-11-09', 'hora_entrada'=>'08:00:00', 'hora_salida'=>'12:00:00', 'horas_trabajadas'=>4.0, 'estado_jornada'=>'Cerrada', 'justificacion_directora'=>null];
        if ($i<5) $f['matricula'][] = ['key'=>"m$i", 'id_infante'=>"i$i", 'id_espacio'=>'s'.($i<2?0:($i<4?1:2)), 'ciclo_lectivo'=>2026, 'fecha_alta'=>'2026-11-02', 'estado_matricula'=>'Vigente', 'motivo_baja'=>null];
        if ($i<5) $f['tutor_responsable'][] = ['key'=>"t$i", 'dni'=>(string)(60000000+random_int(1000,999999)), 'nombre'=>$text('tutor',$i), 'apellido'=>$text('family'), 'parentesco'=>'Responsable', 'telefono_whatsapp'=>(string)random_int(1000000000,1999999999), 'domicilio_barrio'=>$text('district')];
    }
    $f['lista_espera'] = [['key'=>'q', 'id_infante'=>'i5', 'id_espacio_solicitado'=>'s0', 'fecha_hora_inscripcion'=>'2026-11-03 08:00:00', 'estado_espera'=>'En Cola FIFO']];
    $f['alergia_infante'] = [['key'=>'l', 'id_ficha'=>'f0', 'alergeno'=>$text('allergen'), 'severidad'=>'Leve', 'menu_sustituto_indicado'=>$text('diet'), 'activa'=>1]];
    $f['estudio_cardiograma'] = [['key'=>'c', 'id_ficha'=>'f0', 'fecha_estudio'=>'2026-11-10', 'cardiologo_firmante'=>$text('professional'), 'matricula_profesional'=>$text('license'), 'resultado_diagnostico'=>'Normal', 'indicaciones_cuidado'=>null]];
    $f['asistencia_infante'] = [['key'=>'h', 'id_matricula'=>'m0', 'id_asignacion_custodia'=>'g0', 'fecha'=>'2026-11-16', 'estado_presentismo'=>'Presente', 'hora_registro'=>'08:30:00']];
    $f['orden_comedor'] = [['key'=>'k', 'fecha'=>'2026-11-16', 'turno'=>'Manana', 'total_presentes'=>1, 'raciones_estandar'=>0, 'raciones_especiales_alergia'=>1, 'detalle_alertas_nominales'=>null, 'generado_en'=>'2026-11-16 09:00:00']];
    // Explicit capture metadata, not a fabricated historical application event.
    $f['asignacion_custodia_version'] = [['key'=>'b', 'id_asignacion'=>'g0', 'version'=>1, 'id_usuario'=>2, 'origen_anterior'=>'Inexistente', 'anterior'=>null, 'capturado_en'=>'2026-11-16 08:00:00']];
    $secrets=['passwords'=>[], 'pins'=>[]];
    foreach ($f['usuario'] as $r) $secrets['passwords'][$r['key']]=bin2hex(random_bytes(16));
    foreach ($f['personal_voluntario'] as $r) $secrets['pins'][$r['key']]=sprintf('%04d',random_int(0,9999));
    return ['version'=>1,'seed_id'=>$text('seed'),'as_of'=>'2026-11-16','director_id'=>2,'families'=>$f,'secrets'=>$secrets];
}
function cli(array $args, string $input): array {
    $p=proc_open([PHP_BINARY,__DIR__.'/../bin/seed-disposable.php',...$args], [['pipe','r'],['pipe','w'],['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);
    fwrite($pipes[0],$input); fclose($pipes[0]);
    $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
    return [proc_close($p),$out,$err];
}
$n=0;
function check(bool $ok, string $label): void { global $n; if (!$ok) throw new RuntimeException($label); $n++; }
try {
    // RED through public CLI, before requiring an implementation that does not yet exist.
    check(cli([], '{}') === [2,'',"{\"error\":\"invalid_manifest\"}\n"], 'CLI rejects invalid manifest exactly');
    require_once __DIR__.'/../lib/Seed/IdempotentSeeder.php';
    $m=manifest(); $json=json_encode($m,JSON_THROW_ON_ERROR);
    check(cli([], $json)===[0,"{\"status\":\"valid\"}\n",''], 'default validates without connecting');
    check(cli(['--fixture'], $json)===[0,"{\"status\":\"created\"}\n",''], 'fixture CLI');
    check(cli(['--dsn=sqlite:test'], '')===[2,'',"{\"error\":\"invalid_option\"}\n"], 'no arbitrary destination');
    check(cli(['--help'], '')===[0,"Usage: php bin/seed-disposable.php [--fixture|--help]\nJSON manifest on STDIN; default: validate only, no connection.\n--fixture creates only its own fresh SQLite :memory: demonstration.\nNo files, DSN, configuration, production models or real database access.\nContract and limitations: docs/evidencias/seed-disposable.md\n",''], 'exact help');
    $s=IdempotentSeeder::fixture(); $before=$s->snapshot();
    check($s->apply(SeedManifest::parse($json))==='created','first create');
    $after=$s->snapshot();
    check($after['usuario'][0]===$before['usuario'][0] && $after['personal_voluntario'][0]===$before['personal_voluntario'][0], 'director byte preservation');
    check(count($after['personal_voluntario'])===7 && count($after['infante'])===6 && count($after['matricula'])===5, 'requested records');
    foreach (array_slice($after['usuario'],1) as $i=>$r) check(password_verify($m['secrets']['passwords']['u'.$i],$r['password_hash']),'password verifies');
    foreach (array_slice($after['personal_voluntario'],1) as $i=>$r) check(password_verify($m['secrets']['pins']['p'.$i],$r['pin_fichaje']),'PIN verifies');
    check($s->apply(SeedManifest::parse($json))==='skipped' && $s->snapshot()===$after,'identical full state no-op');
    $reordered=$m; $reordered['families']=array_reverse($reordered['families'],true);
    check($s->apply(SeedManifest::parse(json_encode($reordered)))==='skipped' && $s->snapshot()===$after,'canonical object fingerprint');
    $cases=[];
    $bad=$m; unset($bad['families']['ficha_medica'][0]['ultima_actualizacion']); $cases['missing clinical date']=$bad;
    $bad=$m; $bad['families']['poliza_seguro'][0]['tipo_cobertura']='label'; $cases['bad label']=$bad;
    $bad=$m; $bad['families']['infante'][0]['id_tutor']='foreign'; $cases['foreign reference']=$bad;
    $bad=$m; $bad['families']['usuario'][0]['username; DROP TABLE usuario']='x'; $cases['column injection']=$bad;
    $bad=$m; $bad['families']['unknown; DROP TABLE usuario']=[]; $cases['table injection']=$bad;
    $bad=$m; $bad['families']['espacio_formativo'][0]['cupo_disponible']=1; $cases['capacity FIFO']=$bad;
    $bad=$m; $bad['families']['vacuna_infante'][0]['fecha_aplicacion']=null; $cases['applied date required']=$bad;
    $bad=$m; $bad['families']['vacuna_infante'][5]['fecha_aplicacion']='2026-11-10'; $cases['pending NULL']=$bad;
    $bad=$m; $bad['families']['jornada'][0]['fecha']='2026-11-17'; $cases['future jornada']=$bad;
    $bad=$m; $bad['families']['asistencia_infante'][0]['id_asignacion_custodia']='g1'; $cases['custody mismatch']=$bad;
    $bad=$m; $bad['director_id']=1; $cases['unknown director']=$bad;
    $bad=$m; $bad['families']['asignacion_sala_turno'][0]['asignado_por_directora']=1; $cases['foreign actor']=$bad;
    $bad=$m; $bad['families']['estudio_cardiograma'][0]['fecha_estudio']='2026-02-30'; $cases['invalid clinical date']=$bad;
    $bad=$m; $bad['families']['vacuna_infante'][0]['fecha_aplicacion']='2019-01-01'; $cases['vaccine before birth']=$bad;
    $bad=$m; $bad['families']['asignacion_sala_turno'][1]['id_auxiliar']='a0'; $cases['assignment conflict']=$bad;
    $bad=$m; $bad['families']['orden_comedor'][0]['raciones_estandar']=1; $cases['kitchen totals']=$bad;
    $bad=$m; $bad['families']['usuario'][1]['username']=$bad['families']['usuario'][0]['username']; $cases['duplicate identity']=$bad;
    $bad=$m; $bad['families']['poliza_seguro'][0]['fecha_vencimiento']='2025-01-01'; $cases['policy dates']=$bad;
    $bad=$m; $bad['families']['asignacion_custodia_version'][0]['version']=2; $cases['no invented history']=$bad;
    foreach ($cases as $label=>$bad) {
        $snap=$s->snapshot(); $rejected=false;
        try { $s->apply(SeedManifest::parse(json_encode($bad))); } catch (Throwable $e) { $rejected=$e->getMessage()==='invalid_manifest'; }
        check($rejected && $s->snapshot()===$snap,$label.' no effects');
        check(cli([],json_encode($bad))===[2,'',"{\"error\":\"invalid_manifest\"}\n"],$label.' CLI safe exact');
    }
    $bad=$m; $bad['secrets']['passwords']['u0']=bin2hex(random_bytes(16));
    try { $s->apply(SeedManifest::parse(json_encode($bad))); check(false,'changed seed accepted'); } catch (DomainException $e) { check($e->getMessage()==='seed_conflict' && $s->snapshot()===$after,'changed secret rejects unchanged'); }
    $collision=$m; $collision['seed_id']='another'.bin2hex(random_bytes(6));
    try { $s->apply(SeedManifest::parse(json_encode($collision))); check(false,'adopted rows'); } catch (DomainException $e) { check($e->getMessage()==='fixture_conflict' && $s->snapshot()===$after,'new seed cannot adopt existing identical rows'); }
    $collision=manifest(); $collision['families']['usuario'][0]['username']=$before['usuario'][0]['username'];
    try { $s->apply(SeedManifest::parse(json_encode($collision))); check(false,'director collision'); } catch (DomainException $e) { check($e->getMessage()==='fixture_conflict' && $s->snapshot()===$after,'director identity collision preserved'); }
    $other=manifest(); $other['families']['usuario'][2]['email']=$m['families']['usuario'][0]['email'];
    try { $s->apply(SeedManifest::parse(json_encode($other))); check(false,'collision accepted'); } catch (DomainException $e) { check($e->getMessage()==='fixture_conflict' && $s->snapshot()===$after,'unrelated collision all rollback'); }
    $fresh=IdempotentSeeder::fixture(); $empty=$fresh->snapshot();
    try { $fresh->apply(SeedManifest::parse($json),30); check(false,'injected insert accepted'); } catch (DomainException $e) { check($e->getMessage()==='fixture_conflict' && $fresh->snapshot()===$empty,'late failure rollback counters/director'); }
    check($fresh->apply(SeedManifest::parse($json))==='created','rollback leaves no ownership');
    // S49 application-compatible password policy, runtime-generated six-byte secret.
    $short=$m; $short['secrets']['passwords']['u0']=bin2hex(random_bytes(3));
    $shortJson=json_encode($short,JSON_THROW_ON_ERROR);
    check(cli([],$shortJson)===[0,"{\"status\":\"valid\"}\n",''],'six-byte password application compatibility');
    $shortFixture=IdempotentSeeder::fixture();
    check($shortFixture->apply(SeedManifest::parse($shortJson))==='created' && password_verify($short['secrets']['passwords']['u0'],$shortFixture->snapshot()['usuario'][1]['password_hash']),'six-byte password securely hashed');
    foreach (['',str_repeat('x',73),"x\0y"] as $secret) {
        $bad=$m; $bad['secrets']['passwords']['u0']=$secret; $snap=$s->snapshot(); $rejected=false;
        try { $s->apply(SeedManifest::parse(json_encode($bad,JSON_THROW_ON_ERROR))); } catch (InvalidArgumentException $e) { $rejected=$e->getMessage()==='invalid_manifest'; }
        check($rejected && $s->snapshot()===$snap,'invalid password API unchanged');
        check(cli([],json_encode($bad,JSON_THROW_ON_ERROR))===[2,'',"{\"error\":\"invalid_manifest\"}\n"],'invalid password CLI sanitized');
    }
    // Final grouped regression: aggregate failures so RED observes every confirmed finding.
    $boundaryFailures=[];
    $boundaryCheck=function(bool $ok,string $label) use (&$boundaryFailures): void { global $n; $n++; if (!$ok) $boundaryFailures[]=$label; };
    $boundaries=[];
    foreach ([['ficha_medica','peso_kg',1.234],['ficha_medica','talla_cm',1.234],['ficha_medica','peso_kg',1000],['ficha_medica','talla_cm',1000],['personal_voluntario','valor_hora',1.234],['personal_voluntario','valor_hora',100000000],['jornada','horas_trabajadas',1.234],['jornada','horas_trabajadas',1000]] as [$family,$field,$value]) {
        $bad=$m; $bad['families'][$family][0][$field]=$value;
        if ($family==='jornada' && $value===1.234) { $bad['families'][$family][0]['hora_entrada']='00:00:00'; $bad['families'][$family][0]['hora_salida']='01:14:02'; }
        $boundaries[$family.'.'.$field.'.'.$value]=$bad;
    }
    $bad=$m; $bad['families']['ficha_medica'][0]['seguimiento_escuela45']=str_repeat('é',32768); $boundaries['TEXT 65536 UTF8 bytes']=$bad;
    foreach ($boundaries as $label=>$bad) {
        $snap=$s->snapshot(); $rejected=false;
        try { $s->apply(SeedManifest::parse(json_encode($bad,JSON_THROW_ON_ERROR))); } catch (Throwable $e) { $rejected=$e instanceof InvalidArgumentException && $e->getMessage()==='invalid_manifest'; }
        $boundaryCheck($rejected && $s->snapshot()===$snap,$label.' API unchanged');
        $boundaryCheck(cli([],json_encode($bad,JSON_THROW_ON_ERROR))===[2,'',"{\"error\":\"invalid_manifest\"}\n"],$label.' CLI sanitized');
    }
    $valid=$m;
    $valid['families']['ficha_medica'][0]['peso_kg']=999.99;
    $valid['families']['ficha_medica'][0]['talla_cm']=999.99;
    $valid['families']['ficha_medica'][0]['seguimiento_escuela45']=str_repeat('é',32767).'a';
    $valid['families']['personal_voluntario'][0]['valor_hora']=99999999.99;
    $valid['families']['jornada'][0]['hora_entrada']='00:00:00';
    $valid['families']['jornada'][0]['hora_salida']='23:59:24';
    $valid['families']['jornada'][0]['horas_trabajadas']=23.99;
    $valid['families']['estudio_cardiograma'][0]['cardiologo_firmante']=null;
    $valid['families']['estudio_cardiograma'][0]['matricula_profesional']=null;
    $validJson=json_encode($valid,JSON_THROW_ON_ERROR);
    $boundaryCheck(cli([],$validJson)===[0,"{\"status\":\"valid\"}\n",''],'valid decimal maxima, TEXT 65535 bytes, nullable cardio CLI');
    $boundaryCheck(cli(['--fixture'],$validJson)===[0,"{\"status\":\"created\"}\n",''],'valid boundary fixture CLI');
    $boundaryFixture=IdempotentSeeder::fixture(); $boundaryBefore=$boundaryFixture->snapshot();
    try {
        $boundaryCheck($boundaryFixture->apply(SeedManifest::parse($validJson))==='created','valid boundaries API');
        $boundaryAfter=$boundaryFixture->snapshot();
        $boundaryCheck($boundaryAfter['estudio_cardiograma'][0]['cardiologo_firmante']===null && $boundaryAfter['estudio_cardiograma'][0]['matricula_profesional']===null && strlen($boundaryAfter['ficha_medica'][0]['seguimiento_escuela45'])===65535 && $boundaryAfter['usuario'][0]===$boundaryBefore['usuario'][0],'NULL and byte boundary persisted director unchanged');
        $boundaryCheck($boundaryFixture->apply(SeedManifest::parse($validJson))==='skipped' && $boundaryFixture->snapshot()===$boundaryAfter,'boundary no-op exact state');
    } catch (Throwable) { $boundaryCheck(false,'valid nullable cardio API rejected'); }
    // S66: same public manifest/CLI contract for all three identity families.
    foreach (['personal_voluntario','tutor_responsable','infante'] as $family) {
        foreach (['1234567','123456789','1234a678','12.34567','+1234567','-1234567',' 12345678','12345678 ',"12345678\n",'１２３４５６７８','١٢٣٤٥٦٧٨',12345678,[],null] as $value) {
            $bad=$m; $bad['families'][$family][0]['dni']=$value; $snap=$s->snapshot(); $rejected=false;
            try { $s->apply(SeedManifest::parse(json_encode($bad,JSON_THROW_ON_ERROR))); } catch (Throwable $e) { $rejected=$e instanceof InvalidArgumentException && $e->getMessage()==='invalid_manifest'; }
            $boundaryCheck($rejected && $s->snapshot()===$snap,$family.' DNI invalid API no rows/hash/counter changes');
            $boundaryCheck(cli([],json_encode($bad,JSON_THROW_ON_ERROR))===[2,'',"{\"error\":\"invalid_manifest\"}\n"],$family.' DNI invalid CLI exact sanitized');
        }
    }
    foreach (['01234567','00000000'] as $dni) {
        $valid=$m; foreach (['personal_voluntario','tutor_responsable','infante'] as $family) $valid['families'][$family][0]['dni']=$dni;
        $parsed=SeedManifest::parse(json_encode($valid,JSON_THROW_ON_ERROR)); $zeroFixture=IdempotentSeeder::fixture();
        $boundaryCheck($zeroFixture->apply($parsed)==='created','DNI leading-zero public fixture accepted'); $zeroState=$zeroFixture->snapshot();
        $boundaryCheck($parsed->data['families']['infante'][0]['dni']===$dni && $zeroState['infante'][0]['dni']===$dni && $zeroState['tutor_responsable'][0]['dni']===$dni && $zeroState['personal_voluntario'][1]['dni']===$dni,'DNI string preserved in manifest and all stored families');
        $boundaryCheck(password_verify($valid['secrets']['pins']['p0'],$zeroState['personal_voluntario'][1]['pin_fichaje']) && $zeroFixture->apply($parsed)==='skipped' && $zeroFixture->snapshot()===$zeroState,'DNI fixture retains PIN hash and exact second-run no-op');
    }
    if ($boundaryFailures) throw new RuntimeException(implode('; ',$boundaryFailures));
    echo "PASS $n checks\n";
} catch (Throwable $e) { fwrite(STDERR,'FAIL: '.$e->getMessage()."\n"); exit(1); }
