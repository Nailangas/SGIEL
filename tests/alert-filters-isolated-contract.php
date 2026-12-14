<?php
declare(strict_types=1);
// Isolated synthetic GET rendering; no application bootstrap or private configuration.
require __DIR__ . '/../models/SystemAlert.php';
require __DIR__ . '/../controllers/AlertController.php';
define('BASE_PATH', '');
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
function renderView(string $view, array $data = []): void { extract($data); require __DIR__ . '/../views/' . $view . '.php'; }
function snapshot(PDO $db): array {
    $out = [];
    foreach (['alerta_sistema', 'log_auditoria', 'sqlite_sequence'] as $table) {
        $out[$table] = $db->query("SELECT * FROM $table ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    }
    return $out;
}
$count = 0;
$reports = [];
function check(bool $ok, string $label): void {
    global $count, $reports;
    if (!$ok) throw new RuntimeException($label);
    $count++;
    $reports[] = "PASS $label\n";
}
function selected(string $html, string $name): array {
    if ($name === 'prioridad') {
        if (preg_match('~<input type="hidden" name="prioridad" value="([^"]*)"~', $html, $hidden) && $hidden[1] !== '') {
            return [$hidden[1]];
        }
        return [];
    }
    if (!preg_match('~<select name="' . preg_quote($name, '~') . '"[^>]*>(.*?)</select>~s', $html, $select)) throw new RuntimeException("missing select $name");
    preg_match_all('~<option value="([^"]*)"\s+selected\s*>~', $select[1], $matches);
    return $matches[1];
}
try {
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sgiel-alert-filters-' . bin2hex(random_bytes(8));
    if (!mkdir($dir, 0700)) throw new RuntimeException('cannot create synthetic fixture directory');
    fwrite(STDERR, "FIXTURE $dir\n");
    $db = new PDO('sqlite:' . $dir . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE alerta_sistema (id_alerta INTEGER PRIMARY KEY AUTOINCREMENT, tipo_alerta TEXT, prioridad TEXT, mensaje TEXT, leida INTEGER, fecha_creacion TEXT, id_jornada INTEGER, id_asignacion INTEGER, id_infante INTEGER, id_infante_apto INTEGER, id_espacio_alerta INTEGER, enlace_whatsapp_uri TEXT); CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, nombre TEXT, apellido TEXT); CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY, nombre TEXT, telefono_whatsapp TEXT); CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT); CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY, id_voluntario INTEGER); CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, nombre TEXT, apellido TEXT); CREATE TABLE log_auditoria (id INTEGER PRIMARY KEY AUTOINCREMENT, detalle TEXT)');
    $insert = $db->prepare('INSERT INTO alerta_sistema(tipo_alerta,prioridad,mensaje,leida,fecha_creacion) VALUES(?,?,?,?,?)');
    foreach ([
        ['Sala Descubierta','Media','MARK-A',0,'2026-01-01 10:00:00'],
        ['Dosis Pendiente','Critica','MARK-B',0,'2026-01-02 10:00:00'],
        ['Sala Descubierta','Critica','MARK-C',0,'2026-01-03 10:00:00'],
        ['Sala Descubierta','Critica','MARK-D',0,'2026-01-03 10:00:00'],
        ['Sala Descubierta','Baja','MARK-E',1,'2026-01-04 10:00:00'],
        ['Dosis Pendiente','Critica','MARK-F',1,'2026-01-05 10:00:00'],
        ['Dosis Pendiente','Baja','MARK-G',0,'2026-01-06 10:00:00'],
    ] as $row) $insert->execute($row);
    $db->exec("INSERT INTO log_auditoria(detalle) VALUES('synthetic audit sentinel')");
    $before = snapshot($db);
    $controller = new AlertController(new SystemAlert($db));
    $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/alertas';
    foreach ([
        ['default', [], ['D','C','B','A','G'], ['', 'pendiente', '']],
        ['all', ['estado'=>''], ['D','C','B','A','G','F','E'], ['', '', '']],
        ['resolved', ['estado'=>'resuelta'], ['F','E'], ['', 'resuelta', '']],
        ['intersection', ['estado'=>'', 'tipo'=>' Sala Descubierta ', 'prioridad'=>' Critica '], ['D','C'], ['Sala Descubierta', '', 'Critica']],
        ['empty', ['estado'=>'resuelta', 'tipo'=>'Sala Descubierta', 'prioridad'=>'Media'], [], ['Sala Descubierta', 'resuelta', 'Media']],
    ] as [$name, $query, $expected, $controls]) {
        $_GET = $query; $_SESSION = []; http_response_code(200);
        ob_start(); $controller->index(['role'=>'SuperAdmin']); $html = ob_get_clean();
        preg_match_all('/MARK-([A-G])/', $html, $found);
        // Each message appears once as visible text and once in the detail payload.
        $actual = array_values(array_unique($found[1]));
        check(http_response_code() === 200, "$name: status");
        check($actual === $expected, "$name: exact visible fixture order");
        check(selected($html, 'tipo') === ($controls[0] === '' ? [] : [$controls[0]]), "$name: selected type");
        check(selected($html, 'estado') === [$controls[1]], "$name: selected state");
        check(selected($html, 'prioridad') === ($controls[2] === '' ? [] : [$controls[2]]), "$name: selected priority");
        check(str_contains($html, '5 pendientes'), "$name: pending count");
        check((bool)str_contains($html, 'No hay alertas en esta vista con los filtros seleccionados.') === ($expected === []), "$name: empty state");
        check(snapshot($db) === $before, "$name: all fixture rows and counters unchanged");
    }
    echo implode('', $reports), "OK $count assertions\n";
} catch (Throwable $e) {
    fwrite(STDERR, implode('', $reports));
    fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n");
    exit(1);
}
