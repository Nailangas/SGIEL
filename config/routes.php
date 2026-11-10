<?php
return [
    '/login' => ['GET' => ['loginForm', []], 'POST' => ['login', []]],
    '/logout' => ['POST' => ['logout', ['SuperAdmin', 'Personal Pedagogico']]],
    '/' => ['GET' => ['dashboard', ['SuperAdmin', 'Personal Pedagogico']]],
    '/auditoria' => ['GET' => ['audit', ['SuperAdmin']]],
    '/admin' => ['GET' => ['admin', ['SuperAdmin']]],
];
