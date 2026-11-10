<?php
return [
    '/login' => ['GET' => ['loginForm', []], 'POST' => ['login', []]],
    '/logout' => ['POST' => ['logout', ['SuperAdmin', 'Personal Pedagogico']]],
    '/' => ['GET' => ['dashboard', ['SuperAdmin', 'Personal Pedagogico']]],
    '/disponibilidad' => ['GET' => ['availability', ['Personal Pedagogico']], 'POST' => ['availabilitySave', ['Personal Pedagogico']]],
    '/personal' => ['GET' => ['personnel', ['SuperAdmin']]],
    '/personal/alta' => ['GET' => ['personnelCreate', ['SuperAdmin']], 'POST' => ['personnelSave', ['SuperAdmin']]],
    '/personal/baja' => ['GET' => ['personnelDeactivate', ['SuperAdmin']], 'POST' => ['personnelDeactivateSave', ['SuperAdmin']]],
    '/personal/editar' => ['GET' => ['personnelEdit', ['SuperAdmin']], 'POST' => ['personnelUpdate', ['SuperAdmin']]],
    '/personal/exportar' => ['GET' => ['personnelExport', ['SuperAdmin']]],
    '/personal/ficha' => ['GET' => ['personnelDetail', ['SuperAdmin']]],
    '/asignaciones' => ['GET' => ['assignmentBoard', ['SuperAdmin']]],
    '/asignaciones/asignar' => ['POST' => ['assignmentSave', ['SuperAdmin']]],
    '/configuracion' => ['GET' => ['settings', ['SuperAdmin']], 'POST' => ['saveSettings', ['SuperAdmin']]],
    '/auditoria' => ['GET' => ['audit', ['SuperAdmin']]],
    '/admin' => ['GET' => ['admin', ['SuperAdmin']]],
];
