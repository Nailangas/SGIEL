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
    check(!str_contains($html, 'Sin indicadores en vivo') && !str_contains($html, 'Pendiente de implementación'), "$role removed technical pending notes");
    check(($x->query('//a[@href="/fixture/salas"]')->length > 0) === ($role === 'SuperAdmin'), "$role management navigation restricted");
    if ($role !== 'Administrativo') foreach (['/asistencia', '/comedor'] as $route) check($x->query('//a[@href="/fixture' . $route . '"]')->length > 0, "$role $route access");
    if ($role === 'SuperAdmin') foreach (['/personal', '/infantes', '/liquidacion', '/memoria-anual', '/seguros', '/configuracion', '/auditoria', '/fichaje', '/prototipo'] as $route) check($x->query('//a[@href="/fixture' . $route . '"]')->length > 0, "preserve $route");
    else check(!str_contains($html, '/auditoria') && !str_contains($html, '/personal/alta'), "$role no admin links");
    $grid = '//div[contains(concat(" ", normalize-space(@class), " "), " home-modules ")]';
    $cards = $x->query($grid . '/article');
    $expectedCount = $role === 'SuperAdmin' ? 4 : ($role === 'Personal Pedagogico' ? 1 : 0);
    check($cards->length === $expectedCount, "$role module card visibility");
    if ($role === 'Personal Pedagogico') {
        check($x->query($grid . '/article[@class="home-card home-card--blue"]/h3[normalize-space(.)="Comedor y Sala"]')->length === 1
            && $x->query($grid . '//a')->length === 2, "$role only Comedor y Sala card actions");
    }
    if ($role === 'SuperAdmin') {
        foreach (['grid', 'grid-cols-1', 'md:grid-cols-2', 'lg:grid-cols-4'] as $class) {
            check($x->query($grid . '[contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")]')->length === 1, "homepage responsive class $class");
        }
        $modules = [
            ['green', 'Búsquedas', '#166534', ['Buscar Infante / Tutor' => '/infantes', 'Buscar Personal' => '/personal']],
            ['blue', 'Comedor y Sala', '#1e40af', ['Tablero Comedor (CU-36)' => '/comedor', 'Asistencia Diaria' => '/asistencia']],
            ['purple', 'Control Horario y Pagos', '#6b21a8', ['Terminal Fichaje' => '/fichaje', 'Liquidación y Recibos' => '/liquidacion']],
            ['orange', 'Gestión Periódica y Documental', '#9a3412', ['Expedientes Médicos' => '/infantes', 'Seguros EBY' => '/seguros', 'Memoria Anual IA' => '/memoria-anual']],
        ];
        $styles = '';
        foreach ($x->query('//style') as $style) $styles .= $style->textContent . "\n";
        $styles = preg_replace('/\s+/', ' ', $styles);
        foreach ($modules as $index => [$color, $heading, $background, $links]) {
            $card = $grid . '/article[' . ($index + 1) . ']';
            check($x->query($card . '[@class="home-card home-card--' . $color . '"]/h3[normalize-space(.)="' . $heading . '"]')->length === 1, "homepage $color card heading and order");
            check(str_contains($styles, '.home-modules .home-card--' . $color . ' { background: ' . $background . '; }'), "homepage scoped $color background");
            check($x->query($card . '//a')->length === count($links), "homepage $color exact action count");
            foreach ($links as $label => $route) {
                check($x->query($card . '//a[@class="home-card__button" and @href="/fixture' . $route . '" and normalize-space(.)="' . $label . '"]')->length === 1, "homepage $label links to $route");
            }
        }
        check(str_contains($styles, '.home-modules { display: grid; grid-template-columns: minmax(0, 1fr);'), 'homepage scoped single-column grid');
        check(str_contains($styles, '@media (min-width: 768px) { .home-modules { grid-template-columns: repeat(2, minmax(0, 1fr)); } }'), 'homepage scoped medium two-column grid');
        check(str_contains($styles, '@media (min-width: 1024px) { .home-modules { grid-template-columns: repeat(4, minmax(0, 1fr)); } }'), 'homepage scoped large four-column grid');
        check(preg_match('/\.home-modules \.home-card \{[^}]*border-radius: 1\.25rem;/', $styles) === 1, 'homepage scoped rounded cards');
        check(preg_match('/\.home-modules \.home-card__button \{[^}]*border-radius: 0\.8rem;[^}]*background: #fff;/', $styles) === 1, 'homepage scoped white rounded buttons');
        check($x->query($grid . '//ul | ' . $grid . '//ol')->length === 0, 'homepage cards replace vertical list');
        check(!str_contains($html, '+Alta') && !str_contains($html, '/personal/alta') && !str_contains($html, '/infantes/alta'), 'homepage no Alta actions');
        check(!str_contains($html, '/infantes/espera'), 'homepage no legacy waiting-list action');
    }
}
$audit = operationalFixture('SuperAdmin', 'audit');
check(str_contains($audit, 'aria-label="Historial de auditoría desplazable"') && str_contains($audit, 'tabindex="0"'), 'audit keyboard scroll region');
check(str_contains($audit, '&lt;Synthetic actor&gt;') && str_contains($audit, '&lt;filter&gt;') && str_contains($audit, 'pagina=3'), 'audit escape filters and pagination preserved');
$css = file_get_contents(dirname(__DIR__) . '/public/operational-overview.css');
check($css !== false && str_contains($css, 'var(--primary)') && str_contains($css, 'var(--radius-lg)') && !str_contains($css, ':root'), 'reuse tokens without global token changes');
echo "CHECKS $checks FAILURES $failures\n";
exit($failures ? 1 : 0);
