<?php
return [
    '/login' => ['GET' => ['loginForm', []], 'POST' => ['login', []]],
    '/logout' => ['POST' => ['logout', ['SuperAdmin', 'Personal Pedagogico']]],
    '/' => ['GET' => ['dashboard', ['SuperAdmin', 'Personal Pedagogico']]],
    '/configuracion' => ['GET' => ['settings', ['SuperAdmin']], 'POST' => ['saveSettings', ['SuperAdmin']]],
    '/auditoria' => ['GET' => ['audit', ['SuperAdmin']]],
    '/admin' => ['GET' => ['admin', ['SuperAdmin']]],
];
