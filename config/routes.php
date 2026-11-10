<?php
return [
    '/login' => ['GET' => ['loginForm', []], 'POST' => ['login', []]],
    '/logout' => ['POST' => ['logout', ['SuperAdmin', 'Personal Pedagogico']]],
    '/' => ['GET' => ['dashboard', ['SuperAdmin', 'Personal Pedagogico']]],
    '/admin' => ['GET' => ['admin', ['SuperAdmin']]],
];
