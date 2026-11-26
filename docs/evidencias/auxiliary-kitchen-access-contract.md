# T9 — autorización de comedor para Directora

Alcance S3/S4: solo Directora operativa activa con usuario activo y rol efectivo SuperAdmin accede al tablero, PDF y emisión. Auxiliar y preview reciben 403 `Acceso denegado.`; la verificación de controlador usa `DirectorPolicy` antes de consultar comedor. El enlace del tablero se muestra bajo la misma política. Asistencia conserva el cálculo global interno y su mensaje neutral; no se cambió el modelo.

RED observado previamente una vez: auxiliar activa sin preview obtuvo GET 200 total 2, PDF 200 total 2 y dos salas, POST 303 y cambio en orden/auditoría; cuatro fallos. No se repitió baseline.

Tras cambio, `php tests/auxiliary-kitchen-access-contract.php`: exit 0, 17 PASS, 0 FAIL. Tres rutas reales deniegan auxiliar; llamadas directas a controlador deniegan auxiliar, Directora operativa inactiva y función distinta; orden y auditoría sintéticas permanecen iguales en el snapshot de fixture; Directora activa accede a los tres flujos. Render y PDF sustituidos por JSON, sin binario. El snapshot usa interfaz de fixture, no prueba contadores internos ni ausencia de todas las consultas. La comparación posterior de navegación cubre visibilidad para Directora activa y administrador no director.

Preservación observada: `php tests/role-preview-attendance-flow.php` exit 0, 3/3; `php tests/role-preview-ui.php` exit 0, 20/20; `php tests/infant-attendance.php` exit 0, 16/16; `php tests/kitchen-rations.php` exit 0, 6/6. Los fixtures son sintéticos, sin DB real. Comparación diferencial de navegación: 24/24 tras corrección acotada del comparador; seis actores y cuatro rutas, con resto HTML exacto fuera del anchor y espacio inmediato.

Verifier independiente `mwww94p3`: MET para esta unidad S3/S4; reportó 16 comprobaciones de política relevantes, 0 fallos, distintas de los 17 PASS del writer. Confirmó navegación 24/24, preview 3/3, UI 20/20, asistencia 16/16 y raciones 6/6; guardia antes de consultas del modelo, rechazo de acceso directo para auxiliar activa, no Directora e inactiva, Directora GET 200/PDF 200/emisión 303, y orden/auditoría sin cambios tras rechazo. El PDF se captura como datos, no binario.

Estado de esta guardia: `guard_verified_independent_native_unavailable`. El parent evaluó revisión nativa como alta/no evaluable por `odd` preexistente no rastreado; desconocido no es aprobación y no se emitió candidato nativo. `config/routes.php`, `controllers/AttendanceController.php` y `views/layout/nav.php` permanecen sin commit ni entrega. T9 completo sigue parcial.
