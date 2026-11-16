<?php

// Plantilla pública e inactiva: ningún transporte ni bootstrap la carga.
// Contrato propuesto para una integración futura, no configuración SMTP activa.
// "starttls" significa SMTP con actualización explícita a TLS (puerto 587).
// No es una constante de PHP ni una opción ya conectada a una biblioteca.
return [
    'enabled' => false,
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'starttls',
    'username' => '',
    'password' => '',
    'from_address' => '',
    'from_name' => 'SGIEL',
];
