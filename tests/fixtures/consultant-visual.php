<?php
declare(strict_types=1);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$assets = ['/public/style.css' => ['public/style.css', 'text/css'], '/public/consultant.css' => ['public/consultant.css', 'text/css'], '/public/consultant.js' => ['public/consultant.js', 'application/javascript']];
if (isset($assets[$path])) {
    header('Content-Type: ' . $assets[$path][1]);
    readfile(dirname(__DIR__, 2) . '/' . $assets[$path][0]);
    return;
}
if ($path === '/health') { header('Content-Type: text/plain'); echo 'ok'; return; }
if ($path !== '/') { http_response_code(404); echo 'Not found'; return; }
define('BASE_PATH', '');
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-csrf'; }
$user = ['role' => 'SuperAdmin'];
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/public/style.css"><link rel="stylesheet" href="/public/consultant.css"><title>Fixture consultor</title></head><body>
<main style="min-height:2000px;padding:2rem"><h1>Documento sintético</h1><form id="page-form"><label for="page-draft">Borrador de la página</label><textarea id="page-draft">Texto de prueba</textarea></form><p>Contenido de lectura sintético.</p></main>
<?php require dirname(__DIR__, 2) . '/views/layout/consultant.php'; ?>
<script src="/public/consultant.js"></script></body></html>
