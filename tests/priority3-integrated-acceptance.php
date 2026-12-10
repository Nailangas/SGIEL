<?php
declare(strict_types=1);
// One bounded acceptance, existing behavior only. No historical runner, migration or cron.
$checks = $failures = $requests = 0;
function check(bool $ok, string $label): void {
    global $checks, $failures;
    $checks++; if (!$ok) $failures++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
function request(string $path, array &$client, ?array $post = null): array {
    global $address, $requests;
    if (++$requests > 260) throw new RuntimeException('Request budget exceeded.');
    $curl = curl_init('http://' . $address . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 4,
        CURLOPT_COOKIE => $client['cookie'] ?? '', CURLOPT_FOLLOWLOCATION => false]);
    if ($post !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    try {
        $raw = curl_exec($curl);
        if ($raw === false) throw new RuntimeException(curl_error($curl));
        $headers = substr($raw, 0, curl_getinfo($curl, CURLINFO_HEADER_SIZE));
        $body = substr($raw, strlen($headers));
        if (preg_match('/^Set-Cookie: (SGIELSESSID=[^;\r\n]*)/mi', $headers, $m)) $client['cookie'] = $m[1];
        preg_match('/^Location: ([^\r\n]*)/mi', $headers, $location);
        return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $location[1] ?? '', $body];
    } finally { unset($curl); }
}
function state(): array {
    $observer = []; $r = request('/__fixture/state', $observer);
    if ($r[0] !== 200) throw new RuntimeException('State observation unavailable.');
    return json_decode($r[2], true, 512, JSON_THROW_ON_ERROR);
}
function stable(string $label, string $path, array &$client, ?array $post, array $expected): void {
    $before = state(); $r = request($path, $client, $post); $after = state();
    $ok = $r === $expected && $after === $before;
    check($ok, $label . ' exact status/location/body; all rows/audit/sequences unchanged');
    if (!$ok) {
        echo 'DIAGNOSTIC response=' . json_encode($r, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            . ' expected=' . json_encode($expected, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $key) {
            if (($before[$key] ?? null) !== ($after[$key] ?? null)) {
                echo 'DIAGNOSTIC state ' . $key . ' before=' . json_encode($before[$key] ?? null, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                    . ' after=' . json_encode($after[$key] ?? null, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
            }
        }
    }
}
function login(int $actor): array {
    $client = []; $r = request('/login', $client);
    if (!preg_match('/name="csrf" value="([^"]+)"/', $r[2], $m)) throw new RuntimeException('Login CSRF unavailable.');
    $before = state();
    check(request('/login', $client, ['csrf' => $m[1], 'username' => 'synthetic-' . $actor, 'password' => 'Synthetic-only-acceptance!']) === [303, '/', ''], 'real login actor ' . $actor);
    $after = state(); $audit = array_pop($after['log_auditoria']);
    foreach ($after['sqlite_sequence'] as &$row) if ($row['name'] === 'log_auditoria') $row['seq']--;
    unset($row);
    check($after === $before && $audit['accion'] === 'Inicio de Sesion' && $audit['id_usuario'] === $actor
        && $audit['tabla_afectada'] === 'usuario' && $audit['id_registro_afectado'] === $actor
        && $audit['detalle_cambio'] === 'Evento de sesión web.' && $audit['ip_origen'] === '127.0.0.1', 'login only single exact session audit and sequence delta');
    return $client;
}
function readPage(string $path, array &$client, array $needles, string $label): string {
    $before = state(); $r = request($path, $client);
    $ok = $r[0] === 200 && $r[1] === '' && state() === $before;
    foreach ($needles as $needle) $ok = $ok && str_contains($r[2], $needle);
    check($ok, $label . ' real view expected content and zero stored writes'); return $r[2];
}
if (count($argv) !== 1 && $argv !== [$argv[0], '--no-pdf']) {
    fwrite(STDERR, "Usage: php tests/priority3-integrated-acceptance.php [--no-pdf]\n");
    exit(2);
}
$dir = sys_get_temp_dir() . '/sgiel-priority3-' . bin2hex(random_bytes(8));
$process = null; $db = null; $pipes = []; $address = '';
try {
    if (count($argv) === 2) echo "SKIPPED PDF (budget; no PDF cases in this bundle)\n";
    if (!mkdir($dir, 0700)) throw new RuntimeException('Cannot create isolated store.');
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec(<<<'SQL'
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala');
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT);
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1,'Dir','Synthetic',''),(2,2,'Auxiliar de Sala',1,'Aux','Synthetic',''),(3,3,'Administracion',1,'Admin','Synthetic',''),(4,4,'Directora',0,'Inactive','Synthetic',''),(5,5,'Directora',1,'Disabled','Synthetic','');
CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT);
INSERT INTO tutor_responsable VALUES(1,'00111111','Tutora','Synthetic','Madre','+5491134567890','Barrio A'),(2,'00222222','Otra','Synthetic','Tia','+5491134567891','Barrio B');
CREATE TABLE infante(id_infante INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,escuela_contra_turno TEXT,id_tutor INTEGER,estado_expediente TEXT);
INSERT INTO infante VALUES(1,'00333333','Infante','Synthetic','2020-02-29','Escuela A',1,'Activo'),(2,'00444444','Sibling','Synthetic','2021-01-01',NULL,1,'Activo'),(3,'00555555','Renewed','Synthetic','2021-01-01',NULL,2,'Activo'),(4,'00666666','Inactive','Synthetic','2021-01-01',NULL,2,'Baja'),(5,'00777777','NoEnrollment','Synthetic','2021-01-01',NULL,2,'Activo'),(6,'00888888','NoCertificate','Synthetic','2021-01-01',NULL,2,'Activo');
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER,activo INTEGER);
INSERT INTO espacio_formativo VALUES(1,'Sala Synthetic',10,5,1);
CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,fecha_alta TEXT,estado_matricula TEXT);
INSERT INTO matricula VALUES(1,1,1,2026,'2026-01-01','Vigente'),(2,2,1,2026,'2026-01-01','Vigente'),(3,3,1,2026,'2026-01-01','Vigente'),(4,4,1,2026,'2026-01-01','Vigente'),(5,6,1,2026,'2026-01-01','Vigente');
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
INSERT INTO auxiliar_sala VALUES(1,2);
CREATE TABLE asignacion_sala_turno(id INTEGER PRIMARY KEY,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
CREATE TABLE historial_custodia(id INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,datos TEXT);
INSERT INTO historial_custodia VALUES(1,1,'SYNTHETIC_HISTORY');
CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,grupo_sanguineo TEXT,factor_rh TEXT,peso_kg REAL,talla_cm REAL,derivacion_caps23 INTEGER,seguimiento_escuela45 TEXT,ultima_actualizacion TEXT);
INSERT INTO ficha_medica VALUES(1,1,'AB','+',12,80,0,'CLINICAL_SENTINEL','2026-01-01'),(2,2,'A','+',12,80,0,'CLINICAL_SIBLING','2026-01-01'),(3,3,'O','+',12,80,0,'CLINICAL_RENEWED','2026-01-01'),(4,4,'O','+',12,80,0,'CLINICAL_INACTIVE','2026-01-01'),(5,5,'O','+',12,80,0,'CLINICAL_NOENROLLMENT','2026-01-01');
CREATE TABLE alergia_infante(id_alergia INTEGER PRIMARY KEY AUTOINCREMENT,id_ficha INTEGER,alergeno TEXT,severidad TEXT,menu_sustituto_indicado TEXT,activa INTEGER);
INSERT INTO alergia_infante VALUES(1,1,'Mani','Severa','Menu seguro',1);
CREATE TABLE vacuna_infante(id_vacuna INTEGER PRIMARY KEY AUTOINCREMENT,id_ficha INTEGER,nombre_vacuna TEXT,dosis TEXT,estado_vacunacion TEXT,fecha_aplicacion TEXT,lote TEXT,centro_salud_efector TEXT,id_alerta_pendiente INTEGER);
INSERT INTO vacuna_infante VALUES(1,1,'SYNTHETIC_VACCINE','1','Aplicada','2026-01-01','LOT','CENTER',NULL);
CREATE TABLE apto_fisico(id_apto INTEGER PRIMARY KEY AUTOINCREMENT,id_ficha INTEGER,profesional_firmante TEXT,matricula_profesional TEXT,fecha_emision TEXT,fecha_vencimiento TEXT,observaciones TEXT);
INSERT INTO apto_fisico VALUES(1,1,'Synthetic','MP','2000-01-01','2000-02-01','CLINICAL_APTO'),(2,3,'Synthetic','MP','2000-01-01','2000-02-01','CLINICAL_OLD'),(3,3,'Synthetic','MP','2026-01-01','2999-01-01','CLINICAL_NEW'),(4,4,'Synthetic','MP','2000-01-01','2000-02-01','CLINICAL_INACTIVE'),(5,5,'Synthetic','MP','2000-01-01','2000-02-01','CLINICAL_NOENROLLMENT');
CREATE TABLE estudio_cardiograma(id_cardiograma INTEGER PRIMARY KEY AUTOINCREMENT,id_ficha INTEGER,fecha_estudio TEXT,cardiologo_firmante TEXT,matricula_profesional TEXT,resultado_diagnostico TEXT,indicaciones_cuidado TEXT);
INSERT INTO estudio_cardiograma VALUES(1,1,'2026-01-01','Synthetic','MP','CLINICAL_DIAGNOSIS','CLINICAL_CARE');
CREATE TABLE asistencia_infante(id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT,id_matricula INTEGER,fecha TEXT,estado TEXT);
INSERT INTO asistencia_infante VALUES(1,2,'2026-01-01','Presente');
CREATE TABLE observacion_pedagogica(id INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,datos TEXT);
INSERT INTO observacion_pedagogica VALUES(1,1,'SYNTHETIC_OBSERVATION');
CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,tipo_alerta TEXT,prioridad TEXT,mensaje TEXT,leida INTEGER DEFAULT 0,id_infante_apto INTEGER,id_espacio_alerta INTEGER,fecha_alerta TEXT,turno_alerta TEXT);
INSERT INTO alerta_sistema VALUES(1,'Apto Fisico Vencido','Media','Hay un apto físico vencido pendiente de revisión por Dirección.',0,1,NULL,NULL,NULL),(2,'Apto Fisico Vencido','Media','CLINICAL_UNTRUSTED_MESSAGE',0,3,NULL,NULL,NULL),(3,'Apto Fisico Vencido','Media','CLINICAL_UNTRUSTED_MESSAGE',0,4,NULL,NULL,NULL),(4,'Apto Fisico Vencido','Media','CLINICAL_UNTRUSTED_MESSAGE',0,5,NULL,NULL,NULL),(5,'Carga de asistencia incompleta','Media','Carga de asistencia incompleta',0,NULL,1,'2026-01-01','Manana'),(6,'Carga de asistencia incompleta','Media','RESOLVED_SENTINEL',1,NULL,1,'2025-01-01','Tarde');
CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY AUTOINCREMENT,numero_poliza TEXT,compania_aseguradora TEXT,tipo_cobertura TEXT,fecha_vigencia_desde TEXT,fecha_vencimiento TEXT,estado_poliza TEXT);
INSERT INTO poliza_seguro VALUES(1,'EBY <policy> & "Synthetic"','Company <EBY> & "Synthetic"','Edilicio EBY','2026-01-01','2999-01-01','Vigente');
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO log_auditoria VALUES(1,1,'Synthetic baseline','infante',1,'Preserve','127.0.0.1');
CREATE TRIGGER reject_synthetic_audit BEFORE INSERT ON log_auditoria WHEN NEW.detalle_cambio LIKE '%ROLLBACK_SENTINEL%' BEGIN SELECT RAISE(ABORT,'synthetic audit rejection'); END;
SQL);
    $hash = password_hash('Synthetic-only-acceptance!', PASSWORD_DEFAULT);
    $q = $db->prepare('INSERT INTO usuario VALUES(?,?,?,?,?,0)');
    foreach ([1,2,3,4,5] as $id) $q->execute([$id,$id === 2 ? 2 : 1,'synthetic-' . $id,$hash,$id === 5 ? 0 : 1]);
    $q = null;
    $today = (new DateTimeImmutable('now',new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d');
    $db->prepare("INSERT INTO asignacion_sala_turno VALUES(1,1,1,?,'Manana','Activa')")->execute([$today]);
    // Exact-today expiry is not expired. Seed pending alert to exercise listing eligibility.
    $db->prepare("INSERT INTO apto_fisico VALUES(6,2,'Synthetic','MP','2000-01-01',?,'CLINICAL_TODAY')")->execute([$today]);
    $db->exec("INSERT INTO alerta_sistema VALUES(7,'Apto Fisico Vencido','Media','CLINICAL_TODAY_MESSAGE',0,2,NULL,NULL,NULL)");
    $socket = stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
    if (!$socket) throw new RuntimeException('Cannot reserve loopback port.');
    $address = stream_socket_get_name($socket,false); fclose($socket);
    $env = ['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(), 'PRIORITY3_FIXTURE'=>$dir];
    $process = proc_open([PHP_BINARY,'-S',$address,__DIR__ . '/fixtures/priority3-integrated-router.php'], [['pipe','r'],['file',$dir . '/stdout','a'],['file',$dir . '/stderr','a']],$pipes,dirname(__DIR__),$env);
    if (!is_resource($process)) throw new RuntimeException('Server unavailable.');
    $ready = false;
    for ($i=0;$i<80;$i++) { $probe = @stream_socket_client('tcp://' . $address,$errno,$error,0.02); if ($probe) { fclose($probe); $ready=true; break; } usleep(10000); }
    if (!$ready) throw new RuntimeException('Server readiness timeout.');
    $director = login(1); $aux = login(2); $admin = login(3); $inactive = login(4); $guest = [];
    $tutorHtml = readPage('/tutores/editar?id=1',$director,['Modificar tutor responsable','value="Tutora"','name="csrf"'],'CU20 form');
    if (!preg_match('/name="csrf" value="([^"]+)"/', $tutorHtml,$m)) throw new RuntimeException('Edit CSRF unavailable.');
    $csrf = $m[1];
    $tutor = ['csrf'=>$csrf,'id'=>'1','dni'=>'00111111','nombre'=>'Editada <b>','apellido'=>'Synthetic','parentesco'=>'Madre','telefono_whatsapp'=>'+5491134567890','domicilio_barrio'=>'Barrio A'];
    $infant = ['csrf'=>$csrf,'id'=>'1','dni'=>'00333333','nombre'=>'Nuevo <b>','apellido'=>'Synthetic','fecha_nacimiento'=>'2020-02-29','escuela_contra_turno'=>'Escuela A','id_tutor'=>'2'];
    foreach ([['/tutores/editar',$tutor,'tutor_responsable','Modificar Tutor','Tutora','/tutores/alta?dni=00111111'],['/infantes/editar',$infant,'infante','Modificar Infante','Infante','/infantes/legajo?id=1']] as [$path,$post,$table,$action,$oldName,$redirect]) {
        readPage($path . '?id=1',$director,['value="' . $oldName . '"','value="' . $csrf . '"'],$action . ' prefill');
        $before = state(); $response = request($path,$director,$post); $after = state(); $expected=$before;
        $expected[$table][0]['nombre']=$post['nombre'];
        $delta=['nombre'=>['before'=>$oldName,'after'=>$post['nombre']]];
        if ($table==='infante') { $expected[$table][0]['id_tutor']=2; $delta['id_tutor']=['before'=>1,'after'=>'2']; }
        $auditId = count($before['log_auditoria'])+1;
        $expected['log_auditoria'][]=['id_log'=>$auditId,'id_usuario'=>1,'accion'=>$action,'tabla_afectada'=>$table,'id_registro_afectado'=>1,'detalle_cambio'=>json_encode($delta,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'ip_origen'=>'127.0.0.1'];
        foreach ($expected['sqlite_sequence'] as &$sequence) if ($sequence['name']==='log_auditoria') $sequence['seq']=$auditId;
        unset($sequence);
        check($response===[303,$redirect,''] && $after===$expected,$action . ' exact redirect, normalized target delta and single exact audit; all other rows/counters preserved');
        stable($action . ' no-op',$path,$director,$post,[303,$redirect,'']);
        readPage($path . '?id=1',$director,[htmlspecialchars($post['nombre'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')],$action . ' persisted escaped view');
        $invalid = $table==='infante' ? [['dni'=>'00444444'],['fecha_nacimiento'=>'2021-02-29'],['id_tutor'=>'999'],['nombre'=>['bad']]] : [['dni'=>'00222222'],['telefono_whatsapp'=>'bad'],['nombre'=>''],['nombre'=>['bad']]];
        foreach ($invalid as $i=>$override) {
            $before = state();
            $r = request($path,$director,array_replace($post,$override));
            if ($table === 'tutor_responsable') {
                check($r[0]===422 && $r[1]==='' && str_contains($r[2],'Datos inválidos o DNI ya registrado. Revisá los campos.') && state()===$before,$action . ' validation ' . $i . ' status, error and all rows/audit/sequences unchanged');
            } else {
                check($r===[422,'','Datos inválidos o DNI ya registrado. Revisá los campos.'] && state()===$before,$action . ' validation ' . $i . ' exact status/location/body; all rows/audit/sequences unchanged');
            }
        }
        foreach ([null,'wrong',['bad']] as $i=>$token) { $bad=$post; unset($bad['csrf']); if ($token!==null) $bad['csrf']=$token; stable($action . ' CSRF ' . $i,$path,$director,$bad,[403,'','Solicitud inválida.']); }
        foreach ([['bad',400,'Identificador inválido.'],['999',404,$table==='infante'?'Infante no encontrado.':'Tutor no encontrado.']] as [$id,$code,$body]) {
            stable($action . ' GET identifier',$path . '?id=' . $id,$director,null,[$code,'',$body]);
            stable($action . ' POST identifier',$path,$director,array_replace($post,['id'=>$id]),[$code,'',$body]);
        }
        stable($action . ' audit rollback',$path,$director,array_replace($post,['nombre'=>'ROLLBACK_SENTINEL']),[503,'','Servicio temporalmente no disponible. Intentá nuevamente más tarde.']);
        // Infant editing uses the active account role; tutor editing also requires an active director volunteer.
        foreach (['admin','inactive'] as $actor) {
            if ($table === 'infante') {
                $actorHtml = readPage($path . '?id=1',${$actor},[htmlspecialchars($post['nombre'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')],$action . ' active director account ' . $actor);
                if (!preg_match('/name="csrf" value="([^"]+)"/', $actorHtml, $actorCsrf)) throw new RuntimeException('Actor edit CSRF unavailable.');
                stable($action . ' active director no-op ' . $actor,$path,${$actor},array_replace($post,['csrf'=>$actorCsrf[1]]),[303,$redirect,'']);
            } else {
                stable($action . ' ' . $actor . ' GET',$path . '?id=1',${$actor},null,[403,'','Solo la Directora activa puede modificar tutores.']);
                stable($action . ' ' . $actor . ' POST',$path,${$actor},$post,[403,'','Solo la Directora activa puede modificar tutores.']);
            }
        }
        foreach (['guest','aux'] as $actor) {
            $expectedGet = $actor==='guest' ? [303,'/login?next=' . rawurlencode($path . '?id=1'),''] : [403,'','Acceso denegado.'];
            $expectedPost = $actor==='guest' ? [303,'/login',''] : [403,'','Acceso denegado.'];
            stable($action . ' ' . $actor . ' GET',$path . '?id=1',${$actor},null,$expectedGet);
            stable($action . ' ' . $actor . ' POST',$path,${$actor},$post,$expectedPost);
        }
    }
    readPage('/infantes/legajo?id=1',$director,['Nuevo &lt;b&gt;','Synthetic, Otra','00222222','Barrio B','Sala Synthetic','Turno Mañana','Synthetic, Aux','CLINICAL_DIAGNOSIS','SYNTHETIC_VACCINE','Menu seguro'],'CU25 dossier complete preserved');
    readPage('/infantes/legajo?id=2',$director,['Synthetic, Sibling','Editada &lt;b&gt;','00111111','Barrio A','Sala Synthetic'],'CU20 shared tutor reaches sibling without changing sibling');
    foreach (['/alertas/aptos-vencidos'=>'Solo la Directora activa puede consultar aptos vencidos.','/alertas/asistencia-incompleta'=>'Solo la Directora activa puede consultar omisiones de asistencia.'] as $path=>$denial) {
        $html=readPage($path,$director,$path==='/alertas/aptos-vencidos'?['Synthetic, Nuevo &lt;b&gt;','2000-02-01','Esta consulta no cambia el estado del infante']:['Sala Synthetic','data-iso="2026-01-01"','Mañana','Carga de asistencia incompleta','No se generaron ausencias automáticamente.'],'Director alert listing');
        preg_match('~<tbody>(.*?)</tbody>~s',$html,$rows);
        check(isset($rows[1]) && substr_count($rows[1],'<tr>')===1 && !preg_match('/CLINICAL_|RESOLVED_SENTINEL|Renewed|NoEnrollment|NoCertificate|Inactive|Sibling/', $html),'only eligible pending row; neutral content, no diagnosis or clinical free text');
        readPage($path,$director,[$rows[1] ?? 'MISSING'],'repeat read neither acknowledges alerts nor generates/modifies attendance');
        foreach (['admin','inactive'] as $actor) readPage($path,${$actor},[$rows[1] ?? 'MISSING'],'active director alert listing ' . $actor);
        foreach (['guest','aux'] as $actor) stable('alert denial ' . $actor,$path,${$actor},null,$actor==='guest'?[303,'/login?next=' . rawurlencode($path),'']:[403,'','Acceso denegado.']);
    }
    // EBY listing only: real public route/controller/model/view; no insurance writes or generation.
    $insuranceHtml = readPage('/seguros',$director,[
        'EBY &lt;policy&gt; &amp; &quot;Synthetic&quot;',
        'Company &lt;EBY&gt; &amp; &quot;Synthetic&quot;',
        'Edificio EBY', 'data-iso="2026-01-01"', 'data-iso="2999-01-01"'
    ],'Director EBY escaped policy/company and coverage listing');
    preg_match('~<tbody\b[^>]*>(.*?)</tbody>~s',$insuranceHtml,$insuranceRows);
    check(isset($insuranceRows[1]) && substr_count($insuranceRows[1],'<tr>')===1
        && !str_contains($insuranceHtml,'EBY <policy>') && !str_contains($insuranceHtml,'Company <EBY>'),
        'EBY exactly one synthetic policy row; raw policy/company markup absent');
    stable('EBY wrong-role denial','/seguros',$aux,null,[403,'','Acceso denegado.']);
    // Inactive web account: real login is rejected without audit/counter writes.
    $disabled=[]; $r=request('/login',$disabled); preg_match('/name="csrf" value="([^"]+)"/',$r[2],$m);
    $before=state(); $r=request('/login',$disabled,['csrf'=>$m[1],'username'=>'synthetic-5','password'=>'Synthetic-only-acceptance!']);
    check($r[0]===422 && $r[1]==='' && str_contains($r[2],'Credenciales inválidas.') && state()===$before,'inactive account login rejected without stored effects');
    // Existing authenticated account deactivated after login: real middleware invalidates it.
    $db->exec('UPDATE usuario SET activo=0 WHERE id_usuario=1');
    foreach (['/tutores/editar?id=1','/infantes/editar?id=1','/alertas/aptos-vencidos','/alertas/asistencia-incompleta'] as $path) stable('inactive web session',$path,$director,null,[303,'/login?next=' . rawurlencode($path),'']);
    check(file_get_contents($dir . '/stdout')==='', 'server stdout exactly empty');
    $log=file_get_contents($dir . '/application.log');
    $lines=array_values(array_filter(preg_split('/\r?\n/',trim($log))));
    check(count($lines)===2 && count(array_filter($lines,static fn($line)=>str_contains($line,'SGIEL: request failed (PDOException):') && str_contains($line,'synthetic audit rejection')))===2,'application diagnostics only two intended audit failures');
    $transport=true;
    foreach (preg_split('/\r?\n/',trim(file_get_contents($dir . '/stderr'))) as $line) if (!preg_match('/^\[[^\]]+\] (PHP [0-9.]+ Development Server \(http:\/\/127\.0\.0\.1:[0-9]+\) started|127\.0\.0\.1:[0-9]+ (Accepted|Closing|Closed without sending a request; it was probably just an unused speculative preconnection))$/D',$line)) $transport=false;
    check($transport,'server stderr only recognized transport lines');
} catch (Throwable $error) { check(false,get_class($error) . ': ' . $error->getMessage()); }
finally {
    $stopped=true;
    if (is_resource($process)) {
        proc_terminate($process);
        for ($i=0;$i<80;$i++) { if (!proc_get_status($process)['running']) break; usleep(10000); }
        $stopped=!proc_get_status($process)['running'];
        foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
        proc_close($process);
    }
    $probe=$address===''?false:@stream_socket_client('tcp://' . $address,$errno,$error,0.05);
    $closed=!$probe; if ($probe) fclose($probe);
    $db=null;
    if (is_dir($dir)) {
        foreach (scandir($dir) as $entry) if ($entry!=='.' && $entry!=='..' && is_file($dir . '/' . $entry)) unlink($dir . '/' . $entry);
        rmdir($dir);
    }
    check($stopped && $closed && !file_exists($dir),'cleanup server stopped/socket closed/temp removed: ' . $dir);
}
echo "CHECKS=$checks FAILURES=$failures REQUESTS=$requests BUDGET=260\n";
exit($failures ? 1 : 0);
