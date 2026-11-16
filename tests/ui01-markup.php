<?php
declare(strict_types=1);
// Synthetic view fixture only: no bootstrap, session, configuration or database.
define('BASE_PATH', '/sgiel');
function escape(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function ui01Render(string $state): string {
    $message = in_array($state, ['ENTRADA', 'SALIDA'], true)
        ? ['tipo' => $state, 'mensaje' => 'Registro <seguro> & "confirmado"', 'nombre' => '<Nombre>', 'hora' => '08:30'] : null;
    $error = $state === 'error' ? 'Error <seguro> & "visible"' : null;
    ob_start(); require __DIR__ . '/../views/kiosk/index.php'; return (string) ob_get_clean();
}
if (isset($argv[1]) && $argv[1] === '--render') { echo ui01Render($argv[2] ?? 'idle'); exit; }
ob_start(); // Keep headers writable for exact controller status-code checks.
$checks = 0; $failures = 0;
function check(bool $ok, string $label): void {
    global $checks, $failures; ++$checks; if (!$ok) ++$failures;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
}
foreach (['idle', 'ENTRADA', 'SALIDA', 'error'] as $state) {
    $html = ui01Render($state);
    $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $q = new DOMXPath($dom);
    check($q->query('//form[@method="post" and @action="/sgiel/fichaje"]')->length === 1, "$state real POST retained");
    check($q->query('//input[@name="dni" and @pattern="[0-9]{8}" and @minlength="8" and @maxlength="8" and @required]')->length === 1, "$state DNI contract");
    check($q->query('//input[@name="pin" and @type="password" and @maxlength="4" and @pattern="[0-9]{4}" and @required]')->length === 1, "$state PIN contract");
    check($q->query('//button[@type="submit"]')->length === 2
        && $q->query('//form[@method="post" and @action="/sgiel/fichaje"]//button[@type="submit" and normalize-space(.)="FICHAR ENTRADA (CU-13)"]')->length === 1
        && $q->query('//form[@method="post" and @action="/sgiel/fichaje"]//button[@type="submit" and normalize-space(.)="FICHAR SALIDA (CU-14)"]')->length === 1, "$state two labeled toggle submits");
    check($q->query('//form//p[@id="kioskToggleHelp" and not(@hidden) and normalize-space(.)="Ambos botones envían el mismo fichaje automático: el sistema determina si corresponde entrada o salida según tu jornada actual. El botón elegido no fuerza la acción."]')->length === 1
        && $q->query('//button[@type="submit" and @aria-describedby="kioskToggleHelp"]')->length === 2, "$state visible automatic toggle explanation");
    check($q->query('//nav')->length === 0 && !str_contains($html, 'https://'), "$state no menu or CDN");
    check($q->query('//script[@src="/sgiel/public/kiosk-ui.js" and @defer]')->length === 1, "$state production script");
    check($q->query('//input[@value and @value!=""]')->length === 0, "$state no credentials rendered");
    $success = in_array($state, ['ENTRADA', 'SALIDA'], true);
    check($q->query('//dialog[@id="kioskConfirmation" and @aria-labelledby="confirmationTitle"]')->length === (int) $success, "$state success-only dialog");
    if ($success) {
        check(str_contains($html, "$state REGISTRADA") && str_contains($html, 'Registro &lt;seguro&gt; &amp; &quot;confirmado&quot;'), "$state authoritative escaped message");
        check($q->query('//*[@role="status" and @aria-live="polite"]')->length === 1, "$state live status");
        check(str_contains($html, $state === 'SALIDA' ? 'confirmation-exit' : 'confirmation-entry'), "$state status color role");
    }
    if ($state === 'error') check(str_contains($html, 'Error &lt;seguro&gt; &amp; &quot;visible&quot;') && $q->query('//*[@role="alert"]')->length === 1, 'escaped existing view error');
}
// Controller acceptance-only: injected public collaborators, no production model/DB/auth claim.
class KioskAttendance {
    public int $calls = 0;
    public function recordPunch(string $dni, string $pin): array {
        ++$this->calls;
        if ($dni === 'domain') throw new DomainException('Su jornada ya está cerrada.');
        throw new InvalidArgumentException('DNI o PIN con formato inválido.');
    }
}
class KioskTerminal { public function valid(): bool { return true; } }
class DirectorPolicy {}
require __DIR__ . '/../controllers/KioskController.php';
$model = new KioskAttendance(); $controller = new KioskController($model, new KioskTerminal(), new DirectorPolicy());
foreach ([['domain', 409, 'Su jornada ya está cerrada.'], ['invalid', 422, 'DNI o PIN con formato inválido.']] as [$dni, $code, $body]) {
    $_POST = ['dni' => $dni, 'pin' => '0000']; $_SESSION = []; http_response_code(200);
    ob_start(); $controller->punch(); $actual = ob_get_clean();
    check(http_response_code() === $code && $actual === $body && $_SESSION === [], "$code exact plain response and no success session");
}
check($model->calls === 2, 'one collaborator call per rejected request');
echo "CHECKS $checks FAILURES $failures\n"; ob_end_flush(); exit($failures ? 1 : 0);
