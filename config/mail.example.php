<?php

// Plantilla pública e inactiva; nunca se carga automáticamente.
// El runtime lee en orden de prioridad:
//   1. Variables de entorno SGIEL_MAIL_* (si SGIEL_MAIL_HOST o SGIEL_MAIL_ENABLED están definidas)
//   2. config/mail.php (configuración institucional SMTP/TLS, ignorada por Git)
//   3. config/mail.local.php (Mailpit local para desarrollo en Laragon)
// Sin configuración activa, enabled=false por defecto.
// Mantener la configuración privada fuera del control de versiones y del acceso HTTP.
// "starttls" = puerto 587 (STARTTLS); "smtps" o "tls" = puerto 465 (SSL/TLS implícito).
return [
    'enabled' => false,
    'local' => false, // Producción: nunca habilitar fallback local. Ver docs/email-integration.md.
    'host' => 'smtp.institucion.org.ar',
    'port' => 587,
    'encryption' => 'starttls', // 'starttls' (587) o 'smtps' (465)
    'username' => '',
    'password' => '',
    'from_address' => 'no-responder@institucion.org.ar',
    'from_name' => 'SGIEL — Fundación Esperanza de Luz',
];
