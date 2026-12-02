<?php
declare(strict_types=1);

// Render the real dashboard with synthetic spaces and an empty layout, without a database.
$dir = sys_get_temp_dir() . '/sgiel-svg-' . bin2hex(random_bytes(8));
mkdir($dir . '/dashboard', 0777, true);
mkdir($dir . '/layout');
copy(dirname(__DIR__) . '/views/dashboard/index.php', $dir . '/dashboard/index.php');
foreach (['header', 'nav', 'footer'] as $part) file_put_contents($dir . '/layout/' . $part . '.php', '');
register_shutdown_function(static function () use ($dir): void {
    foreach (['dashboard/index.php', 'layout/header.php', 'layout/nav.php', 'layout/footer.php'] as $file) unlink($dir . '/' . $file);
    rmdir($dir . '/dashboard'); rmdir($dir . '/layout'); rmdir($dir);
});
define('BASE_PATH', '/fixture');
function escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
// The empty layout omits the real header's date helper; fixture dates are ISO.
function format_date_ar(?string $date): string { return $date ? date('d/m/Y', strtotime($date)) : '-'; }
$admin = true; $user = ['role' => 'SuperAdmin'];
$filtros = ['desde' => '2024-01-02', 'hasta' => '2024-01-31', 'turno' => 'Todos'];
$space = ['pct_ocupacion' => 50, 'pct_presentismo' => 75, 'turno' => 'Manana', 'nombre_espacio' => 'Sala', 'matriculados' => 5, 'cupo_maximo' => 10, 'presentes' => 3, 'ausentes' => 1];
$failures = 0; $checks = 0;
foreach ([1, 6] as $count) {
    $dashboard1 = ['espacios' => array_fill(0, $count, $space), 'totales' => []];
    ob_start(); require $dir . '/dashboard/index.php'; $html = ob_get_clean();
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    libxml_clear_errors(); libxml_use_internal_errors($previous);
    $xp = new DOMXPath($dom);
    $svgs = $xp->query("//*[local-name()='svg']");
    foreach ($svgs as $svg) {
        if (!$svg->hasAttribute('height')) continue;
        ++$checks;
        $height = $svg->getAttribute('height');
        if (!preg_match('/^(?:\d+(?:\.\d*)?|\.\d+)(?:%|px|em|ex|cm|mm|in|pt|pc)?$/D', $height)) {
            ++$failures; fwrite(STDERR, "FAIL: invalid SVG height '$height' ($count spaces)\n");
        }
    }
    ++$checks;
    $viewBox = '0 0 800 ' . max(220, $count * 36 + 40);
    $charts = $xp->query("//*[local-name()='svg' and @viewbox='$viewBox' and @width='100%']");
    if ($charts->length !== 1) {
        ++$failures; fwrite(STDERR, "FAIL: chart viewBox or width changed ($count spaces)\n");
    }
    ++$checks;
    if ($charts->length !== 1 || !preg_match('/(?:^|;)\s*height\s*:\s*auto\s*(?:;|$)/i', $charts->item(0)->getAttribute('style'))) {
        ++$failures; fwrite(STDERR, "FAIL: chart responsive height style missing ($count spaces)\n");
    }
}
fwrite(STDOUT, "$checks checks, $failures failures\n");
exit($failures ? 1 : 0);
