<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/AnnualReportAI.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY AUTOINCREMENT, tipo_cobertura TEXT, estado_poliza TEXT, compania_aseguradora TEXT, numero_poliza TEXT, fecha_vigencia_desde TEXT, fecha_vencimiento TEXT);
CREATE TABLE insurance_incident(id INTEGER PRIMARY KEY AUTOINCREMENT, detail TEXT);
INSERT INTO poliza_seguro VALUES(1,'Edilicio EBY','Vigente','Compañía','123','2020-01-01','2099-01-01');
INSERT INTO insurance_incident(detail) VALUES('Incidencia registrada');");
$model = new AnnualReportAI($db);
$state = static function () use ($db): array {
    return array_map(static fn($table) => $db->query("SELECT * FROM $table ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC), ['poliza_seguro','insurance_incident','sqlite_sequence']);
};
foreach (['incidencia registrada', 'sin incidencias', 'sin pólizas'] as $case) {
    if ($case === 'sin incidencias') $db->exec('DELETE FROM insurance_incident');
    if ($case === 'sin pólizas') $db->exec('DELETE FROM poliza_seguro');
    $before = $state();
    $snapshot = $model->getPoliciesSnapshot();
    $text = $snapshot['ddjj_text'];
    if (str_contains($text, 'no se registraron siniestros') || str_contains($text, 'NO SINIESTRALIDAD') || !str_contains($text, 'no acredita ausencia de siniestros ni cobertura efectiva') || !str_contains($text, 'no constituye una declaración legal automática')) throw new RuntimeException("Texto no sustentado o sin salvedad: $case: $text");
    if ($state() !== $before) throw new RuntimeException("La consulta modificó datos: $case");
    if ($case === 'incidencia registrada' && (count($snapshot['policies']) !== 1 || !str_contains($text, '123') || $snapshot['expired_count'] !== 0 || $snapshot['expiring_count'] !== 0)) throw new RuntimeException('Se alteró el detalle o conteo de pólizas');
    if ($case === 'sin pólizas' && (count($snapshot['policies']) !== 0 || count($snapshot['missing_coverages']) !== 3)) throw new RuntimeException('Se alteró el estado sin pólizas');
    echo "PASS $case\n";
}
$db->exec('DROP TABLE poliza_seguro');
$before = $state = $db->query('SELECT * FROM sqlite_sequence ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC);
$text = $model->getPoliciesSnapshot()['ddjj_text'];
if (str_contains($text, 'NO SINIESTRALIDAD') || !str_contains($text, 'no acredita ausencia de siniestros ni cobertura efectiva') || !str_contains($text, 'no constituye una declaración legal automática') || $before !== $db->query('SELECT * FROM sqlite_sequence ORDER BY 1')->fetchAll(PDO::FETCH_ASSOC)) throw new RuntimeException('Texto o estado incorrecto sin tabla');
echo "PASS sin tabla de pólizas\n";
