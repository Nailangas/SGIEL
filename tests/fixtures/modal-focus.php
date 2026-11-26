<?php
function escape($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function csrfToken() { return 'synthetic-csrf'; }
?><!doctype html><html><head><link rel="stylesheet" href="/public/style.css"></head><body>
<button id="trigger">Abrir</button><button id="outside">Fuera</button>
<?php require __DIR__ . '/../../views/layout/modal.php'; ?>
<script src="/public/sgiel-ui.js"></script></body></html>
