<?php
declare(strict_types=1);
// Self-contained HTTP fixture: synthetic SQLite per request, no application bootstrap.
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === '--preserve-worker') {
    require dirname(__DIR__).'/models/InfantBirthDate.php';
    require dirname(__DIR__).'/models/Dni.php';
    $source=file_get_contents($argv[2]);
    $source=str_replace(["<?php\n", "declare(strict_types=1);", "require_once __DIR__ . '/InfantBirthDate.php';", "require_once __DIR__ . '/Dni.php';"], '', $source);
    eval($source);
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE tutor_responsable(id_tutor INTEGER,dni TEXT,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT,parentesco TEXT,domicilio_barrio TEXT);
        INSERT INTO tutor_responsable VALUES(1,'11111111','Uno','Pérez','','',''),(2,'22222222','Dos','López','','','');
        CREATE TABLE infante(id_infante INTEGER,id_tutor INTEGER,dni TEXT,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,estado_expediente TEXT);
        INSERT INTO infante VALUES(1,1,'10000001','Ana','Igual','2020-01-01','Activo'),(2,1,'10000002','Ana','Igual','2020-01-01','Activo'),(3,2,'10000003','Ana','Igual','2020-01-01','Activo');
        CREATE TABLE matricula(id_matricula INTEGER,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT);
        INSERT INTO matricula VALUES(1,1,1,'Vigente'),(2,2,1,'Vigente'),(3,3,1,'Vigente');
        CREATE TABLE espacio_formativo(id_espacio INTEGER,nombre_espacio TEXT,turno TEXT);
        INSERT INTO espacio_formativo VALUES(1,'Sala','Manana');");
    $model=new InfantRegistry($db); $out=[];
    foreach ([[],['nombre'=>'Ana'],['dni_tutor'=>'11111111'],['dni'=>'10000003','estado'=>'Activo'],['turno'=>'Manana']] as $filters) {
        foreach ([1,2,3] as $page) foreach ([false,true] as $empty) {
            $f=$filters; if ($empty) $f['apellido_tutor']='';
            $out[]=$model->search($f,$page,2);
        }
    }
    echo json_encode($out,JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR); exit;
}
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === '--preserve-only') {
    if (($argv[2] ?? '') !== '--baseline' || !is_file($argv[3] ?? '')) { fwrite(STDERR,"Baseline required\n"); exit(2); }
    $outputs=[];
    foreach ([$argv[3],dirname(__DIR__).'/models/InfantRegistry.php'] as $source) {
        $child=proc_open([PHP_BINARY,__FILE__,'--preserve-worker',$source],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
        if (!is_resource($child)) throw new RuntimeException('worker start failed');
        fclose($pipes[0]); $stdout=stream_get_contents($pipes[1]); $stderr=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        $outputs[]=[proc_close($child),$stdout,$stderr];
    }
    $ok=$outputs[0][0]===0 && $outputs[1][0]===0 && $outputs[0][2]==='' && $outputs[1][2]==='' && $outputs[0][1]===$outputs[1][1];
    echo ($ok?'PASS':'FAIL')." baseline differential: 5 filter sets, 3 pages, absent and empty surname; full results, totals, exit and stderr\n";
    if (!$ok) { fwrite(STDERR,json_encode($outputs,JSON_UNESCAPED_UNICODE)."\n"); exit(1); } exit(0);
}
if (PHP_SAPI === 'cli-server') {
    $root=dirname(__DIR__);
    define('BASE_PATH','');
    function escape(string $s): string { return htmlspecialchars($s,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8'); }
    function csrfToken(): string { return 'fixture'; }
    function renderView(string $v,array $data): void { extract($data,EXTR_SKIP); require dirname(__DIR__).'/views/'.$v.'.php'; }
    require $root.'/models/ParametroSistema.php';
    require $root.'/models/InfantRegistry.php';
    require $root.'/controllers/InfantController.php';
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE parametro_sistema(id INTEGER,paginacion_filas INTEGER,tarifa_hora TEXT); INSERT INTO parametro_sistema VALUES(1,2,NULL);
        CREATE TABLE tutor_responsable(id_tutor INTEGER,dni TEXT,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT,parentesco TEXT,domicilio_barrio TEXT);
        CREATE TABLE infante(id_infante INTEGER,id_tutor INTEGER,dni TEXT,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,estado_expediente TEXT);
        CREATE TABLE matricula(id_matricula INTEGER,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT);
        CREATE TABLE espacio_formativo(id_espacio INTEGER,nombre_espacio TEXT,turno TEXT,activo INTEGER,cupo_disponible INTEGER);");
    $q=$db->prepare('INSERT INTO tutor_responsable VALUES(?,?,?,?,?,?,?)');
    foreach ([[1,'11111111','Uno','Pérez','','',''],[2,'22222222','Dos','López','','',''],[3,'33333333','Tres','Literal%_!<script>"\'','','','']] as $t) $q->execute($t);
    $q=$db->prepare('INSERT INTO infante VALUES(?,?,?,?,?,?,?)');
    foreach ([[1,1,'10000001','Ana','Igual','2020-01-01','Activo'],[2,1,'10000002','Ana','Igual','2020-01-01','Activo'],[3,1,'10000003','Ana','Igual','2020-01-01','Activo'],[4,2,'10000004','Ana','Igual','2020-01-01','Activo'],[5,3,'10000005','Ana','Igual','2020-01-01','Activo']] as $row) $q->execute($row);
    $_SESSION=[];
    (new InfantController(new InfantRegistry($db),$db))->search(['id_usuario'=>1,'role'=>'Personal Pedagogico']);
    return;
}
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); if (!$socket) throw new RuntimeException($error);
$address=stream_socket_get_name($socket,false); fclose($socket);
$p=proc_open([PHP_BINARY,'-S',$address,__FILE__],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,dirname(__DIR__));
if (!is_resource($p)) throw new RuntimeException('server start failed');
function request(array $q=[]): array {
    global $address;
    $c=curl_init('http://'.$address.'/infantes'.($q?'?'.http_build_query($q):''));
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>5]); $body=curl_exec($c);
    if ($body===false) throw new RuntimeException(curl_error($c));
    return [curl_getinfo($c,CURLINFO_HTTP_CODE),$body];
}
function parsed(array $response): array {
    [$status,$html]=$response; $dom=new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">'.$html); $xp=new DOMXPath($dom);
    $ids=[]; foreach ($xp->query('//input[contains(concat(" ",normalize-space(@class)," ")," infant-batch-check ")]') as $n) $ids[]=$n->getAttribute('data-infant-id');
    $total=trim($xp->evaluate('string(//p[contains(.,"Total de infantes encontrados")]/strong)'));
    $links=[]; foreach ($xp->query('//nav[@aria-label="Paginación"]/a') as $a) { parse_str((string)parse_url($a->getAttribute('href'),PHP_URL_QUERY),$v); $links[trim($a->textContent)]=$v; }
    return [$status,$ids,$total,$links,$xp,$html];
}
$checks=$fail=0;
function check(bool $ok,string $name): void { global $checks,$fail; ++$checks; if (!$ok) ++$fail; echo ($ok?'PASS ':'FAIL ').$name."\n"; }
try {
    for ($i=0;$i<100;$i++) { $s=@stream_socket_client('tcp://'.$address,$errno,$error,0.05); if ($s) { fclose($s); break; } usleep(20000); }
    $base=parsed(request()); $empty=parsed(request(['apellido_tutor'=>'']));
    check($base[0]===200 && $base[1]===['1','2'] && $base[2]==='5' && $empty[1]===$base[1] && $empty[2]===$base[2],'missing and empty preserve first page and count');
    $second=parsed(request(['pagina'=>2])); check($second[1]===['3','4'] && $second[2]==='5','baseline second page');
    $a=parsed(request(['apellido_tutor'=>'Pérez']));
    check($a[0]===200 && $a[1]===['1','2'] && $a[2]==='3','surname filters shared infant names and count');
    check($a[4]->query('//label[contains(.,"Apellido del tutor")]/input[@name="apellido_tutor" and @value="Pérez"]')->length===1,'label and retained value');
    check(($a[3]['Siguiente']['apellido_tutor']??null)==='Pérez' && ($a[3]['Siguiente']['pagina']??null)==='2','next retains surname');
    $b=parsed(request(['apellido_tutor'=>'Pérez','pagina'=>2]));
    check($b[1]===['3'] && $b[2]==='3' && ($b[3]['Anterior']['apellido_tutor']??null)==='Pérez','second page and previous preserve surname');
    foreach ([['dni_tutor'=>'11111111','apellido_tutor'=>'Pérez'],['dni_tutor'=>'22222222','apellido_tutor'=>'Pérez']] as $i=>$q) {
        $r=parsed(request($q)); check($r[2]===($i?'0':'3') && $r[1]===($i?[]:['1','2']),'DNI and surname AND '.$i);
    }
    foreach (['%','_','!','%_!','<script>"\''] as $term) {
        $r=parsed(request(['apellido_tutor'=>$term])); check($r[1]===['5'] && $r[2]==='1','literal '.json_encode($term));
    }
    $r=parsed(request(['apellido_tutor'=>'<script>"\'']));
    check(!str_contains($r[5],'<script>"\'') && $r[4]->query('//input[@name="apellido_tutor"]')->item(0)?->getAttribute('value')==='<script>"\'','query and tutor content escaped in HTML');
    $r=parsed(request(['apellido_tutor'=>'perez'])); check($r[2]==='0','SQLite accent not silently folded');
    $r=parsed(request(['nombre'=>'Ana','dni'=>'10000004','dni_tutor'=>'22222222'])); check($r[1]===['4'] && $r[2]==='1','existing infant and tutor DNI filters preserved');
    [$code,$body]=request(['dni_tutor'=>'123']); check($code===422 && $body==='El DNI debe contener exactamente 8 dígitos.','existing invalid DNI response');
    echo "CHECKS $checks FAILURES $fail\n";
} finally {
    proc_terminate($p); foreach ($pipes as $pipe) fclose($pipe); proc_close($p);
}
exit($fail?1:0);
