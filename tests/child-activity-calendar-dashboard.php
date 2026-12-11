<?php
declare(strict_types=1);
require __DIR__.'/fixtures/child-activity-calendar-dashboard.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
foreach ([
    'CREATE TABLE matricula(id_infante INTEGER,id_matricula INTEGER,id_espacio INTEGER,estado_matricula TEXT)',
    'CREATE TABLE lista_espera(estado_espera TEXT)',
    'CREATE TABLE personal_voluntario(id_voluntario INTEGER,activo INTEGER,nombre TEXT,apellido TEXT,funcion_operativa TEXT,fecha_nacimiento TEXT)',
    'CREATE TABLE alerta_sistema(leida INTEGER)',
    'CREATE TABLE jornada(estado_jornada TEXT,fecha TEXT,horas_trabajadas REAL,id_voluntario INTEGER)',
    'CREATE TABLE poliza_seguro(estado_poliza TEXT,fecha_vencimiento TEXT,numero_poliza TEXT,compania_aseguradora TEXT,tipo_cobertura TEXT)',
    'CREATE TABLE orden_comedor(fecha TEXT,turno TEXT,total_presentes INTEGER,raciones_estandar INTEGER,raciones_especiales_alergia INTEGER)',
    'CREATE TABLE espacio_formativo(id_espacio INTEGER,nombre_espacio TEXT,turno TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER,activo INTEGER)',
    'CREATE TABLE asistencia_infante(id_asistencia INTEGER,id_matricula INTEGER,fecha TEXT,estado_presentismo TEXT)',
    'CREATE TABLE alergia_infante(alergeno TEXT,activa INTEGER)',
    'CREATE TABLE infante(id_infante INTEGER,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,estado_expediente TEXT)',
    'CREATE TABLE ficha_medica(id_ficha INTEGER,id_infante INTEGER)',
    'CREATE TABLE apto_fisico(id_ficha INTEGER,fecha_vencimiento TEXT)',
] as $sql) $db->exec($sql);
$today = date('Y-m-d');
$q = $db->prepare("INSERT INTO personal_voluntario VALUES(1,1,'Ada','Ejemplo','Apoyo',?)"); $q->execute([$today]);
$q = $db->prepare("INSERT INTO poliza_seguro VALUES('Vigente',?,'P123','Aseguradora','Edificio')"); $q->execute([$today]);
$baseline = dashboardRender($db);
$checks = 0; $failures = 0;
function verify(bool $condition, string $label): void { global $checks, $failures; ++$checks; if (!$condition) { ++$failures; fwrite(STDERR,"FAIL: $label\n"); } }
verify(str_contains($baseline, 'Calendario infantil pendiente de instalación'), 'missing table notice');
$db->exec('CREATE TABLE child_activity_calendar(id INTEGER,activity_date TEXT,activity TEXT,status TEXT,label TEXT,source TEXT,provisional INTEGER,start_time TEXT,end_time TEXT)');
$q=$db->prepare('INSERT INTO child_activity_calendar VALUES(?,?,?,?,?,?,?,?,?)');
$q->execute([1,$today,'workshop','pending','Taller <script>alert(1)</script>','Fuente provisional',1,null,null]);
$q->execute([2,$today,'daycare','open','Guardería','Plan provisional',1,'08:00','12:00']);
$q->execute([3,date('Y-m-d',strtotime('+18 days')),'school','closed','Fuera de rango','Plan',1,null,null]);
$html=dashboardRender($db);
verify(str_contains($html, 'Actividad infantil'), 'child scope label');
verify(str_contains($html, 'Pendiente'), 'pending status');
verify(str_contains($html, 'Provisional'), 'provisional label');
verify(str_contains($html, 'Taller'), 'persisted workshop');
verify(str_contains($html, 'Guardería'), 'persisted daycare');
verify(str_contains($html, '08:00') && str_contains($html, '12:00'), 'time window');
verify(str_contains($html, 'Taller &lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($html, '<script>alert(1)</script>'), 'escape untrusted label');
verify(str_contains($html, '/calendario-infantil'), 'calendar link');
verify(!str_contains($html, 'Fuera de rango'), 'outside strip omitted');
verify(!str_contains($html, 'Calendario infantil pendiente de instalación'), 'installed table no notice');
foreach (['Ada','Ejemplo','P123','Aseguradora'] as $needle) verify(str_contains($baseline,$needle) && str_contains($html,$needle), "existing event $needle preserved");
function payloads(string $html): array {
    $dom = new DOMDocument(); $old = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html); libxml_clear_errors(); libxml_use_internal_errors($old);
    $xp = new DOMXPath($dom); $result = [];
    foreach ($xp->query('//*[@data-cal-payload]') as $node) $result[] = json_decode($node->getAttribute('data-cal-payload'), true, 512, JSON_THROW_ON_ERROR);
    return $result;
}
verify(payloads($baseline) === payloads($html) && count(payloads($html)) > 0, 'legacy calendar payload differential unchanged');
$db->exec('DROP TABLE child_activity_calendar');
$db->exec('CREATE TABLE child_activity_calendar(id INTEGER)');
try { dashboardRender($db); verify(false, 'other database errors propagate'); } catch (PDOException $e) { while (ob_get_level()) ob_end_clean(); verify(true, 'other database errors propagate'); }
fwrite(STDOUT,"$checks checks, $failures failures\n"); exit($failures ? 1 : 0);
