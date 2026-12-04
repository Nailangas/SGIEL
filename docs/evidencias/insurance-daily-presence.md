# Checkpoint UX: seguros y presencia diaria

Este checkpoint acompaña `odd/tasks/insurance-daily-presence.md`; no reemplaza el checkpoint UX existente ni cierra su auditoría.

El canvas citado es una superficie local de navegación/diseño, no prueba por sí mismo de implementación ni aceptación. No se comprobó su estado actual ni si puede cerrarse sin perder trabajo; conservarlo hasta confirmar con su propietario. Se omite su URL por contener un token de capacidad.

El checkpoint UX existente registra trabajo parcial, con S8/T12 abiertos y contraste fallido; no acredita cobertura integral. Como evidencia histórica acotada, el job 27 comunicó un recorrido sintético de asistencia y comedor con conteos y una identidad en historial, no una lista completa de todos los presentes. La evidencia histórica no verifica los flujos nuevos ni las solicitudes S1, S3 y S4.

S2/T2: implementada por el writer y verificada por el responsable en job 97; completada con commit pendiente a cargo del responsable. La lista de solo lectura usa fecha, turno, sala histórica y clasificación de menú; es un método nuevo aditivo, sin modificar la lógica de helpers existentes ni la autorización, emisión o PDF. Riesgo del cambio: ninguno identificado en ese alcance.

El job 97 verificó salida 0 en `php tests/kitchen-present-roster.php` (8 comprobaciones), `php tests/kitchen-diet-presentation.php` (25), `php tests/kitchen-rations.php` (6) y `php tests/kitchen-emission.php` (79), incluyendo consulta HTTP de ambos menús sin duplicar alergias. El job 96 falló en la consulta de Directora inactiva: la reproducción observó HTTP 500 y política falsa; faltaba `AuthMiddleware` en el fixture, no era una evasión de permisos. Se incorporó la clase real al fixture y la misma consulta devolvió 403. La prueba HTTP usa SQLite aislado y copia el helper `escape` de `config/bootstrap.php`, sin ejecutar el bootstrap ni acceder a la DB privada o de producción. No acredita pruebas en navegador o MySQL ni una auditoría integral; S8 permanece abierto.

Native assess no estaba disponible para archivos no rastreados y requiere declaración explícita; no se abrió revisión ni cambió autoridad por ello. El bloqueo médico separado `4e6a91` persiste.

La investigación normativa del plan es orientativa y pendiente de verificación independiente; no certifica situación legal ni cobertura contratada.
