# CU08 — continuidad del borrador rechazado

Unidad T9, S22–S23 de `odd/tasks/functional-completion.md`. Agenda única: [BM-007](../backlog-maestro.md#bm-007); aceptación integrada pendiente en BM-030. Evidencia del escritor, no verificación independiente ni cierre MVP.

## Resultado

El controlador mantiene separados la fila persistida, los seis campos editables enviados y el snapshot original. Ante 422 o 409 vuelve a mostrar DNI, nombre, apellido, teléfono, función y valor por hora sin normalizarlos ni sustituirlos por valores guardados. La vista escapa atributos y texto, incluidos valores de función no reconocidos mediante una opción seleccionada explícita. Valores vacíos permanecen vacíos; entradas no escalares no se convierten en texto y se representan vacías. Identidad y enlace de ficha siguen basados en la fila almacenada; CSRF conserva su contrato. No cambia modelo, validación, transacción, rutas ni guardado válido.

**Risk: compartido y sensible a seguridad.** El formulario común procesa texto no confiable y el token optimista: escapado HTML y no renovar el snapshot rechazado son invariantes esenciales. Un 409 conserva el token enviado, no autoriza sobrescribir una edición posterior. Pruebas sintéticas no acreditan seguridad integral, login real ni concurrencia.

## Aislamiento

`tests/personnel-editing-draft.php` crea una SQLite nueva y router propio en `sys_get_temp_dir()`, levanta PHP solamente en puerto efímero 127.0.0.1 y elimina sus temporales en `finally`. Carga controlador, vista, modelos concretos y autoload existente, nunca bootstrap/configuración de producción. Actor y CSRF son explícitamente sintéticos. `/state` existe únicamente en el fixture y expone sus tablas completas y `sqlite_sequence`, permitiendo comparar filas, auditoría y contadores antes/después del rechazo. No emplea fixtures globales ni DB existentes. No efectúa consultas externas, envío de correo o llamadas IA.

## Test-first y comandos observados

1. `php tests/personnel-editing-draft.php` RED: exit 1, 3 PASS y stderr `FAIL: draft exact dni`. Observó HTTP422 con alerta exacta, sin cambios persistidos, pero pérdida del DNI enviado. También aparecieron dos diagnósticos de deprecación por `$http_response_header` en el runner inicial; se sustituyó por `http_get_last_response_headers()`.
2. Primer GREEN intentado: mismo comando, exit 1, 21 PASS, stderr `FAIL: invalid HTTP422 exact alert`. La tercera entrada llegó a validación telefónica y reveló autoload omitido en el fixture. Se agregó exclusivamente el autoload existente. No fue defecto adicional del producto.
3. GREEN final: `php tests/personnel-editing-draft.php`, exit 0, stdout 57 PASS y `CHECKS 57 FAILURES 0`, stderr vacío. Incluye inválidos múltiples con markup, campos vacíos, DNI duplicado, CSRF403, no-op303, transición hacia auxiliar, salida bloqueada por asignación activa, salida permitida tras cancelación, reingreso sin duplicar auxiliar y edición válida de identidad. Rechazos comparan estado completo. 422/409 comprueban los seis valores y snapshot enviado; markup no crea scripts. Guardados válidos mantienen PIN, legajo, relaciones y cantidad de auditorías esperadas.
4. PRESERVE: `php tests/personnel-editing-draft.php --preserve-differential`, exit 0, stdout 23 PASS y `CHECKS 23 FAILURES 0`, stderr vacío. Extrae únicamente controlador/vista de HEAD mediante `git show` a temporal propio; ejecuta base y candidato secuencialmente con el mismo modelo actual y fixtures idénticos. Compara GET inicial, CSRF, respuestas válidas (status/body/Location) y estados completos. Para los 409 compara status y estado, excluyendo intencionalmente el HTML del borrador que cambia por esta unidad. No es comparación de todo el repositorio histórico.

Los dos ajustes de preparación del runner se contabilizan conservadoramente como dos correcciones agrupadas usadas de dos; no se reinician presupuestos históricos. No hay corrección de negocio posterior al cambio inicial.

## Límites

No se simula ni se prueba concurrencia: snapshot obsoleto se obtiene con solicitudes estrictamente secuenciales. SQLite no demuestra bloqueos MySQL. Autenticación, middleware, permisos integrados, navegador/visual y aceptación global permanecen pendientes del padre y BM-030. El runner requiere las extensiones PDO SQLite, DOM, mbstring y dependencias ya disponibles; usa la API de encabezados de PHP moderno. No se instaló nada ni se modificó almacenamiento real. Las comprobaciones del servidor excluyen diagnósticos PHP y exigen stdout vacío; stderr del servidor contiene transporte normal y no se declara vacío.
