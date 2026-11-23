<?php

// Plantilla pública e inactiva; nunca se carga automáticamente.
// El runtime de recuperación lee config/mail.local.php si existe (array con estas claves).
// Sin archivo, enabled=false por defecto. No hay precedencia de variables de entorno.
// Mantener la configuración privada fuera del control de versiones y del acceso HTTP.
// "starttls" significa SMTP con actualización explícita a TLS (puerto 587).
return [
    'enabled' => false,
    'local' => false, // Producción: nunca habilitar fallback. Ver docs/email-integration.md para Laragon.
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'starttls',
    'username' => '',
    'password' => '',
    'from_address' => '',
    'from_name' => 'SGIEL',
];
