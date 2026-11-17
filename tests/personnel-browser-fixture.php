<?php
declare(strict_types=1);
/** Private companion to personnel-browser-acceptance.cjs. Never include application bootstrap/config DB.
 * CLI: init | checkpoint | unchanged | created | edited | deactivated, ROOT NONCE.
 * HTTP: only the real routes named below, no fixture state/setup endpoints.
 * Helpers below preserve bootstrap helper semantics but bind rendering/currentUser to this fixture PDO.
 */
function fixtureOwned(string $root, string $nonce): string
{
    $real = realpath($root);
    if (!preg_match('/^[a-f0-9]{48}$/D', $nonce) || $real === false || is_link($root)
        || realpath(dirname($real)) !== realpath(sys_get_temp_dir())
        || !str_starts_with(basename($real), 'sgiel-personnel-browser-')
        || !is_file($real . '/owner') || is_link($real . '/owner')
        || !hash_equals($nonce, (string)file_get_contents($real . '/owner'))) throw new RuntimeException();
    foreach (['fixture.sqlite', 'checkpoint.json', 'sessions'] as $name) {
        if (is_link($real . '/' . $name)) throw new RuntimeException();
    }
    return $real;
}
function fixtureState(PDO $db): array
{
    $state = [];
    foreach (['rol','usuario','personal_voluntario','auxiliar_sala','disponibilidad_auxiliar','espacio_formativo',
        'asignacion_sala_turno','jornada','liquidacion','log_auditoria','parametro_sistema','sqlite_sequence'] as $table) {
        $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
function fixtureAssert(bool $condition): void { if (!$condition) throw new RuntimeException(); }
$cli = PHP_SAPI === 'cli';
try {
    if (!$cli && PHP_SAPI !== 'cli-server') exit(1);
    $mode = $cli ? ($argv[1] ?? '') : 'http';
    $root = fixtureOwned($cli ? ($argv[2] ?? '') : (string)getenv('SGIEL_FIXTURE_ROOT'),
        $cli ? ($argv[3] ?? '') : (string)getenv('SGIEL_FIXTURE_NONCE'));
    $db = new PDO('sqlite:' . $root . '/fixture.sqlite', null, null,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    if ($mode === 'init') {
        fixtureAssert(!is_file($root . '/checkpoint.json'));
        $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
        CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,username TEXT UNIQUE,password_hash TEXT,activo INTEGER,id_rol INTEGER,debe_cambiar_password INTEGER);
        CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT,funcion_operativa TEXT,pin_fichaje TEXT,valor_hora TEXT,activo INTEGER,id_usuario INTEGER);
        CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY AUTOINCREMENT,id_voluntario INTEGER UNIQUE);
        CREATE TABLE disponibilidad_auxiliar(id_auxiliar INTEGER,dia_semana TEXT,turno TEXT,disponible INTEGER);
        CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT);
        CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
        CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY,id_voluntario INTEGER,fecha TEXT,estado_jornada TEXT,horas_trabajadas TEXT);
        CREATE TABLE liquidacion(id_liquidacion INTEGER PRIMARY KEY,id_voluntario INTEGER,fecha_desde TEXT,fecha_hasta TEXT);
        CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
        CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY,paginacion_filas INTEGER,tarifa_hora TEXT);
        INSERT INTO rol VALUES(1,'Directora'),(2,'Auxiliar de Sala');
        INSERT INTO parametro_sistema VALUES(1,20,'0.00');
        INSERT INTO espacio_formativo VALUES(1,'Sala Ficticia Cometa');
        INSERT INTO jornada VALUES(1,1,'2099-01-01','Cerrada','2.00');
        INSERT INTO liquidacion VALUES(1,1,'2099-01-01','2099-01-07');");
        $q = $db->prepare('INSERT INTO usuario VALUES(?,?,?,1,?,0)');
        foreach ([[1,'ficticia_directora',1],[2,'ficticia_auxiliar',2]] as [$id,$name,$role]) {
            $q->execute([$id,$name,password_hash('Fiction-only-password-42!', PASSWORD_DEFAULT),$role]);
        }
        $q=$db->prepare("INSERT INTO personal_voluntario VALUES(1,'30000001','Ficticia','Cometa','+5491123456789','Cocina y Comedor',?,'10.00',1,NULL)");
        $q->execute([password_hash('8642', PASSWORD_DEFAULT)]);
        file_put_contents($root . '/checkpoint.json', json_encode(fixtureState($db), JSON_THROW_ON_ERROR));
    } elseif ($cli) {
        $before=json_decode((string)file_get_contents($root . '/checkpoint.json'),true,512,JSON_THROW_ON_ERROR);
        $after=fixtureState($db);
        if ($mode === 'checkpoint') {
            file_put_contents($root . '/checkpoint.json',json_encode($after,JSON_THROW_ON_ERROR));
        } elseif ($mode === 'unchanged') {
            fixtureAssert($before === $after);
        } else {
            fixtureAssert(in_array($mode,['created','edited','deactivated'],true));
            $expected=$before;
            $oldAudits=$before['log_auditoria'];
            fixtureAssert(count($after['log_auditoria'])===count($oldAudits)+1);
            $audit=$after['log_auditoria'][count($oldAudits)];
            $action=['created'=>'Registrar Personal','edited'=>'Modificar Personal','deactivated'=>'Baja Personal'][$mode];
            $detail=match($mode) {
                'created'=>'Alta de personal; credenciales excluidas.',
                'edited'=>json_encode(['nombre'=>['before'=>'Ficticia','after'=>'Ficticia Editada']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
                'deactivated'=>'Baja lógica. Motivo: Fin de colaboración ficticia',
            };
            $nextAudit=1;
            foreach($before['sqlite_sequence'] as $seq) if($seq['name']==='log_auditoria') $nextAudit=(int)$seq['seq']+1;
            fixtureAssert($audit===['id_log'=>$nextAudit,'id_usuario'=>1,'accion'=>$action,'tabla_afectada'=>'personal_voluntario',
                'id_registro_afectado'=>2,'detalle_cambio'=>$detail,'ip_origen'=>'127.0.0.1']);
            $expected['log_auditoria'][]=$audit;
            if($mode==='created') {
                fixtureAssert(count($after['personal_voluntario'])===2);
                $row=$after['personal_voluntario'][1];
                fixtureAssert(password_verify('7391',$row['pin_fichaje']) && $row['pin_fichaje']!=='7391');
                fixtureAssert($row===['id_voluntario'=>2,'dni'=>'30000009','nombre'=>'Ficticia','apellido'=>'Nebulosa',
                    'telefono_whatsapp'=>'+5491123456789','funcion_operativa'=>'Auxiliar de Sala',
                    'pin_fichaje'=>$row['pin_fichaje'],'valor_hora'=>'25.00','activo'=>1,'id_usuario'=>null]);
                $expected['personal_voluntario'][]=$row;
                $expected['auxiliar_sala'][]=['id_auxiliar'=>1,'id_voluntario'=>2];
            } elseif($mode==='edited') {
                $expected['personal_voluntario'][1]['nombre']='Ficticia Editada';
            } else {
                $expected['personal_voluntario'][1]['activo']=0;
            }
            // Every stored row and SQLite sequence is compared; only the exact allowed counters advance.
            foreach($expected['sqlite_sequence'] as &$seq) {
                if($seq['name']==='log_auditoria' || ($mode==='created' && $seq['name']==='personal_voluntario')) ++$seq['seq'];
            }
            unset($seq);
            if($mode==='created') $expected['sqlite_sequence'][]=['name'=>'auxiliar_sala','seq'=>1];
            fixtureAssert($expected===$after);
            file_put_contents($root . '/checkpoint.json',json_encode($after,JSON_THROW_ON_ERROR));
        }
    } else {
        define('BASE_PATH','');
        ini_set('display_errors','0');
        ini_set('session.use_strict_mode','1');
        ini_set('session.use_only_cookies','1');
        session_save_path($root . '/sessions');
        session_name('SGIELSESSID');
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
        session_start();
        $repo=dirname(__DIR__);
        // Restricted real Composer loader: no global autoload_files (which includes PHPStan bootstrap).
        require_once $repo . '/vendor/composer/ClassLoader.php';
        $loader=new Composer\Autoload\ClassLoader();
        $loader->addPsr4('libphonenumber\\',$repo . '/vendor/giggsey/libphonenumber-for-php-lite/src');
        $loader->addPsr4('Symfony\\Polyfill\\Mbstring\\',$repo . '/vendor/symfony/polyfill-mbstring');
        $loader->register();
        require_once $repo . '/vendor/symfony/polyfill-mbstring/bootstrap.php';
        foreach(['Usuario','LogAuditoria','ParametroSistema','WhatsAppContact','PersonalVoluntario','PersonnelRegistration','PersonnelEditing','PersonnelDeactivation'] as $name) require_once $repo . '/models/' . $name . '.php';
        foreach(['AuthController','PersonnelController','PersonnelRegistrationController','PersonnelEditingController','PersonnelDeactivationController'] as $name) require_once $repo . '/controllers/' . $name . '.php';
        require_once $repo . '/middleware/AuthMiddleware.php';
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-SGIEL-Fixture: ' . hash('sha256',(string)file_get_contents($root . '/owner')));
        $routes=require $repo . '/config/routes.php';
        $path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
        $method=$_SERVER['REQUEST_METHOD'];
        // No static passthrough: even guessed /fixture.sqlite, /owner, /state cannot expose data.
        if(!in_array($path,['/login','/','/personal','/personal/ficha','/personal/alta','/personal/editar','/personal/baja'],true)) { http_response_code(404); exit('Página no encontrada.'); }
        if(!isset($routes[$path][$method])) { http_response_code(405); exit('Método no permitido.'); }
        [$action,$roles]=$routes[$path][$method];
        $users=new Usuario($db);
        $auth=new AuthController($users,new LogAuditoria($db));
        $user=$roles ? (new AuthMiddleware($users))->requireUser($roles) : null;
        match($action) {
            'loginForm'=>$auth->showLogin(), 'login'=>$auth->login(),
            // Deliberately bounded landing after real login, not dashboard acceptance.
            'dashboard'=>print('Sesión ficticia iniciada.'),
            'personnel'=>(new PersonnelController(new PersonalVoluntario($db)))->index(),
            'personnelDetail'=>(new PersonnelController(new PersonalVoluntario($db)))->detail(),
            'personnelCreate'=>(new PersonnelRegistrationController(new PersonnelRegistration($db)))->show(),
            'personnelSave'=>(new PersonnelRegistrationController(new PersonnelRegistration($db)))->save($user),
            'personnelEdit'=>(new PersonnelEditingController(new PersonnelEditing($db)))->handle($user),
            'personnelUpdate'=>(new PersonnelEditingController(new PersonnelEditing($db)))->handle($user,true),
            'personnelDeactivate'=>(new PersonnelDeactivationController(new PersonnelDeactivation($db)))->handle($user),
            'personnelDeactivateSave'=>(new PersonnelDeactivationController(new PersonnelDeactivation($db)))->handle($user,true),
        };
        return;
    }
    echo "PASS private fixture assertion\n";
} catch(Throwable $error) {
    if($cli) { fwrite(STDERR,"FAIL private fixture assertion\n"); exit(1); }
    http_response_code(500); echo 'Fixture request failed.';
}

function escape(string $value): string { return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function csrfToken(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function validCsrf(): bool { return isset($_SESSION['csrf']) && is_string($_POST['csrf']??null) && hash_equals($_SESSION['csrf'],$_POST['csrf']); }
function redirectTo(string $path): never { header('Location: ' . BASE_PATH . $path,true,303); exit; }
function destroyWebSession(): void {
    $_SESSION=[]; $params=session_get_cookie_params();
    setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$params['path'],'secure'=>$params['secure'],'httponly'=>true,'samesite'=>'Lax']);
    session_destroy();
}
function currentUser(): ?array { global $db; return isset($_SESSION['user_id']) ? (new Usuario($db))->byId((int)$_SESSION['user_id']) : null; }
function renderView(string $view,array $data=[]): void { extract($data,EXTR_SKIP); require dirname(__DIR__) . '/views/' . $view . '.php'; }
