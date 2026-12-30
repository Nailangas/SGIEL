<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        fwrite(STDERR, "FAIL: $label\n");
        exit(1);
    }
    ++$checks;
    echo "PASS: $label\n";
}

$css = file_get_contents($root . '/public/style.css');
$opCss = file_get_contents($root . '/public/operational-overview.css');
$kioskCss = file_get_contents($root . '/public/kiosk-ui.css');
$themeJs = file_get_contents($root . '/public/theme.js');
$uiJs = file_get_contents($root . '/public/sgiel-ui.js');
$header = file_get_contents($root . '/views/layout/header.php');
$nav = file_get_contents($root . '/views/layout/nav.php');
$indexPhp = file_get_contents($root . '/index.php');

// 1. P0 CSS & CSP fixes
check(!str_contains($css, "table thead th, table th,") && str_contains($css, 'table tbody th, table tfoot th'), 'table th white text scoped strictly to thead');
check(!str_contains($css, "@import url('assets/vendor/fontawesome/css/all.min.css');"), 'no duplicate render-blocking FontAwesome @import in style.css');
check(str_contains($indexPhp, "img-src 'self' data:;"), 'CSP allows data: SVG favicons');
check(!str_contains($header, 'fonts.googleapis.com') && !str_contains($header, 'fonts.gstatic.com'), 'header omits CSP-blocked external Google Fonts');

// 2. /asignaciones + shared sgiel-ui.js modal & dropdowns
check(preg_match('/<script src="<\?= escape\(BASE_PATH\) \?>\/public\/sgiel-ui\.js(?:\?[^"]*)?" defer><\/script>/', $header) === 1 && !preg_match('/CU-12[\s\S]{0,120}sgiel-ui\.js/', $header), 'sgiel-ui.js loads unconditionally including /asignaciones');
$assignView = file_get_contents($root . '/views/assignments/index.php');
check(str_contains($assignView, "\$extraStylesheet = '/public/assignments-ui.css';") && !str_contains($assignView, '<script>'), 'assignments view loads CSS in head and delegates history modal to sgiel-ui.js');
check(str_contains($uiJs, "e.target.closest('.btn-assignment-history')") && str_contains($uiJs, "title: 'Historial de Custodia — ' + (d.room || 'Sala')"), 'sgiel-ui.js delegates assignment history modal without double-escaping');

// 3. Dropdowns (<select>, dark <option>, nav)
check(str_contains($css, "select:not(.role-capsule-select)") && str_contains($css, "select-arrow-light.svg') !important"), 'light select arrows protected against background shorthand');
check(str_contains($css, 'color-scheme: dark;') && str_contains($css, 'html.dark select option, html.dark select optgroup'), 'dark mode sets color-scheme and global option/optgroup colors');
check(str_contains($css, '#sgiel-m12-root :is(input, select, textarea) { background-color: #1E293B !important;'), 'annual dark mode preserves select arrow via background-color');
check(str_contains($css, '.nav-dropdown-content.nav-dropdown-content--align-right') && str_contains($uiJs, 'nav-dropdown-content--align-right'), 'nav dropdowns support dynamic viewport right-alignment');
check(str_contains($uiJs, "item.addEventListener('focusout'") && str_contains($uiJs, "'ArrowDown'"), 'nav dropdowns fix keyboard focusout and arrow navigation');

// 4. Theme.js, glassmorphism & prefers-reduced-motion accessibility
check(str_contains($themeJs, "setAttribute('data-theme'") && str_contains($themeJs, "darkMode: 'class'") && !str_contains($themeJs, 'tsParticles') && !str_contains($themeJs, 'live-clock-time'), 'theme.js unified without dead tsParticles or live-clock code');
check(str_contains($themeJs, "if (icon && label)") && str_contains($themeJs, "icon.className = isDark ? 'fa-solid fa-sun text-amber-300' : 'fa-solid fa-moon'"), 'theme.js preserves FontAwesome theme-icon and theme-label');
check(!str_contains($opCss, ':not(.login-particle)') && !str_contains($kioskCss, ':not(.login-particle)') && str_contains($css, '@media (prefers-reduced-motion: reduce)'), 'prefers-reduced-motion stops all atmosphere animations (WCAG 2.3.3)');
check(str_contains($css, '.mr-1 { margin-right: 0.25rem; }') && str_contains($css, ':is(html.dark, body.dark-mode, [data-theme="dark"]) .badge-warning'), 'semantic utilities and dark badge overrides defined');

// 5. 10 subviews unified layout + FontAwesome + theme.js
$subviews = [
    'views/infants/archive.php',
    'views/infants/custody.php',
    'views/infants/edit.php',
    'views/infants/matriculate.php',
    'views/tutors/edit.php',
    'views/personnel/deactivate.php',
    'views/personnel/edit.php',
    'views/personnel/pin.php',
    'views/personnel/reactivate.php',
    'views/personnel/reset_web.php',
];
foreach ($subviews as $sv) {
    $c = file_get_contents($root . '/' . $sv);
    check(
        str_contains($c, "/layout/header.php")
        && str_contains($c, 'fontawesome/css/all.min.css')
        && str_contains($c, '/public/theme.js'),
        "subview $sv uses shared layout and loads FontAwesome + theme.js"
    );
}

// 6. RolePreview & Dossier preventive link & Tutor flash
require_once $root . '/models/DirectorPolicy.php';
require_once $root . '/middleware/RolePreview.php';
$rpDb = new PDO('sqlite::memory:');
$rp = new RolePreview(new DirectorPolicy($rpDb));
check($rp->permits('/infantes/legajo', 'GET') && $rp->permits('/infantes/observaciones', 'GET') && $rp->permits('/infantes/observaciones', 'POST') && !$rp->permits('/infantes/medica', 'GET'), 'RolePreview allows dossier & observations while denying /infantes/medica');
$dossier = file_get_contents($root . '/views/infants/dossier.php');
check(str_contains($dossier, '/salud-preventiva?id='), 'dossier links Personal Pedagogico to /salud-preventiva');
$tutorCtrl = file_get_contents($root . '/controllers/TutorController.php');
$tutorView = file_get_contents($root . '/views/tutors/create.php');
check(str_contains($tutorCtrl, "\$_SESSION['mat_success']") && str_contains($tutorView, '!empty($success)'), 'TutorController and tutors/create display mat_success flash');

// 7. JS Reuse, CSRF & De-cluttered views
check(str_contains($uiJs, 'escapeHtml: escapeHtml') && str_contains($uiJs, 'copyText: copyText') && str_contains($uiJs, 'openTutorEmailModal: openTutorEmailModal'), 'sgiel-ui.js exports shared escapeHtml, copyText and openTutorEmailModal');
$persView = file_get_contents($root . '/views/personnel/index.php');
$persJs = file_get_contents($root . '/public/personnel-ui.js');
check(str_contains($persView, '/public/personnel-ui.js') && !str_contains($persView . $persJs, 'function openWebResetModal'), 'personnel/index loads external personnel-ui.js and removes dead openWebResetModal');
foreach (['pin', 'editar', 'baja', 'reactivar', 'reactivar-lote'] as $action) {
    $pattern = '~<form\\b[^>]*method="post"[^>]*action="[^>]*?/personal/' . preg_quote($action, '~') . '[^>]*>.*?</form>~s';
    check(preg_match($pattern, $persJs, $match) === 1 && str_contains($match[0], '<input type="hidden" name="csrf" value="\' + esc(csrfVal) + \'">'), "personnel modal $action includes CSRF in its own POST form");
}
preg_match_all('~<form\\b[^>]*method="post"~', $persJs, $postForms);
check(count($postForms[0]) === 5, 'all personnel modal POST actions are covered');
$infView = file_get_contents($root . '/views/infants/index.php');
$infJs = file_get_contents($root . '/public/infants-ui.js');
check(str_contains($infView, 'fa-notes-medical') && str_contains($infView, 'sgiel-pagination') && str_contains($infView, '/public/infants-ui.js') && str_contains($infJs, 'openTutorEmailModal') && !str_contains($infView, '>🩺<'), 'infants/index uses FontAwesome icons, styled pagination, and shared tutor email modal');
$annualView = file_get_contents($root . '/views/reports/annual.php');
$annualJs = file_get_contents($root . '/public/annual-report-ui.js');
check(substr_count($annualView, 'class="report-textarea watermark-ia"') === 1 && str_contains($annualView, 'id="txt-save-draft" name="texto_final"') && str_contains($annualView, '/public/annual-report-ui.js') && str_contains($annualJs, 'esc(snapshot)'), 'reports/annual uses a single visible editor and escapes reopen modal inputs');
$attView = file_get_contents($root . '/views/attendance/index.php');
check(str_contains($attView, 'class="sgiel-table-wrap"') && str_contains($attView, 'aria-label="Retiros y presencia física" class="sgiel-card"'), 'attendance view wraps table for mobile scroll and styles departures section');
check(!str_contains($nav, '(M1)') && !str_contains($nav, '(CU-06)') && !str_contains($nav, '(RN-09)'), 'nav removes internal spec jargon');

// 8. Zero active references to dead route_modal partials or tsparticles
$activeCode = $header . $nav . $themeJs . $uiJs . $indexPhp;
check(!str_contains($activeCode, 'route_modal_start') && !str_contains($activeCode, 'route_modal_end') && !str_contains($activeCode, 'tsparticles'), 'zero active references to unused route_modal partials or tsparticles');

echo "CHECKS $checks FAILURES 0\n";
