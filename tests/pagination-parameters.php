<?php
declare(strict_types=1);
define('BASE_PATH', '/sgiel');
$_SESSION = ['csrf' => 'test-token'];
require dirname(__DIR__).'/config/bootstrap.php';
function viewHtml(string $view, array $data): string { ob_start(); renderView($view, $data); return ob_get_clean(); }
function navigation(string $html): array {
    preg_match_all('~<a\b[^>]*\bhref="([^"]*)"[^>]*>(?:\s|&larr;|←)*(Anterior|Siguiente)(?:\s|&rarr;|→)*</a>~u', $html, $matches, PREG_SET_ORDER);
    $links=[];
    foreach ($matches as $match) { $url=html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'); parse_str((string)parse_url($url, PHP_URL_QUERY), $query); $links[$match[2]]=$query; }
    return $links;
}
function checkPage(bool $ok, string $name): void { if (!$ok) throw new RuntimeException('FAIL '.$name); echo "PASS $name\n"; }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE parametro_sistema (id INTEGER, version INTEGER, vacante_horas INTEGER, disponibilidad_horas INTEGER, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT, faltas_limite INTEGER, tarifa_hora TEXT, alerta_seguro_dias INTEGER DEFAULT 7, comedor_corte_turno_hora TEXT DEFAULT '13:00', kiosco_token_dias INTEGER DEFAULT 30, ia_modelo TEXT DEFAULT 'llama3', ia_timeout_segundos INTEGER DEFAULT 45, paginacion_filas INTEGER DEFAULT 20); INSERT INTO parametro_sistema (id,version,vacante_horas,disponibilidad_horas) VALUES (1,1,72,12); CREATE TABLE usuario (id_usuario INTEGER, username TEXT); INSERT INTO usuario VALUES (1,'director'); CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, fecha_hora TEXT DEFAULT '2026-01-01', tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT); CREATE TABLE personal_voluntario (id_voluntario INTEGER, id_usuario INTEGER, dni TEXT, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT, funcion_operativa TEXT, activo INTEGER); CREATE TABLE auxiliar_sala (id_auxiliar INTEGER, id_voluntario INTEGER); CREATE TABLE disponibilidad_auxiliar (id_auxiliar INTEGER, disponible INTEGER, turno TEXT, dia_semana TEXT); CREATE TABLE asignacion_sala_turno (id_auxiliar INTEGER, id_espacio INTEGER, turno TEXT, fecha_asignacion TEXT, estado_cobertura TEXT); CREATE TABLE espacio_formativo (id_espacio INTEGER, nombre_espacio TEXT, turno TEXT); CREATE TABLE infante (id_infante INTEGER, id_tutor INTEGER, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, estado_expediente TEXT); CREATE TABLE tutor_responsable (id_tutor INTEGER, dni TEXT, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT); CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, turno TEXT, estado_matricula TEXT, ciclo_lectivo INTEGER); CREATE TABLE observacion_pedagogica (id_observacion INTEGER, id_infante INTEGER, id_usuario INTEGER, observacion TEXT, fecha_hora TEXT); INSERT INTO personal_voluntario VALUES (999,1,'999','Director','Director','','Directora',1)");
for ($i=1; $i<=55; $i++) {
    $db->exec("INSERT INTO log_auditoria (id_log,id_usuario,accion) VALUES ($i,1,'consulta'); INSERT INTO personal_voluntario VALUES ($i,NULL,'$i','Nombre','Apellido','','Auxiliar de Sala',1); INSERT INTO infante VALUES ($i,NULL,'$i','Nombre','Apellido','2020-01-01','Activo'); INSERT INTO observacion_pedagogica VALUES ($i,1,1,'observacion $i','2026-01-01')");
}
$settings=new ParametroSistema($db); $audit=new LogAuditoria($db); $personnel=new PersonalVoluntario($db); $infants=new InfantRegistry($db); $observations=new PedagogicalObservation($db,new DirectorPolicy($db));
$af=['usuario'=>'','accion'=>'consulta','desde'=>'','hasta'=>'']; $pf=['dni'=>'','rol'=>'Auxiliar de Sala','nombre'=>'','turno'=>'','estado'=>'1'];
$input=['vacante_horas'=>'72','disponibilidad_horas'=>'12','manana_inicio'=>'','manana_fin'=>'','tarde_inicio'=>'','tarde_fin'=>'','faltas_limite'=>'','tarifa_hora'=>''];
foreach ([20,5,25,100] as $size) {
    $v=ParametroSistema::validate($input+['paginacion_filas'=>(string)$size]);
    checkPage($settings->save($v,(int)$settings->current()['version'],1), 'save '.$size);
    foreach (['audit'=>fn($page)=>$audit->history($af,$page), 'personnel'=>fn($page)=>$personnel->search($pf,$page), 'infants'=>fn($page)=>$infants->search([], $page)] as $name=>$search) {
        $first=$search(1); $second=$search(2); $third=$search(3);
        checkPage($first['total']===55 && $first['limit']===($effective=$name==='audit' && $size===5?20:$size) && count($first['rows'])===min(55,$effective) && count($second['rows'])===min($effective,max(0,55-$effective)) && count($third['rows'])===min($effective,max(0,55-2*$effective)), "$name size $size");
        $key=match($name) {'audit'=>'id_log','personnel'=>'id_voluntario','infants'=>'id_infante'};
        checkPage(!array_intersect(array_column($first['rows'],$key),array_column($second['rows'],$key)), "$name distinct pages $size");
    }
    checkPage(count($observations->history(1,1))===min(55,$size+1), 'observation lookahead '.$size);
}
$settings->save(ParametroSistema::validate($input+['paginacion_filas'=>'5']),(int)$settings->current()['version'],1);
checkPage(count($personnel->search($pf,1,1001)['rows'])===55 && count($personnel->search($pf,1,10)['rows'])===10 && count($infants->search([],1,10)['rows'])===10, 'explicit limits preserved');
$_GET=['id'=>'1','pagina'=>'2']; ob_start(); (new PedagogicalObservationController($observations))->handle(['id_usuario'=>1]); $observationHtml=ob_get_clean();
checkPage(substr_count($observationHtml,'<article')===5 && navigation($observationHtml)===['Anterior'=>['id'=>'1','pagina'=>'1'],'Siguiente'=>['id'=>'1','pagina'=>'3']], 'observation controller and actual view consume lookahead');
$auditFilters=['usuario'=>'José / usuario','accion'=>'acción / alta','desde'=>'2026-01-01','hasta'=>'2026-02-01','pagina'=>'2'];
$personFilters=['dni'=>'','nombre'=>'José / Pérez','rol'=>'Auxiliar de Sala','turno'=>'Manana','estado'=>'1','pagina'=>'2'];
$infantFilters=['dni'=>'','nombre'=>'José / Pérez','dni_tutor'=>'','id_espacio'=>'','turno'=>'','estado'=>''];
foreach (['audit/index'=>[$auditFilters,[]], 'personnel/index'=>[$personFilters,[]], 'infants/index'=>[$infantFilters,$infants->search([],2,5)['rows']]] as $view=>[$filters,$rows]) {
    $result=['total'=>55,'limit'=>5,'rows'=>$rows]; $data=compact('filters','result')+['page'=>2,'detail'=>false,'spaces'=>[],'user'=>['role'=>'SuperAdmin']];
    $html=viewHtml($view,$data);
    if ($view==='personnel/index') {
        checkPage(str_contains($html,'Filas por página:') && str_contains($html,'<option value="5" selected>5</option>') && !str_contains($html,'id="personnel-per-page-select"'), 'personnel displays actual configured limit without client-only override');
    }
    $links=navigation($html);
    checkPage($links===['Anterior'=>array_merge($filters,['pagina'=>'1']),'Siguiente'=>array_merge($filters,['pagina'=>'3'])], "$view links preserve filters");
    $data['page']=11;
    checkPage(array_keys(navigation(viewHtml($view,$data)))===['Anterior'], "$view last page uses size 5");
}
$settings->save(ParametroSistema::validate($input+['paginacion_filas'=>'25']),(int)$settings->current()['version'],1);
checkPage($settings->save(ParametroSistema::validate($input),(int)$settings->current()['version'],1) && (int)$settings->current()['paginacion_filas']===25,'old client preserves 25');
$before=$settings->current(); $auditBefore=$audit->history($af,1)['total'];
foreach (['0','4','101',[], 'text'] as $invalid) { $rejected=false; try { ParametroSistema::validate($input+['paginacion_filas'=>$invalid]); } catch (InvalidArgumentException) { $rejected=true; } checkPage($rejected && $settings->current()===$before && $audit->history($af,1)['total']===$auditBefore,'invalid preserves state'); }
$legacy=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$legacy->exec("CREATE TABLE parametro_sistema (id INTEGER, version INTEGER, vacante_horas INTEGER, disponibilidad_horas INTEGER, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT, faltas_limite INTEGER, tarifa_hora TEXT); INSERT INTO parametro_sistema (id,version,vacante_horas,disponibilidad_horas) VALUES (1,1,72,12)");
$old=new ParametroSistema($legacy); checkPage($old->current()['paginacion_filas']===20,'legacy read default');
$failed=false; try { $old->save(ParametroSistema::validate($input),1,1); } catch (PDOException) { $failed=true; }
checkPage($failed && (int)$old->current()['version']===1,'legacy save fails closed');
