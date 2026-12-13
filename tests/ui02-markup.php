<?php
declare(strict_types=1);
// Public view/layout only; synthetic board-shaped data, no bootstrap/auth/session/DB.
define('BASE_PATH', '/sgiel');
function escape(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-csrf'; }
function ui02Render(string $state = 'mixed', string $fecha = '2026-01-05', string $turno = 'Manana'): string {
    $user = ['role' => 'SuperAdmin'];
    $dia_semana = 'Lunes'; $error = $state === 'error' ? 'Error <seguro>' : ''; $success = $state === 'success' ? 'Asignación <correcta>' : '';
    $auxiliares = $state === 'noaux' ? [] : [
        ['id_auxiliar'=>7, 'apellido'=>'Disponible', 'nombre'=>'Ana', 'disponible'=>1],
        ['id_auxiliar'=>8, 'apellido'=>'No disponible', 'nombre'=>'Eva', 'disponible'=>0],
    ];
    $salitas = [];
    foreach (['Activa', 'Requiere Suplente', null] as $i => $status) {
        $salitas[] = ['id_espacio'=>$i+1, 'nombre_espacio'=>'Sala <segura> ' . ($i+1) . ($state === 'long' ? str_repeat(' nombre extenso', 12) : ''), 'cupo_maximo'=>20,
            'asignacion'=>$status === null ? null : ['estado_cobertura'=>$status, 'apellido'=>'Apellido <seguro>', 'nombre'=>'Nombre']];
    }
    if ($state === 'covered') $salitas = [$salitas[0]];
    if ($state === 'empty') $salitas = [];
    ob_start(); require __DIR__ . '/../views/assignments/index.php'; return (string)ob_get_clean();
}
// Canonical hashes of the rendered shared header terminal and navigation scripts
// for this fixture's BASE_PATH and SuperAdmin role. Review changes to these explicitly.
function ui02ScriptsApproved(string $html): bool {
    $dom = new DOMDocument();
    if (!@$dom->loadHTML('<?xml encoding="UTF-8">' . $html)) return false;
    $q = new DOMXPath($dom);
    if ($q->query('//main//script')->length !== 0) return false;
    $expected = [
        'src:/sgiel/public/consultant.js',
        'src:/sgiel/public/theme.js',
        'src:/sgiel/public/sgiel-ui.js',
        'sha256:23060e67c5c2baf154a79ac64bd7c3da180a25a65447764b8cb9f9ceaf512bb3',
        'sha256:f56b20bcbdd22ace3bfba01c9a3a0de0b48303fc65dd3d90db62417fb99e99a0',
    ];
    $actual = [];
    foreach ($q->query('//script') as $script) {
        if ($script->hasAttribute('src')) {
            if (trim($script->textContent) !== '') return false;
            $actual[] = 'src:' . preg_replace('/\?v=\d+$/', '', $script->getAttribute('src'));
        } else {
            $actual[] = 'sha256:' . hash('sha256', $script->textContent);
        }
    }
    sort($actual); sort($expected);
    return $actual === $expected;
}
if (($argv[1] ?? '') === '--render') { echo ui02Render($argv[2] ?? 'mixed', $argv[3] ?? '2026-01-05', $argv[4] ?? 'Manana'); exit; }
if (($argv[1] ?? '') === '--check-scripts') exit(ui02ScriptsApproved(stream_get_contents(STDIN)) ? 0 : 1);
$checks = 0; $failures = 0;
function check(bool $ok, string $label): void { global $checks,$failures; ++$checks; if (!$ok) ++$failures; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; }
foreach (['mixed','covered','empty','noaux','error','success','long'] as $state) {
    $html = ui02Render($state); $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">'.$html); $q = new DOMXPath($dom);
    check($q->query('//link[@href="/sgiel/public/assignments-ui.css"]')->length === 1, "$state dedicated CSS");
    check($q->query('//form[@method="get" and @action="/sgiel/asignaciones"]')->length === 2, "$state filter and manual GET refresh");
    check(str_contains($html, '2026-01-05') && str_contains($html, 'Turno Mañana'), "$state explicit response context");
    $uncovered = !in_array($state, ['covered','empty'], true);
    check($q->query('//*[@role="alert" and contains(.,"Requiere Suplente")]')->length === (int)$uncovered, "$state server-only uncovered alert");
    $forms = $q->query('//form[@method="post" and @action="/sgiel/asignaciones/asignar"]');
    check($forms->length === ($state === 'empty' ? 0 : ($state === 'covered' ? 1 : 3)), "$state assignment form count");
    foreach ($forms as $i => $form) {
        $values = []; foreach ($q->query('.//input[@type="hidden"]', $form) as $input) $values[$input->getAttribute('name')] = $input->getAttribute('value');
        check($values === ['csrf'=>'synthetic-csrf','id_espacio'=>(string)($i+1),'fecha'=>'2026-01-05','turno'=>'Manana'], "$state row $i exact hidden payload");
        check($q->query('.//select[@name="id_auxiliar" and @required]/option', $form)->length === ($state === 'noaux' ? 1 : 3)
            && $q->query('.//input[@type="checkbox" and @name="forzar" and @value="1" and not(@checked)]', $form)->length === 1, "$state row $i availability/force preserved");
    }
    check(!str_contains($html, '<seguro>') && !str_contains($html, '<segura>') && !str_contains($html, '<correcta>'), "$state escaped content");
    check(ui02ScriptsApproved($html) && !str_contains($html, 'tiempo real'), "$state only approved shared scripts and no live claim");
    if ($state === 'empty') check(str_contains($html, 'No hay salas'), 'explicit empty board');
    if ($state === 'noaux') check(str_contains($html, 'No hay auxiliares'), 'explicit empty availability');
}
echo "CHECKS $checks FAILURES $failures\n"; exit($failures ? 1 : 0);
