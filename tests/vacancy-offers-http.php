<?php
declare(strict_types=1);
if (($argv[1] ?? '') === '--integration') {
    $root = dirname(__DIR__);
    $name = 'sgiel_cu23_verify_23fad681c2405fe3';
    $admin = new PDO('mysql:host=127.0.0.1;port=3306;dbname=' . $name . ';charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $triggerCount = $admin->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema=DATABASE() AND trigger_name='fixture_audit_failure'")->fetchColumn();
    if ((int)$triggerCount !== 0) {
        fwrite(STDERR,"Integration preparation blocked: retained fixture_audit_failure prevents legitimate login audit; parent must remove fixture trigger before this one-shot account creation.\n");
        exit(2);
    }
    $username = 'cu23_' . bin2hex(random_bytes(8));
    $password = bin2hex(random_bytes(24));
    $q = $admin->prepare('SELECT COUNT(*) FROM mysql.user WHERE User=? AND Host=?');
    $q->execute([$username,'127.0.0.1']);
    if ((int)$q->fetchColumn() !== 0) throw new RuntimeException('Account collision.');
    $admin->exec('CREATE USER ' . $admin->quote($username) . "@'127.0.0.1' IDENTIFIED BY " . $admin->quote($password));
    $admin->exec('GRANT SELECT,INSERT,UPDATE ON `' . $name . '`.* TO ' . $admin->quote($username) . "@'127.0.0.1'");
    echo 'PARENT_CLEANUP_ACCOUNT ' . $username . "@127.0.0.1 privileges=SELECT,INSERT,UPDATE database=" . $name . "\n";
    $admin->exec("INSERT INTO usuario (id_rol,username,email,password_hash) VALUES (1,'fixture-login','fixture-login@example.invalid','unused')");
    $id = (int)$admin->lastInsertId();
    $loginPassword = bin2hex(random_bytes(18));
    $admin->prepare('UPDATE usuario SET password_hash=? WHERE id_usuario=?')->execute([password_hash($loginPassword,PASSWORD_DEFAULT),$id]);
    $admin->prepare("INSERT INTO personal_voluntario (id_usuario,dni,nombre,apellido,telefono_whatsapp,funcion_operativa,pin_fichaje) VALUES (?,'101','Fixture','Login','0','Directora','unused')")->execute([$id]);
    $env = ['PATH'=>getenv('PATH') ?: '', 'SYSTEMROOT'=>getenv('SYSTEMROOT') ?: '', 'TEMP'=>sys_get_temp_dir(), 'TMP'=>sys_get_temp_dir(),
        'SGIEL_DB_HOST'=>'127.0.0.1','SGIEL_DB_PORT'=>'3306','SGIEL_DB_NAME'=>$name,'SGIEL_DB_USER'=>$username,'SGIEL_DB_PASSWORD'=>$password];
    $socket = stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
    $address = stream_socket_get_name($socket,false); fclose($socket);
    $process = proc_open([PHP_BINARY,'-S',$address,$root . '/index.php'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,$root,$env);
    $request = static function (string $path, ?array $post = null) use ($address): array {
        static $cookies = [];
        $curl = curl_init('http://' . $address . $path);
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>5,CURLOPT_HEADER=>true,CURLOPT_COOKIE=>implode('; ',$cookies)]);
        if ($post !== null) curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($post));
        $response = curl_exec($curl); $code = curl_getinfo($curl,CURLINFO_HTTP_CODE); $size = curl_getinfo($curl,CURLINFO_HEADER_SIZE);
        $headers = substr($response,0,$size);
        if (preg_match_all('/^Set-Cookie: ([^;\r\n]+)/mi',$headers,$matches)) foreach ($matches[1] as $cookie) { $key = explode('=',$cookie,2)[0]; $cookies[$key]=$cookie; }
        return [$code,substr($response,$size),$headers];
    };
    $assert = static function (bool $ok,string $label): void { if (!$ok) throw new RuntimeException('FAIL ' . $label); echo 'PASS ' . $label . "\n"; };
    try {
        for ($i=0;$i<100;$i++) { $probe=@stream_socket_client('tcp://' . $address,$errno,$error,0.05); if ($probe) { fclose($probe); break; } usleep(10000); }
        [$code,$body,$headers] = $request('/infantes/espera');
        $assert($code===303 && str_contains($headers,'Location: /login'),'real index guest redirected');
        [$code,$body] = $request('/login');
        $assert($code===200 && preg_match('/name="csrf" value="([a-f0-9]+)"/',$body,$match)===1,'real login CSRF form');
        [$code,$body] = $request('/login',['csrf'=>$match[1],'username'=>'fixture-login','password'=>$loginPassword]);
        $assert($code===303 && $body==='','real login accepted');
        [$code,$body] = $request('/infantes/espera');
        $assert($code===200 && preg_match('/name="csrf" value="([a-f0-9]+)"/',$body,$match)===1,'real authenticated waitlist');
        [$code,$body] = $request('/infantes/espera/aceptar',['csrf'=>'invalid','id_espera'=>2,'id_espacio'=>1]);
        $assert($code===403 && $body==='Solicitud inválida.','real index rejects CSRF');
        [$code,$body] = $request('/infantes/espera/aceptar',['csrf'=>$match[1],'id_espera'=>2,'id_espacio'=>1]);
        $assert($code===200 && $body==='Vacante aceptada. Pendiente de matrícula.','real index acceptance');
        [$code,$body] = $request('/infantes/espera/rechazar',['csrf'=>$match[1],'id_espera'=>2,'id_espacio'=>1]);
        $assert($code===409 && $body==='La oferta ya fue resuelta.','real index opposite decision unchanged');
        $admin->prepare("UPDATE personal_voluntario SET activo=0 WHERE id_usuario=?")->execute([$id]);
        [$code,$body] = $request('/infantes/espera/rechazar',['csrf'=>$match[1],'id_espera'=>2,'id_espacio'=>1]);
        $assert($code===403 && $body==='Acceso denegado.','real index inactive operational director denied');
    } finally {
        proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process);
        unset($password,$loginPassword,$env);
        echo 'PARENT_CLEANUP_DATABASE ' . $name . "\n";
    }
    exit;
}
require __DIR__ . '/fixtures/vacancy-offers-router.php';
function assertion(bool $ok, string $label): void { if (!$ok) throw new RuntimeException('FAIL ' . $label); echo "PASS $label\n"; }
$dir = sys_get_temp_dir() . '/sgiel-offers-' . bin2hex(random_bytes(8));
mkdir($dir);
$db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
offerFixture($db);
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
$address = stream_socket_get_name($socket, false); fclose($socket);
$env = getenv(); $env['VACANCY_FIXTURE_DB'] = $dir . '/fixture.sqlite';
$process = proc_open([PHP_BINARY, '-S', $address, __DIR__ . '/fixtures/vacancy-offers-router.php'], [['pipe','r'], ['file',$dir . '/stdout','a'], ['file',$dir . '/stderr','a']], $pipes, dirname(__DIR__), $env);
function requestOffer(string $action, array $post = [], int $actor = 1, string $method = 'POST'): array {
    global $address;
    $curl = curl_init('http://' . $address . '/infantes/espera/' . $action);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => ['X-Actor: ' . $actor], CURLOPT_TIMEOUT => 5]);
    if ($method === 'POST') curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    $body = curl_exec($curl); $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    return [$code, $body];
}
function state(): array {
    global $db;
    $result = [];
    foreach (['lista_espera','espacio_formativo','matricula','infante','tutor_responsable','log_auditoria'] as $table) $result[$table] = $db->query('SELECT * FROM ' . $table)->fetchAll(PDO::FETCH_ASSOC);
    return $result;
}
function unchanged(string $action, array $post, int $actor, int $code, string $body, string $label, string $method = 'POST'): void {
    $before = state(); $response = requestOffer($action, $post, $actor, $method);
    assertion($response === [$code, $body] && state() === $before, $label);
}
try {
    for ($i=0; $i<100; $i++) { $probe = @stream_socket_client('tcp://' . $address, $errno, $error, 0.05); if ($probe) { fclose($probe); break; } usleep(20000); }
    $post = ['csrf'=>'fixture-csrf','id_espera'=>1,'id_espacio'=>1];
    assertion(requestOffer('aceptar', $post) === [200, 'Vacante aceptada. Pendiente de matrícula.'], 'public acceptance');
    $accepted = state();
    assertion($accepted['lista_espera'][0]['estado_espera'] === 'Confirmada' && $accepted['espacio_formativo'][0]['cupo_disponible'] === 2 && count($accepted['matricula']) === 1 && count($accepted['log_auditoria']) === 1, 'accept reserves without enrolling or decrementing');
    unchanged('aceptar',$post,1,200,'Vacante aceptada. Pendiente de matrícula.','repeated accept is unchanged');
    unchanged('rechazar',$post,1,409,'La oferta ya fue resuelta.','opposite response unchanged');
    foreach ([2,3,99] as $actor) unchanged('rechazar',$post,$actor,403,'Acceso denegado.','inactive/non-director denied ' . $actor);
    unchanged('rechazar',array_replace($post,['csrf'=>'wrong']),1,403,'Solicitud inválida.','CSRF unchanged');
    unchanged('rechazar',array_replace($post,['id_espacio'=>2]),1,404,'Oferta no encontrada.','foreign space unchanged');
    unchanged('rechazar',array_replace($post,['id_espera'=>999]),1,404,'Oferta no encontrada.','missing unchanged');
    unchanged('aceptar',['csrf'=>'fixture-csrf','id_espera'=>4,'id_espacio'=>2],1,409,'La oferta ha vencido.','expired unchanged');
    unchanged('rechazar',['csrf'=>'fixture-csrf','id_espera'=>4,'id_espacio'=>2],1,409,'La oferta ha vencido.','expired rejection leaves queue and audit unchanged');
    unchanged('aceptar',$post,1,405,'Método no permitido.','GET forbidden','GET');
    unchanged('aceptar',array_replace($post,['id_espera'=>['1']]),1,422,'Oferta inválida.','array rejected unchanged');
    $db->exec("UPDATE lista_espera SET estado_espera='Vacante Notificada' WHERE id_espera=1; CREATE TRIGGER audit_failure BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit failure'); END");
    unchanged('rechazar',$post,1,500,'No se pudo registrar la respuesta.','audit rollback');
    $db->exec('DROP TRIGGER audit_failure');
    $rejectionStarted = new DateTimeImmutable();
    assertion(requestOffer('rechazar',$post) === [200,'Vacante rechazada.'], 'public rejection');
    $cascade = state();
    $promoted = $cascade['lista_espera'][1];
    $notified = new DateTimeImmutable($promoted['fecha_hora_notificacion'] ?? '1900-01-01');
    assertion($promoted['id_espera'] === 2 && $promoted['estado_espera'] === 'Vacante Notificada'
        && $notified->getTimestamp() >= $rejectionStarted->getTimestamp()
        && $notified->getTimestamp() <= time()
        && $promoted['fecha_hora_vencimiento'] === $notified->modify('+72 hours')->format('Y-m-d H:i:s')
        && preg_match('/^[a-f0-9]{32}$/D',$promoted['token_confirmacion_tutor'] ?? '') === 1
        && $cascade['lista_espera'][2]['estado_espera'] === 'En Cola FIFO'
        && $cascade['espacio_formativo'][0]['cupo_disponible'] === 2
        && count(array_filter($cascade['log_auditoria'],static fn(array $row): bool => $row['accion'] === 'Rechazar Vacante')) === 1,
        'rejection promotes next FIFO with fresh deadline/token and one audit without physical decrement');
    unchanged('rechazar',$post,1,200,'Vacante rechazada.','repeated rejection unchanged');
    $db->exec("UPDATE lista_espera SET estado_espera='Vacante Notificada' WHERE id_espera=1; CREATE TRIGGER promotion_failure BEFORE UPDATE ON lista_espera WHEN NEW.estado_espera='Vacante Notificada' BEGIN SELECT RAISE(ABORT,'promotion failure'); END");
    unchanged('rechazar',$post,1,500,'No se pudo registrar la respuesta.','promotion failure rolls back rejection and audit');
    $db->exec("DROP TRIGGER promotion_failure; UPDATE lista_espera SET estado_espera='Rechazada' WHERE id_espera=1");
    $s = state();
    assertion($s['lista_espera'][0]['estado_espera'] === 'Rechazada' && $s['espacio_formativo'][0]['cupo_disponible'] === 2 && count($s['log_auditoria']) === 2, 'rejection capacity and single audit');
    assertion(!str_contains(json_encode($s['log_auditoria']), 'private-token'), 'audit excludes token');
    // Reset the promoted row only to isolate the existing capacity/FIFO scenarios below.
    $db->exec("UPDATE lista_espera SET estado_espera='En Cola FIFO',fecha_hora_notificacion=NULL,fecha_hora_vencimiento=NULL,token_confirmacion_tutor=NULL WHERE id_espera=2; UPDATE espacio_formativo SET cupo_disponible=0 WHERE id_espacio=1; UPDATE lista_espera SET estado_espera='Vacante Notificada' WHERE id_espera=1");
    unchanged('aceptar',$post,1,409,'Sin cupo disponible para confirmar la oferta.','overcapacity unchanged');
    $enqueue = ['csrf'=>'fixture-csrf','dni_infante'=>'00000004','nombre_infante'=>'Dani','apellido_infante'=>'Cuatro','fecha_nacimiento'=>'2020-01-01','dni_tutor'=>'00000010','id_espacio'=>2];
    unchanged('encolar',$enqueue,2,403,'Acceso denegado.','enqueue active director required');
    unchanged('encolar',$enqueue,1,409,'El infante ya posee una matrícula vigente para esta salita.','already enrolled unchanged');
    $registry = new InfantRegistry($db);
    $db->exec("INSERT INTO lista_espera (id_espera,id_infante,id_espacio_solicitado,estado_espera,fecha_hora_inscripcion) VALUES (10,2,1,'En Cola FIFO','2019-01-01 00:00:00'),(9,3,1,'En Cola FIFO','2019-01-01 00:00:00')");
    assertion(array_column($registry->listWaitlist(1),'id_espera') === [9,10,2,3], 'waitlist timestamp then id');
    $db->beginTransaction();
    assertion((new VacancyReservations($db))->promoteAvailable(1) === [], 'zero capacity never promotes');
    $db->commit();
    $db->exec("UPDATE lista_espera SET estado_espera='Rechazada' WHERE id_espera=1; UPDATE espacio_formativo SET cupo_disponible=1 WHERE id_espacio=1");
    $db->beginTransaction();
    assertion((new VacancyReservations($db))->promoteAvailable(1) === [9], 'promotion FIFO tie and capacity');
    $db->commit();
    $db->exec("INSERT INTO lista_espera (id_espera,id_infante,id_espacio_solicitado,estado_espera,fecha_hora_inscripcion) VALUES (11,4,2,'En Cola FIFO','2018-01-01 00:00:00'); UPDATE espacio_formativo SET cupo_disponible=1 WHERE id_espacio=2");
    $db->beginTransaction();
    assertion((new VacancyReservations($db))->promoteAvailable(2) === [], 'already enrolled queue row is not offered');
    $db->commit();
    $db->exec("UPDATE lista_espera SET estado_espera='Vacante Notificada', fecha_hora_notificacion='2026-01-01 00:00:00', fecha_hora_vencimiento='2026-01-04 00:00:00' WHERE id_espera=1; UPDATE parametro_sistema SET vacante_horas=1; UPDATE espacio_formativo SET cupo_disponible=2 WHERE id_espacio=1");
    $before = state();
    try { (new VacancyReservations($db))->respond(1,1,2,true); throw new RuntimeException('Unauthorized model accepted'); }
    catch (UnexpectedValueException $e) { assertion($e->getMessage() === 'Acceso denegado.' && state() === $before, 'model denies non-director atomically'); }
    $db->beginTransaction();
    $beforeBoundary = new VacancyReservations($db,new DateTimeImmutable('2026-01-03 23:59:59'));
    $atBoundary = new VacancyReservations($db,new DateTimeImmutable('2026-01-04 00:00:00'));
    assertion(in_array(1,array_column($beforeBoundary->offers(1),'id_espera')) && !in_array(1,array_column($atBoundary->offers(1),'id_espera')), 'explicit expiry exact boundary survives changed hours');
    $db->rollBack();
    $beforeBoundary = null; $atBoundary = null;
    $before = state();
    try { (new VacancyReservations($db,new DateTimeImmutable('2026-01-04 00:00:00')))->respond(1,1,1,true); throw new RuntimeException('Expired model accepted'); }
    catch (DomainException $e) { assertion($e->getMessage() === 'La oferta ha vencido.' && state() === $before, 'exact expired accept unchanged'); }
    assertion(!str_contains(json_encode((new VacancyReservations($db))->listPending()),'private-token'), 'public offer read excludes token');
    $db->exec("UPDATE lista_espera SET fecha_hora_vencimiento='2099-01-01 00:00:00' WHERE id_espera=1; CREATE TRIGGER audit_failure BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit failure'); END");
    unchanged('aceptar',$post,1,500,'No se pudo registrar la respuesta.','accept audit rollback');
    $db->exec('DROP TRIGGER audit_failure');
    assertion(requestOffer('aceptar',$post) === [200,'Vacante aceptada. Pendiente de matrícula.'], 'accept before matriculation');
    $matriculation = new InfantMatriculation($db);
    assertion($matriculation->matriculate(1,1,2026,1)>0 && state()['espacio_formativo'][0]['cupo_disponible'] === 1, 'confirmed owner enrollment consumes physical seat once');
    $matriculation = null;
    $db->exec("UPDATE espacio_formativo SET cupo_disponible=0 WHERE id_espacio=2");
    $enqueue['dni_infante']='00000003'; $enqueue['nombre_infante']='Ceci'; $enqueue['apellido_infante']='Tres';
    assertion(requestOffer('encolar',$enqueue) === [303,''], 'ordinary enqueue preserved');
    unchanged('encolar',$enqueue,1,409,'El aspirante ya se encuentra registrado en la lista de espera para esta salita.','duplicate enqueue preserved');
    $before = state();
    [$code,$html] = requestOffer('',[],1,'GET');
    assertion($code === 404 && state() === $before, 'unregistered trailing-slash route unchanged');
    $curl = curl_init('http://' . $address . '/infantes/espera');
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['X-Actor: 1'],CURLOPT_TIMEOUT=>5]);
    $html = curl_exec($curl);
    assertion(curl_getinfo($curl,CURLINFO_HTTP_CODE) === 200 && state() === $before, 'waitlist view read-only');
    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xpath = new DOMXPath($document);
    foreach (['aceptar','rechazar'] as $action) {
        $forms = $xpath->query('//form[@action="/infantes/espera/' . $action . '"]');
        assertion($forms->length > 0, 'view contains ' . $action . ' action');
        foreach ($forms as $form) {
            assertion(strtolower($form->getAttribute('method')) === 'post'
                && $xpath->query('.//input[@name="csrf" and @value="fixture-csrf"]',$form)->length === 1
                && $xpath->query('.//input[@name="id_espera"]',$form)->length === 1
                && $xpath->query('.//input[@name="id_espacio"]',$form)->length === 1,
                'view POST identifiers and CSRF ' . $action);
        }
    }
    assertion(!str_contains($html,'private-token') && !str_contains($html,'expired-token') && !str_contains($html,'token_confirmacion_tutor'), 'view excludes token fields and values');
    $dispatcher = file_get_contents(dirname(__DIR__) . '/index.php');
    foreach (['infantOfferAccept'=>'true','infantOfferReject'=>'false'] as $action=>$flag) {
        assertion(str_contains($dispatcher,"'" . $action . "' => (new InfantController(new InfantRegistry(\$db), \$db))->respondOffer(\$user, " . $flag . "),"), 'production dispatcher maps ' . $action);
    }
    // Dedicated cascade with an older enrolled row and timestamp/ID ties.
    $db->exec("UPDATE espacio_formativo SET cupo_disponible=1 WHERE id_espacio=2;
        UPDATE lista_espera SET estado_espera='Vacante Notificada',fecha_hora_notificacion='2026-01-01 00:00:00',fecha_hora_vencimiento='2099-01-01 00:00:00' WHERE id_espera=4;
        UPDATE lista_espera SET estado_espera='Rechazada' WHERE id_espacio_solicitado=2 AND id_espera<>4;
        UPDATE lista_espera SET estado_espera='En Cola FIFO' WHERE id_espera=11;
        INSERT INTO lista_espera (id_espera,id_infante,id_espacio_solicitado,estado_espera,fecha_hora_inscripcion)
        VALUES (21,2,2,'En Cola FIFO','2020-01-01 00:00:00'),(20,3,2,'En Cola FIFO','2020-01-01 00:00:00');
        UPDATE matricula SET estado_matricula='Inactiva' WHERE id_infante=4");
    // Offer owner is not enrolled; the oldest queue row refers to enrolled infant 1.
    $db->exec("UPDATE lista_espera SET id_infante=1 WHERE id_espera=11; INSERT INTO matricula (id_infante,id_espacio,ciclo_lectivo,estado_matricula) VALUES (1,2,2027,'Vigente')");
    $cascadePost = ['csrf'=>'fixture-csrf','id_espera'=>4,'id_espacio'=>2];
    $beforeCascade = state();
    assertion(requestOffer('rechazar',$cascadePost) === [200,'Vacante rechazada.'], 'cascade rejection public response');
    $afterCascade = state();
    $byId = array_column($afterCascade['lista_espera'],null,'id_espera');
    assertion($byId[11]['estado_espera'] === 'En Cola FIFO'
        && $byId[20]['estado_espera'] === 'Vacante Notificada'
        && $byId[21]['estado_espera'] === 'En Cola FIFO'
        && $afterCascade['espacio_formativo'] === $beforeCascade['espacio_formativo']
        && count($afterCascade['log_auditoria']) === count($beforeCascade['log_auditoria'])+1,
        'cascade skips enrolled row and promotes timestamp then lowest ID');
    unchanged('rechazar',$cascadePost,1,200,'Vacante rechazada.','cascade repeated rejection does not promote twice');
    unchanged('rechazar',['csrf'=>'fixture-csrf','id_espera'=>1,'id_espacio'=>1],1,409,'La oferta ya fue resuelta.','confirmed rejection still unchanged');
    echo "CHECKS 52\n";
} finally {
    proc_terminate($process); proc_close($process);
    foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
    $registry = null; $db = null;
    foreach (glob($dir . '/*') as $file) unlink($file);
    rmdir($dir);
}
