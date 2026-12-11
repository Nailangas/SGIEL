<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/DirectorPolicy.php';
define('BASE_PATH', '');
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'test-token'; }
final class Database { public static function getConexion(): PDO { return $GLOBALS['db']; } }
$db = new PDO('sqlite::memory:');
$db->exec("CREATE TABLE personal_voluntario (id_voluntario INTEGER, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER); INSERT INTO personal_voluntario VALUES (1, 1, 'Directora', 1); CREATE TABLE aviso_inasistencia (estado TEXT); CREATE TABLE rol (id_rol INTEGER, nombre_rol TEXT); INSERT INTO rol VALUES (1, 'Directora'); CREATE TABLE usuario (id_usuario INTEGER, id_rol INTEGER, activo INTEGER); INSERT INTO usuario VALUES (1, 1, 1)");
$_SERVER['REQUEST_URI'] = '/';
$cases = [
    [['id_usuario'=>1,'role'=>'Directora','activo'=>1], ['/', '/configuracion','/auditoria','/cambiar-contrasena','/personal','/personal?estado=0','/asignaciones','/ausencias/revision','/liquidacion','/jornadas/inconclusas','/infantes','/infantes/lote','/tutores/alta','/salas','/infantes/espera','/asistencia','/comedor','/infantes?contexto=medica','/seguros','/alertas','/alertas/aptos-vencidos','/alertas/asistencia-incompleta','/redactor-asistente']],
    [['id_usuario'=>3,'role'=>'Auxiliar de Sala','activo'=>1], ['/','/asistencia','/infantes','/salud-preventiva','/disponibilidad','/ausencias','/cambiar-contrasena']],
];
$checks = 0; $failures = 0;
foreach ($cases as [$user, $expected]) {
    ob_start(); require dirname(__DIR__) . '/views/layout/header.php'; require dirname(__DIR__) . '/views/layout/nav.php'; require dirname(__DIR__) . '/views/layout/footer.php'; $html = ob_get_clean();
    $assert = function (bool $ok, string $label) use (&$checks, &$failures): void { $checks++; if (!$ok) { $failures++; fwrite(STDERR, "FAIL $label\n"); } };
    $assert(str_contains($html, 'class="app-shell"'), 'app shell');
    $assert(str_contains($html, 'site-navigation'), 'site navigation');
    $assert((bool)preg_match('/<details[^>]*site-navigation/', $html), 'native mobile disclosure');
    $assert(str_contains($html, 'Menú de navegación'), 'menu label');
    $assert(substr_count($html, '<main ') === 1 && str_contains($html, 'href="#main-content"'), 'main and skip link');
    $assert(str_contains($html, 'action="/logout"') && str_contains($html, 'name="csrf" value="test-token"'), 'logout CSRF');
    $assert(str_contains($html, 'id="theme-toggle-btn"'), 'theme control');
    $assert(str_contains($html, 'institutional-header--sidebar-compact'), 'compact header marker');
    $assert(str_contains($html, 'institutional-header__module-row') && str_contains($html, 'Red LAN Activa'), 'module title and status preserved');
    preg_match_all('/href="([^"]*)"/', $html, $matches);
    foreach ($expected as $href) $assert(in_array($href, $matches[1], true), 'link ' . $href);
    if ($user['role'] === 'Auxiliar de Sala') foreach (['/tutores/alta','/salas','/infantes/espera'] as $href) $assert(!in_array($href, $matches[1], true), 'restricted ' . $href);
}
$css = file_get_contents(dirname(__DIR__) . '/public/style.css');
$assert(str_contains($css, '.institutional-header--sidebar-compact .institutional-header__top'), 'scoped compact desktop layout');
$assert(str_contains($css, '.institutional-header--sidebar-compact .header-utilities'), 'scoped compact utilities');
$assert((bool)preg_match('/@media\s*\(max-width:\s*640px\)\s*\{\s*\.institutional-header--sidebar-compact/s', $css), 'scoped compact mobile layout');
$user = ['id_usuario'=>1, 'role'=>'SuperAdmin', 'real_role'=>'SuperAdmin', 'activo'=>1, 'can_preview_role'=>true, 'preview_role'=>'Auxiliar de Sala'];
ob_start(); require dirname(__DIR__) . '/views/layout/header.php'; $header = ob_get_clean();
$assert(str_contains($header, 'id="header-terminal-btn"') && str_contains($header, 'href="/terminal"'), 'terminal preserved');
$assert(str_contains($header, 'action="/vista-rol"') && str_contains($header, 'Volver a Directora') && substr_count($header, 'name="csrf" value="test-token"') === 3, 'preview and CSRF preserved');
echo ($failures ? 'FAIL' : 'PASS') . ' ' . ($checks - $failures) . "/$checks checks\n";
exit($failures ? 1 : 0);
