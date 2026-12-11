<?php
declare(strict_types=1);

// Execute the routing and consultant dispatch statements from index.php with an
// isolated PDO and a fake transport. This is not the full application bootstrap.
$root = dirname(__DIR__, 2);
define('BASE_PATH', '/SGIEL');
require $root . '/tests/config/helpers.php';
require $root . '/models/Usuario.php';
require $root . '/models/DirectorPolicy.php';
require $root . '/middleware/RolePreview.php';
require $root . '/middleware/AuthMiddleware.php';
require $root . '/controllers/ConsultantController.php';

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol (id_rol INTEGER, nombre_rol TEXT);
    CREATE TABLE usuario (id_usuario INTEGER, id_rol INTEGER, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER);
    CREATE TABLE personal_voluntario (id_voluntario INTEGER, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
    CREATE TABLE business_state (value TEXT);
    INSERT INTO rol VALUES (1,'SuperAdmin'), (2,'Auxiliar de Sala'), (3,'Directora');
    INSERT INTO usuario VALUES (1,1,1,'fixture-hash',0), (2,2,1,'fixture-hash',0), (3,1,0,'fixture-hash',0), (4,3,1,'fixture-hash',0);
    INSERT INTO personal_voluntario VALUES (1,1,'Directora',1);
    INSERT INTO business_state VALUES ('unchanged');");
$stateFile = getenv('CONSULTANT_HTTP_STATE');
register_shutdown_function(static function () use ($db, $stateFile): void {
    file_put_contents($stateFile, json_encode([
        'changes' => $db->query('SELECT total_changes()')->fetchColumn(),
        'business' => $db->query('SELECT * FROM business_state')->fetchAll(PDO::FETCH_ASSOC),
        'users' => $db->query('SELECT id_usuario,id_rol,activo FROM usuario ORDER BY id_usuario')->fetchAll(PDO::FETCH_ASSOC),
    ], JSON_THROW_ON_ERROR));
});

// Extra records are only enabled for the integrated synthetic scenario.
if (getenv('CONSULTANT_INTEGRATED') === '1') {
    $db->exec("CREATE TABLE infante (id_infante INTEGER, nombre TEXT, apellido TEXT, estado_expediente TEXT);
        CREATE TABLE espacio_formativo (id_espacio INTEGER, nombre_espacio TEXT);
        CREATE TABLE matricula (id_matricula INTEGER, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT);
        CREATE TABLE asistencia_infante (id_asistencia INTEGER, id_matricula INTEGER, fecha TEXT, estado_presentismo TEXT, hora_registro TEXT);
        CREATE TABLE retiro_infante (id_asistencia INTEGER, activo INTEGER);
        INSERT INTO espacio_formativo VALUES (1,'Azul');
        INSERT INTO infante VALUES (1,'Ana','Uno','Activo'),(2,'Ana','Dos','Activo');
        INSERT INTO matricula VALUES (1,1,1,'Vigente'),(2,2,1,'Vigente');
        INSERT INTO asistencia_infante VALUES (1,1,'2026-01-10','Presente','09:00'),(2,2,'2026-01-10','Presente','09:00');");
}

session_start();
$_SESSION = ['csrf' => 'fixture-csrf'];
$actor = (int)($_SERVER['HTTP_X_FIXTURE_ACTOR'] ?? 0);
if ($actor > 0) {
    $_SESSION['user_id'] = $actor;
    $_SESSION['password_binding'] = hash('sha256', 'fixture-hash');
}
if (isset($_SERVER['HTTP_X_FIXTURE_PREVIEW'])) {
    $_SESSION['role_preview'] = ['id' => $actor, 'binding' => hash('sha256', 'fixture-hash')];
}
$source = file_get_contents($root . '/index.php');
$extract = static function (string $start, string $end) use ($source, $root): string {
    $begin = strpos($source, $start);
    $finish = strpos($source, $end, $begin);
    if ($begin === false || $finish === false) throw new RuntimeException('Index dispatch markers missing');
    return str_replace('__DIR__', var_export($root, true), substr($source, $begin, $finish - $begin));
};
$base = BASE_PATH;
// Includes the real route-map lookup and 404/405 handling, not a fixture status map.
eval($extract('$path = rawurldecode', "require_once __DIR__ . '/config/bootstrap.php';"));
[$action, $roles] = $routes[$path][$method];
eval($extract('    if ($roles && !isset($_SESSION[\'user_id\'])) {', '    $db = Database::getConexion();'));
$users = new Usuario($db);
$preview = new RolePreview(new DirectorPolicy($db));
// Execute the real authentication expression and the real match arm from index.
eval($extract('    $user = $roles ?', '    if ($user && in_array($path'));
$factory = static function (PDO $db): ConsultantAssistant {
    $transport = static function (array $request): array {
        file_put_contents(getenv('CONSULTANT_HTTP_CALLS'), "call\n", FILE_APPEND);
        if (isset($_SERVER['HTTP_X_FIXTURE_UNAVAILABLE'])) {
            return ['status' => 500, 'body' => 'sensitive backend detail', 'error' => 'fixture failure'];
        }
        $scenario = getenv('CONSULTANT_INTEGRATED') === '1' ? ($_SERVER['HTTP_X_FIXTURE_SCENARIO'] ?? '') : '';
        $intents = [
            'unique' => ['kind'=>'data','operation'=>'children_present_unique','filters'=>['from'=>'2026-01-10','to'=>'2026-01-10'],'view'=>'present'],
            'data' => ['kind'=>'data','operation'=>'children_lookup','filters'=>['name'=>'Uno'],'view'=>'roster'],
            'ambiguous' => ['kind'=>'data','operation'=>'children_lookup','filters'=>['name'=>'Ana'],'view'=>'roster'],
            'guide' => ['kind'=>'guide','topic'=>'toma asistencia móvil retiros'],
        ];
        $intent = $intents[$scenario] ?? ['kind'=>'unsupported'];
        return ['status' => 200, 'body' => json_encode(['response' => json_encode($intent)]), 'error' => ''];
    };
    return new ConsultantAssistant(new ConsultantData($db), new ConsultantOllama('fixture', 3, $transport));
};
$arm = $extract("        'consultantConsult' =>", "\n        'preventiveHealth'");
$arm = str_replace('new ConsultantController($db)', 'new ConsultantController($db, $factory)', $arm);
eval('match ($action) {' . $arm . ' default => throw new RuntimeException("Unexpected action")};');
