# Navegación autenticada al destino

## Specs

S1. Solicitud original: «acceso autenticado por Deep Link». Decisión seleccionada: «Abrir una pantalla tras iniciar sesión (recomendado)». Descripción seleccionada: «El enlace solo indica el destino; no concede acceso ni cambia los permisos del usuario.»

S2. Criterio técnico de aceptación, no cita humana: preservar defaults existentes, login con contraseña obligatoria y logout. Capturar el destino local de una ruta GET protegida existente y validarlo estrictamente contra el router; mantener sin cambios el middleware de autenticación y la autorización existentes. No introducir credenciales de enlace, JWT ni magic links.

## Tasks

T1 | S1–S2; [funcional S40/S43 y T25](functional-completion.md) | Implementación acotada de retorno al destino después del login (`validateProtectedGetDestination` en `config/bootstrap.php`, `index.php`, `AuthMiddleware.php`, `AuthController.php`, `views/auth/login.php`), verificada con `php tests/authenticated-destination-navigation.php` (29/29 PASS). | Estado: done.

## Log

Solicitud humana original: «acceso autenticado por Deep Link».

Última instrucción humana: «continua con las tareas». Decisión seleccionada: «Abrir una pantalla tras iniciar sesión (recomendado)». Descripción seleccionada: «El enlace solo indica el destino; no concede acceso ni cambia los permisos del usuario.»
