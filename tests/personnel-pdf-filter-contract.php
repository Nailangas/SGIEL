<?php
declare(strict_types=1);

// Pure fixture: the production view is rendered without bootstrap or database access.
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function renderPersonnel(array $filters, array $rows): string {
    $result = ['rows' => $rows];
    ob_start();
    require __DIR__ . '/../views/personnel/pdf_list.php';
    return (string) ob_get_clean();
}
function check(bool $condition, string $message): void {
    global $failures, $checks;
    $checks++;
    if (!$condition) { $failures++; fwrite(STDERR, "FAIL: $message\n"); }
}
function summary(string $html): string {
    preg_match('/<strong>Filtros aplicados:<\/strong>(.*?)\s*<\/div>/s', $html, $match);
    return $match[1] ?? '';
}
$checks = 0; $failures = 0;
$row = ['dni'=>'12345678', 'apellido'=>'Ejemplo', 'nombre'=>'Prueba', 'funcion_operativa'=>'Cocina', 'telefono_whatsapp'=>'555', 'asignaciones'=>'Sala A', 'activo'=>0];
$filters = ['estado'=>'0', 'dni'=>'12345678', 'nombre'=>'<script>&"', 'rol'=>'Cocina y Comedor', 'turno'=>'Tarde', 'dia'=>'Miercoles'];
$html = renderPersonnel($filters, [$row]);
$s = summary($html);
check(str_contains($s, 'Inactivos') && !str_contains($s, 'Activos'), 'estado 0 is Inactivos');
foreach (['12345678', '&lt;script&gt;&amp;&quot;', 'Cocina y Comedor', 'Tarde', 'Miercoles'] as $value) check(str_contains($s, $value), "applied filter $value");
check(!str_contains($s, '<script>'), 'hostile filter is escaped');
check(str_contains($html, '<span class="badge-inactive">Inactivo</span>'), 'inactive row agrees with summary');
check(str_contains(summary(renderPersonnel(['estado'=>'1'], [])), 'Activos'), 'estado 1 is Activos');
$default = summary(renderPersonnel([], []));
check(str_contains($default, 'Activos') && str_contains($default, 'Todos los roles'), 'missing filters preserve active and all roles defaults');
check(!str_contains($default, 'DNI:') && !str_contains($default, 'Nombre:') && !str_contains($default, 'Turno:') && !str_contains($default, 'Día:'), 'missing filters are not invented');
check(str_contains(summary(renderPersonnel(['nombre'=>'0'], [])), 'Nombre: 0'), 'zero-like name remains applied');
$special = summary(renderPersonnel(['dia'=>'sin_carga', 'turno'=>'Tarde'], []));
check(str_contains($special, 'sin_carga') && !str_contains($special, 'Tarde'), 'sin_carga ignores turno just as search does');
$active = $row; $active['activo'] = 1;
check(str_contains(renderPersonnel(['estado'=>'1'], [$active]), '<span class="badge-active">Activo</span>'), 'active row remains active');
// Normalize volatile timestamps and mask only the changed summary; compare the rest to baseline.
$body = preg_replace('/(<strong>Filtros aplicados:<\/strong>).*?(\s*<\/div>)/s', '$1[SUMMARY]$2', $html);
$body = preg_replace('/\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}:\d{2}|AUD-NOM-\d{14}/', '[TIME]', $body);
$hash = hash('sha256', $body);
check($hash === 'df0f20895064efa1c2968a324932cfddcd5bd52f3cd19e9c5b242360cba4c50d', "unchanged baseline HTML body (observed $hash)");
fwrite(STDOUT, "$checks checks, $failures failures\n");
exit($failures ? 1 : 0);
