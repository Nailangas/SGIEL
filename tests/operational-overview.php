<?php
declare(strict_types=1);
require __DIR__ . '/fixtures/operational-overview.php';
$checks = 0; $failures = 0;
function check(bool $ok, string $label): void { global $checks, $failures; $checks++; if (!$ok) $failures++; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; }
foreach (['SuperAdmin', 'Personal Pedagogico', 'Administrativo'] as $role) {
    $html = operationalFixture($role);
    $dom = new DOMDocument(); @$dom->loadHTML($html); $x = new DOMXPath($dom);
    check($x->query('//header')->length === 1 && $x->query('//footer')->length === 1 && $x->query('//main')->length === 1, "$role shared landmarks once");
    check(str_contains($html, '&lt;Fixture &amp; User&gt;') && !str_contains($html, '<Fixture'), "$role escaped session user");
    check($x->query('//form[@action="/fixture/logout"]//input[@name="csrf" and @value="synthetic-csrf"]')->length === 1, "$role logout CSRF preserved");
    check($x->query('//button[@id="theme-toggle-btn"]')->length === 1, "$role theme preserved");
    check(str_contains($html, '/public/operational-overview.css'), "$role scoped token stylesheet");
    check(!preg_match('/<select|impersonat|DEMO-001|diagnóstico|cardiograma/i', $html), "$role no synthetic role switch or clinical payload");
    check(str_contains($html, 'Sin indicadores en vivo') && str_contains($html, 'Pendiente de implementación'), "$role truthful pending state");
    check(($x->query('//a[@href="/fixture/salas"]')->length > 0) === ($role === 'SuperAdmin'), "$role management navigation restricted");
    if ($role !== 'Administrativo') foreach (['/asistencia', '/comedor', '/infantes/espera'] as $route) check($x->query('//a[@href="/fixture' . $route . '"]')->length > 0, "$role $route access");
    if ($role === 'SuperAdmin') foreach (['/personal', '/personal/alta', '/infantes', '/liquidacion', '/memoria-anual', '/seguros', '/configuracion', '/auditoria', '/fichaje', '/prototipo'] as $route) check($x->query('//a[@href="/fixture' . $route . '"]')->length > 0, "preserve $route");
    else check(!str_contains($html, '/auditoria') && !str_contains($html, '/personal/alta'), "$role no admin links");
}
$audit = operationalFixture('SuperAdmin', 'audit');
check(str_contains($audit, 'aria-label="Historial de auditoría desplazable"') && str_contains($audit, 'tabindex="0"'), 'audit keyboard scroll region');
check(str_contains($audit, '&lt;Synthetic actor&gt;') && str_contains($audit, '&lt;filter&gt;') && str_contains($audit, 'pagina=3'), 'audit escape filters and pagination preserved');
$css = file_get_contents(dirname(__DIR__) . '/public/operational-overview.css');
check($css !== false && str_contains($css, 'var(--primary)') && str_contains($css, 'var(--radius-lg)') && !str_contains($css, ':root'), 'reuse tokens without global token changes');
echo "CHECKS $checks FAILURES $failures\n";
exit($failures ? 1 : 0);
