<?php
declare(strict_types=1);
// Isolated synthetic fixture; never loads application configuration or a live database.
require_once dirname(__DIR__) . '/models/InfantRegistry.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY,dni TEXT,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT);
CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,id_tutor INTEGER,dni TEXT,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,estado_expediente TEXT);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,turno TEXT);
CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,estado_matricula TEXT);
INSERT INTO espacio_formativo VALUES(1,'Uno','Manana'),(2,'Dos','Tarde'),(3,'Tres','Manana');
INSERT INTO infante VALUES
 (1,NULL,'00000004','Ana','Alfa','2020-01-01','Activo'),
 (2,NULL,'00000002','Beto','Beta','2020-01-01','Activo'),
 (3,NULL,'00000003','Cata','Gamma','2020-01-01','Activo'),
 (4,NULL,'00000001','Dora','Delta','2020-01-01','Aspirante'),
 (5,NULL,'00000005','Eva','Epsilon','2020-01-01','Activo');
INSERT INTO matricula VALUES
 (10,1,1,2024,'Vigente'),(11,1,2,2024,'Vigente'),(12,1,3,2025,'Vigente'),
 (13,1,1,2023,'Inactiva'),(20,2,1,2025,'Vigente'),(21,2,3,2025,'Vigente'),
 (30,3,2,2024,'Inactiva'),(40,4,2,2024,'Vigente');");
$model = new InfantRegistry($db);
$checks = 0; $failures = 0;
function verifySearch(string $label, array $filters, int $page, int $limit, int $total, array $expected): void {
    global $model, $checks, $failures;
    $result = $model->search($filters, $page, $limit);
    $actual = array_map(static fn(array $row): array => [(int)$row['id_infante'], $row['id_matricula'] === null ? null : (int)$row['id_matricula'], $row['id_espacio'] === null ? null : (int)$row['id_espacio'], $row['turno']], $result['rows']);
    $ids = array_column($actual, 0);
    $ok = $result['total'] === $total && $result['page'] === $page && $result['limit'] === $limit && $actual === $expected && count($ids) === count(array_unique($ids));
    $checks++;
    if (!$ok) { $failures++; echo 'FAIL ' . $label . ' expected ' . json_encode([$total,$expected]) . ' actual ' . json_encode([$result['total'],$actual]) . "\n"; }
    else echo 'PASS ' . $label . "\n";
}
verifySearch('default cycle descending, id descending, unrelated and inactive enrollment', [], 1, 20, 5, [[1,12,3,'Manana'],[2,21,3,'Manana'],[4,40,2,'Tarde'],[5,null,null,null],[3,null,null,null]]);
verifySearch('space chooses matching enrollment even when not default', ['id_espacio'=>1], 1, 20, 2, [[1,10,1,'Manana'],[2,20,1,'Manana']]);
verifySearch('space two and unrelated infant', ['id_espacio'=>2], 1, 20, 2, [[1,11,2,'Tarde'],[4,40,2,'Tarde']]);
verifySearch('turno selects matching enrollment', ['turno'=>'Manana'], 1, 20, 2, [[1,12,3,'Manana'],[2,21,3,'Manana']]);
verifySearch('combined matching space and turno', ['id_espacio'=>3,'turno'=>'Manana'], 1, 20, 2, [[1,12,3,'Manana'],[2,21,3,'Manana']]);
verifySearch('combined conflicting space and turno', ['id_espacio'=>1,'turno'=>'Tarde'], 1, 20, 0, []);
verifySearch('sin sala flag excludes aspirants and inactive histories', ['sin_sala'=>'1'], 1, 20, 2, [[5,null,null,null],[3,null,null,null]]);
verifySearch('sin sala space alias', ['id_espacio'=>'sin_sala'], 1, 20, 2, [[5,null,null,null],[3,null,null,null]]);
verifySearch('pagination first page', [], 1, 2, 5, [[1,12,3,'Manana'],[2,21,3,'Manana']]);
verifySearch('pagination second page', [], 2, 2, 5, [[4,40,2,'Tarde'],[5,null,null,null]]);
verifySearch('pagination last page', [], 3, 2, 5, [[3,null,null,null]]);
verifySearch('dni descending order preserved', ['orden'=>'dni','dir'=>'desc'], 1, 20, 5, [[5,null,null,null],[1,12,3,'Manana'],[3,null,null,null],[2,21,3,'Manana'],[4,40,2,'Tarde']]);
verifySearch('name descending order preserved', ['dir'=>'desc'], 1, 20, 5, [[3,null,null,null],[5,null,null,null],[4,40,2,'Tarde'],[2,21,3,'Manana'],[1,12,3,'Manana']]);
echo "CHECKS $checks FAILURES $failures\n";
exit($failures ? 1 : 0);
