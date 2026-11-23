# Prioridad 3 — aceptación integrada sintética CU20/CU25/CU50/CU51

## Alcance y presupuesto fijados antes de ejecutar

Una aceptación nueva: `php tests/priority3-integrated-acceptance.php`, máximo 260 solicitudes HTTP locales, timeout de 4 segundos por solicitud, una ejecución inicial contra producción existente. No se ejecutan suites históricas. Si se reproduce un defecto actual, se informa sin corregir producción. Sin DB real, secretos, instalaciones, migraciones, cron, correo, staging, commit ni push.

Clasificación: **acceptance-only**. Ejecución original: exit 0, 82 comprobaciones, 0 fallos, 221 solicitudes / 260. Extensión EBY autorizada posteriormente: **una sola ejecución actualizada, exit 0, 85 comprobaciones, 0 fallos, 227 solicitudes / 260**. No hubo correcciones de producción ni reintentos. Los totales no se suman. La prueba incluye dos fallos de auditoría deliberados, ambos con respuesta pública 503 y rollback correcto; no son defectos ni fallos de la aceptación.

## Recorrido y aislamiento

- Router exclusivo de pruebas en loopback, puerto efímero y directorio nuevo bajo `sys_get_temp_dir()`; SQLite y sesiones sintéticas. Sin autenticación falsa ni `X-Actor`.
- Se reutiliza la inyección existente de `Database::instancia` mediante Reflection antes de cargar `index.php`. La conexión ya está presente cuando bootstrap solicita DB: nunca se evalúa configuración privada.
- Login real con contraseña sintética, CSRF real, regeneración de sesión y cookies; `index.php`, rutas, middleware, controladores, modelos, helpers y vistas reales.
- Endpoint de observación exclusivo `/__fixture/state`: enumera todas las tablas SQLite y sus filas ordenadas, incluida `sqlite_sequence`. El runner compara estados por esta interfaz, no lee almacenamiento durante las aserciones. Preparación e inactivación de la cuenta son operaciones explícitas de fixture.
- SQL ejercitado compatible con SQLite: ediciones transaccionales y consultas públicas de alertas/legajo. No acredita MySQL nativo, bloqueos/concurrencia ni esquema desplegado. Alertas pendientes presembradas: no se invoca generación ni scheduler.

## Efectos observados

| Área | Veredicto acotado |
| --- | --- |
| CU20 | Formulario real precargado con CSRF; edición y visualización escapada; 303 a `/tutores/alta?dni=00111111`, cuerpo vacío, cambio exacto del tutor y una auditoría con actor, entidad, destino, IP y before/after exactos. El legajo del hermano refleja al tutor compartido sin modificar al hermano. |
| CU25 | Formulario, edición y visualización escapada; 303 a `/infantes/legajo?id=1`, cuerpo vacío, nombre y tutor cambiados con una auditoría exacta. Legajo conserva matrícula, sala, custodia del día, vacunas, alergia/dieta y diagnóstico sintético completo para Director. Comparación global conserva historia, ficha, observación pedagógica, asistencia, hermano y contadores no relacionados. |
| Rechazos CU20/CU25 | No-op sin auditoría adicional; DNI duplicado, valores inválidos/no escalares; fecha inválida/tutor inexistente en CU25, teléfono/nombre vacío en CU20; CSRF ausente/incorrecto/no escalar; ID malformado e inexistente GET/POST. Código, Location y cuerpo completos exactos; todas las filas, auditoría y secuencias intactas. |
| Auditoría fallida | Trigger SQLite únicamente al insertar auditoría con `ROLLBACK_SENTINEL`: cada edición llega a la frontera real de `index.php`, responde 503 con mensaje exacto y revierte datos, auditoría y secuencias. Dos diagnósticos esperados y ningún otro diagnóstico de aplicación. |
| CU50 | Director ve exactamente una fila pendiente elegible y vencida. Renovado, vencimiento del día, baja y sin matrícula no aparecen pese a alertas pendientes sembradas; sin certificado no se inventa vencimiento. Contenido neutral, sin texto libre clínico ni diagnóstico, incluso con mensajes sintéticos clínicos en alertas excluidas. |
| CU51 | Director ve exactamente una fila pendiente, sala/fecha/turno esperados y literal **`Carga de asistencia incompleta`**. Alerta leída excluida. Se conserva asistencia existente y no se genera ni modifica asistencia. |
| EBY (lectura) | `GET /seguros` por login/index/ruta reales, `InsuranceController::list`, `InsurancePolicy::list` y `views/insurance/index.php`. Director ve una sola fila `Edilicio EBY`, número `EBY <policy> & "Synthetic"` y compañía `Company <EBY> & "Synthetic"` escapados exactamente, con fechas esperadas y sin markup crudo. Tabla mínima `poliza_seguro` y una fila sintética; lectura sin cambios en filas/auditoría/secuencias. Auxiliar obtiene exactamente 403, sin Location y cuerpo `Acceso denegado.`, con estado global intacto mediante helper existente. |
| Autorización | Invitado: 303 a login. Auxiliar: 403 de ruta. Administrador web no Director y Director operativo inactivo: 403 del controlador/policy. GET y POST de ambas ediciones; GET de ambos listados. Cuenta web inactiva no puede iniciar sesión; cuenta autenticada desactivada es invalidada por middleware y redirigida a login. Sin efectos persistidos en rechazos. |
| Lecturas | Formularios, legajos y listados repetidos no escriben tablas, auditorías, alertas ni secuencias. Sesiones/CSRF son estado normal de transporte, no se afirma ausencia de escrituras en archivos de sesión. |

Cuatro logins válidos producen únicamente una auditoría de sesión y su incremento de secuencia por login, comprobados por comparación completa. Las vistas exitosas se verifican por contenido relevante y estructura de filas, no por igualdad de todo el HTML. Las respuestas de edición/rechazo sí se comparan completas.

## Comandos y evidencia

- `php tests/priority3-integrated-acceptance.php`: ejecución actualizada única exit 0; `CHECKS=85 FAILURES=0 REQUESTS=227 BUDGET=260`. Tres checks y seis solicitudes adicionales frente a la ejecución original, sin modificación de producción.
- `php -l tests/priority3-integrated-acceptance.php`: exit 0, sin errores de sintaxis.
- `php -l tests/fixtures/priority3-integrated-router.php`: evidencia original exit 0; no reejecutado en la extensión (router sin cambios).
- `git diff --check -- tests/priority3-integrated-acceptance.php docs/evidencias/priority3-integrated-acceptance.md odd/tasks/priority3-privacy-alerts-pdf.md`: exit 0, sin diagnósticos whitespace en las tres superficies tracked de la extensión.

Teardown observado: servidor detenido, socket cerrado y directorio temporal eliminado: `C:\Users\naila\AppData\Local\Temp\gpkFw0q0\gaL0RUv3/sgiel-priority3-d84b61768f65cc4e`. stdout de servidor vacío; stderr solo transporte reconocido.

## Specs y Risk items

- **S1:** autorización posterior de esta unidad, sin reinterpretar la preparación histórica. Extensión limitada a las tres superficies delegadas; sin commit/push.
- **S3/T2:** aceptación integrada sintética acotada satisfecha en los recorridos CU20/CU25/CU50/CU51 y consulta EBY añadida. Estado **accepted_scoped**, sujeto a disposición independiente del padre; no cierre operativo ni aceptación global. EBY solo lectura de una póliza: no se prueban altas, edición, renovación, versiones, alertas EBY generadas, vencimientos/bordes EBY, cron ni esquema MySQL real.
- **S5:** respetado; sin repetir suites agotadas ni afirmar aplicación de migraciones, operación o despliegue.
- **S2/S4:** sin nuevo veredicto; no se reacepta T1/CU28 ni CU44 visual/PDF.

Risk item 2 — privacidad/autorización: evidencia sintética por interfaz pública, no aprobación clínica global ni verificación independiente. Revisar separación Director activo/rol web y ausencia de diagnóstico en alertas.

Risk item 3 — contrato público/persistencia: respuestas exactas y rollback sintético; no demuestra compatibilidad MySQL de escritura concurrente, generación nocturna o unicidad SQL de alertas. No hay cambio de producción ni necesidad de corrección demostrada.

Pendientes de aquel corte: CU44 condicional (posteriormente aceptado visualmente solo para el candidato sintético en [su evidencia](annual-report-visual-cu44.md)); disposición independiente y cierre propiedad del padre, límites operativos y sintéticos anteriores. Continuidad vigente solo en [BM-014/025/028/030](../backlog-maestro.md), no en esta fotografía. Trabajo ajeno Ghibli y restantes archivos tracked/untracked preservados. No se suman comprobaciones históricas a estas 85. Excepción RED: extensión acceptance-only de comportamiento existente, una ejecución autorizada, sin cambio de producción ni fallo provocado previo.
