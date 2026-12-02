<?php
declare(strict_types=1);
// Public APIs/controllers with synthetic SQLite only; never loads Database/bootstrap.
ob_start();
require_once dirname(__DIR__) . '/vendor/autoload.php';
foreach (['PersonalVoluntario','WhatsAppContact','DirectorPolicy','PersonnelRegistration','PersonnelEditing','TutorRegistry','TutorEditing','InfantRegistry','InfantEditing','InfantMatriculation','KioskAttendance','KioskTerminal'] as $c) require_once dirname(__DIR__) . '/models/' . $c . '.php';
foreach (['PersonnelController','PersonnelRegistrationController','TutorController','InfantController','MatriculationController','KioskController'] as $c) require_once dirname(__DIR__) . '/controllers/' . $c . '.php';
function validCsrf(): bool { return true; }
function escape(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function renderView(string $v, array $data): void { echo json_encode($data, JSON_UNESCAPED_UNICODE); }
final class DniRedirect extends RuntimeException {}
function redirectTo(string $p): never { http_response_code(303); throw new DniRedirect($p); }
final class DniPDO extends PDO {
    public int $calls = 0;
    public function beginTransaction(): bool { ++$this->calls; return parent::beginTransaction(); }
    public function prepare(string $q, array $o = []): PDOStatement|false { ++$this->calls; return parent::prepare($q,$o); }
    public function query(string $q, ?int $mode = null, mixed ...$args): PDOStatement|false { ++$this->calls; return parent::query($q,$mode,...$args); }
}
function fixture(): DniPDO {
    $d = new DniPDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $d->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT,funcion_operativa TEXT,pin_fichaje TEXT,valor_hora TEXT,activo INTEGER);
    INSERT INTO personal_voluntario(id_usuario,dni,funcion_operativa,activo) VALUES(1,'99999999','Directora',1);
    CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY AUTOINCREMENT,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT);
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY AUTOINCREMENT,id_tutor INTEGER,dni TEXT UNIQUE,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,estado_expediente TEXT,escuela_contra_turno TEXT);
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,grupo_sanguineo TEXT,factor_rh TEXT,peso_kg REAL,talla_cm REAL,derivacion_caps23 INTEGER,ultima_actualizacion TEXT);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER NOT NULL,estado_matricula TEXT);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,turno TEXT NOT NULL CHECK(turno IN ('Manana','Tarde')));
    CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
    CREATE TABLE disponibilidad_auxiliar(id_auxiliar INTEGER,dia_semana INTEGER,turno TEXT,disponible INTEGER);
    CREATE TABLE asignacion_sala_turno(id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,estado_cobertura TEXT,turno TEXT);
    CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY AUTOINCREMENT,id_voluntario INTEGER,fecha TEXT,hora_entrada TEXT,hora_salida TEXT,estado_jornada TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
    CREATE TABLE dispositivo_fichaje(id_dispositivo INTEGER PRIMARY KEY,token_hash TEXT,vence_en INTEGER,revocado_en INTEGER);");
    return $d;
}
function state(PDO $d): array {
    $s=[];
    foreach (['personal_voluntario','tutor_responsable','infante','ficha_medica','matricula','espacio_formativo','jornada','log_auditoria','sqlite_sequence'] as $t) $s[$t]=$d->query('SELECT * FROM '.$t.' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    return $s;
}
$checks=$failures=0;
function check(bool $v,string $label): void { global $checks,$failures; ++$checks; if (!$v) ++$failures; echo ($v?'PASS ':'FAIL ').$label."\n"; }
function person(mixed $dni): array { return ['dni'=>$dni,'nombre'=>'Prueba','apellido'=>'Sintética','telefono_whatsapp'=>'+54 9 376 4123456','funcion_operativa'=>'Directora','valor_hora'=>'10.00','pin'=>'0123']; }
function tutor(mixed $dni): array { return ['dni'=>$dni,'nombre'=>'Tutor','apellido'=>'Sintético','parentesco'=>'Madre','telefono_whatsapp'=>'+54 9 376 4123456','domicilio_barrio'=>'Barrio']; }
function infant(mixed $dni): array { return ['dni'=>$dni,'nombre'=>'Infante','apellido'=>'Sintético','fecha_nacimiento'=>'2020-02-29','escuela_contra_turno'=>'','id_tutor'=>'1']; }
$invalid=['1234567','123456789','1234a678','12.34567','+1234567','-1234567',' 12345678','12345678 ','12345678\n',"12345678\n",'１２３４５６７８','١٢٣٤٥٦٧٨',12345678,[],null];
foreach ($invalid as $i=>$dni) {
    $d=fixture(); $before=state($d); $d->calls=0;
    $ops=[
        'personal create'=>fn()=>(new PersonnelRegistration($d))->create(PersonnelRegistration::validate(person($dni)),1),
        'personal edit'=>fn()=>(new PersonnelEditing($d))->save(1,person($dni),1),
        'tutor create'=>fn()=>(new TutorRegistry($d))->create(TutorRegistry::validate(tutor($dni)),1),
        'tutor edit'=>fn()=>(new TutorEditing($d))->save(1,tutor($dni),1),
        'infant edit'=>fn()=>(new InfantEditing($d))->save(1,infant($dni),1),
        'integral infant'=>fn()=>(new InfantMatriculation($d))->registerAndEnroll(infant($dni),tutor('87654321'),null,2026,1),
        'integral tutor'=>fn()=>(new InfantMatriculation($d))->registerAndEnroll(infant('87654321'),tutor($dni),null,2026,1),
        'waitlist infant'=>fn()=>(new InfantRegistry($d))->enqueue(['dni_infante'=>$dni,'dni_tutor'=>'87654321','fecha_nacimiento'=>'2020-02-29','nombre_infante'=>'Prueba','apellido_infante'=>'Sintética'],1),
        'waitlist tutor'=>fn()=>(new InfantRegistry($d))->enqueue(['dni_infante'=>'87654321','dni_tutor'=>$dni,'fecha_nacimiento'=>'2020-02-29','nombre_infante'=>'Prueba','apellido_infante'=>'Sintética'],1),
        'infant search'=>fn()=>(new InfantRegistry($d))->search(['dni'=>$dni],1,10),
        'tutor filter'=>fn()=>(new InfantRegistry($d))->search(['dni_tutor'=>$dni],1,10),
    ];
    $ops['direct personnel search']=fn()=>(new PersonalVoluntario($d))->search(['dni'=>$dni,'estado'=>'1','nombre'=>'','rol'=>'','turno'=>''],1,10);
    if (is_string($dni)) {
        $ops['tutor search']=fn()=>(new TutorRegistry($d))->search($dni);
        $ops['kiosk']=fn()=>(new KioskAttendance($d))->recordPunch($dni,'0123');
    }
    foreach ($ops as $label=>$op) {
        $d->calls=0; $rejected=false;
        try { $op(); } catch (InvalidArgumentException) { $rejected=true; } catch (Throwable) {}
        $calls=$d->calls; $same=state($d)===$before;
        check($rejected && $calls===0 && $same && !$d->inTransaction(),"$label invalid#$i: rejected before query/transaction; all rows/audit/counters unchanged");
    }
    $_GET=['dni'=>$dni]; http_response_code(200); $d->calls=0; ob_start();
    try { (new PersonnelController(new PersonalVoluntario($d)))->index(); } catch (Throwable) {}
    $out=ob_get_clean();
    check(http_response_code()===400 && $out==='Filtros de personal inválidos.' && $d->calls===0,"personnel controller invalid#$i exact400/no query");
    $_GET=['dni'=>$dni]; http_response_code(200); $d->calls=0; ob_start();
    try { (new InfantController(new InfantRegistry($d),$d))->search(['id_usuario'=>1]); } catch (Throwable) {}
    $out=ob_get_clean();
    check(http_response_code()===422 && $out==='El DNI debe contener exactamente 8 dígitos.' && $d->calls===0,"infant controller invalid#$i exact422/no query");
}
foreach (['01234567','00000000'] as $dni) {
    $d=fixture();
    $p=PersonnelRegistration::validate(person($dni)); $id=(new PersonnelRegistration($d))->create($p,1);
    $t=TutorRegistry::validate(tutor($dni)); (new TutorRegistry($d))->create($t,1);
    $result=(new InfantMatriculation($d))->registerAndEnroll(infant($dni),['id_tutor'=>1],null,2026,1);
    check($p['dni']===$dni && $t['dni']===$dni && (new PersonnelEditing($d))->find($id)['dni']===$dni && (new InfantEditing($d))->find($result['id_infante'])['dni']===$dni,"$dni accepted/stored as string; no padding/cast");
    check((new TutorRegistry($d))->search($dni)[0]['dni']===$dni && (new InfantRegistry($d))->search(['dni'=>$dni,'dni_tutor'=>$dni],1,10)['rows'][0]['dni']===$dni,"$dni full exact queries preserve zeroes");
    (new TutorEditing($d))->save(1,tutor($dni),1);
    (new InfantEditing($d))->save(1,infant($dni),1);
    (new PersonnelEditing($d))->save($id,array_merge(person($dni),['snapshot'=>PersonnelEditing::fingerprint((new PersonnelEditing($d))->find($id))]),1);
    check(count(state($d)['log_auditoria'])===3,'valid unchanged edits preserve no-op/audit contract');
    $punch=(new KioskAttendance($d))->recordPunch($dni,'0123');
    check($punch['tipo']==='ENTRADA' && count(state($d)['jornada'])===1,'PIN4 with initial zero still records one attendance');
    $before=state($d); $d->calls=0; $rejected=false;
    try { (new KioskAttendance($d))->recordPunch($dni,'123'); } catch (InvalidArgumentException $e) { $rejected=$e->getMessage()==='DNI o PIN con formato inválido.'; }
    $calls=$d->calls;
    check($rejected && $calls===0 && state($d)===$before,'PIN3 rejected with generic error and no attendance effects');
    check(count((new TutorRegistry($d))->search(''))===1 && (new InfantRegistry($d))->search([],1,10)['total']===1,'empty searches retain list intent');
}
$d=fixture();
check((new PersonalVoluntario($d))->search(['dni'=>'','estado'=>'1','nombre'=>'','rol'=>'','turno'=>''],1,10)['total']===1,'direct personnel empty DNI retains listing');
check((new PersonalVoluntario($d))->search(['dni'=>'00000000','estado'=>'1','nombre'=>'','rol'=>'','turno'=>''],1,10)['total']===0,'direct personnel valid zero DNI accepted as exact filter');
// Controller boundaries retain raw input, exact public errors and pre-existing policy reads.
foreach (['1234567','123456789',' 01234567','01234567 ',"01234567\n",'１２３４５６７８'] as $dni) {
    $d=fixture(); $before=state($d); $_POST=person($dni); http_response_code(200); ob_start();
    (new PersonnelRegistrationController(new PersonnelRegistration($d)))->save(['id_usuario'=>1]);
    $out=ob_get_clean();
    check(http_response_code()===422 && $out===json_encode(['error'=>'Datos inválidos o DNI ya registrado. Revisá los campos.','values'=>$_POST],JSON_UNESCAPED_UNICODE) && state($d)===$before,'registration controller rejects raw DNI, exact422 and no effects');
    $_GET=['dni'=>$dni]; http_response_code(200); ob_start();
    (new TutorController(new TutorRegistry($d),new DirectorPolicy($d)))->handle(['id_usuario'=>1]);
    check(http_response_code()===422 && ob_get_clean()==='El DNI debe contener exactamente 8 dígitos.' && state($d)===$before,'tutor search exact422 after existing director policy; no effects');
    $_POST=['dni'=>$dni,'nombre'=>'Prueba','apellido'=>'Sintética','fecha_nacimiento'=>'2020-02-29','tutor_dni'=>'87654321'];
    $expectedSession=['mat_create_old'=>$_POST,'mat_create_error'=>'El DNI debe contener exactamente 8 dígitos.'];
    $_SESSION=[]; $d->calls=0; http_response_code(200); ob_start(); $location='';
    try { (new MatriculationController(new InfantMatriculation($d),$d))->createSubmit(['id_usuario'=>1]); } catch (DniRedirect $e) { $location=$e->getMessage(); }
    $calls=$d->calls;
    check(http_response_code()===303 && ob_get_clean()==='' && $location==='/infantes/alta' && $_SESSION===$expectedSession && $calls===0 && !$d->inTransaction() && state($d)===$before,'integral controller preserves raw DNI; exact redirect/session; no tutor/infant writes');
    $_SERVER['REMOTE_ADDR']='127.0.0.1'; $_SERVER['HTTP_HOST']='localhost'; $_COOKIE[KioskTerminal::COOKIE]=str_repeat('a',64);
    $q=$d->prepare('INSERT INTO dispositivo_fichaje VALUES(1,?,?,NULL)'); $q->execute([hash('sha256',$_COOKIE[KioskTerminal::COOKIE]),time()+60]);
    $_POST=['dni'=>$dni,'pin'=>'0123']; $_SESSION=[]; http_response_code(200); ob_start();
    (new KioskController(new KioskAttendance($d),new KioskTerminal($d),new DirectorPolicy($d)))->punch();
    check(http_response_code()===422 && ob_get_clean()==='DNI o PIN con formato inválido.' && $_SESSION===[] && state($d)===$before,'authorized kiosk invalid DNI exact generic422; no attendance or identity disclosure');
}
// Actual terminal policy is still checked before validation, never bypassed by a valid DNI.
$d=fixture(); $_COOKIE=[]; $_POST=['dni'=>'01234567','pin'=>'0123']; http_response_code(200); ob_start();
(new KioskController(new KioskAttendance($d),new KioskTerminal($d),new DirectorPolicy($d)))->punch();
check(http_response_code()===403 && ob_get_clean()==='Terminal no habilitada.' && count(state($d)['jornada'])===0,'unauthorized terminal remains403/no attendance');
echo "CHECKS $checks FAILURES $failures\n"; ob_end_flush(); exit($failures?1:0);
