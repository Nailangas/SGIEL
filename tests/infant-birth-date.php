<?php
declare(strict_types=1);
// Synthetic in-memory fixture: no bootstrap, Database configuration, files or network.
require_once dirname(__DIR__) . '/vendor/autoload.php';
ob_start(); // Keep CLI response-code observations independent of progress output.
foreach (['DirectorPolicy','WhatsAppContact','TutorRegistry','InfantMatriculation','InfantRegistry','InfantEditing'] as $class) require_once dirname(__DIR__) . '/models/' . $class . '.php';
foreach (['MatriculationController','InfantController'] as $class) require_once dirname(__DIR__) . '/controllers/' . $class . '.php';
define('BASE_PATH', '');
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'fixture'; }
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === csrfToken(); }
final class FixtureRedirect extends RuntimeException {}
function redirectTo(string $path): never { http_response_code(303); throw new FixtureRedirect($path); }
function renderView(string $view, array $data): void { extract($data, EXTR_SKIP); require dirname(__DIR__) . '/views/' . $view . '.php'; }
final class BirthFixturePDO extends PDO {
    public int $starts = 0;
    public function beginTransaction(): bool { $this->starts++; return parent::beginTransaction(); }
}
function fixture(): BirthFixturePDO {
    $db = new BirthFixturePDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
    INSERT INTO personal_voluntario VALUES(1,1,'Directora',1);
    CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT);
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY AUTOINCREMENT,id_tutor INTEGER,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,estado_expediente TEXT,escuela_contra_turno TEXT);
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,grupo_sanguineo TEXT,factor_rh TEXT,peso_kg REAL,talla_cm REAL,derivacion_caps23 INTEGER,ultima_actualizacion TEXT);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER,activo INTEGER,turno TEXT);
    INSERT INTO espacio_formativo VALUES(1,'Sala sintética',5,0,1,'Manana'),(2,'Sala disponible',5,5,1,'Tarde');
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,fecha_alta TEXT,estado_matricula TEXT);
    CREATE TABLE lista_espera(id_espera INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio_solicitado INTEGER,estado_espera TEXT,fecha_hora_inscripcion TEXT DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);");
    return $db;
}
// Observation endpoint of this isolated fixture, not an alternative production writer.
function observe(PDO $db): array {
    $state = [];
    foreach (['personal_voluntario','tutor_responsable','infante','ficha_medica','espacio_formativo','matricula','lista_espera','log_auditoria','sqlite_sequence'] as $table) $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    return $state;
}
function check(bool $ok, string $label): void {
    $GLOBALS['checks']++;
    if (!$ok) { $GLOBALS['failures']++; echo "FAIL $label\n"; } else echo "PASS $label\n";
}
function submit(PDO $db, string $flow, string $date): array {
    $_SESSION = []; $_POST = ['csrf'=>'fixture','dni'=>'01234567','nombre'=>'Prueba','apellido'=>'Sintética','fecha_nacimiento'=>$date,
        'tutor_dni'=>'07654321','tutor_nombre'=>'Tutor','tutor_apellido'=>'Sintético',
        'tutor_telefono'=>'3764123456','tutor_domicilio'=>'Barrio A-4','tutor_parentesco'=>'Madre',
        'dni_infante'=>'01234567','nombre_infante'=>'Prueba','apellido_infante'=>'Sintética','dni_tutor'=>'07654321',
        'id_espacio'=> $flow === 'waitlist' ? '1' : ''];
    http_response_code(200); $location = ''; ob_start();
    try {
        if ($flow === 'create') (new MatriculationController(new InfantMatriculation($db),$db))->createSubmit(['id_usuario'=>1]);
        else (new InfantController(new InfantRegistry($db),$db))->enqueue(['id_usuario'=>1]);
    } catch (FixtureRedirect $e) { $location = $e->getMessage(); }
    catch (Throwable $e) { echo 'UNEXPECTED ' . get_class($e); }
    return [http_response_code(),ob_get_clean(),$location,$_SESSION];
}
$GLOBALS['checks'] = $GLOBALS['failures'] = 0;
$zone = new DateTimeZone('America/Argentina/Buenos_Aires');
$today = new DateTimeImmutable('today',$zone);
// Deliberately different process timezone: the rule and HTML must still use Buenos Aires.
date_default_timezone_set('Pacific/Kiritimati');
foreach (['create','waitlist'] as $flow) {
    foreach ([$today->modify('+1 day')->format('Y-m-d')=>'La fecha de nacimiento no puede ser futura.',
        '2023-02-29'=>'Fecha de nacimiento inválida.','2024-04-31'=>'Fecha de nacimiento inválida.',
        '2020-2-01'=>'Fecha de nacimiento inválida.','01/02/2020'=>'Fecha de nacimiento inválida.',
        '0000-01-01'=>'Fecha de nacimiento inválida.'] as $date=>$message) {
        $db = fixture(); $before = observe($db); $response = submit($db,$flow,$date);
        $ok = $flow === 'create'
            ? ($response[0] === 303 && $response[1] === '' && $response[2] === '/infantes/alta' && ($response[3]['mat_create_error'] ?? '') === $message)
            : ($response === [422,$message,'',[]]);
        check($ok && observe($db) === $before && $db->starts === 0 && !$db->inTransaction(),$flow . ' rejects ' . $date . ' exact response; all rows audit counters unchanged; no transaction');
    }
    foreach ([$today->format('Y-m-d'),'2020-02-29'] as $date) {
        $db = fixture(); $response = submit($db,$flow,$date); $state = observe($db);
        $expectedLoc = $flow === 'create' ? ['/infantes/legajo?id=1', '/infantes?dni=01234567'] : ['/infantes/espera?id_espacio=1'];
        check($response[0] === 303 && $response[1] === '' && in_array($response[2], $expectedLoc, true)
            && count($state['infante']) === 1 && $state['infante'][0]['fecha_nacimiento'] === $date
            && count($state['tutor_responsable']) === 1 && count($state['log_auditoria']) === 1
            && count($state['ficha_medica']) === ($flow==='create'?1:0) && count($state['lista_espera']) === ($flow==='waitlist'?1:0)
            && count($state['matricula']) === 0 && $state['espacio_formativo'][0]['cupo_disponible'] === 0
            && $db->starts === 1 && !$db->inTransaction(),$flow . ' accepts today/past preserving successful effects ' . $date);
    }
}
// Direct API bypass must enforce the same rule before any transaction/tutor insertion.
foreach (['create','waitlist'] as $flow) {
    $db = fixture(); $before = observe($db); $message = '';
    try {
        $future = $today->modify('+1 day')->format('Y-m-d');
        $currentYear = (int)date('Y');
        if ($flow==='create') (new InfantMatriculation($db))->registerAndEnroll(['dni'=>'01234567','nombre'=>'Prueba','apellido'=>'Sintética','fecha_nacimiento'=>$future],['dni'=>'07654321'],2,$currentYear,1);
        else (new InfantRegistry($db))->enqueue(['dni_infante'=>'01234567','nombre_infante'=>'Prueba','apellido_infante'=>'Sintética','fecha_nacimiento'=>$future,'dni_tutor'=>'07654321','id_espacio'=>'1'],1);
    } catch (DomainException|InvalidArgumentException $e) { $message = $e->getMessage(); }
    check($message === 'La fecha de nacimiento no puede ser futura.' && observe($db)===$before && $db->starts===0,$flow . ' direct server API bypass rejected before writes/transaction');
}
// Preserve optional enrollment and tutor reuse through the existing public writer.
$db = fixture();
$db->exec("INSERT INTO tutor_responsable(dni,nombre,apellido) VALUES('07654321','Tutor','Sintético')");
$result = (new InfantMatriculation($db))->registerAndEnroll(['dni'=>'01234567','nombre'=>'Prueba','apellido'=>'Sintética','fecha_nacimiento'=>'2020-02-29'],['id_tutor'=>1],2,(int)date('Y'),1);
$state = observe($db);
check($result === ['id_infante'=>1,'id_matricula'=>1] && count($state['tutor_responsable'])===1
    && count($state['matricula'])===1 && count($state['ficha_medica'])===1 && count($state['log_auditoria'])===1
    && $state['espacio_formativo'][1]['cupo_disponible']===4,'valid enrollment and existing tutor behavior preserved');
$edit = ['dni'=>'01234567','nombre'=>'Prueba','apellido'=>'Sintética','fecha_nacimiento'=>$today->format('Y-m-d'),'escuela_contra_turno'=>'','id_tutor'=>'1'];
(new InfantEditing($db))->save(1,$edit,1);
check(observe($db)['infante'][0]['fecha_nacimiento']===$today->format('Y-m-d'),'edit accepts Buenos Aires today despite process timezone');
$before = observe($db); $starts = $db->starts; $rejected = false;
try { (new InfantEditing($db))->save(1,array_replace($edit,['fecha_nacimiento'=>$today->modify('+1 day')->format('Y-m-d')]),1); }
catch (InvalidArgumentException $e) { $rejected = true; }
check($rejected && observe($db)===$before && $db->starts===$starts,'edit tomorrow rejected without transaction/audit/data/counter changes');
foreach (['create','edit','waitlist'] as $view) {
    $row = ['id_infante'=>1,'dni'=>'01234567','nombre'=>'Prueba','apellido'=>'Sintética','fecha_nacimiento'=>'2020-02-29','id_tutor'=>1];
    $spaces = $tutors = $waitlist = $offers = []; $error = $success = ''; $currentYear = (int)date('Y');
    ob_start(); require dirname(__DIR__) . '/views/infants/' . $view . '.php'; $html = ob_get_clean();
    check(preg_match('/<input[^>]*name="fecha_nacimiento"[^>]*max="' . $today->format('Y-m-d') . '"/',$html)===1,$view . ' HTML max uses Buenos Aires today');
}
echo 'CHECKS ' . $GLOBALS['checks'] . ' FAILURES ' . $GLOBALS['failures'] . "\n";
exit($GLOBALS['failures'] ? 1 : 0);
