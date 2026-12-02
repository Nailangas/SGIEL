<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (PHP_SAPI === 'cli-server') {
    define('BASE_PATH', '/app');
    spl_autoload_register(static function ($class) use ($root) {
        foreach (['middleware', 'controllers'] as $dir) {
            $path = "$root/$dir/$class.php";
            if (is_file($path)) { require $path; return; }
        }
    });
    class NoticeOfAbsence {
        public function isActualDirector(int $id): bool { return $id === 1; }
        public function pendingReviews(): array { return []; }
    }
    class InfantAttendance {
        public function getActiveCustody(...$args): ?array { return null; }
        public function allSpacesOverview(string $date): array { return []; }
        public function previewKitchenOrder(string $date, string $shift): array { return []; }
    }
    class FixtureStatement extends PDOStatement {
        public function execute(?array $params = null): bool { return true; }
        public function fetchColumn(int $column = 0): mixed { return isset($_GET['allowed']) || isset($_GET['exception']); }
        public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return []; }
    }
    class FixturePDO extends PDO {
        public function __construct() {}
        public function prepare(string $query, array $options = []): PDOStatement|false {
            if (isset($_GET['exception'])) throw new DomainException('<script>fixture & denial</script>');
            return new FixtureStatement();
        }
        public function query(string $query, ?int $fetchMode = null, mixed ...$args): PDOStatement|false { return new FixtureStatement(); }
    }
    require_once $root.'/models/DirectorPolicy.php';
    function validCsrf(): bool { return false; }
    function renderView(string $view, array $data): void { echo 'VIEW:'.$view; }
    $_SESSION = [];
    $allowed = isset($_GET['allowed']);
    $user = ['id_usuario'=>$allowed || isset($_GET['exception']) ? 1 : 0, 'role'=>($_GET['route'] ?? '') === 'attendance' && !$allowed ? 'Personal Pedagogico' : 'SuperAdmin', 'activo'=>1];
    $db = new FixturePDO();
    switch ($_GET['route'] ?? '') {
        case 'absence': (new NoticeOfAbsenceController(new NoticeOfAbsence()))->review($user); break;
        case 'kitchen': $_GET['turno']='Manana'; (new AttendanceController(new InfantAttendance(), $db))->kitchen($user); break;
        case 'attendance': (new AttendanceController(new InfantAttendance(), $db))->form($user); break;
        case 'medical': (new ExpiredMedicalAlertController(new ExpiredMedicalAlert($db)))->show($user); break;
        case 'omission': (new RoomAttendanceOmissionAlertController(new RoomAttendanceOmissionAlert($db)))->show($user); break;
        case 'csrf': (new AttendanceController(new InfantAttendance(), $db))->submit($user); break;
    }
    echo '|RETURN';
    return;
}
$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!$socket) throw new RuntimeException($error);
$address = stream_socket_get_name($socket, false); fclose($socket);
$process = proc_open([PHP_BINARY, '-S', $address, __FILE__], [['pipe','r'], ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null','a'], ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null','a']], $pipes, $root);
if (!is_resource($process)) throw new RuntimeException('server start');
function request(string $query, string $accept): array {
    global $address;
    $context = stream_context_create(['http'=>['ignore_errors'=>true, 'timeout'=>2, 'header'=>"Accept: $accept\r\n"]]);
    $body = file_get_contents('http://'.$address.'/?'.$query, false, $context);
    $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : eval('return $http_response_header;');
    preg_match('/\s(\d{3})\s/', $headers[0], $m);
    return [(int)$m[1], $body, $headers];
}
function check(bool $ok, string $label): void { global $checks, $failures; $checks++; if (!$ok) { $failures++; fwrite(STDERR,"FAIL $label\n"); } else echo "PASS $label\n"; }
$checks=0; $failures=0;
try {
    $ready=false; for ($i=0; $i<100; $i++) { $probe=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($probe) { fclose($probe); $ready=true; break; } usleep(20000); }
    if (!$ready) throw new RuntimeException('server startup');
    foreach (['absence'=>'Solo la Directora activa puede revisar cancelaciones.', 'kitchen'=>'Acceso denegado.', 'attendance'=>'Usted no posee una salita asignada por la Dirección en el turno actual.', 'medical'=>'Solo la Directora activa puede consultar aptos vencidos.', 'omission'=>'Solo la Directora activa puede consultar omisiones de asistencia.'] as $route=>$message) {
        [$status,$body,$headers]=request('route='.$route,'text/html');
        check($status===403 && (bool)preg_grep('/^Content-Type: text\/html;\s*charset=UTF-8$/i',$headers) && str_contains($body,'<html lang="es">') && str_contains($body,'<main>') && str_contains($body,htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) && str_ends_with($body,'|RETURN'), "$route HTML and return");
        foreach (['application/json','*/*'] as $accept) {
            [$status,$body]=request('route='.$route,$accept);
            check($status===403 && $body===$message.'|RETURN', "$route $accept unchanged");
        }
    }
    foreach (['medical','omission'] as $route) {
        [$status,$body]=request('route='.$route.'&exception=1','text/html');
        check($status===403 && str_contains($body,'&lt;script&gt;fixture &amp; denial&lt;/script&gt;') && !str_contains($body,'<script>fixture'), "$route escaped exception");
        [$status,$body]=request('route='.$route.'&exception=1','application/json');
        check($status===403 && $body==='<script>fixture & denial</script>|RETURN', "$route exception plain unchanged");
    }
    foreach (['absence'=>'absences/review','kitchen'=>'kitchen/index','attendance'=>'attendance/index','medical'=>'alerts/expired-medicals','omission'=>'alerts/room-attendance-omissions'] as $route=>$view) {
        [$status,$body]=request('route='.$route.'&allowed=1','text/html');
        check($status===200 && $body==='VIEW:'.$view.'|RETURN', "$route allowed");
    }
    [$status,$body]=request('route=csrf','text/html'); check($status===403 && $body==='Solicitud inválida.|RETURN','CSRF unchanged');
} finally { proc_terminate($process); foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe); proc_close($process); }
echo ($failures ? 'FAIL' : 'PASS').' '.($checks-$failures)."/$checks checks\n";
exit($failures ? 1 : 0);
