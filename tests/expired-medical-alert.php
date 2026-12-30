<?php
declare(strict_types=1);
// Synthetic in-memory fixture only: no bootstrap, credentials, network or real database.
require_once __DIR__ . '/../models/CronAutomations.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
if (!function_exists('csrfToken')) { function csrfToken(): string { return 'fixture'; } }
function renderView(string $view, array $data = []): void { extract($data); require __DIR__ . '/../views/' . $view . '.php'; }
if (!function_exists('format_date_ar')) {
    function format_date_ar(?string $date): string {
        if ($date === null || trim($date) === '' || $date === '0000-00-00') return '-';
        $t = trim($date);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $t, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1];
        return $t;
    }
}
define('BASE_PATH', '');
$n = 0;
function check(bool $ok, string $label): void { global $n; if (!$ok) throw new RuntimeException($label); $n++; }
function state(PDO $db): array {
    $out = [];
    foreach (['infante','matricula','ficha_medica','apto_fisico','alerta_sistema','personal_voluntario','rol','usuario','sqlite_sequence'] as $t) $out[$t] = $db->query("SELECT * FROM $t ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    return $out;
}
try {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,nombre TEXT,apellido TEXT,estado_expediente TEXT);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,estado_matricula TEXT);
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY,id_infante INTEGER);
    CREATE TABLE apto_fisico(id_apto INTEGER PRIMARY KEY,id_ficha INTEGER,fecha_vencimiento TEXT,observaciones TEXT);
    CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
    INSERT INTO rol VALUES(1,'Directora'),(2,'SuperAdmin'),(3,'Admin'),(4,'Docente');
    INSERT INTO usuario VALUES(1,1,1),(2,3,1),(3,1,0),(4,4,1),(5,2,1);
    CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
    INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Directora',0),(4,4,'Mantenimiento y Limpieza',1);
    CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,tipo_alerta TEXT,prioridad TEXT,mensaje TEXT,leida INTEGER DEFAULT 0,id_infante_apto INTEGER DEFAULT NULL,
    apto_pendiente INTEGER GENERATED ALWAYS AS (CASE WHEN tipo_alerta='Apto Fisico Vencido' AND leida=0 THEN id_infante_apto ELSE NULL END) STORED,
    UNIQUE(apto_pendiente));
    INSERT INTO alerta_sistema(tipo_alerta,prioridad,mensaje) VALUES('Dosis Pendiente','Media','Unrelated');");
    for ($i=1; $i<=9; $i++) {
        $db->prepare('INSERT INTO infante VALUES(?,?,?,?)')->execute([$i,$i===1?'<Ana>':'Nombre'.$i,'Apellido',$i===7?'Baja Logica':'Activo']);
        $db->prepare('INSERT INTO ficha_medica VALUES(?,?)')->execute([$i,$i]);
        if ($i!==9) $db->prepare('INSERT INTO matricula VALUES(?,?,?)')->execute([$i,$i,$i===8?'Suspendida':'Vigente']);
    }
    foreach ([1=>'2026-05-09',2=>'2026-05-10',3=>'2026-05-11',4=>'2026-04-01',6=>'2026-05-08',7=>'2026-05-01',8=>'2026-05-01',9=>'2026-05-01'] as $id=>$date) {
        $db->prepare('INSERT INTO apto_fisico VALUES(?,?,?,?)')->execute([$id,$id,$date,'CLINICAL-SECRET']);
    }
    $db->exec("INSERT INTO apto_fisico VALUES(10,4,'2026-06-01','RENEWAL-SECRET'); INSERT INTO matricula VALUES(10,1,'Vigente');");
    $cron = new CronAutomations($db);
    $before = state($db);
    ob_start(); $created = $cron->checkExpiredMedicals('2026-05-10'); $stdout = ob_get_clean();
    check($created===2 && $stdout==='', 'yesterday only; multiple infants; today/tomorrow/renewal/no apto/inactive/noncurrent excluded');
    $after = state($db);
    $expected = $before;
    foreach ([1,6] as $offset=>$id) $expected['alerta_sistema'][] = ['id_alerta'=>$offset+2,'tipo_alerta'=>'Apto Fisico Vencido','prioridad'=>'Media','mensaje'=>'Hay un apto físico vencido pendiente de revisión por Dirección.','leida'=>0,'id_infante_apto'=>$id,'apto_pendiente'=>$id];
    $expected['sqlite_sequence'][0]['seq']=3;
    check($after===$expected, 'exact full state/counters: two minimal alerts only');
    check($cron->checkExpiredMedicals('2026-05-10')===0 && state($db)===$after, 'repeat pending unchanged including counters');
    // Changing display data must not alter pending identity or create another alert.
    $db->exec("UPDATE infante SET apellido='Otro' WHERE id_infante=1");
    $before = state($db);
    check($cron->checkExpiredMedicals('2026-05-10')===0 && state($db)===$before, 'identity independent of message/name');
    require_once __DIR__ . '/../models/ExpiredMedicalAlert.php';
    require_once __DIR__ . '/../controllers/ExpiredMedicalAlertController.php';
    $model = new ExpiredMedicalAlert($db);
    $controller = new ExpiredMedicalAlertController($model);
    $rows = $model->pendingForDirector(1, '2026-05-10');
    check($rows===[['id_infante'=>6,'nombre'=>'Nombre6','apellido'=>'Apellido','fecha_vencimiento'=>'2026-05-08'],['id_infante'=>1,'nombre'=>'<Ana>','apellido'=>'Otro','fecha_vencimiento'=>'2026-05-09']], 'minimal authorized projection exact');
    check($model->pendingForDirector(5, '2026-05-10')===$rows && state($db)===$before, 'superadmin without personnel sees identical rows without mutation');
    // Use dates unambiguously in the past for the real-clock public UI.
    $db->exec("UPDATE apto_fisico SET fecha_vencimiento='1000-01-01' WHERE id_ficha IN (1,6)");
    $before=state($db);
    http_response_code(200); ob_start(); $controller->show(['id_usuario'=>1,'role'=>'SuperAdmin']); $html=ob_get_clean();
    check(http_response_code()===200 && str_contains($html,'&lt;Ana&gt;') && !str_contains($html,'<Ana>') && str_contains($html,'Requiere atención') && !str_contains($html,'SECRET'), 'authorized UI escaping and privacy');
    check(state($db)===$before, 'read neither resolves alerts nor changes any rows/counters');
    foreach ([2,3,4,0] as $actor) {
        http_response_code(200); ob_start(); $controller->show(['id_usuario'=>$actor,'role'=>'SuperAdmin']); $out=ob_get_clean();
        check(http_response_code()===403 && $out==='Solo la Directora activa puede consultar aptos vencidos.' && state($db)===$before, 'unauthorized controller exact denial/state');
        try { $model->pendingForDirector($actor,'2026-05-10'); throw new RuntimeException('missing denial'); }
        catch (DomainException $e) { check($e->getMessage()==='Solo la Directora activa puede consultar aptos vencidos.' && state($db)===$before,'model denial unchanged'); }
    }
    $db->exec("INSERT INTO apto_fisico VALUES(11,1,'2999-01-01','NEW-SECRET')");
    $before=state($db);
    check(array_column($model->pendingForDirector(1,'2026-05-10'),'id_infante')===[6] && state($db)===$before, 'renewal hides obsolete pending alert without mutation');
    // Preserve the touched cron class's prior orphan-jornada behavior.
    $db->exec("CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY,estado_jornada TEXT,fecha TEXT); INSERT INTO jornada VALUES(1,'Abierta','1000-01-01'),(2,'Cerrada','1000-01-01'),(3,'Abierta','9999-01-01')");
    check($cron->closeOrphanJornadas()===1 && $db->query('SELECT estado_jornada FROM jornada ORDER BY id_jornada')->fetchAll(PDO::FETCH_COLUMN)===['Inconclusa','Cerrada','Abierta'], 'preserve existing orphan-jornada behavior');
    // Day boundary on independent fixture data, no shared cron clock rewrite.
    check($cron->checkExpiredMedicals('2026-05-11')===1, 'today becomes expired tomorrow');
    $before=state($db);
    try { $cron->checkExpiredMedicals('2026-02-30'); throw new RuntimeException('date accepted'); }
    catch (InvalidArgumentException $e) { check($e->getMessage()==='Fecha de control inválida.' && state($db)===$before,'invalid date exact rejection unchanged'); }
    $routes=require __DIR__ . '/../config/routes.php';
    check($routes['/alertas/aptos-vencidos']===['GET'=>['expiredMedicalAlerts',['SuperAdmin']]], 'dedicated GET route only');
    check(str_contains(file_get_contents(__DIR__.'/../index.php'), "'expiredMedicalAlerts' =>"), 'front controller dispatch');
    $source=file_get_contents(__DIR__.'/../models/CronAutomations.php');
    check(str_contains($source, '$r50 = $this->checkExpiredMedicals();') && str_contains($source, "'alertas_aptos_vencidos' => \$r50"), 'runAll integration and counter');
    echo "OK $n assertions\n";
} catch (Throwable $e) { fwrite(STDERR, get_class($e).': '.$e->getMessage()."\n"); exit(1); }
