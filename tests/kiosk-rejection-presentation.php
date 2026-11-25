<?php
declare(strict_types=1);
ob_start();
const BASE_PATH = '/SGIEL';
function escape(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function renderView(string $view, array $data = []): void { extract($data); require __DIR__ . '/../views/' . $view . '.php'; }
function redirectTo(string $path): void { }
require __DIR__ . '/../models/KioskAttendance.php';
require __DIR__ . '/../models/KioskTerminal.php';
require __DIR__ . '/../models/WeeklyLiquidation.php';
require __DIR__ . '/../controllers/KioskController.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(str_replace('id_jornada INTEGER PRIMARY KEY', 'id_jornada INTEGER PRIMARY KEY AUTOINCREMENT', file_get_contents(__DIR__ . '/kiosk-fixture.sql')));
$db->exec('ALTER TABLE personal_voluntario ADD COLUMN valor_hora REAL DEFAULT 12.5; CREATE TABLE liquidacion (id_liquidacion INTEGER PRIMARY KEY, id_voluntario INTEGER, fecha_desde TEXT, fecha_hasta TEXT, total_horas_liquidadas REAL); CREATE TABLE liquidacion_jornada (id_liquidacion INTEGER, id_jornada INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas REAL, estado_jornada TEXT)');
$db->prepare('INSERT INTO personal_voluntario (id_voluntario,id_usuario,funcion_operativa,activo,nombre,apellido,dni,pin_fichaje) VALUES (10,4,?,1,?,?,?,?)')->execute(['Auxiliar','Ficticia','Prueba','00100010',password_hash('4826', PASSWORD_DEFAULT)]);
$token = str_repeat('c',64);
$db->prepare('INSERT INTO dispositivo_fichaje (id_usuario,token_hash,vence_en) VALUES (1,?,?)')->execute([hash('sha256',$token),time()+3600]);
$_COOKIE['SGIEL_KIOSK'] = $token; $_SERVER['HTTP_HOST'] = 'localhost'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SESSION = [];
$time = '2026-11-16 08:00:00';
$model = new KioskAttendance($db, fn() => new DateTimeImmutable($GLOBALS['time'], new DateTimeZone('America/Argentina/Buenos_Aires')));
$controller = new KioskController($model, new KioskTerminal($db), new DirectorPolicy($db));
$checks = 0; $failures = 0;
function check(bool $ok, string $label): void { global $checks, $failures; ++$checks; if (!$ok) ++$failures; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; }
function state(PDO $db): array { $s=[]; foreach (['jornada','log_auditoria','sqlite_sequence','liquidacion','liquidacion_jornada'] as $t) $s[$t]=$db->query("SELECT * FROM $t ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC); return $s; }
function punch(KioskController $c, mixed $dni, mixed $pin, string $accept): array { $_POST=['dni'=>$dni,'pin'=>$pin]; $_SERVER['HTTP_ACCEPT']=$accept; http_response_code(200); ob_start(); $c->punch(); return [http_response_code(),ob_get_clean()]; }
check(punch($controller,'00100010','4826','text/plain') === [200,''], 'entry succeeds');
$time='2026-11-16 12:00:00'; check(punch($controller,'00100010','4826','text/plain') === [200,''], 'exit succeeds');
$weekly = new WeeklyLiquidation($db);
$preview = $weekly->preview(10,'2026-11-16','2026-11-22');
check($preview['total_horas'] === 4.0 && $preview['monto_total'] === 50.0 && array_column($preview['jornadas'],'id_jornada') === [1], 'weekly preview closed hours and membership');
$db->exec("INSERT INTO liquidacion VALUES (1,10,'2026-11-16','2026-11-22',4); INSERT INTO liquidacion_jornada SELECT 1,id_jornada,fecha,hora_entrada,hora_salida,horas_trabajadas,estado_jornada FROM jornada WHERE id_jornada=1");
$paidPreview = $weekly->preview(10,'2026-11-16','2026-11-22');
check($paidPreview['total_horas'] === 0.0 && $paidPreview['monto_total'] === 0.0 && $paidPreview['jornadas'] === [], 'paid jornada excluded from weekly preview');
$before=state($db); $time='2026-11-16 13:00:00'; $r=punch($controller,'00100010','4826','text/html');
check($r[0]===409 && str_contains($r[1],'Su jornada ya está cerrada.') && str_contains($r[1], 'href="/SGIEL/fichaje"') && !str_contains($r[1], '00100010') && !str_contains($r[1], '4826') && state($db)===$before && $weekly->preview(10,'2026-11-16','2026-11-22') === $paidPreview, 'closed HTML409 navigation no credentials and unchanged state and weekly totals');
foreach (['Cerrada','Regularizada','Anulada','Inconclusa','Abierta'] as $status) {
    $db->prepare('UPDATE jornada SET estado_jornada=?')->execute([$status]);
    $time=$status==='Abierta' ? '2026-11-16 08:00:00' : '2026-11-16 13:00:00';
    $msg=match($status) { 'Inconclusa'=>'La jornada de hoy presenta un estado que requiere revisión directiva.', 'Abierta'=>'La hora de salida debe ser posterior a la hora de entrada.', default=>'Su jornada ya está cerrada.' };
    $before=state($db); $r=punch($controller,'00100010','4826','text/plain');
    check($r===[409,$msg] && state($db)===$before, "$status exact nonHTML and unchanged state");
    if (in_array($status, ['Regularizada','Anulada','Inconclusa'], true)) {
        $r=punch($controller,'00100010','4826','text/html');
        check($r[0]===409 && str_contains($r[1],$msg) && str_contains($r[1],'href="/SGIEL/fichaje"') && !str_contains($r[1],'00100010') && !str_contains($r[1],'4826') && state($db)===$before, "$status HTML navigation no credentials unchanged state");
    }
}
$time='2026-11-16 07:59:59'; $before=state($db); check(punch($controller,'00100010','4826','text/plain')===[409,'La hora de salida debe ser posterior a la hora de entrada.'] && state($db)===$before, 'earlier checkout rejected');
foreach ([[[], '4826',400,'Parámetros inválidos.'],['bad','4826',422,'DNI o PIN con formato inválido.']] as [$dni,$pin,$code,$msg]) {
    $before=state($db); check(punch($controller,$dni,$pin,'text/plain')===[$code,$msg] && state($db)===$before, "$code plain contract");
    $r=punch($controller,$dni,$pin,'text/html'); check($r[0]===$code && str_contains($r[1],$msg) && str_contains($r[1],'href="/SGIEL/fichaje"') && state($db)===$before, "$code HTML navigation");
}
$time='2026-11-17 08:00:00'; check(punch($controller,'00100010','4826','text/plain')===[200,''] && (int)$db->query('SELECT count(*) FROM jornada')->fetchColumn()===2, 'next day entry');
ob_start(); renderView('kiosk/status'); $html=ob_get_clean(); check(str_contains($html,'href="/SGIEL/"') && !str_contains($html,'href="/SGIEL/fichaje"'), 'default links unchanged');
// Reconstruct the pre-task untracked view by removing only this task's link conditional.
$view = file_get_contents(__DIR__ . '/../views/kiosk/status.php');
$start = '<?php if (!empty($statusPunchReturn)): ?>';
$middle = '<?php else: ?>';
$end = '<?php endif; ?>';
$a = strpos($view, $start); $b = $a === false ? false : strpos($view, $middle, $a); $c = $b === false ? false : strpos($view, $end, $b);
if ($a === false || $b === false || $c === false) throw new RuntimeException('Task link delta missing');
$base = substr($view, 0, $a) . substr($view, $b + strlen($middle) + 1, $c - $b - strlen($middle) - 1) . substr($view, $c + strlen($end) + 1);
function baselineRender(string $source, array $props): string {
    extract($props); ob_start();
    eval('?>' . str_replace('__DIR__', var_export(realpath(__DIR__ . '/../views/kiosk'), true), $source));
    return ob_get_clean();
}
$fixtures = [
    'default'=>[],
    'unenabled'=>['statusHeading'=>'Terminal Quiosco No Habilitada','statusMessage'=>'Terminal no habilitada.','statusDetail'=>'Este navegador aún no posee una credencial institucional activa para fichaje. Ingresá como Dirección en /terminal para autorizar el equipo.','statusIcon'=>'fa-solid fa-desktop'],
    'auth'=>['statusMessage'=>'Solo la Directora activa puede habilitar la terminal.','statusDetail'=>'Volvé al inicio e ingresá nuevamente para continuar.'],
    'csrf'=>['statusMessage'=>'Solicitud inválida.','statusDetail'=>'Volvé al inicio e ingresá nuevamente para continuar.'],
    'transport'=>['statusHeading'=>'Conexión Segura Requerida (CU-13)','statusMessage'=>'Se requiere HTTPS para habilitar la terminal.','statusDetail'=>'Para resguardar el token criptográfico de la terminal única, la habilitación solo se permite sobre HTTPS o en entorno local autorizado (localhost / 127.0.0.1).','statusIcon'=>'fa-solid fa-lock'],
];
foreach ($fixtures as $name=>$props) {
    ob_start(); renderView('kiosk/status',$props); $candidate=ob_get_clean();
    check(baselineRender($base,$props)===$candidate, "$name pre-task versus candidate status byte equal");
}
ob_start(); renderView('kiosk/status',['statusMessage'=>'<script>"hostile"</script>','statusPunchReturn'=>true]); $hostile=ob_get_clean();
check(str_contains($hostile,'&lt;script&gt;&quot;hostile&quot;&lt;/script&gt;') && !str_contains($hostile,'<script>"hostile"</script>'), 'hostile status message escaped');
echo "CHECKS $checks FAILURES $failures\n"; exit($failures ? 1 : 0);
