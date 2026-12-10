<?php
declare(strict_types=1);
// Isolated HTTP proof; run only with a synthetic SQLite database.
$checks = 0; $failures = 0; $address = ''; $process = null; $pipes = []; $db = null;
$dir = sys_get_temp_dir() . '/sgiel-admin-' . bin2hex(random_bytes(8));
$key = bin2hex(random_bytes(32));
function check(bool $ok, string $name): void {
    global $checks, $failures; $checks++; if (!$ok) $failures++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . "\n";
}
function request(string $path, array &$client, ?array $post = null, bool $fixture = false): array {
    global $address, $key;
    $curl = curl_init('http://' . $address . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HEADER=>true, CURLOPT_TIMEOUT=>4, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_COOKIE=>$client['cookie'] ?? '', CURLOPT_HTTPHEADER=>$fixture ? ['X-Fixture-Key: ' . $key] : []]);
    if ($post !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    $raw = curl_exec($curl); if ($raw === false) throw new RuntimeException(curl_error($curl));
    $headers = substr($raw, 0, curl_getinfo($curl, CURLINFO_HEADER_SIZE));
    if (preg_match('/^Set-Cookie: (SGIELSESSID=[^;\r\n]*)/mi', $headers, $m)) $client['cookie'] = $m[1];
    preg_match('/^Location: ([^\r\n]*)/mi', $headers, $m);
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $m[1] ?? '', substr($raw, strlen($headers))];
}
function state(): array {
    $c=[]; $r=request('/__fixture/state',$c,null,true);
    if ($r[0] !== 200) throw new RuntimeException('Snapshot unavailable');
    return json_decode($r[2],true,512,JSON_THROW_ON_ERROR);
}
function actor(int $id): array {
    $c=[]; $r=request('/__fixture/session',$c,['actor'=>$id],true);
    if ($r[0] !== 200) throw new RuntimeException('Fixture session unavailable');
    $c['csrf']=json_decode($r[2],true,512,JSON_THROW_ON_ERROR)['csrf']; return $c;
}
function stable(string $label, string $path, array &$client, array $post, array $expected): void {
    $before=state(); $response=request($path,$client,$post); $after=state();
    check($response===$expected && $before===$after,$label . ' exact response and unchanged rows/audit/counters');
}
try {
    if (count($argv)!==1) throw new InvalidArgumentException('Usage: php tests/pending-admin-http.php');
    if (!mkdir($dir,0700)) throw new RuntimeException('Cannot create isolated directory');
    $db=new PDO('sqlite:' . $dir . '/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec(<<<'SQL'
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Directora'),(3,'Personal Pedagogico');
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER);
INSERT INTO usuario VALUES(1,1,'admin','hash1',1,0),(2,2,'director','hash2',1,0),(3,3,'pedagogico','hash3',1,0),(4,1,'inactive','hash4',0,0),(5,1,'inactive-volunteer','hash5',1,0);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER,nombre TEXT,apellido TEXT,dni TEXT,telefono_whatsapp TEXT);
INSERT INTO personal_voluntario VALUES(1,1,'Administracion',1,'Alfa','Uno','100',NULL),(2,2,'Directora',1,'Beta','Dos','200',NULL),(3,3,'Auxiliar de Sala',1,'Ped','Tres','300',NULL),(4,4,'Administracion',0,'Inactivo','Cuatro','400',NULL),(5,5,'Directora',0,'Otro','Cinco','500',NULL);
CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,estado_jornada TEXT);
INSERT INTO jornada VALUES(1,1,'2020-01-01','08:00','Inconclusa'),(2,2,'2020-01-02','09:00','Inconclusa');
CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,leida INTEGER NOT NULL);
INSERT INTO alerta_sistema VALUES(1,0),(2,0),(3,1);
CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY);
INSERT INTO poliza_seguro VALUES(1);
CREATE TABLE insurance_incident(id INTEGER PRIMARY KEY AUTOINCREMENT,policy_id INTEGER,status TEXT);
INSERT INTO insurance_incident VALUES(1,1,'Registrada'),(2,1,'Registrada');
CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY,vacante_horas INTEGER);
INSERT INTO parametro_sistema VALUES(1,24);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,cupo_disponible INTEGER,nombre_espacio TEXT,tipo_espacio TEXT,turno TEXT,cupo_maximo INTEGER,activo INTEGER);
INSERT INTO espacio_formativo VALUES(1,2,'Sala Uno','Sala','Manana',10,1),(2,2,'Sala Otra','Sala','Manana',10,1);
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
INSERT INTO auxiliar_sala VALUES(1,3),(2,1);
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
INSERT INTO asignacion_sala_turno VALUES(1,1,1,date('now','localtime'),'Manana','Activa'),(2,2,2,date('now','localtime'),'Manana','Activa');
CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,dni TEXT,nombre TEXT,apellido TEXT,estado_expediente TEXT);
INSERT INTO infante VALUES(1,'dni<script>','Nombre<script>','Prueba','Activo'),(2,'otro-dni','OtraPersona','Lejana','Activo');
CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY,id_matricula INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT,id_asignacion_custodia INTEGER);
INSERT INTO asistencia_infante VALUES(1,1,'2020-01-01','Presente','08:00',1),(2,2,'2020-01-02','Presente','08:00',1),(3,2,date('now','localtime'),'Presente','08:00',2);
CREATE TABLE asistencia_evento(id_evento INTEGER PRIMARY KEY,id_asistencia INTEGER,id_usuario INTEGER,fecha TEXT,hora_registro TEXT,estado_presentismo TEXT,id_asignacion INTEGER,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY,fecha TEXT,turno TEXT,total_presentes INTEGER,raciones_estandar INTEGER,raciones_especiales_alergia INTEGER,detalle_alertas_nominales TEXT,generado_en TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE retiro_infante(id_retiro INTEGER PRIMARY KEY,id_asistencia INTEGER,registrado_en TEXT,activo INTEGER);
INSERT INTO retiro_infante VALUES(1,1,'2020-01-01 09:00:00',1),(2,2,'2020-01-02 09:00:00',1);
CREATE TABLE retiro_evento(id_evento INTEGER PRIMARY KEY,id_retiro INTEGER,motivo TEXT,tipo TEXT,id_usuario INTEGER,registrado_en TEXT);
INSERT INTO retiro_evento VALUES(1,1,'motivo<script>','Registro',1,'2020-01-01 09:00:00'),(2,2,'otro motivo','Registro',1,'2020-01-02 09:00:00');
CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY,id_infante INTEGER);
CREATE TABLE alergia_infante(id_ficha INTEGER,alergeno TEXT,menu_sustituto_indicado TEXT,severidad TEXT,activa INTEGER);
CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT);
INSERT INTO matricula VALUES(1,1,1,'Vigente'),(2,2,2,'Vigente');
CREATE TABLE lista_espera(id_espera INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio_solicitado INTEGER,estado_espera TEXT,fecha_hora_notificacion TEXT,fecha_hora_vencimiento TEXT,fecha_hora_inscripcion TEXT,token_confirmacion_tutor TEXT);
INSERT INTO lista_espera VALUES(1,101,1,'Vacante Notificada','2000-01-01 00:00:00','2000-01-02 00:00:00','2000-01-01 00:00:00',NULL),(2,2,1,'Vacante Notificada','2099-01-01 00:00:00','2099-01-02 00:00:00','2000-01-02 00:00:00',NULL);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
SQL);
    $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
    if (!$socket) throw new RuntimeException('Cannot reserve loopback port');
    $address=stream_socket_get_name($socket,false); fclose($socket);
    $env=['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(), 'PENDING_ADMIN_FIXTURE'=>$dir, 'PENDING_ADMIN_KEY'=>$key];
    $process=proc_open([PHP_BINARY,'-S',$address,__DIR__ . '/fixtures/pending-admin-http.php'],[['pipe','r'],['file',$dir . '/stdout','a'],['file',$dir . '/stderr','a']],$pipes,dirname(__DIR__),$env);
    if (!is_resource($process)) throw new RuntimeException('Server unavailable');
    $ready=false;
    for ($i=0;$i<80;$i++) { $probe=@stream_socket_client('tcp://' . $address,$errno,$error,0.02); if ($probe) { fclose($probe); $ready=true; break; } usleep(10000); }
    if (!$ready) throw new RuntimeException('Server readiness timeout');
    $admin=actor(1); $director=actor(2); $ped=actor(3); $inactive=actor(4); $inactiveVolunteer=actor(5); $guest=[];
    $batch='/alertas/resolver-lote'; $incident='/seguros/incidencias/estado?id=1';
    foreach ([[$batch,['alert_ids'=>['1','2']]],[$incident,['incident_id'=>'1','status'=>'Resuelta']]] as [$path,$data]) {
        foreach ([null,'invalid',['bad']] as $token) { $post=$data; if ($token!==null) $post['csrf']=$token; stable('CSRF ' . $path,$path,$admin,$post,[403,'','Solicitud inválida.']); }
        stable('pedagogical role ' . $path,$path,$ped,$data+['csrf'=>$ped['csrf']],[403,'','Acceso denegado.']);
        stable('inactive account ' . $path,$path,$inactive,$data+['csrf'=>$inactive['csrf']],[303,'/login','']);
        stable('guest ' . $path,$path,$guest,$data,[303,'/login','']);
    }
    stable('batch empty',$batch,$admin,['csrf'=>$admin['csrf']],[303,'/alertas','']);
    stable('batch invalid id',$batch,$admin,['csrf'=>$admin['csrf'],'alert_ids'=>['1','bad']],[303,'/alertas','']);
    stable('incident invalid status',$incident,$admin,['csrf'=>$admin['csrf'],'incident_id'=>'1','status'=>'bad'],[422,'','Estado de incidencia inválido.']);
    stable('incident invalid identifier',$incident,$admin,['csrf'=>$admin['csrf'],'incident_id'=>'bad','status'=>'Resuelta'],[422,'','Incidencia inválida.']);
    stable('incident missing',$incident,$admin,['csrf'=>$admin['csrf'],'incident_id'=>'999','status'=>'Resuelta'],[404,'','Incidencia no encontrada.']);
    $before=state(); $r=request($batch,$admin,['csrf'=>$admin['csrf'],'alert_ids'=>['1','2','1','3']]); $after=state(); $expected=$before;
    $expected['alerta_sistema'][0]['leida']=1; $expected['alerta_sistema'][1]['leida']=1;
    $expected['log_auditoria'][]=['id_log'=>1,'id_usuario'=>1,'accion'=>'Resolver Alertas en Lote','tabla_afectada'=>'alerta_sistema','id_registro_afectado'=>1,'detalle_cambio'=>'Se marcaron 2 alerta(s) como resueltas en lote (IDs: 1,2,3).','ip_origen'=>'127.0.0.1'];
    $expected['sqlite_sequence'][]=['name'=>'log_auditoria','seq'=>1];
    check($r===[303,'/alertas',''] && $after===$expected,'batch exact redirect, distinct state changes and single audit');
    stable('batch resolved no-op',$batch,$admin,['csrf'=>$admin['csrf'],'alert_ids'=>['1','2']],[303,'/alertas','']);
    $before=state(); $r=request($incident,$director,['csrf'=>$director['csrf'],'incident_id'=>'1','status'=>'Resuelta']); $after=state(); $expected=$before;
    $expected['insurance_incident'][0]['status']='Resuelta';
    $expected['log_auditoria'][]=['id_log'=>2,'id_usuario'=>2,'accion'=>'Actualizar Estado Incidencia Seguro','tabla_afectada'=>'insurance_incident','id_registro_afectado'=>1,'detalle_cambio'=>'{"policy_id":1,"before":"Registrada","after":"Resuelta"}','ip_origen'=>'127.0.0.1'];
    foreach ($expected['sqlite_sequence'] as &$seq) if ($seq['name']==='log_auditoria') $seq['seq']=2; unset($seq);
    check($r===[303,'/seguros/incidencias?id=1',''] && $after===$expected,'director incident exact redirect, status and audit');
    stable('incident no-op',$incident,$director,['csrf'=>$director['csrf'],'incident_id'=>'1','status'=>'Resuelta'],[303,'/seguros/incidencias?id=1','']);
    // The policy is account-role based; an inactive volunteer with an active admin account remains authorized.
    $before=state(); $r=request($incident,$inactiveVolunteer,['csrf'=>$inactiveVolunteer['csrf'],'incident_id'=>'2','status'=>'Cerrada']); $after=state();
    $expected=$before; $expected['insurance_incident'][1]['status']='Cerrada';
    $expected['log_auditoria'][]=['id_log'=>3,'id_usuario'=>5,'accion'=>'Actualizar Estado Incidencia Seguro','tabla_afectada'=>'insurance_incident','id_registro_afectado'=>2,'detalle_cambio'=>'{"policy_id":1,"before":"Registrada","after":"Cerrada"}','ip_origen'=>'127.0.0.1'];
    foreach ($expected['sqlite_sequence'] as &$seq) if ($seq['name']==='log_auditoria') $seq['seq']=3; unset($seq);
    check($r===[303,'/seguros/incidencias?id=1',''] && $after===$expected,'active admin account with inactive volunteer retains role-based incident access, exact state and audit');
    // q is the actual public search parameter; voluntario_id is return context, not a filter.
    foreach (['Alfa'=>'Beta','Beta'=>'Alfa'] as $found=>$absent) {
        $before=state(); $r=request('/jornadas/inconclusas?q='.$found,$admin); $after=state();
        check($r[0]===200 && str_contains($r[2],$found) && !str_contains($r[2],$absent) && $before===$after,'jornada literal search '.$found);
    }
    $before=state(); $r=request('/jornadas/inconclusas?q=Beta',$director); check($r[0]===200 && str_contains($r[2],'Beta') && !str_contains($r[2],'Alfa') && state()===$before,'director jornada search');
    $before=state(); $r=request('/jornadas/inconclusas?q%5B%5D=x',$admin); check($r===[400,'','Búsqueda inválida.'] && state()===$before,'jornada invalid search unchanged');
    foreach ([$ped,$inactive,$guest] as $client) {
        $before=state(); $r=request('/jornadas/inconclusas?q=Alfa',$client); check(in_array($r[0],[403,303],true) && !str_contains($r[2],'Alfa') && state()===$before,'jornada rejected role unchanged');
    }
    $before=state(); $r=request('/asistencia?fecha_retiros=2020-01-01',$ped);
    check($r[0]===200 && str_contains($r[2],'Nombre&lt;script&gt;') && str_contains($r[2],'motivo&lt;script&gt;') && !str_contains($r[2],'Nombre<script>') && !str_contains($r[2],'motivo<script>') && !str_contains($r[2],'OtraPersona') && state()===$before,'attendance dated history escaped and filtered');
    $before=state(); $r=request('/asistencia?fecha_retiros=2020-01-02',$ped); check($r[0]===200 && str_contains($r[2],'OtraPersona') && !str_contains($r[2],'motivo&lt;script&gt;') && state()===$before,'attendance second date filter');
    $before=state(); $r=request('/asistencia?id_espacio=2&turno=Manana',$ped); check($r[0]===200 && str_contains($r[2],'OtraPersona') && str_contains($r[2],'Planilla de Asistencia: Sala Otra') && state()===$before,'pedagogical cross-room current roster');
    $before=state(); $r=request('/asistencia?id_espacio=2&turno=Manana',$ped); check($r[0]===200 && !str_contains($r[2],'/asistencia/guardar') && !str_contains($r[2],'/asistencia/retiro"') && str_contains($r[2],'/infantes/legajo?id=2') && state()===$before,'cross-room read-only forms and navigation');
    stable('cross-room attendance rejected','/asistencia/guardar',$ped,['csrf'=>$ped['csrf'],'id_asignacion'=>1,'asistencia'=>[2=>'Presente']],[409,'','Matrícula fuera de la sala asignada.']);
    $before=state(); $r=request('/asistencia',$ped); check($r[0]===200 && str_contains($r[2],'OtraPersona') && str_contains($r[2],'Sala Otra') && str_contains($r[2],'id_espacio=2') && state()===$before,'attendance current global history contract');
    $before=state(); $r=request('/asistencia',$director); check($r[0]===200 && str_contains($r[2],'OtraPersona') && state()===$before,'director attendance current global history contract');
    foreach ([$inactive,$guest] as $client) { $before=state(); $r=request('/asistencia',$client); check(in_array($r[0],[403,303],true) && !str_contains($r[2],'OtraPersona') && state()===$before,'attendance rejected role unchanged'); }
    foreach (['SuperAdmin'=>&$admin,'Directora'=>&$director,'Personal Pedagogico'=>&$ped] as $role=>&$client) {
        $before=state(); $r=request('/asistencia?id_espacio=2&turno=Manana&fecha_retiros=2020-01-02',$client);
        check($r[0]===200 && str_contains($r[2],'OtraPersona') && str_contains($r[2],'Sala Otra') && str_contains($r[2],'otro motivo') && state()===$before, $role.' global roster and dated withdrawal history');
    } unset($client);
    stable('cross-room withdrawal rejected','/asistencia/retiro',$ped,['csrf'=>$ped['csrf'],'id_asistencia'=>'3','id_asignacion'=>'2'],[409,'','Acceso denegado.']);
    $expire='/infantes/espera/vencer';
    foreach ([null,'invalid',['bad']] as $token) { $post=[]; if ($token!==null) $post['csrf']=$token; stable('expiry CSRF',$expire,$admin,$post,[403,'','Solicitud inválida.']); }
    stable('expiry pedagogical role',$expire,$ped,['csrf'=>$ped['csrf']],[403,'','Acceso denegado.']);
    stable('expiry inactive account',$expire,$inactive,['csrf'=>$inactive['csrf']],[303,'/login','']);
    stable('expiry guest',$expire,$guest,[],[303,'/login','']);
    $fixture=[]; $r=request('/__fixture/fault',$fixture,['enabled'=>'1'],true); if ($r[0]!==200) throw new RuntimeException('Fault setup failed');
    stable('expiry audit fault rollback',$expire,$admin,['csrf'=>$admin['csrf']],[303,'/infantes/espera','']);
    $r=request('/__fixture/fault',$fixture,['enabled'=>'0'],true); if ($r[0]!==200) throw new RuntimeException('Fault teardown failed');
    $before=state(); $r=request($expire,$admin,['csrf'=>$admin['csrf']]); $after=state(); $expected=$before;
    $expected['lista_espera'][0]['estado_espera']='Expirada';
    $expected['log_auditoria'][]=['id_log'=>4,'id_usuario'=>1,'accion'=>'Vencer Vacantes','tabla_afectada'=>'lista_espera','id_registro_afectado'=>0,'detalle_cambio'=>'{"vacantes_expiradas":1}','ip_origen'=>'127.0.0.1'];
    foreach ($expected['sqlite_sequence'] as &$seq) if ($seq['name']==='log_auditoria') $seq['seq']=4; unset($seq);
    check($r===[303,'/infantes/espera',''] && $after===$expected,'expiry changes only expired offer with one audit');
    stable('expiry no-op',$expire,$admin,['csrf'=>$admin['csrf']],[303,'/infantes/espera','']);
    $before=state(); $r=request('/asistencia/guardar',$ped,['csrf'=>$ped['csrf'],'id_asignacion'=>1,'asistencia'=>[1=>'Presente']]); $after=state();
    $today=date('Y-m-d'); $time=$after['asistencia_infante'][3]['hora_registro'] ?? '';
    $generated=$after['orden_comedor'][0]['generado_en'] ?? '';
    $expected=$before;
    $expected['asistencia_infante'][]=['id_asistencia'=>4,'id_matricula'=>1,'fecha'=>$today,'estado_presentismo'=>'Presente','hora_registro'=>$time,'id_asignacion_custodia'=>1];
    $expected['asistencia_evento'][]=['id_evento'=>1,'id_asistencia'=>4,'id_usuario'=>3,'fecha'=>$today,'hora_registro'=>$time,'estado_presentismo'=>'Presente','id_asignacion'=>1,'id_auxiliar'=>1,'id_espacio'=>1,'fecha_asignacion'=>$today,'turno'=>'Manana','estado_cobertura'=>'Activa'];
    $expected['orden_comedor'][]=['id_orden'=>1,'fecha'=>$today,'turno'=>'Manana','total_presentes'=>2,'raciones_estandar'=>2,'raciones_especiales_alergia'=>0,'detalle_alertas_nominales'=>'[]','generado_en'=>$generated];
    $order=['id_orden'=>1,'fecha'=>$today,'turno'=>'Manana','total_presentes'=>2,'raciones_estandar'=>2,'raciones_especiales'=>0];
    $expected['log_auditoria'][]=['id_log'=>5,'id_usuario'=>3,'accion'=>'Emitir Orden Comedor','tabla_afectada'=>'orden_comedor','id_registro_afectado'=>1,'detalle_cambio'=>json_encode($order,JSON_UNESCAPED_UNICODE),'ip_origen'=>'127.0.0.1'];
    $detail=['salita'=>'Sala Uno','turno'=>'Manana','asistencias_cargadas'=>1,'eventos'=>[['id_asistencia'=>4,'id_evento'=>1]],'orden_comedor'=>$order];
    $expected['log_auditoria'][]=['id_log'=>6,'id_usuario'=>3,'accion'=>'Tomar Asistencia','tabla_afectada'=>'asistencia_infante','id_registro_afectado'=>1,'detalle_cambio'=>json_encode($detail,JSON_UNESCAPED_UNICODE),'ip_origen'=>'127.0.0.1'];
    foreach ($expected['sqlite_sequence'] as &$seq) if ($seq['name']==='log_auditoria') $seq['seq']=6; unset($seq);
    check($r===[303,'/asistencia',''] && preg_match('/^\d{2}:\d{2}:\d{2}$/D',$time)===1 && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$generated)===1 && $after===$expected,'pedagogical own-room attendance exact redirect, event, order, audits and unchanged remainder');
} catch (Throwable $e) { check(false,get_class($e) . ': ' . $e->getMessage()); }
finally {
    $stopped=true;
    if (is_resource($process)) { proc_terminate($process); for ($i=0;$i<80;$i++) { if (!proc_get_status($process)['running']) break; usleep(10000); } $stopped=!proc_get_status($process)['running']; foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process); }
    $probe=$address==='' ? false : @stream_socket_client('tcp://' . $address,$errno,$error,0.05); $closed=!$probe; if ($probe) fclose($probe);
    $db=null;
    if (is_dir($dir)) { foreach (scandir($dir) as $entry) if ($entry!=='.' && $entry!=='..' && is_file($dir . '/' . $entry)) unlink($dir . '/' . $entry); rmdir($dir); }
    check($stopped && $closed && !file_exists($dir),'cleanup server/socket/temp ' . $dir);
}
echo "CHECKS=$checks FAILURES=$failures\n";
exit($failures ? 1 : 0);
