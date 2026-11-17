# CU54 — Descartar borrador anual (T1 / S1)

## Implementación

POST `/memoria-anual/descartar` está declarado en rutas y despachado por `index.php`. El controlador valida CSRF y muestra mensajes reales mediante el flash anual. El formulario solo se ofrece a Dirección activa para un Borrador Preliminar; incluye identidad del registro, año y snapshot del contenido almacenado. Motivo obligatorio, recortado, entre 1 y 255 caracteres Unicode válidos.

El modelo abre una transacción, bloquea las filas de usuario, función operativa y rol en MySQL, y reutiliza `Usuario::byId` y `DirectorPolicy::isDirector` para revalidar rol SuperAdmin, usuario activo y función Directora activa. Bloquea el documento por ID y año, compara estado y snapshot, y actualiza mediante CAS de estado con comprobación de exactamente una fila. Registra una auditoría del ID concreto dentro de la misma transacción. Fallos de auditoría revierten estado, metadatos y contadores. No elimina filas, modifica textos, ni altera los metadatos previos de aprobación.

El estado Descartado muestra fecha, ID del usuario responsable y motivo escapados. No se ofrece aprobación ni generación. El modelo rechaza aprobación directa y generación directa de descartados antes de acceder a parámetros, métricas o transporte. El UPDATE posterior al transporte también excluye Descartado para proteger un descarte ocurrido durante la generación. No se añaden correo, llamadas IA desde descarte, reapertura, versiones ni regeneración automática. CU53 permanece deshabilitado.

## Esquema preparado, NO APLICADO

`database/schema.sql` y `database/migrations/023_memoria_descarte.sql` amplían el enum conservando los valores anteriores y agregan fecha datetime, actor int nullable y motivo varchar(255) nullable. Actor con FK a usuario, igual que aprobación. Sin backfill ni DML sobre registros históricos. No se ejecutó migración ni conexión a base viva. Aplicación futura requiere comprobar layout real, respaldo y autorización explícita; no es una migración idempotente.

## Evidencia observada

Runner aislado: `php -d max_execution_time=30 tests/annual-report-discard.php`, timeout externo 30 segundos en ambas ejecuciones.

- RED: exit 1; stdout vacío; stderr `Error: Call to undefined method AnnualReportController::discard()`.
- GREEN: exit 0; stdout `OK: 46 checks; isolated CU54 public controller/model.`; stderr vacío. Una sola ejecución GREEN; sin reintentos.
- SQLite en memoria; sin bootstrap privado, red, servidor, IA real o archivos temporales.
- Interfaces públicas de modelo/controlador: éxito; preservación de texto y metadatos; auditoría única; CSRF; actores inexistentes, inactivos, rol incorrecto o función operativa inactiva; motivo nulo/vacío/no escalar/256 y frontera 255 Unicode; ID ausente; snapshot obsoleto; aprobado, descartado y en cola; duplicado; CAS sin filas; rollback por fallo de auditoría.
- Snapshot de todas las filas de fixture y sqlite_sequence para rechazos. Preservación de aprobación con declaración humana y generación/regeneración válidas mediante transporte sintético; protección si descarte ocurre durante transporte.
- Ruta POST-only verificada por contrato y despacho index comprobado estructuralmente. No se ejecutaron las suites anuales existentes.

## Limitaciones y prueba faltante

La fixture no demuestra bloqueo/concurrencia real de MySQL, aplicación DDL, sesión HTTP integrada, renderizado en navegador ni despliegue. Verificador independiente y disposición pertenecen al padre. Un descartado bloquea generación/aprobación conservadoramente: generar otra memoria después del descarte requiere una futura decisión funcional explícita y no tiene flujo implementado. El esquema no impone unicidad por año; descarte identifica una fila concreta, mientras que generación/aprobación conservan sus contratos históricos por año (y bloquean si encuentran algún descartado). No se inventó un modelo de versiones.
