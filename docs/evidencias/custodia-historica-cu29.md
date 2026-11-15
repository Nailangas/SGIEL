# CU29 — consulta histórica aditiva (T3d1, S14/S21)

La página existente `/infantes/custodia` conserva autorización, filtros, mensajes,
`infante`, `rows`, responsable actual, asistencia actual y fichajes del día. Agrega
`historia`, indexada por ID de asignación seleccionada, con `versiones`, `eventos`,
`versiones_disponibles` y `eventos_disponibles`. No modifica rutas ni escritores.

Las versiones proceden de `AssignmentHistory::versions`, ordenadas por versión;
los snapshots se decodifican con tipos estrictos y allowlist de IDs, fecha, turno,
estado y asignador. No se publican campos adicionales de JSON. El actor mostrado
es el ID de usuario persistido, sin inferir nombre ni identidad histórica a partir
del responsable actual. `capturado_en` es tiempo de captura, no prueba de cuándo
comenzó una responsabilidad. El primer anterior Desconocido conserva esa salvedad.
No se reconstruye una línea as-of ni se hace backfill.

Los eventos de asistencia se filtran por infante, asignación, fecha y turno;
conservan cada operación ordenada por ID, su actor, hora y snapshot de asignación.
No sustituyen la fila actual ni los fichajes. No se consulta información clínica.
El texto anterior de usuario desconocido sigue describiendo la fila mutable actual,
no niega la procedencia disponible en los eventos que se muestran separadamente.

Sin versiones/eventos, la historia es desconocida, no evidencia de que nunca hubo
cambios o asistencia. Si falta 019 o 021, se informa explícitamente el prerrequisito
sin ocultar la evidencia actual. Otros errores SQL y JSON inválido se propagan y
revierte la transacción: no se fabrica historia vacía. La consulta solo escribe
la auditoría existente exacta `Consultar Custodia`, una por consulta válida.

## Evidencia del escritor

Comando: `php tests/infant-custody-history.php`, foreground con cota exterior 30 s.
Manifest estático completo de ocho fuentes públicas, SQLite sintética en temporal
nuevo del sistema, controlador/vista/modelo/rutas/Usuario/AuthMiddleware reales.
Transporte y sesión son de fixture: no se prueba index ni login real. No se copia
bootstrap, vendor, configuración privada ni base existente. Teardown propio en
finally; ninguna lectura runtime vuelve al árbol original.

- Preparación inicial exit255 antes de pruebas: ocho columnas frente a nueve
  placeholders. Corregido en grupo 1/2.
- RED real previo a implementación: exit1, 35 controles, 26 PASS/9 FAIL, sin
  diagnósticos de aplicación; fallas de versiones/procedencia/API/legado esperadas.
- Primer GREEN intentado: exit255 por require duplicado del helper real añadido
  por el modelo. Corregido con require_once en fixture, grupo 2/2.
- GREEN/PRESERVE final: exit0, 35 PASS/0 FAIL, stdout termina exactamente
  `CHECKS: 35; FAILURES: 0`; sin diagnósticos de aplicación. stdout servidor vacío;
  stderr servidor admite exclusivamente líneas de transporte del servidor PHP.

Incluye auditoría completa y todas las filas por endpoint de fixture para cada
consulta HTTP y rechazo, códigos/cuerpos exactos de 403/404/422, cabeceras HTML y
Location, ausencia de efectos al denegar sesión, formulario sin consulta, API
pública aditiva, orden anterior/posterior, actor/hora persistidos, filtro fecha y
turno, legado, tablas ausentes, escape de datos actuales y no exposición clínica.
Las tablas sintéticas usan INTEGER PRIMARY KEY sin AUTOINCREMENT: no hay contador
separado; IDs y todas las filas son el oráculo, no secuencias inexistentes.

## Límites y pendientes

Presupuesto propio consumido 2/2 por preparación; no quedan correcciones en esta
unidad. No se reinicia el historial agotado de mutaciones. No se ejecuta el runner
antiguo: su bootstrap eager exige dependencias ajenas al camino efectivo; su prueba
independiente anterior sigue UNVERIFIED, no se sustituye por esta suite nueva.

Pendientes: prueba independiente de este candidato, DDL/FK/triggers/JSON y
concurrencia nativos 019/021, despliegue autorizado, index/login reales, revisión
visual, integración global y diferencial Git. No hay prueba nueva de escritores,
no-op ni atomicidad de mutaciones aquí; S21 se respeta consumiendo versiones reales,
no creando versiones. No se afirma T3, CU29 global ni MVP terminado.
