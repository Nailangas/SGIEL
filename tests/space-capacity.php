<?php
declare(strict_types=1);
// Public controller/model with synthetic SQLite only; never bootstrap production configuration.
ob_start();
foreach (['SpaceRegistry','DirectorPolicy'] as $c) require dirname(__DIR__).'/models/'.$c.'.php';
require dirname(__DIR__).'/controllers/SpaceController.php';
define('BASE_PATH','');
function escape(string $s): string { return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function csrfToken(): string { return 'fixture'; }
function validCsrf(): bool { return ($_POST['csrf']??'')==='fixture'; }
final class SpaceRedirect extends RuntimeException {}
function redirectTo(string $p): never { http_response_code(303); throw new SpaceRedirect($p); }
function renderView(string $v,array $data): void { extract($data); require dirname(__DIR__).'/views/'.$v.'.php'; }
// Executes real relational effects on SQLite while recording the MySQL SQL protocol.
// This adapter does NOT simulate InnoDB blocking, MVCC or native concurrency.
final class SpaceMysqlTrace extends PDO {
    public array $trace=[];
    public function getAttribute(int $attribute): mixed { return $attribute===PDO::ATTR_DRIVER_NAME ? 'mysql' : parent::getAttribute($attribute); }
    public function exec(string $statement): int|false {
        $this->trace[]=$statement;
        if ($statement==='SET TRANSACTION ISOLATION LEVEL READ COMMITTED') return 0;
        return parent::exec($statement);
    }
    public function beginTransaction(): bool { $this->trace[]='BEGIN'; return parent::beginTransaction(); }
    public function prepare(string $query,array $options=[]): PDOStatement|false {
        $this->trace[]=$query;
        return parent::prepare(preg_replace('/ FOR UPDATE$/D','',$query),$options);
    }
    public function query(string $query,?int $fetchMode=null,mixed ...$args): PDOStatement|false {
        $this->trace[]=$query;
        return $fetchMode===null ? parent::query($query) : parent::query($query,$fetchMode,...$args);
    }
}
function fixture(string $class=PDO::class): PDO {
    $d=new $class('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $d->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
    INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Directora',0),(3,3,'Auxiliar',1);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY AUTOINCREMENT,nombre_espacio TEXT,tipo_espacio TEXT,turno TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER,ratio_recomendado_auxiliar INTEGER DEFAULT 10,activo INTEGER DEFAULT 1);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY AUTOINCREMENT,id_espacio INTEGER,estado_matricula TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);");
    return $d;
}
function state(PDO $d): array {
    $s=[]; foreach (['personal_voluntario','espacio_formativo','matricula','log_auditoria','sqlite_sequence'] as $t) $s[$t]=$d->query('SELECT * FROM '.$t.' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC); return $s;
}
function callSpace(PDO $d,array $p=[],int $actor=1,bool $save=true): array {
    $_POST=$p; http_response_code(200); $location=''; ob_start();
    try { (new SpaceController(new SpaceRegistry($d),new DirectorPolicy($d)))->handle(['id_usuario'=>$actor],$save); }
    catch (SpaceRedirect $e) { $location=$e->getMessage(); }
    catch (Throwable $e) { echo 'UNEXPECTED '.get_class($e); }
    return [http_response_code(),ob_get_clean(),$location];
}
$checks=$fails=0;
function check(bool $ok,string $label): void { global $checks,$fails; $checks++; if (!$ok) $fails++; echo ($ok?'PASS ':'FAIL ').$label."\n"; }
$old=['csrf'=>'fixture','nombre'=>'<Sala>','tipo'=>'Salita Maternal','turno'=>'Manana','cupo'=>'40'];
$edit=['csrf'=>'fixture','accion'=>'editar','id'=>'1','cupo'=>'50','ratio'=>'10','activo'=>'1'];
$d=fixture(); $r=callSpace($d,$old); $s=state($d);
check($r===[303,'','/salas/alta'] && $s['espacio_formativo'][0]['ratio_recomendado_auxiliar']===10 && $s['espacio_formativo'][0]['cupo_disponible']===40 && count($s['log_auditoria'])===1,'legacy create default10 redirect audit preserved');
$d=fixture(); $r=callSpace($d,$old+['ratio'=>'7']);
check($r===[303,'','/salas/alta'] && (new SpaceRegistry($d))->all()[0]['ratio_recomendado_auxiliar']===7,'new create ratio persists');
foreach (['1','2147483647'] as $ratio) {
    $r=callSpace($d,$old+['ratio'=>$ratio]); $rows=(new SpaceRegistry($d))->all();
    check($r===[303,'','/salas/alta'] && $rows[count($rows)-1]['ratio_recomendado_auxiliar']===(int)$ratio,'safe positive ratio boundary '.$ratio);
}
foreach (['0','-1','1.5','text','2147483648'] as $bad) {
    foreach (['create','edit'] as $flow) {
        $before=state($d); $r=callSpace($d,array_replace($flow==='create'?$old:$edit,['ratio'=>$bad]));
        check($r===[422,'Datos inválidos. Revisá los campos.',''] && state($d)===$before,$flow.' invalid ratio '.$bad.' no effects');
    }
}
foreach ([0=>0,1=>1,10=>1,11=>2,21=>3] as $n=>$people) {
    $d=fixture(); callSpace($d,$old);
    $q=$d->prepare('INSERT INTO matricula(id_espacio,estado_matricula) VALUES(1,?)');
    for ($i=0;$i<$n;$i++) $q->execute(['Vigente']);
    foreach (['Suspendida','Inactiva'] as $status) $q->execute([$status]);
    $before=state($d); $rows=(new SpaceRegistry($d))->all(); $r=callSpace($d,[],1,false);
    check(($rows[0]['ocupados']??null)===$n && ($rows[0]['personas_recomendadas']??null)===$people && $r[0]===200 && state($d)===$before,'ceil occupancy '.$n.' excludes inactive/suspended read only');
    check(str_contains($r[1],'&lt;Sala&gt;') && !str_contains($r[1],'<Sala>') && ($people<=2 || str_contains($r[1],'Supera 2 personas')),'escaped view and uncapped warning '.$n);
}
$d=fixture(); callSpace($d,$old); $d->exec("INSERT INTO matricula(id_espacio,estado_matricula) VALUES(1,'Vigente'),(1,'Vigente'),(1,'Suspendida')");
$before=state($d); $r=callSpace($d,array_replace($edit,['cupo'=>'1']));
check($r===[422,'El cupo máximo no puede ser menor que las matrículas vigentes.',''] && state($d)===$before,'capacity below occupancy exact422 all rows audit counters unchanged');
foreach (['0','1'] as $active) {
    $before=state($d); $r=callSpace($d,array_replace($edit,['activo'=>$active,'nombre'=>'MOVE','tipo'=>'MOVE','turno'=>'Tarde'])); $s=state($d); $room=$s['espacio_formativo'][0];
    $vigentesAfter = count(array_filter($s['matricula'], static fn($m) => $m['estado_matricula'] === 'Vigente'));
    $expectedMat = $active === '0'
        ? array_map(static fn($m) => $m['estado_matricula'] === 'Vigente' ? array_replace($m, ['estado_matricula' => 'Inactiva']) : $m, $before['matricula'])
        : $before['matricula'];
    check($r===[303,'','/salas/alta'] && $room['activo']===(int)$active && $room['cupo_maximo']===50 && $room['cupo_disponible']===(50-$vigentesAfter) && $room['nombre_espacio']==='<Sala>' && $room['turno']==='Manana' && $room['tipo_espacio']==='Salita Maternal' && $s['matricula']===$expectedMat && count($s['log_auditoria'])===count($before['log_auditoria'])+1,'edit active '.$active.' correct vacancies immutable identity matriculas '.($active==='0'?'released':'preserved'));
}
$before=state($d); check(callSpace($d,$edit)===[303,'','/salas/alta'] && state($d)===$before,'no-op no audit/counter writes');
foreach ([['id'=>'999'],['accion'=>'unknown'],['activo'=>'2'],['id'=>'0']] as $bad) {
    $before=state($d); $r=callSpace($d,array_replace($edit,$bad));
    check($r===[422,'Datos inválidos. Revisá los campos.',''] && state($d)===$before,'unknown/invalid edit rejected unchanged '.json_encode($bad));
}
foreach ([1,2,3] as $actor) foreach ([false,true] as $save) {
    if ($actor===1 && !$save) continue;
    $before=state($d); $r=callSpace($d,array_replace($edit,['csrf'=>'wrong']),$actor,$save);
    check($r===($actor===1?[403,'Solicitud inválida.','']:[403,'Solo la Directora activa puede registrar salas.','']) && state($d)===$before,'guard actor'.$actor.' save'.(int)$save.' unchanged');
}
foreach ([['cupo'=>'0'],['nombre'=>''],['tipo'=>'Other'],['turno'=>'Night']] as $bad) {
    $before=state($d); check(callSpace($d,array_replace($old,$bad))===[422,'Datos inválidos. Revisá los campos.',''] && state($d)===$before,'legacy validation preserved '.json_encode($bad));
}
// Late audit failure must roll back room mutation and preserve enrollment/counters.
foreach (['create','edit'] as $flow) {
    $d=fixture(); callSpace($d,$old); $before=state($d);
    $d->exec("CREATE TRIGGER reject_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'synthetic audit failure'); END");
    check(callSpace($d,$flow==='create'?$old:$edit)===[200,'UNEXPECTED PDOException',''] && state($d)===$before && !$d->inTransaction(),$flow.' late audit failure full rollback');
}
foreach ([1,50] as $capacity) {
    $d=fixture(SpaceMysqlTrace::class); callSpace($d,$old);
    $d->exec("INSERT INTO matricula(id_espacio,estado_matricula) VALUES(1,'Vigente'),(1,'Vigente'),(1,'Suspendida')");
    $before=state($d); $d->trace=[];
    $r=callSpace($d,array_replace($edit,['cupo'=>(string)$capacity])); $trace=$d->trace; $s=state($d);
    // Policy SELECT occurs before the new transaction; inside it COUNT is the first consistent read.
    $start=array_search('BEGIN',$trace,true);
    $protocol=$start!==false && ($trace[$start-1]??'')==='SET TRANSACTION ISOLATION LEVEL READ COMMITTED'
        && ($trace[$start+1]??'')==='SELECT * FROM espacio_formativo WHERE id_espacio=? FOR UPDATE'
        && ($trace[$start+2]??'')==="SELECT COUNT(*) FROM matricula WHERE id_espacio=? AND estado_matricula='Vigente'";
    $lockingEnrollment=array_filter($trace,static fn($sql)=>str_contains($sql,'matricula') && str_contains($sql,'FOR UPDATE'));
    check($protocol && !$lockingEnrollment,'MySQL protocol transaction-local RC room mutex then nonlocking COUNT capacity'.$capacity);
    check($capacity===1 ? ($r===[422,'El cupo máximo no puede ser menor que las matrículas vigentes.',''] && $s===$before)
        : ($r===[303,'','/salas/alta'] && $s['espacio_formativo'][0]['cupo_disponible']===48 && $s['matricula']===$before['matricula'] && count($s['log_auditoria'])===2),
        'traced protocol relational effects/rejection capacity'.$capacity);
}
$d=fixture(SpaceMysqlTrace::class); callSpace($d,$old); $before=state($d);
$d->beginTransaction(); $d->trace=[];
check(callSpace($d,$edit)===[200,'UNEXPECTED LogicException',''] && $d->inTransaction() && !array_filter($d->trace,static fn($sql)=>str_contains($sql,'ISOLATION') || $sql==='BEGIN' || str_contains($sql,'espacio_formativo')) && state($d)===$before,
    'nested transaction rejected before isolation/SQL without altering caller transaction');
$d->rollBack();
$routes=require dirname(__DIR__).'/config/routes.php';
check(isset($routes['/salas']) && $routes['/salas']===$routes['/salas/alta'],'route alias same GET POST policy');
// Navigation resolves the active actor through the real administrative policy.
final class Database { public static function getConexion(): PDO { return $GLOBALS['navDb']; } }
$navDb=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$navDb->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico'); INSERT INTO usuario VALUES(1,1,1),(2,2,1)");
foreach (['SuperAdmin','Personal Pedagogico'] as $role) {
    $user=['role'=>$role,'activo'=>1,'id_usuario'=>$role==='SuperAdmin'?1:2]; ob_start(); require dirname(__DIR__).'/views/layout/nav.php'; $html=ob_get_clean();
    check(str_contains($html,'href="/salas"')===($role==='SuperAdmin') && ($role!=='SuperAdmin'||str_contains($html,'Salas y Cupos')),'navigation '.$role);
}
echo "CHECKS $checks FAILURES $fails\n"; exit($fails?1:0);
