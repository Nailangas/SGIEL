<?php
declare(strict_types=1);
/** MySQL runtime contract probe with kiosk regression coverage. php tests/settings-mysql-runtime.php
 * Only NativeMysqlFactory owns MySQL state; no migrations, seeder or live services.
 */
require dirname(__DIR__) . '/lib/Seed/NativeMysqlFactory.php';
foreach (['ParametroSistema','DirectorPolicy','VacancyReservations','LogAuditoria','InfantAttendance'] as $class) {
    require_once dirname(__DIR__) . '/models/' . $class . '.php';
}
require dirname(__DIR__) . '/controllers/AttendanceController.php';
function renderView(string $view, array $data = []): void { $GLOBALS['kitchenRender'] = [$view, $data]; }
$checks = 0;
function check(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    ++$checks; echo "PASS $label\n";
}
function snapshot(PDO $db): array {
    $out = [];
    foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if (!preg_match('/^[a-z_]+$/D', $table)) throw new RuntimeException('Unexpected table.');
        $out[$table] = $db->query("SELECT * FROM `$table` ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    }
    $out['counters'] = $db->query("SELECT TABLE_NAME,AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
    return $out;
}
$exit = 0;
try {
    NativeMysqlFactory::run(function (NativeMysqlFactory $factory): void {
        $db = $factory->connection();
        $server = null; $pipes = []; $address = null;
        try {
            // Small synthetic graph only; canonical schema and its triggers remain unchanged.
            $db->exec("INSERT INTO rol (id_rol,nombre_rol,descripcion) VALUES (1,'SuperAdmin','Synthetic'),(2,'Auxiliar de Sala','Synthetic');
                INSERT INTO usuario (id_usuario,id_rol,username,email,password_hash) VALUES (1,1,'synthetic-director','director@example.invalid','synthetic'),(2,2,'synthetic-aux','aux@example.invalid','synthetic');
                INSERT INTO personal_voluntario (id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje) VALUES (1,'90000001','Synthetic','Director','000','Directora','synthetic');
                INSERT INTO espacio_formativo (id_espacio,nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible) VALUES (1,'Synthetic','Salita Maternal','Manana',3,3);
                INSERT INTO tutor_responsable (id_tutor,dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio) VALUES (1,'90000002','Synthetic','Tutor','Madre','000','Synthetic');
                INSERT INTO infante (id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento,estado_expediente) VALUES (1,1,'90000003','Synthetic','Historical','2020-01-01','Aspirante'),(2,1,'90000004','Synthetic','New','2020-01-01','Aspirante');
                INSERT INTO lista_espera (id_espera,id_infante,id_espacio_solicitado,estado_espera,fecha_hora_notificacion,fecha_hora_vencimiento) VALUES (1,1,1,'Vacante Notificada','2030-01-01 00:00:00','2030-01-04 00:00:00');
                INSERT INTO lista_espera (id_espera,id_infante,id_espacio_solicitado) VALUES (2,2,1);
                INSERT INTO dispositivo_fichaje (id_dispositivo,id_usuario,token_hash,vence_en) VALUES (1,1,REPEAT('a',64),2000000000)");
            $before = snapshot($db);
            $old = (new ParametroSistema($db))->current();
            $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
            if (!$socket) throw new RuntimeException('HTTP bind failed.');
            $address = stream_socket_get_name($socket, false); fclose($socket);
            $port = (string)$db->query('SELECT @@port')->fetchColumn();
            $identity = (string)$db->query('SELECT @@server_id')->fetchColumn();
            $env = NativeMysqlFactory::environment(static fn($key)=>getenv($key));
            $env += ['SETTINGS_FIXTURE_PORT'=>$port, 'SETTINGS_FIXTURE_SERVER'=>$identity];
            $server = proc_open([PHP_BINARY,'-d','display_errors=0','-S',$address,__DIR__ . '/fixtures/settings-mysql-router.php'],
                [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes, dirname(__DIR__), $env, ['bypass_shell'=>true]);
            if (!is_resource($server)) throw new RuntimeException('HTTP spawn failed.');
            fclose($pipes[0]);
            foreach ([1,2] as $i) stream_set_blocking($pipes[$i], false);
            $ready = false;
            for ($i=0; $i<50; ++$i) {
                $probe = @stream_socket_client('tcp://' . $address, $errno, $error, 0.02);
                if ($probe) { fclose($probe); $ready = true; break; }
                usleep(10000);
            }
            check($ready, 'owned loopback HTTP ready');
            $request = static function(array $input, string $actor='director') use ($address): array {
                $ch = curl_init('http://' . $address . '/configuracion');
                curl_setopt_array($ch, [CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($input),CURLOPT_RETURNTRANSFER=>true,
                    CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT_MS=>1500,CURLOPT_CONNECTTIMEOUT_MS=>200,
                    CURLOPT_HTTPHEADER=>['X-Fixture-Actor: ' . $actor]]);
                $raw = curl_exec($ch);
                if ($raw === false) throw new RuntimeException('HTTP transport: ' . curl_error($ch));
                $size = curl_getinfo($ch,CURLINFO_HEADER_SIZE); $status = curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
                preg_match('/^Location: (.+)\r?$/mi',substr($raw,0,$size),$location);
                return [$status,substr($raw,$size),trim($location[1]??'')];
            };
            $input = ['csrf'=>'fixture-csrf','version'=>'1','vacante_horas'=>'120','disponibilidad_horas'=>'12',
                'manana_inicio'=>'','manana_fin'=>'','tarde_inicio'=>'','tarde_fin'=>'','faltas_limite'=>'','tarifa_hora'=>'',
                'alerta_seguro_dias'=>'14','comedor_corte_turno_hora'=>'14:30','kiosco_token_dias'=>'60',
                'ia_modelo'=>'local:model-2','ia_timeout_segundos'=>'90','paginacion_filas'=>'10'];
            $response = $request($input);
            check($response === [303,'','/configuracion'], 'actual dispatcher authorized POST exact redirect ' . json_encode($response));
            $after = snapshot($db);
            $values = ParametroSistema::validate($input);
            $expectedRow = array_replace($before['parametro_sistema'][0],$values,['version'=>2]);
            check($after['parametro_sistema'] === [$expectedRow], 'exact singleton row values version +1');
            $audit = $after['log_auditoria'];
            check(count($audit)===1 && (int)$audit[0]['id_usuario']===1 && $audit[0]['accion']==='Modificar Parametros'
                && $audit[0]['tabla_afectada']==='parametro_sistema' && (int)$audit[0]['id_registro_afectado']===1
                && $audit[0]['ip_origen']==='127.0.0.1' && $audit[0]['detalle_cambio']===json_encode([
                    'antes'=>array_intersect_key($old,$values),'despues'=>$values],JSON_THROW_ON_ERROR), 'one exact actor before/after audit');
            $unrelated = $after; unset($unrelated['parametro_sistema'],$unrelated['log_auditoria'],$unrelated['counters']);
            $expectedUnrelated = $before; unset($expectedUnrelated['parametro_sistema'],$expectedUnrelated['log_auditoria'],$expectedUnrelated['counters']);
            check($unrelated === $expectedUnrelated, 'save preserves every unrelated table including historical deadlines');
            foreach ([[$input,'director',409,'Los parámetros cambiaron. Recargá la página antes de guardar.'],
                [array_replace($input,['version'=>'2']),'aux',403,'Acceso denegado.'],
                [array_replace($input,['version'=>'2','csrf'=>'wrong']),'director',403,'Solicitud inválida.']] as [$data,$actor,$status,$body]) {
                $state = snapshot($db); $response = $request($data,$actor);
                check($response===[$status,$body,''], "$actor HTTP$status exact body " . json_encode($response));
                check(snapshot($db)===$state, "$actor HTTP$status all stored rows and AUTO_INCREMENT counters unchanged");
            }
            $state = snapshot($db);
            check($request(array_replace($input,['version'=>'2']))===[303,'','/configuracion'] && snapshot($db)===$state,
                'preserve normalized no-op version audit counters');
            $vacancy = new VacancyReservations($db,new DateTimeImmutable('2030-01-01 00:00:00'));
            check($vacancy->hours()===120, 'public vacancy consumer reads new hours');
            $db->beginTransaction();
            try { check($vacancy->promoteAvailable(1,1)===[2], 'public vacancy promotion uses updated setting'); $db->commit(); }
            catch (Throwable $e) { $db->rollBack(); throw $e; }
            $deadlines = $db->query('SELECT id_espera,fecha_hora_vencimiento FROM lista_espera ORDER BY id_espera')->fetchAll(PDO::FETCH_ASSOC);
            check($deadlines===[['id_espera'=>1,'fecha_hora_vencimiento'=>'2030-01-04 00:00:00'],['id_espera'=>2,'fecha_hora_vencimiento'=>'2030-01-06 00:00:00']],
                'new real offer gets 120h; historical real deadline stays 72h');
            $historical = new VacancyReservations($db,new DateTimeImmutable('2030-01-04 00:00:00'));
            $db->beginTransaction(); $active = $historical->offers(1); $db->rollBack();
            check(array_map('intval',array_column($active,'id_espera'))===[2], 'historical offer expires at its stored deadline, not recomputed 120h');
            for ($i=0; $i<11; ++$i) $db->exec("INSERT INTO log_auditoria (id_usuario,accion,tabla_afectada,detalle_cambio,ip_origen) VALUES (1,'Synthetic pagination','fixture','Synthetic','127.0.0.1')");
            $history = new LogAuditoria($db); $filters = ['usuario'=>'','accion'=>'','desde'=>'','hasta'=>''];
            $page1 = $history->history($filters,1); $page2 = $history->history($filters,2);
            check($page1['limit']===10 && $page1['total']===12 && count($page1['rows'])===10 && count($page2['rows'])===2
                && !array_intersect(array_column($page1['rows'],'id_log'),array_column($page2['rows'],'id_log')), 'actual audit pagination consumes new limit with distinct pages');
            $state = snapshot($db);
            $kitchenDirector = ['id_usuario'=>1,'role'=>'SuperAdmin','activo'=>1];
            $controller = new AttendanceController(new InfantAttendance($db),$db,fn()=>new DateTimeImmutable('2030-01-01 14:29:59'));
            $_GET=[]; $_SESSION=[]; $controller->kitchen($kitchenDirector);
            check($GLOBALS['kitchenRender'][1]['shift']==='Manana', 'actual comedor consumer before new cutoff');
            (new AttendanceController(new InfantAttendance($db),$db,fn()=>new DateTimeImmutable('2030-01-01 14:30:00')))->kitchen($kitchenDirector);
            check($GLOBALS['kitchenRender'][1]['shift']==='Tarde' && snapshot($db)===$state, 'actual comedor cutoff boundary read-only');
            // Kiosk enable is dispatched by the real public route, not an imitation helper.
            $beforeTerminal = snapshot($db);
            $ch = curl_init('http://' . $address . '/terminal');
            curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>'csrf=fixture-csrf',CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT_MS=>1500,
                CURLOPT_HTTPHEADER=>['X-Forwarded-For: 203.0.113.99']]);
            $start = time(); $raw = curl_exec($ch); $end = time();
            $status = curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
            $size = curl_getinfo($ch,CURLINFO_HEADER_SIZE);
            if ($raw === false) throw new RuntimeException('Kiosk HTTP transport: ' . curl_error($ch));
            $headers = substr($raw,0,$size);
            preg_match('/^Location: (.+)\r?$/mi',$headers,$location);
            check([$status,substr($raw,$size),trim($location[1]??'')]===[303,'','/fichaje?terminal_habilitada=1'],
                'real kiosk enable exact empty redirect; observed HTTP' . $status);
            $afterTerminal = snapshot($db);
            $newToken = array_values(array_filter($afterTerminal['dispositivo_fichaje'],static fn($row)=>(int)$row['id_dispositivo']>1));
            check(count($newToken)===1 && count($afterTerminal['dispositivo_fichaje'])===count($beforeTerminal['dispositivo_fichaje'])+1
                && (int)$newToken[0]['id_usuario']===1, 'real kiosk enable creates exactly one actor-owned device');
            $newAudit = array_slice($afterTerminal['log_auditoria'],count($beforeTerminal['log_auditoria']));
            check(count($newAudit)===1 && (int)$newAudit[0]['id_usuario']===1
                && $newAudit[0]['accion']==='Habilitar Terminal' && $newAudit[0]['tabla_afectada']==='dispositivo_fichaje'
                && (int)$newAudit[0]['id_registro_afectado']===(int)$newToken[0]['id_dispositivo']
                && $newAudit[0]['detalle_cambio']==='Terminal habilitada.' && $newAudit[0]['ip_origen']==='127.0.0.1',
                'one exact specialized kiosk audit uses peer IP and ignores spoofed XFF');
            $prevDevBefore = $beforeTerminal['dispositivo_fichaje'][0];
            $prevDevAfter = $afterTerminal['dispositivo_fichaje'][0];
            check((int)$newToken[0]['vence_en'] >= $start+60*86400 && (int)$newToken[0]['vence_en'] <= $end+60*86400
                && str_contains($headers,'SGIEL_KIOSK=')
                && (int)$prevDevAfter['id_dispositivo'] === (int)$prevDevBefore['id_dispositivo']
                && $prevDevAfter['token_hash'] === $prevDevBefore['token_hash']
                && (int)$prevDevAfter['vence_en'] === (int)$prevDevBefore['vence_en']
                && (int)$prevDevAfter['revocado_en'] >= $start && (int)$prevDevAfter['revocado_en'] <= $end,
                'new kiosk expiry is 60 days; prior device safely revoked with historical expiry intact');
        } finally {
            if (is_resource($server)) {
                if (proc_get_status($server)['running']) proc_terminate($server);
                for ($i=0; $i<100 && proc_get_status($server)['running']; ++$i) usleep(10000);
                $stopped = !proc_get_status($server)['running'];
                $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
                fclose($pipes[1]); fclose($pipes[2]); proc_close($server);
                echo 'HTTP_STDOUT ' . json_encode($out) . "\nHTTP_STDERR " . json_encode($err,JSON_UNESCAPED_UNICODE) . "\n";
                check($stopped, 'owned HTTP process stopped');
                check($out==='' && !preg_match('/PHP (Warning|Fatal|Deprecated|Notice|Parse)|Uncaught|SGIEL: request failed/', $err), 'HTTP no application diagnostics');
            }
        }
    });
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage() . "\n"); $exit=1; }
echo "CHECKS: $checks\nFAILURES: $exit\n";
exit($exit);
