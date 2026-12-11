<?php
declare(strict_types=1);

require dirname(__DIR__) . '/models/DirectorPolicy.php';
define('BASE_PATH', '');
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
final class Database { public static function getConexion(): PDO { return $GLOBALS['db']; } }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol (id_rol INTEGER, nombre_rol TEXT);
    INSERT INTO rol VALUES (1, 'SuperAdmin'), (2, 'Directora'), (3, 'Auxiliar de Sala');
    CREATE TABLE usuario (id_usuario INTEGER, id_rol INTEGER, activo INTEGER);
    INSERT INTO usuario VALUES (1, 2, 1), (2, 1, 1), (3, 3, 1), (4, 2, 0);
    CREATE TABLE personal_voluntario (id_voluntario INTEGER, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
    INSERT INTO personal_voluntario VALUES (1, 1, 'Directora', 1), (2, 4, 'Directora', 1);
    CREATE TABLE aviso_inasistencia (estado TEXT)");
$_SERVER['REQUEST_URI'] = '/';
function navLinks(array $user): array {
    ob_start();
    require dirname(__DIR__) . '/views/layout/nav.php';
    $html = ob_get_clean();
    preg_match_all('/href="([^"]*)"/', $html, $matches);
    return $matches[1];
}
$restricted = ['/tutores/alta', '/salas', '/infantes/espera'];
$adminOther = ['/', '/configuracion', '/auditoria', '/cambiar-contrasena', '/personal', '/personal?estado=0', '/asignaciones', '/ausencias/revision', '/liquidacion', '/jornadas/inconclusas', '/infantes', '/infantes/lote', '/asistencia', '/infantes?contexto=medica', '/seguros', '/alertas', '/alertas/aptos-vencidos', '/alertas/asistencia-incompleta', '/redactor-asistente'];
$cases = [
    'unlinked SuperAdmin' => [['id_usuario'=>2, 'role'=>'SuperAdmin', 'activo'=>1], true, $adminOther],
    'active linked director' => [['id_usuario'=>1, 'role'=>'Directora', 'activo'=>1], true, array_merge($adminOther, ['/comedor'])],
    'auxiliary' => [['id_usuario'=>3, 'role'=>'Auxiliar de Sala', 'activo'=>1], false, ['/', '/asistencia', '/infantes', '/salud-preventiva', '/disponibilidad', '/ausencias', '/cambiar-contrasena']],
    'inactive linked director' => [['id_usuario'=>4, 'role'=>'Directora', 'activo'=>0], false, $adminOther],
];
$failures = 0; $checks = 0;
foreach ($cases as $label => [$user, $visible, $preserved]) {
    $links = navLinks($user);
    foreach ($restricted as $link) {
        $checks++; $ok = in_array($link, $links, true) === $visible;
        if (!$ok) { $failures++; fwrite(STDERR, "FAIL $label $link visibility\n"); }
    }
    foreach ($preserved as $link) {
        $checks++;
        if (!in_array($link, $links, true)) { $failures++; fwrite(STDERR, "FAIL $label missing $link\n"); }
    }
}
echo ($failures ? 'FAIL' : 'PASS') . " " . ($checks - $failures) . "/$checks checks\n";
exit($failures ? 1 : 0);
