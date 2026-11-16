# T13 / CU04 — aceptación sintética de parámetros

## Resultado y procedencia

S22/S25/S27, alcance BM-002: evidencia del escritor, no verificación independiente, aplicación BM-032 ni cierre integrado BM-030/MVP. No se modificó modelo/controlador, política de producto, campos required, esquema, rutas, index, pruebas existentes o maestro. Sin backlog paralelo.

`php tests/settings-mvp-acceptance.php`: ejecución final exit0, stdout 70 PASS, `CHECKS: 70`, `FAILURES: 0`; stderr del comando vacío. Servidor: stdout vacío; stderr contiene transporte del servidor PHP, sin Warning/Fatal/Deprecated/Notice/Parse/Uncaught. El runner no publica las cabeceras variables de transporte; compara exactamente status, cuerpo y Location.

Excepción test-first acceptance-only: código de negocio existente aceptó los casos; no se fabricó RED ni se cambió comportamiento. Las fallas iniciales fueron del runner, no defectos de producto:

1. Primera ejecución exit1, stdout vacío, stderr `FAIL loopback ready`. Corrección agrupada 1/2: entorno del proceso Windows limitado a SystemRoot/WINDIR y temporales OS; no se lee entorno secreto ni configuración privada.
2. Segunda ejecución exit1, 36 PASS antes de `FAIL reject director HTTP422 exact response; all rows/audit/sequences unchanged`. `http_build_query` omite un array vacío: el campo opcional llegaba ausente, caso legado válido, no como array inválido. Corrección agrupada 2/2: enviar array no vacío en ese caso y mejorar diagnóstico de respuesta. No se debilitó ninguna aserción; tercera ejecución 70 PASS.

Presupuesto de esta unidad: inicial + 2/2 correcciones consumidas, sin más modificaciones/reintentos del runner. Presupuestos ajenos intactos.

## Frontera pública y contratos probados

Fixture SQLite nueva en temporal OS, servidor efímero 127.0.0.1, sesiones sintéticas con binding. Copia selectiva explícita de Usuario, DirectorPolicy, ParametroSistema, AuthMiddleware, SettingsController y config/routes; no bootstrap DB. Las funciones públicas se extraen literalmente desde `function escape` de config/bootstrap.php sin ejecutar sus requires ni Database. Se utiliza POST `/configuracion` con roles/acción del mapa real; no se ejecuta index/login/layout ni GET de configuración.

- Anónimo, usuario ausente/inactivo, rol desconocido y binding incorrecto: 303, cuerpo vacío, `/login`. Cambio obligatorio: 303 vacío, `/cambiar-contrasena`.
- Auxiliar: 403 `Acceso denegado.`. SuperAdmin sin función Directora y Directora operativa inactiva: 403 `Solo la Directora activa puede modificar parámetros.`.
- CSRF incorrecto/ausente/tipo no válido: 403 `Solicitud inválida.`.
- Versión/campos/horarios inválidos: 422 `Parámetros inválidos. Revisá los valores y los horarios.`.
- Versión obsoleta: 409 `Los parámetros cambiaron. Recargá la página antes de guardar.`.
- Guardado válido: 303 vacío, `/configuracion`; comparación exacta del estado completo, versión +1, auditoría con actor/antes/después/IP y secuencia +1.
- No-op original y tarifa normalizada: 303 sin cambio de versión/auditoría/contadores. Omisión de los seis campos de extensiones conserva sus valores guardados.
- Trigger sintético que rechaza auditoría: rollback de todas las filas y secuencias. El 503 `Fixture persistence failure.` es del adaptador de fixture, NO prueba del manejador global de producción.

Cada rechazo compara todas las tablas y sqlite_sequence antes/después, además de respuesta exacta. Las dos escrituras de extremos comprueban redirect y campos guardados; no constituyen comparación completa de cada auditoría de frontera. Snapshot interno de fixture es oráculo auxiliar de atomicidad, no endpoint productivo.

## Inventario de valores

Fuente: ParametroSistema::validate/current, vista settings/index (solo lectura), defaults del esquema preparado (solo lectura).

| Campo | Default | Rango/contrato |
| --- | --- | --- |
| vacante_horas | 72 | entero 1–9999 obligatorio |
| disponibilidad_horas | 12 | entero 1–9999 obligatorio |
| manana_inicio/fin; tarde_inicio/fin | NULL | pares opcionales HH:MM 00:00–23:59, inicio < fin, mañana fin <= tarde inicio |
| faltas_limite | NULL | opcional, entero 1–9999; consumidor actual usa fallback 3 |
| tarifa_hora | NULL | opcional, positiva, hasta 8 enteros/2 decimales; 0.01–99999999.99 |
| alerta_seguro_dias | 7 | entero 1–365 |
| comedor_corte_turno_hora | 13:00 | HH:MM 00:00–23:59 |
| kiosco_token_dias | 30 | entero 1–365 |
| ia_modelo | llama3 | 1–100 caracteres, primero alfanumérico, resto alfanumérico o `._:/-` |
| ia_timeout_segundos | 45 | entero 1–300 |
| paginacion_filas | 20 | entero 5–100 |

Se prueban extremos públicos numéricos, corte, longitud del modelo, seis defaults de lectura, inválidos exteriores y horarios superpuestos/incompletos/invertidos. No se quitaron required: compatibilidad por omisión de extensiones no significa que la UI deba permitir campos vacíos.

## Consumidores: probado vs estático vs no verificado

| Consumidor | Evidencia nueva | Límite |
| --- | --- | --- |
| VacancyReservations | **Probado**: hours() devuelve 120 después del POST; offers() respeta vencimiento histórico explícito de 72h, justo antes de vencer, bajo transacción | No promoción/FIFO concurrente; vencimiento NULL usa plazo actual por código, no promesa universal de no retroactividad |
| KioskTerminal | **Estático**: enable lee días actuales y persiste vence_en; valid compara vencimiento almacenado. **Fixture**: POST deja token/vencimiento previo idénticos | No se ejecutó clase ni ciclo agotado kiosco; nuevas habilitaciones no verificadas aquí |
| AnnualReportAI | **Estático**: generate lee modelo/timeout actuales. **Fixture**: memoria histórica aprobada idéntica después del POST | No ejecución de IA ni transport Closure/cURL/Ollama; selección efectiva y regeneración no verificadas |
| WeeklyLiquidation | **Estático**: preview/emit usan personal_voluntario.valor_hora, NO parametro_sistema.tarifa_hora; receipt lee tarifa_hora_congelada. **Fixture**: liquidación previa idéntica | No inventar conexión del parámetro general a recibos ni afirmar recepción pública probada |
| AuxiliaryAvailability | **Estático**: forUser incorpora settings; save aplica disponibilidad_horas e inicio de turno; releaseAllowed usa >= plazo | Sin nueva mutación/asignación/historia; fin de turno se valida, no se demostró consumidor adicional |
| AttendanceController::kitchen | **Estático**: sin turno explícito, hora < corte => Manana, igualdad => Tarde; explícito se conserva | Sin ejecutar comedor/HTTP de consumidor |
| CronAutomations | **Estático**: seguro usa ventana configurable; ausencias usa faltas_limite o 3 | Sin ejecutar cron ajeno; no resolver semántica CU39 ni afirmar CU50/calendario/scheduler |
| InfantRegistry / PersonalVoluntario / PedagogicalObservation / LogAuditoria | **Estático**: leen paginacion_filas para tamaño predeterminado; auditoría conserva fallback 20 | Sin nuevas consultas/paginación/exportación funcional de esos listados |

Guardar parámetros no reescribe las cuatro tablas históricas sintéticas. Esto NO demuestra todos los consumidores ni inmutabilidad general de producción. Aplicación real/migraciones siguen exclusivamente BM-032.

## Validación y limitaciones operativas

- `php -l tests/settings-mvp-acceptance.php`: exit0, `No syntax errors detected in tests/settings-mvp-acceptance.php`, stderr vacío.
- `php -l models/ParametroSistema.php`: exit0, `No syntax errors detected in models/ParametroSistema.php`, stderr vacío.
- `php -l controllers/SettingsController.php`: exit0, `No syntax errors detected in controllers/SettingsController.php`, stderr vacío.
- Diferencial público contra HEAD no aplicable: no fuente modelo/controlador modificada; no se extrajo historia Git. El flag --preserve-differential rechaza explícitamente su uso sin cambio de fuentes.

**Antecedente de limitación de teardown en errores (corregido por la continuación debajo):** catch llama exit(1) antes del finally, por lo que las dos ejecuciones iniciales fallidas pueden haber retenido sus temporales propios `sys_get_temp_dir()/sgiel-settings-<16 hex>` (dos sufijos no capturados en salida). No se inspeccionan ni limpian temporales anteriores. La ejecución exit0 sí llega al finally y retira su temporal; no se afirma limpieza de los fallidos. Padre debe delimitar continuación específica para corregir reporte/teardown y recuperar propiedad de residuales, sin reiniciar 2/2. No se autoriza dicha continuación mediante este documento.

No prueba independiente, MySQL, concurrencia de guardados, DB real, despliegue, navegador, login/index ni GET real de configuración. Sin instalaciones/red externa/correo/IA, cambios Git terminales, lectura de NUL o scratch ajeno. Estado anterior: evidencia sintética pública obtenida; entrega operativa parcial por limitación de teardown/reportado de fallos, no defecto de negocio confirmado.

## Continuación autorizada — teardown de éxito y error

Autorización humana comunicada: «si autorizo, por favor aplica las funciones de git». Alcance ejecutado: una corrección agrupada adicional, solo runner/evidencia; histórico 2/2 intacto y adicional 1/1 consumido. Sin Git mutante, fuentes productivas ni búsqueda/limpieza de procesos o temporales históricos.

RED antes de cambiar el teardown: `php tests/settings-mvp-acceptance.php --self-test-cleanup`, exit1; stdout informó OWN_PATH `C:\Users\naila\AppData\Local\Temp\gp303rMn\gaKyaD2O/sgiel-settings-164afbd7a30b0550`, CHILD_EXIT 1, CHILD_STDERR `"Controlled cleanup failure.\n"`, `SUPERVISOR_RECOVERY: current fixture removed; no server started`, `CLEANUP_SELF_TEST: FAIL`; stderr del supervisor vacío. El fallo controlado previo al servidor demostró que catch/exit omitía finally, sin dejar un proceso fresco filtrado. El supervisor retiró únicamente su directorio hijo recién creado.

Corrección: catch conserva exitCode; salida ocurre después de finally. Se libera PDO y cierres que lo capturan, se detiene y espera el proceso propio, se retira el temporal propio y se reporta/comprueba proceso terminado, socket cerrado y directorio ausente. Se informan OWN_PATH, OWN_PID y OWN_SOCKET. No se alteró ninguna de las 70 aserciones existentes. El modo --self-test-cleanup supervisa un hijo con fallo determinista después de iniciar el servidor, exige status1 y stderr exacto y comprueba de nuevo socket y directorio; el hijo demuestra proceso terminado mediante su handle proc_get_status.

GREEN: `php tests/settings-mvp-acceptance.php --self-test-cleanup`, exit0, stderr supervisor vacío. Hijo: OWN_PATH `C:\Users\naila\AppData\Local\Temp\gp303rMn\gaKyaD2O/sgiel-settings-a34e56b4c1339521`, PID27824, socket127.0.0.1:53119; 1 PASS de readiness; CHILD_EXIT1 y CHILD_STDERR `"Controlled cleanup failure.\n"`. Proceso terminado/socket cerrado/temp retirado: yes/yes/yes tanto en reporte hijo como supervisor; `CLEANUP_SELF_TEST: PASS`.

PRESERVE: `php tests/settings-mvp-acceptance.php`, exit0, stderr vacío; 70 PASS, CHECKS70/FAILURES0. OWN_PATH `C:\Users\naila\AppData\Local\Temp\gp303rMn\gaKyaD2O/sgiel-settings-d3f90cf1224b5138`, PID27660, socket127.0.0.1:52418. CLEANUP_PROCESS_GONE, CLEANUP_SOCKET_CLOSED y CLEANUP_TEMP_REMOVED: yes. No residuos nuevos observados de estas tres ejecuciones. Los dos posibles residuos históricos siguen desconocidos e intactos.

La matriz de consumidores y límites de aceptación anterior se mantiene íntegra. Corrección operativa verificada en alcance sintético, sin cierre MVP, aplicación real ni prueba independiente. Las observaciones históricas de que el runner aún tenía la limitación describen el estado previo, no el actual.
