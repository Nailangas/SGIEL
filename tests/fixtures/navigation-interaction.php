<?php
declare(strict_types=1);
define('BASE_PATH', '');
function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
$user = ['role' => 'SuperAdmin', 'activo' => 1];
$_SERVER['REQUEST_URI'] = '/';
?><!doctype html><html><head><meta charset="utf-8"><title>Navigation fixture</title>
<style>.nav-dropdown-content{display:none}.nav-item.is-open .nav-dropdown-content{display:block}</style>
<script defer src="/sgiel-ui.js"></script></head><body><div>
<?php require __DIR__ . '/../../views/layout/nav.php'; ?>
<button id="outside" type="button">Outside</button></main></body></html>
