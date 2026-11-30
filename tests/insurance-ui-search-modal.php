<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', '');
$_SESSION = ['csrf' => bin2hex(random_bytes(32))];
function csrfToken(): string { return $_SESSION['csrf']; }
function validCsrf(): bool { return isset($_SESSION['csrf']) && is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'], $_POST['csrf']); }
function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function format_date_ar(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : '-'; }
function renderView(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require dirname(__DIR__) . '/views/' . $view . '.php';
}
function redirectTo(string $path): never
{
    throw new RuntimeException('Redirect to ' . $path);
}

$root = dirname(__DIR__);
require_once $root . '/models/InsurancePolicy.php';
require_once $root . '/controllers/InsuranceController.php';

$n = 0;
$messages = [];
function check(bool $ok, string $name): void
{
    global $n, $messages;
    if (!$ok) {
        foreach ($messages as $m) {
            echo $m;
        }
        fwrite(STDERR, "FAIL: $name\n");
        exit(1);
    }
    ++$n;
    $messages[] = "PASS: $name\n";
}

$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec('
    CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY, username TEXT);
    INSERT INTO usuario VALUES (1, "directora");
    CREATE TABLE poliza_seguro(id_poliza INTEGER PRIMARY KEY AUTOINCREMENT, numero_poliza TEXT UNIQUE, compania_aseguradora TEXT, tipo_cobertura TEXT, fecha_vigencia_desde TEXT, fecha_vencimiento TEXT, estado_poliza TEXT);
    CREATE TABLE poliza_seguro_version(id_version INTEGER PRIMARY KEY AUTOINCREMENT, id_poliza INTEGER, version INTEGER, id_usuario INTEGER, operacion TEXT, origen_anterior TEXT, anterior TEXT, posterior TEXT, capturado_en TEXT);
    CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
');
$db->exec("
    INSERT INTO poliza_seguro(numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vigencia_desde, fecha_vencimiento, estado_poliza) VALUES
    ('EBY-2026-01', 'Nación Seguros S.A.', 'Edilicio EBY', '2026-01-01', '2027-01-01', 'Vigente'),
    ('EBY-2026-02', 'Sancor Seguros', 'Responsabilidad Civil', '2026-01-01', '2026-12-05', 'Proxima a Vencer'),
    ('EBY-2025-03', 'Federación Patronal', 'Accidentes Personales Voluntariado', '2025-01-01', '2025-12-31', 'Vencida');
");

$controller = new InsuranceController(new InsurancePolicy($db));
$user = ['id_usuario' => 1, 'role' => 'SuperAdmin'];

// 1. Default listing shows all 3 policies, search bar, tooltips, modal templates & action payloads
$_GET = [];
ob_start();
$controller->list($user);
$fullHtml = ob_get_clean();

check(str_contains($fullHtml, 'EBY-2026-01') && str_contains($fullHtml, 'EBY-2026-02') && str_contains($fullHtml, 'EBY-2025-03'), 'all 3 policies rendered');
check(str_contains($fullHtml, 'id="btn-open-insurance-create"') && str_contains($fullHtml, 'id="insurance-create-tpl"') && str_contains($fullHtml, 'action="/seguros/guardar"'), 'modal creation button and form template present');
check(str_contains($fullHtml, 'sgiel-tooltip-wrapper') && str_contains($fullHtml, 'sgiel-tooltip-trigger') && str_contains($fullHtml, 'sgiel-tooltip-content'), 'interactive help tooltips present');
check(str_contains($fullHtml, '/seguros/editar?id=1&amp;accion=actualizar') && str_contains($fullHtml, '/seguros/editar?id=1&amp;accion=renovar'), 'edit and renew fallback links preserved');
check(str_contains($fullHtml, 'btn-policy-edit') && str_contains($fullHtml, 'btn-policy-renew') && str_contains($fullHtml, 'openEditOrRenewModal'), 'modal handlers for edit and renew present');
check(str_contains($fullHtml, '01/01/2027') && str_contains($fullHtml, 'Edificio EBY'), 'Argentine dates and coverage label rendered');

// Check revision token embedded in JSON payload
$dom = new DOMDocument();
@$dom->loadHTML('<?xml encoding="UTF-8">' . $fullHtml);
$xp = new DOMXPath($dom);
$editLinks = $xp->query('//a[contains(@class,"btn-policy-edit")]');
check($editLinks->length === 3, 'three edit buttons rendered');
$firstPayload = json_decode($editLinks->item(0)->getAttribute('data-policy-history'), true);
check(is_array($firstPayload) && preg_match('/^[a-f0-9]{64}$/D', (string)($firstPayload['revision'] ?? '')) === 1, 'revision token embedded for modal submission');

$tableText = static function (string $html): array {
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xp = new DOMXPath($dom);
    $rows = $xp->query('//table[contains(@class,"insurance-table")]/tbody/tr');
    $out = [];
    foreach ($rows as $r) {
        $out[] = $r->textContent;
    }
    return $out;
};

// 2. Search by query string (company name, case-insensitive)
$_GET = ['q' => 'sancor'];
ob_start();
$controller->list($user);
$qHtml = ob_get_clean();
$qRows = $tableText($qHtml);
check(count($qRows) === 1 && str_contains($qRows[0], 'EBY-2026-02'), 'search by company filters table rows');

// 3. Filter by estado = Vencida
$_GET = ['estado' => 'Vencida'];
ob_start();
$controller->list($user);
$stHtml = ob_get_clean();
$stRows = $tableText($stHtml);
check(count($stRows) === 1 && str_contains($stRows[0], 'EBY-2025-03') && str_contains($stHtml, 'Mostrando <strong>1</strong> de <strong>3</strong>'), 'filter by status filters table while preserving global count');

// 4. Filter by cobertura = Edilicio EBY
$_GET = ['cobertura' => 'Edilicio EBY'];
ob_start();
$controller->list($user);
$covHtml = ob_get_clean();
$covRows = $tableText($covHtml);
check(count($covRows) === 1 && str_contains($covRows[0], 'EBY-2026-01'), 'filter by coverage filters table rows');

// 5. Top bar actions, quick selector list, monthly coverage timeline, and alert links
check(str_contains($fullHtml, 'id="btn-open-insurance-global-history"') && str_contains($fullHtml, 'Historial de cambios'), 'top bar global history button present');
check(str_contains($fullHtml, 'id="insurance-quick-jump"') && str_contains($fullHtml, 'id="insurance-quick-list"'), 'quick-jump select and datalist for policy/company present');
check(str_contains($fullHtml, 'ins-month-strip') && str_contains($fullHtml, 'ins-progress-track') && str_contains($fullHtml, 'Adeuda renovación'), 'auto-insurance style monthly strip, progress bar and overdue status present');
check(str_contains($fullHtml, '/alertas?tipo=Vencimiento+Seguro+EBY') && str_contains($fullHtml, '/configuracion#alerta_seguro_dias'), 'top bar alert inbox and settings threshold shortcuts present');

// 6. Alerts view redirects Vencimiento Seguro EBY straight to filtered policy in /seguros
$alertsView = file_get_contents($root . '/views/alerts/index.php');
check(is_string($alertsView) && str_contains($alertsView, '/seguros?q=') && str_contains($alertsView, 'Ir a Póliza en Seguros EBY'), 'insurance alerts link directly to specific policy on /seguros');

foreach ($messages as $m) {
    echo $m;
}
echo "CHECKS $n FAILURES 0\n";
