<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
foreach (['WhatsAppContact', 'PersonalVoluntario', 'TutorRegistry', 'TutorEditing', 'PersonnelRegistration', 'PersonnelEditing'] as $model) {
    require_once dirname(__DIR__) . '/models/' . $model . '.php';
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
// Minimal owned schema follows the SQLite registration/editing fixtures.
$db->exec(<<<'SQL'
CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT UNIQUE, nombre TEXT, apellido TEXT, parentesco TEXT, telefono_whatsapp TEXT, domicilio_barrio TEXT);
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT UNIQUE, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT, funcion_operativa TEXT, pin_fichaje TEXT, valor_hora TEXT, fecha_nacimiento TEXT, fecha_ingreso TEXT, activo INTEGER, id_usuario INTEGER);
CREATE TABLE auxiliar_sala (id_auxiliar INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER);
CREATE TABLE asignacion_sala_turno (id_auxiliar INTEGER, fecha_asignacion TEXT, estado_cobertura TEXT);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
SQL);
$tutor = new TutorRegistry($db);
$tutorEdit = new TutorEditing($db);
$person = new PersonnelRegistration($db);
$personEdit = new PersonnelEditing($db);
$t = ['dni'=>'30000001','nombre'=>'Test','apellido'=>'Tutor','parentesco'=>'Madre','telefono_whatsapp'=>'0981123456','telefono_region'=>'PY','domicilio_barrio'=>'Centro'];
$p = ['dni'=>'30000002','nombre'=>'Test','apellido'=>'Personal','telefono_whatsapp'=>'0981123456','telefono_region'=>'PY','funcion_operativa'=>'Cocina y Comedor','valor_hora'=>'10','pin'=>'0000'];
$count = 0;
function checkPhone(bool $ok, string $label): void {
    global $count;
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    $count++;
}
function snapshotPhone(PDO $db): array {
    $result = [];
    foreach (['tutor_responsable','personal_voluntario','auxiliar_sala','log_auditoria','sqlite_sequence'] as $table) {
        $result[$table] = $db->query('SELECT * FROM ' . $table)->fetchAll(PDO::FETCH_ASSOC);
    }
    return $result;
}
try {
    $tutor->create(TutorRegistry::validate($t), 1);
    $id = $person->create(PersonnelRegistration::validate($p), 1);
    checkPhone($tutorEdit->find(1)['telefono_whatsapp'] === '+595981123456', 'tutor PY create');
    checkPhone($personEdit->find($id)['telefono_whatsapp'] === '+595981123456', 'personnel PY create');
    foreach ([['+442079460018','AR','+442079460018'], ['+442079460018','PY','+442079460018'], ['0111523456789','AR','+5491123456789']] as $i => [$phone,$region,$expected]) {
        $newT = array_replace($t, ['dni'=>(string)(30000003 + 2 * $i), 'telefono_whatsapp'=>$phone, 'telefono_region'=>$region]);
        $newP = array_replace($p, ['dni'=>(string)(30000004 + 2 * $i), 'telefono_whatsapp'=>$phone, 'telefono_region'=>$region]);
        $tutor->create(TutorRegistry::validate($newT), 1);
        $newId = $person->create(PersonnelRegistration::validate($newP), 1);
        $found = $tutor->search($newT['dni']);
        checkPhone(count($found) === 1 && $found[0]['telefono_whatsapp'] === $expected, 'tutor create ' . $phone . ' ' . $region);
        checkPhone($personEdit->find($newId)['telefono_whatsapp'] === $expected, 'personnel create ' . $phone . ' ' . $region);
        checkPhone(count($tutor->search('')) === $i + 2 && (int)$db->query('SELECT COUNT(*) FROM personal_voluntario')->fetchColumn() === $i + 2, 'create parent fixture counts');
    }
    foreach ([['+442071838750','AR','+442071838750'], ['011 15 2345 6789','AR','+5491123456789'], ['0981123456','PY','+595981123456'], ['+442071838750','PY','+442071838750']] as [$phone,$region,$expected]) {
        $t['telefono_whatsapp'] = $p['telefono_whatsapp'] = $phone;
        $t['telefono_region'] = $p['telefono_region'] = $region;
        $tutorEdit->save(1, $t, 1);
        $p['snapshot'] = PersonnelEditing::fingerprint($personEdit->find($id));
        $personEdit->save($id, $p, 1);
        checkPhone($tutorEdit->find(1)['telefono_whatsapp'] === $expected, 'tutor edit ' . $phone . ' ' . $region);
        checkPhone($personEdit->find($id)['telefono_whatsapp'] === $expected, 'personnel edit ' . $phone . ' ' . $region);
    }
    foreach ([['0981123456','XX'], ['not a phone','PY']] as [$phone,$region]) {
        $badT = array_replace($t, ['telefono_whatsapp'=>$phone,'telefono_region'=>$region]);
        $badP = array_replace($p, ['telefono_whatsapp'=>$phone,'telefono_region'=>$region, 'snapshot'=>PersonnelEditing::fingerprint($personEdit->find($id))]);
        foreach ([static fn()=> $tutor->create(TutorRegistry::validate($badT), 1), static fn()=> $person->create(PersonnelRegistration::validate($badP), 1), static fn()=> $tutorEdit->save(1, $badT, 1), static fn()=> $personEdit->save($id, $badP, 1)] as $operation) {
            $before = snapshotPhone($db);
            try { $operation(); throw new RuntimeException('invalid phone accepted'); } catch (InvalidArgumentException) {}
            checkPhone(snapshotPhone($db) === $before, 'rejected input preserves rows, audit and counters');
        }
    }
    echo "OK phone country persistence: $count checks\n";
} catch (Throwable $error) {
    fwrite(STDERR, get_class($error) . ': ' . $error->getMessage() . "\n");
    exit(1);
}
