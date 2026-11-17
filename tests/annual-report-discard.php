<?php
declare(strict_types=1);
// Isolated public controller/model checks: no bootstrap, network or disk fixture.
$root = dirname(__DIR__);
foreach (['AnnualReportAI','DirectorPolicy','Usuario','ParametroSistema'] as $class) require $root . '/models/' . $class . '.php';
require $root . '/controllers/AnnualReportController.php';
final class TestRedirect extends RuntimeException {}
function redirectTo(string $path): never { throw new TestRedirect($path); }
function validCsrf(): bool { return isset($_POST['csrf']) && is_string($_POST['csrf']) && hash_equals('fixture-token', $_POST['csrf']); }
function fixture(): PDO {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
        CREATE TABLE memoria_anual_ia (id_memoria INTEGER PRIMARY KEY AUTOINCREMENT, anio_ejercicio INTEGER, prompt_metricas_anonimas TEXT, borrador_generado_ollama TEXT, texto_final_editado TEXT, estado_documento TEXT, declaracion_revision_humana INTEGER, aprobado_por_directora INTEGER, fecha_hora_aprobacion TEXT, ruta_memoria_pdf TEXT, fecha_hora_descarte TEXT, descartado_por_directora INTEGER, motivo_descarte TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
        INSERT INTO rol VALUES (1,'Directora'),(2,'Personal Pedagogico'),(3,'SuperAdmin');
        INSERT INTO usuario VALUES (1,1,1),(2,2,1),(3,1,0),(4,3,1),(5,1,1);
        INSERT INTO personal_voluntario VALUES (1,1,'Directora',1),(2,2,'Auxiliar',1),(3,3,'Directora',1),(4,4,'Auxiliar',1),(5,5,'Directora',0);
        INSERT INTO memoria_anual_ia VALUES (7,2026,'prompt original','borrador original','edición conservada','Borrador Preliminar',0,42,'2025-01-01','ruta original',NULL,NULL,NULL)");
    return $db;
}
function snapshot(PDO $db): string {
    $data = [];
    foreach (['rol','usuario','personal_voluntario','memoria_anual_ia','log_auditoria','sqlite_sequence'] as $table) $data[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
    return serialize($data);
}
function token(PDO $db): string { return hash('sha256', json_encode((new AnnualReportAI($db))->getReport(2026), JSON_THROW_ON_ERROR)); }
$checks = 0;
function check(bool $ok, string $label): void { global $checks; ++$checks; if (!$ok) throw new RuntimeException($label); }
function post(PDO $db, array $changes = [], int $actor = 1): array {
    $_SESSION = [];
    $_POST = array_replace(['csrf'=>'fixture-token','anio'=>'2026','id_memoria'=>'7','snapshot'=>token($db),'motivo'=>'  Revisión pendiente  '], $changes);
    http_response_code(200); ob_start(); $location = '';
    try { (new AnnualReportController(new AnnualReportAI($db), $db))->discard(['id_usuario'=>$actor,'role'=>'SuperAdmin']); }
    catch (TestRedirect $e) { $location = $e->getMessage(); }
    $body = ob_get_clean();
    return [http_response_code(), $body, $location, $_SESSION];
}
try {
    // First RED must exercise the actual missing public method.
    $db = fixture(); $before = (new AnnualReportAI($db))->getReport(2026);
    [$code,$body,$loc,$session] = post($db);
    check($code === 200 && $body === '' && $loc === '/memoria-anual?anio=2026' && $session === ['rep_success'=>'Borrador de memoria anual 2026 descartado.'], 'success response');
    $after = (new AnnualReportAI($db))->getReport(2026);
    check($after['estado_documento'] === 'Descartado' && $after['motivo_descarte'] === 'Revisión pendiente' && (int)$after['descartado_por_directora'] === 1 && (bool)preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $after['fecha_hora_descarte']), 'discard metadata');
    foreach (['estado_documento','motivo_descarte','descartado_por_directora','fecha_hora_descarte'] as $key) unset($before[$key],$after[$key]);
    check($before === $after, 'all original text and approval metadata preserved');
    $audit = $db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC);
    check(count($audit) === 1 && (int)$audit[0]['id_usuario'] === 1 && (int)$audit[0]['id_registro_afectado'] === 7 && $audit[0]['accion'] === 'Descartar Memoria Anual', 'one audit for exact record');
    $cases = [
        [['csrf'=>'bad'],1,403,'Solicitud inválida.',null],
        [['motivo'=>'  '],1,200,'','El motivo debe contener entre 1 y 255 caracteres.'],
        [['motivo'=>null],1,200,'','El motivo debe contener entre 1 y 255 caracteres.'],
        [['motivo'=>str_repeat('á',256)],1,200,'','El motivo debe contener entre 1 y 255 caracteres.'],
        [['motivo'=>[]],1,200,'','El motivo debe contener entre 1 y 255 caracteres.'],
        [['id_memoria'=>'999'],1,200,'','El borrador cambió o no está disponible para descarte.'],
        [['snapshot'=>'obsolete'],1,200,'','El borrador cambió o no está disponible para descarte.'],
    ];
    foreach ([0,2,3,4,5] as $actor) $cases[] = [[], $actor, 200, '', 'Solo Dirección activa puede descartar borradores.'];
    foreach ($cases as [$changes,$actor,$expected,$output,$error]) {
        $db = fixture(); $before = snapshot($db); [$code,$body,$loc,$session] = post($db,$changes,$actor);
        check($code === $expected && $body === $output && $loc === ($expected === 403 ? '' : '/memoria-anual?anio=2026') && $session === ($error === null ? [] : ['rep_error'=>$error]), 'exact rejection response');
        check(snapshot($db) === $before && !$db->inTransaction(), 'rejection preserves every row and counter');
    }
    foreach (['Aprobado Oficial','Descartado','En Cola Asincrona'] as $state) {
        $db = fixture(); $q=$db->prepare('UPDATE memoria_anual_ia SET estado_documento = ?'); $q->execute([$state]);
        $before=snapshot($db); $r=post($db);
        check($r === [200,'','/memoria-anual?anio=2026',['rep_error'=>'El borrador cambió o no está disponible para descarte.']] && snapshot($db)===$before, 'non-draft unchanged: '.$state);
    }
    $db=fixture(); post($db); $before=snapshot($db); $r=post($db);
    check(isset($r[3]['rep_error']) && snapshot($db)===$before, 'duplicate has no audit or data changes');
    $db=fixture(); $db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'fixture audit failure'); END");
    $before=snapshot($db); $r=post($db);
    check($r === [200,'','/memoria-anual?anio=2026',['rep_error'=>'No se pudo descartar el borrador. Intentá nuevamente.']] && snapshot($db)===$before && !$db->inTransaction(), 'audit failure rolls back metadata, state and counters');
    $db=fixture(); $r=post($db,['motivo'=>str_repeat('á',255)]);
    check(isset($r[3]['rep_success']) && (new AnnualReportAI($db))->getReport(2026)['motivo_descarte']===str_repeat('á',255), '255-character boundary accepted');
    // Simulate compare-and-swap losing its target, even after the locked read.
    $db=fixture(); $db->exec("CREATE TRIGGER lose_cas BEFORE UPDATE ON memoria_anual_ia BEGIN SELECT RAISE(IGNORE); END");
    $before=snapshot($db); $r=post($db);
    check(isset($r[3]['rep_error']) && snapshot($db)===$before, 'zero-row CAS does not audit');
    $db=fixture(); post($db); $before=snapshot($db); $model=new AnnualReportAI($db);
    foreach (['approve','generate'] as $action) {
        try {
            if ($action==='approve') $model->approve(2026,'replacement',1,true);
            else $model->generateDraftWithOllama(2026);
            throw new RuntimeException('discarded history unexpectedly replaced');
        } catch (DomainException $e) { check($e->getMessage()==='La memoria descartada se conserva; no puede regenerarse ni aprobarse.', 'history guard exact error'); }
        check(snapshot($db)===$before && !$db->inTransaction(), 'history and audit protected: '.$action);
    }
    $db=fixture(); $model=new AnnualReportAI($db);
    try { $model->approve(2026,'final',1,false); throw new RuntimeException('missing declaration accepted'); }
    catch (InvalidArgumentException $e) { check($e->getMessage()==='Debés confirmar la declaración jurada de validación humana antes de aprobar la memoria.', 'prior declaration guard'); }
    $model->approve(2026,'final',1,true);
    check($model->getReport(2026)['estado_documento']==='Aprobado Oficial' && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===1, 'prior approval preserved');
    $db=fixture();
    $db->exec("CREATE TABLE parametro_sistema (id INTEGER, ia_modelo TEXT, ia_timeout_segundos INTEGER, tarifa_hora TEXT);
        INSERT INTO parametro_sistema VALUES (1,'fixture',1,NULL);
        CREATE TABLE matricula (id_infante INTEGER, ciclo_lectivo INTEGER);
        CREATE TABLE jornada (horas_trabajadas REAL, fecha TEXT, estado_jornada TEXT);
        CREATE TABLE orden_comedor (total_presentes INTEGER, raciones_especiales_alergia INTEGER, fecha TEXT)");
    $calls=0;
    $model=new AnnualReportAI($db, function(string $payload, int $timeout) use (&$calls): array { ++$calls; return ['{"response":"synthetic draft"}', '']; });
    check($model->generateDraftWithOllama(2026)==='synthetic draft' && $calls===1 && $model->getReport(2026)['borrador_generado_ollama']==='synthetic draft', 'existing draft regeneration preserved with isolated transport');
    check($model->generateDraftWithOllama(2027)==='synthetic draft' && $calls===2 && $model->getReport(2027)['estado_documento']==='Borrador Preliminar', 'existing new generation preserved');
    // Discard commits while transport is in flight; the subsequent UPDATE must not overwrite it.
    $model=new AnnualReportAI($db, function() use ($db): array { post($db); return ['{"response":"must not persist"}', '']; });
    try { $model->generateDraftWithOllama(2026); throw new RuntimeException('in-flight generation overwrote discard'); }
    catch (DomainException $e) { check($model->getReport(2026)['estado_documento']==='Descartado' && $model->getReport(2026)['borrador_generado_ollama']==='synthetic draft', 'in-flight generation preserves discard'); }
    $routes=require $root.'/config/routes.php';
    check($routes['/memoria-anual/descartar']===['POST'=>['annualReportDiscard',['SuperAdmin']]], 'POST-only public route');
    check(str_contains(file_get_contents($root.'/index.php'), "'annualReportDiscard' => (new AnnualReportController(new AnnualReportAI(\$db), \$db))->discard(\$user)"), 'real index dispatch');
    echo "OK: $checks checks; isolated CU54 public controller/model.\n";
} catch (Throwable $e) { fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n"); exit(1); }
