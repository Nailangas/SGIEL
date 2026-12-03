<?php
declare(strict_types=1);

const BASE_PATH = '/sgiel';
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
require __DIR__ . '/../models/PersonnelReactivation.php';

$row = [
    'id_voluntario' => 42, 'id_usuario' => null, 'dni' => '12345678',
    'nombre' => 'Test & <Name>', 'apellido' => 'Fixture', 'funcion_operativa' => 'Auxiliar',
    'activo' => 0, 'username' => null, 'usuario_activo' => null,
];
$count = 0;
function check(bool $condition, string $description): void
{
    global $count;
    $count++;
    if (!$condition) {
        fwrite(STDERR, "FAIL: $description\n");
        exit(1);
    }
}
function renderContract(array $row, string $error, string $formReason): array
{
    ob_start();
    require __DIR__ . '/../views/personnel/reactivate.php';
    $html = ob_get_clean();
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $dom->loadHTML($html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    check($loaded && $dom->documentElement !== null && $dom->documentElement->hasChildNodes(), 'nonempty DOM document');
    return [$html, new DOMXPath($dom)];
}
function exists(DOMXPath $xpath, string $query): bool { return $xpath->query($query)->length === 1; }

$_POST = ['motivo' => 'Submitted reason', 'confirmar' => '1'];
foreach (['', 'Error & <invalid>'] as $error) {
    $formReason = $error === '' ? '' : 'Explicit & <reason>';
    [$html, $xpath] = renderContract($row, $error, $formReason);
    check(exists($xpath, '//form[translate(@method,"POST","post")="post" and @action="/sgiel/personal/reactivar"]'), 'POST form route');
    foreach (['id', 'snapshot', 'csrf'] as $name) {
        check(exists($xpath, '//form/input[@type="hidden" and @name="' . $name . '"]'), 'hidden ' . $name);
    }
    check(exists($xpath, '//form/label[input[@name="motivo" and @required and @maxlength="500"] and contains(.,"Motivo de la reactivación")]'), 'required reason label');
    check(exists($xpath, '//form/label[input[@type="checkbox" and @name="confirmar" and @value="1" and @required] and contains(.,"Confirmo la reactivación lógica del colaborador en el sistema")]'), 'required confirmation label');
    check(exists($xpath, '//form//button[@type="submit" and normalize-space(.)="Confirmar Reactivación"]'), 'submit button');
    check(exists($xpath, '//form//a[@href="/sgiel/personal/ficha?id=42" and normalize-space(.)="Cancelar"]'), 'cancel target');
    check(str_contains($html, 'Test &amp; &lt;Name&gt;') && !str_contains($html, 'Test & <Name>'), 'name escaped');
    check($xpath->query('//form/label/input[@name="motivo"]')->item(0)->getAttribute('value') === $formReason && ($error === '' || str_contains($html, 'Explicit &amp; &lt;reason&gt;')) && exists($xpath, '//form/label/input[@name="confirmar" and not(@checked)]'), 'explicit reason escaped; confirmation not retained');
    if ($error === '') {
        check($xpath->query('//*[@role="alert"]')->length === 0, 'initial page has no error');
    } else {
        check(exists($xpath, '//*[@role="alert"]') && str_contains($html, 'Error &amp; &lt;invalid&gt;') && !str_contains($html, 'Error & <invalid>') && $xpath->query('//*[@role="alert"]')->item(0)->textContent === $error, 'error escaped and rendered');
    }
}
echo "PASS: $count assertions\n";
