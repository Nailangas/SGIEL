<?php
declare(strict_types=1);
require __DIR__ . '/fixtures/operational-overview.php';
$checks = 0; $failures = 0;
function check(bool $ok, string $label): void { global $checks, $failures; $checks++; if (!$ok) $failures++; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; }
foreach (['SuperAdmin', 'Personal Pedagogico', 'Administrativo'] as $role) {
    $html = operationalFixture($role);
    $dom = new DOMDocument(); @$dom->loadHTML($html); $x = new DOMXPath($dom);
    check($x->query('//header[contains(concat(" ",normalize-space(@class)," ")," institutional-header ")]')->length === 1 && $x->query('//footer[contains(concat(" ",normalize-space(@class)," ")," institutional-footer ")]')->length === 1 && $x->query('//main')->length === 1, "$role shared landmarks once");
    check(str_contains($html, '&lt;Fixture &amp; User&gt;') && !str_contains($html, '<Fixture'), "$role escaped session user");
    check($x->query('//form[@action="/fixture/logout"]//input[@name="csrf" and @value="synthetic-csrf"]')->length === 1, "$role logout CSRF preserved");
    check($x->query('//button[@id="theme-toggle-btn"]')->length === 1, "$role theme preserved");
    check(str_contains($html, '/public/operational-overview.css'), "$role scoped token stylesheet");
    check(!preg_match('/<select[^>]+name="role"|impersonat|DEMO-001|cardiograma/i', $html) && !preg_match('/diagnóstico(?!s\)\s*:)/iu', $html), "$role no synthetic role switch or clinical payload");
    check(!str_contains($html, 'Sin indicadores en vivo') && !str_contains($html, 'Pendiente de implementación'), "$role removed technical pending notes");
    check(($x->query('//a[@href="/fixture/salas"]')->length > 0) === ($role === 'SuperAdmin'), "$role management navigation restricted");
    if ($role === 'Personal Pedagogico') {
        foreach (['/asistencia', '/salud-preventiva', '/disponibilidad', '/ausencias', '/infantes'] as $route) check($x->query('//a[@href="/fixture' . $route . '"]')->length > 0, "$role $route access");
        check($x->query('//a[@href="/fixture/comedor"]')->length === 0, "$role no kitchen link");
        check($x->query('//section[contains(concat(" ",normalize-space(@class)," ")," aux-custody-card ")]')->length === 1, "$role custody summary card rendered");
        check($x->query('//a[contains(concat(" ",normalize-space(@class)," ")," aux-action-card ")]')->length === 4, "$role 4 operational cards rendered");
    }
    if ($role === 'SuperAdmin') {
        foreach (['/personal', '/infantes', '/liquidacion', '/memoria-anual', '/seguros', '/configuracion', '/auditoria', '/fichaje', '/comedor', '/asistencia'] as $route) check($x->query('//a[@href="/fixture' . $route . '"]')->length > 0, "preserve $route");
        check($x->query('//div[contains(concat(" ", normalize-space(@class), " "), " home-modules ")]')->length === 0, 'homepage removes redundant 4-card block');
        foreach (['/infantes', '/infantes/espera', '/personal', '/comedor', '/alertas'] as $kpiRoute) {
            check($x->query('//section[@aria-label="Indicadores Clave de Rendimiento"]//a[contains(concat(" ",normalize-space(@class)," ")," kpi-card ") and @href="/fixture' . $kpiRoute . '"]')->length === 1, "KPI card clickable to $kpiRoute");
        }
        check(!str_contains($html, '+Alta') && !str_contains($html, '/personal/alta') && !str_contains($html, '/infantes/alta'), 'homepage no Alta actions');
        check($x->query('//section[@aria-labelledby="monitoring-title"]')->length === 1, 'homepage preserves real-time preventive monitoring');
    } else {
        check(!str_contains($html, '/auditoria') && !str_contains($html, '/personal/alta') && !str_contains($html, '/configuracion'), "$role no admin links");
    }
}
$audit = operationalFixture('SuperAdmin', 'audit');
check(str_contains($audit, 'aria-label="Historial de auditoría"') && str_contains($audit, 'tabindex="0"'), 'audit keyboard scroll region');
check(str_contains($audit, '&lt;Synthetic actor&gt;') && str_contains($audit, '&lt;filter&gt;') && str_contains($audit, 'pagina=3'), 'audit escape filters and pagination preserved');
$css = file_get_contents(dirname(__DIR__) . '/public/operational-overview.css');
check($css !== false && str_contains($css, 'var(--primary)') && str_contains($css, 'var(--radius-lg)') && !str_contains($css, ':root'), 'reuse tokens without global token changes');
echo "CHECKS $checks FAILURES $failures\n";
exit($failures ? 1 : 0);
