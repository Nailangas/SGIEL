<?php
declare(strict_types=1);

// Render the real view in an isolated layout; no application bootstrap or database.
if (($argv[1] ?? '') === '--render') {
    $view = $argv[2];
    $est = (int)$argv[3];
    $esp = (int)$argv[4];
    $dir = sys_get_temp_dir() . '/sgiel-dashboard-' . bin2hex(random_bytes(8));
    mkdir($dir . '/dashboard', 0777, true);
    mkdir($dir . '/layout');
    copy($view, $dir . '/dashboard/index.php');
    foreach (['header', 'nav', 'footer'] as $part) file_put_contents($dir . '/layout/' . $part . '.php', '');
    register_shutdown_function(static function () use ($dir): void {
        foreach (['dashboard/index.php', 'layout/header.php', 'layout/nav.php', 'layout/footer.php'] as $file) unlink($dir . '/' . $file);
        rmdir($dir . '/dashboard'); rmdir($dir . '/layout'); rmdir($dir);
    });
    define('BASE_PATH', '/fixture');
    function escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    // Match config/bootstrap.php without loading its application dependencies.
    if (!function_exists('format_date_ar')) {
        function format_date_ar(?string $date): string {
            if ($date === null || trim($date) === '' || $date === '0000-00-00') return '-';
            $t = trim($date);
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $t)) return $t;
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $t, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1];
            $ts = strtotime($t);
            return $ts !== false ? date('d/m/Y', $ts) : $t;
        }
    }
    $admin = true; $user = ['role' => 'SuperAdmin'];
    $filtros = ['desde' => '2024-01-02', 'hasta' => '2024-01-31', 'turno' => 'Todos'];
    $kpis = ['infantes_activos' => 11, 'espera_fifo' => 7, 'personal_activo' => 3, 'raciones_periodo' => $est + $esp, 'alertas_pendientes' => 2, 'jornadas_inconclusas' => 4, 'polizas_vigentes' => 1];
    $dashboard1 = ['espacios' => [], 'totales' => ['pct_ocupacion_global' => 50, 'matriculados' => 5, 'cupo_maximo' => 10]];
    $dashboard2 = ['comedor' => ['total_estandar' => $est, 'total_especiales' => $esp, 'total_raciones' => $est + $esp], 'voluntariado' => []];
    require $dir . '/dashboard/index.php';
    exit;
}

$view = dirname(__DIR__) . '/views/dashboard/index.php';
if (($argv[1] ?? '') === '--preserve-only') {
    if (($argv[2] ?? '') !== '--baseline' || empty($argv[3]) || count($argv) !== 4 || !is_file($argv[3])) {
        fwrite(STDERR, "Usage: php tests/dashboard-presentation-contract.php --preserve-only --baseline PATH\n");
        exit(2);
    }
    $baseline = $argv[3];
    $failures = 0;
    foreach ([[0, 0], [4, 0], [0, 4], [3, 1]] as [$est, $esp]) {
        $outputs = [];
        foreach ([$baseline, $view] as $template) {
            $html = render($template, $est, $esp);
            $html = str_replace(['Espera FIFO (120h)', 'fichaje biométrico en terminal única'], ['Espera FIFO', 'fichaje con DNI y PIN en terminal única'], $html);
            if ($est + $esp === 0) {
                $start = strpos($html, '<!-- Resumen Comparativo SVG Donut Chart -->');
                $end = strpos($html, '<!-- Desglose Agregado Anónimo de Alérgenos', $start === false ? 0 : $start);
                if ($start === false || $end === false || $end <= $start) throw new RuntimeException('Cannot isolate zero chart');
                $html = substr($html, 0, $start) . '<!-- zero chart intentionally changed -->' . substr($html, $end);
            }
            $outputs[] = $html;
        }
        if ($outputs[0] !== $outputs[1]) {
            ++$failures;
            fwrite(STDERR, "FAIL: preservation $est/$esp\n");
        }
    }
    fwrite(STDOUT, "4 preservation comparisons, $failures failures\n");
    exit($failures ? 1 : 0);
}
$failures = 0; $checks = 0;
function check(bool $condition, string $message): void {
    global $failures, $checks;
    ++$checks;
    if (!$condition) { ++$failures; fwrite(STDERR, "FAIL: $message\n"); }
}
function render(string $view, int $est, int $esp): string {
    $command = [PHP_BINARY, __FILE__, '--render', $view, (string)$est, (string)$esp];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot start render');
    $html = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]); $code = proc_close($process);
    if ($code !== 0 || $err !== '') throw new RuntimeException("Render failed ($code): $err");
    return $html;
}
function xpath(string $html): DOMXPath {
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    libxml_clear_errors(); libxml_use_internal_errors($previous);
    return new DOMXPath($dom);
}
function text(DOMXPath $xp, string $query): string {
    $node = $xp->query($query)->item(0);
    return $node ? trim(preg_replace('/\s+/u', ' ', $node->textContent)) : '';
}
foreach ([[0, 0, 0, 0], [4, 0, 100, 0], [0, 4, 0, 100], [3, 1, 75, 25]] as [$est, $esp, $pctEst, $pctEsp]) {
    $xp = xpath(render($view, $est, $esp));
    $case = "$est/$esp";
    check(str_contains($xp->document->textContent, '02/01/2024') && str_contains($xp->document->textContent, '31/01/2024'), "$case formatted date range");
    check(text($xp, "//*[contains(@class,'kpi-card-title') and normalize-space(.)='Espera FIFO']") === 'Espera FIFO', "$case FIFO label");
    check($xp->query("//*[contains(text(),'Espera FIFO (120h)')]")->length === 0, "$case no fixed FIFO duration");
    check($xp->query("//a[contains(@class,'kpi-card') and @href='/fixture/infantes/espera']")->length === 1, "$case FIFO KPI card clickable");
    check($xp->query("//*[contains(@class,'home-modules')]")->length === 0, "$case no redundant home modules block");
    check($xp->query("//p[contains(.,'fichaje biométrico')]")->length === 0, "$case no biometric claim");
    $circles = $xp->query("//*[local-name()='svg' and @viewbox='0 0 100 100']/*[local-name()='circle' and (@stroke='#16a34a' or @stroke='#d97706')]");
    check($circles->length === 2, "$case chart segments present");
    foreach ([$pctEst, $pctEsp] as $i => $pct) {
        $node = $circles->item($i);
        $length = $node ? (float)explode(' ', $node->getAttribute('stroke-dasharray'))[0] : -1;
        check(abs($length - $pct * 251.32 / 100) < 0.01, "$case segment $i");
    }
    $card = "//h3[contains(.,'Raciones y Menús Especiales')]/../..";
    $summary = text($xp, $card);
    check(str_contains($summary, ($est + $esp) . ' Raciones Totales'), "$case total badge");
    check(str_contains($summary, 'Estándar: ' . $est . ($est + $esp ? " ($pctEst%)" : '')), "$case standard count");
    check(str_contains($summary, 'Dietas Esp.: ' . $esp . ($est + $esp ? " ($pctEsp%)" : '')), "$case special count");
    if ($est + $esp === 0) {
        check(str_contains($summary, 'Sin raciones registradas'), 'zero accessible explanation');
        check(!str_contains($summary, '100%'), 'zero has no false 100%');
        check((bool)preg_match('/\b0\s+Raciones\b/u', $summary), 'zero central count');
    }
}
fwrite(STDOUT, "$checks checks, $failures failures\n");
exit($failures ? 1 : 0);
