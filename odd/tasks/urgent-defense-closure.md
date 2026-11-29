# Cierre urgente para la defensa
Preparación documental de los cuatro bloques solicitados; implementación y verificaciones pendientes.

## Specs

S1. Reglas de ejecución obligatorias:

> Actúa como Ingeniero de Software Senior, Arquitecto de Sistemas y Líder de QA. Ejecuta de forma **autónoma, continua y sin pausas innecesarias ni preguntas intermedias** el cierre de las tareas urgentes detectadas en el corte `6566b1c` (rama `feat/functional-completion`) sobre `C:\laragon\www\SGIEL`.
>
> ### REGLAS DE EJECUCIÓN OBLIGATORIAS (NO DETENERSE)
> 1. **Ejecución ininterrumpida:** No pidas confirmación entre pasos. Ejecuta el análisis, aplica los parches de código/documentación necesarios, corre las verificaciones seguras y entrega el reporte consolidado recién cuando hayas completado todas las fases.
> 2. **Protección de la base productiva `sgiel`:** NO ejecutes `tests/http.php` ni scripts destructivos contra la base productiva `sgiel`. Usa únicamente entornos aislados (SQLite en memoria, bases temporales descartables o consultas de solo lectura `SELECT` / `SHOW TRIGGERS`) para no alterar los datos cargados para la defensa.
> 3. **Alcance estricto:** Ignora el diseño responsive de Directora y excluye todas las funcionalidades diferidas en el `README` (OTP/offline, enlaces persistentes, dictado por voz, galería EXIF, multi-proveedor IA, cola asíncrona IA y correo SMTP externo si no aplica).

S2. Bloque 1:

> #### BLOQUE 1 — Blindaje RBAC y Minimización de Datos (Urgente #1)
> 1. Inspecciona `controllers/InfantController.php`, `views/infantes/index.php` y las rutas de `M8`/`M10` en `config/routes.php`.
> 2. Asegura que cuando el rol activo sea `Auxiliar de Sala` (tanto en sesión real como en previsualización directiva), **no se rendericen en el HTML ni se expongan en el payload de búsqueda/ficha rápida** datos sensibles innecesarios de tutores (DNI, domicilio detallado) ni acciones ABM, manteniendo únicamente los datos mínimos de contacto operativo autorizados.
> 3. Verifica mediante una prueba HTTP autenticada aislada (para Directora y para Auxiliar real) que:
>    - La Auxiliar obtiene **HTTP 200** únicamente en sus rutas autorizadas (`/`, `/asistencia`, `/disponibilidad`, `/ausencias`, `/salud-preventiva`, `/infantes` en modo lectura acotado, `/cambiar-contrasena`).
>    - La Auxiliar obtiene **HTTP 403** (rechazo efectivo por URL directa) en `/configuracion`, `/auditoria`, `/personal`, `/liquidacion`, `/seguros`, `/memoria-anual`, `/comedor` y rutas de edición clínica/infantil.

S3. Bloque 2:

> #### BLOQUE 2 — Validación Visual Escritorio (`6566b1c`), Flujo Móvil Auxiliar y los 5 PDFs (Urgentes #2, #3 y #4)
> 1. Ejecuta las verificaciones de interfaz existentes (`.cjs` / Playwright / contratos HTML) para confirmar:
>    - **Escritorio (Directora y Auxiliar):** Contraste claro/oscuro, encabezado alineado sin botones rotos, foco y cierre de modales (`window.SGIELModal`).
>    - **Flujo Móvil de Auxiliar (375x812px):** Recorrido completo en `dashboard/auxiliary.php` -> `GET /asistencia` -> marcado y `POST /asistencia/guardar` -> verificación en `availability/index.php`, `absences/form.php` y `medical/preventive-list.php` sin desbordes horizontales ni controles inaccesibles.
> 2. Ejecuta los contratos y generación controlada de los **5 PDFs oficiales** (`views/liquidation/receipt.php`, `views/kitchen/pdf.php`, `views/personnel/pdf_list.php`, `views/audit/pdf.php` y `AnnualReportController`), verificando que cada uno genere cabecera `%PDF` válida, paginado correcto y sin errores PHP.

S4. Bloque 3:

> #### BLOQUE 3 — Cierre de Evidencia Operativa y Re-ejecución Selectiva de Suites (Urgentes #5 y #6)
> 1. Verifica en solo lectura contra MySQL `sgiel` y el código:
>    - Parámetros vigentes en `parametro_sistema` (`120` horas FIFO, `15` días seguros EBY, `15` segundos timeout IA), documentando la explicación técnica de cualquier constante de respaldo legado (`72` o `45`).
>    - Conciliación nominal exacta de los **18 triggers activos** en MySQL (`SHOW TRIGGERS`) frente a `database/schema.sql` y `database/migrations/`, eliminando la discrepancia documental de "14 vs 18".
>    - Estado operativo de `bin/cron.php` (ejecución CLI limpia) y autodetección de modelos en Ollama (`OllamaClient.php`).
> 2. Ejecuta de forma selectiva y segura las suites de `tests/` modificadas en el corte del 28/11 (grupos 1 a 6 del diagnóstico previo, excluyendo cualquier test no aislado contra `sgiel`) y actualiza `storage/test_plan_evidence.json` vinculando los resultados al commit actual y fecha `28/11/2026`.

S5. Bloque 4 y entregable:

> #### BLOQUE 4 — Sincronización de `docs/backlog-maestro.md` y Nuevo Diagnóstico Comparativo (Urgente #7)
> 1. Actualiza `docs/backlog-maestro.md` fijando el commit y fecha actual, eliminando la contradicción interna entre `"56/56"` y `"33/20/3"`, separando claramente lo cerrado con evidencia de lo diferido por `README`, y manteniendo rigor técnico.
> 2. Verifica sintaxis (`php -l`) en todos los archivos tocados y muestra `git status -s`.
>
> ### ENTREGABLE FINAL OBLIGATORIO AL TERMINAR
> Una vez finalizados los 4 bloques, entrégame un **Nuevo Diagnóstico Comparativo ("Antes vs. Después")** con:
> 1. Tabla de resolución de cada uno de los **7 pendientes urgentes** (Estado Anterior -> Acción Ejecutada -> Estado Nuevo con Evidencia).
> 2. Estado actualizado de la **Matriz M1–M12** y de la **Matriz RBAC Directora vs. Auxiliar**.
> 3. Resultado consolidado de las suites re-ejecutadas y el inventario conciliado de triggers/parámetros.
> 4. Qué queda únicamente para el tramo final (responsive secundario de Directora y preparación de demo oral).

## Tasks

| ID | Specs | Resultado | Estado | Ruta | Commit | Riesgo |
| --- | --- | --- | --- | --- | --- | --- |
| T1 | S1,S2 | Bloque 1: seguridad, RBAC y minimización de datos; cierre acotado con brechas declaradas. | done | writer | 2e8bbc2 | item2 |
| T2 | S1,S3 | Bloque 2: interfaz y cinco PDF; cierre acotado con límites declarados. | done | writer | 9b23af2 | item3 sharedUI |
| T3 | S1,S4 | Bloque 3: evidencia operativa y suites selectivas. | blocked | writer | c6973d5 | item5 env: visibilidad de triggers |
| T4 | S1,S5 | Bloque 4: documentación y diagnóstico comparativo acotados. | done | writer | final reconciliation commit (`git log -- odd/tasks/urgent-defense-closure.md`) | T3 bloqueada; sin aceptación integral |

## Log

L11. Padre comunica commit de evidencia operativa T3 `c6973d5`; T3 sigue blocked por inventario de triggers externo. T4 y JSON se incorporan al commit final de reconciliación pendiente del padre; identificarlo después mediante `git log -- odd/tasks/urgent-defense-closure.md`, sin anticipar un hash propio.

L10. T4 done en alcance documental, candidato de código `9b23af2` más operaciones/documentos pendientes de commit; T3 permanece blocked por inventario externo de triggers. Padre comunica revisión completa del JSON: datos sintéticos y metadatos sin credenciales, datos personales ni rutas privadas, aprobado para versionado exacto; Node parseó 25/25/0 y 25 entradas históricas y comprobó cuatro destinos relativos de evidencia. Intento Python no disponible exit 49, alternativa Node PASS; no implica fallo de producto. Writer comprobó sintaxis PHP 10/10 y `git diff --check` exit 0; no se afirma aceptación visual humana ni cierre integral de los siete pendientes. Salidas T3 combinadas observadas, no separadas; sin logs persistentes de las once suites previas. Commit T4 pendiente del padre.

L9. T4: reconciliación documental y diagnóstico acotado en curso; T3 bloqueada por inventario de triggers no visible, sin cambios de privilegios. Evidencia T1/T2 atribuida y JSON saneado para revisión de privacidad; commits T3/T4 pendientes del padre. No se afirma aceptación integral ni revisión visual humana.

L8. PHPStan `./vendor/bin/phpstan analyse --no-progress` exit 0, sin errores en el alcance configurado. T3 continúa parcial hasta prueba externa de triggers por actor autorizado a leer metadatos; no se modificaron privilegios. T4 en curso.

L7. T3 sigue parcial: CLI productivo copiado íntegramente y ejecutado con bootstrap SQLite aislado 3/3; nueve suites adicionales 539 comprobaciones, exit 0. Evidencia combinada en `storage/test_plan_evidence.json` y límites en [urgent-defense-operations.md](../../docs/evidencias/urgent-defense-operations.md). Conciliación de triggers bloqueada por visibilidad; PHPStan pendiente por caché fuera de superficie autorizada. Sin acceso adicional ni cambios productivos.

L6. T2 cerrado con alcance acotado, no como aceptación manual integral de S3: verificación independiente UI 38/38, modal 14/14 y PDF 20/20 sobre `2e8bbc2` más cambios; límites y condiciones en [urgent-defense-ui-pdf.md](../../docs/evidencias/urgent-defense-ui-pdf.md). Revisión nativa `review-cc181b2cd259ff48` APPROVED, ACK consumido para target `7ea70db34c5c0defd326a4496c112c03210de6ad9ede4337b7ede912e03d9457` y revisión `b4a21ca75ed842bdcf37cda1bab1922bee31a25640f9111109af8ce7e2000467`. Commit T2 pendiente del padre; T3 en curso.

L5. T2 espera verificación del padre: `php tests/urgent-defense-pdfs.php` 20/20, cinco PDF oficiales sintéticos con páginas individuales 4/4/4/3/3 y cero diagnósticos capturados por caso; evidencia y límites en [urgent-defense-ui-pdf.md](../../docs/evidencias/urgent-defense-ui-pdf.md). UI 38/38 y modal 14/14 son resultados previos, no reejecutados en esta unidad.

L4. T1 cerrado con alcance acotado: matriz principal de rutas verificada y brechas explícitas, sin atribuirles cumplimiento; evidencia en [urgent-defense-rbac.md](../../docs/evidencias/urgent-defense-rbac.md). Commit pendiente del padre. T2 en curso, pendiente de writer.

L3. (Estado anterior, supersedido por L4.) T1 sigue pendiente: el contrato de render sintético pasa, pero aún falta implementar y verificar el contrato HTTP autenticado aislado con el despachador real y la matriz S2; no se ejecutó contra la base productiva.

L1. Solicitud original verbatim:

Actúa como Ingeniero de Software Senior, Arquitecto de Sistemas y Líder de QA. Ejecuta de forma **autónoma, continua y sin pausas innecesarias ni preguntas intermedias** el cierre de las tareas urgentes detectadas en el corte `6566b1c` (rama `feat/functional-completion`) sobre `C:\laragon\www\SGIEL`.

### REGLAS DE EJECUCIÓN OBLIGATORIAS (NO DETENERSE)
1. **Ejecución ininterrumpida:** No pidas confirmación entre pasos. Ejecuta el análisis, aplica los parches de código/documentación necesarios, corre las verificaciones seguras y entrega el reporte consolidado recién cuando hayas completado todas las fases.
2. **Protección de la base productiva `sgiel`:** NO ejecutes `tests/http.php` ni scripts destructivos contra la base productiva `sgiel`. Usa únicamente entornos aislados (SQLite en memoria, bases temporales descartables o consultas de solo lectura `SELECT` / `SHOW TRIGGERS`) para no alterar los datos cargados para la defensa.
3. **Alcance estricto:** Ignora el diseño responsive de Directora y excluye todas las funcionalidades diferidas en el `README` (OTP/offline, enlaces persistentes, dictado por voz, galería EXIF, multi-proveedor IA, cola asíncrona IA y correo SMTP externo si no aplica).

---

### PLAN DE EJECUCIÓN EN 4 BLOQUES SECUENCIALES

#### BLOQUE 1 — Blindaje RBAC y Minimización de Datos (Urgente #1)
1. Inspecciona `controllers/InfantController.php`, `views/infantes/index.php` y las rutas de `M8`/`M10` en `config/routes.php`.
2. Asegura que cuando el rol activo sea `Auxiliar de Sala` (tanto en sesión real como en previsualización directiva), **no se rendericen en el HTML ni se expongan en el payload de búsqueda/ficha rápida** datos sensibles innecesarios de tutores (DNI, domicilio detallado) ni acciones ABM, manteniendo únicamente los datos mínimos de contacto operativo autorizados.
3. Verifica mediante una prueba HTTP autenticada aislada (para Directora y para Auxiliar real) que:
   - La Auxiliar obtiene **HTTP 200** únicamente en sus rutas autorizadas (`/`, `/asistencia`, `/disponibilidad`, `/ausencias`, `/salud-preventiva`, `/infantes` en modo lectura acotado, `/cambiar-contrasena`).
   - La Auxiliar obtiene **HTTP 403** (rechazo efectivo por URL directa) en `/configuracion`, `/auditoria`, `/personal`, `/liquidacion`, `/seguros`, `/memoria-anual`, `/comedor` y rutas de edición clínica/infantil.

#### BLOQUE 2 — Validación Visual Escritorio (`6566b1c`), Flujo Móvil Auxiliar y los 5 PDFs (Urgentes #2, #3 y #4)
1. Ejecuta las verificaciones de interfaz existentes (`.cjs` / Playwright / contratos HTML) para confirmar:
   - **Escritorio (Directora y Auxiliar):** Contraste claro/oscuro, encabezado alineado sin botones rotos, foco y cierre de modales (`window.SGIELModal`).
   - **Flujo Móvil de Auxiliar (375x812px):** Recorrido completo en `dashboard/auxiliary.php` -> `GET /asistencia` -> marcado y `POST /asistencia/guardar` -> verificación en `availability/index.php`, `absences/form.php` y `medical/preventive-list.php` sin desbordes horizontales ni controles inaccesibles.
2. Ejecuta los contratos y generación controlada de los **5 PDFs oficiales** (`views/liquidation/receipt.php`, `views/kitchen/pdf.php`, `views/personnel/pdf_list.php`, `views/audit/pdf.php` y `AnnualReportController`), verificando que cada uno genere cabecera `%PDF` válida, paginado correcto y sin errores PHP.

#### BLOQUE 3 — Cierre de Evidencia Operativa y Re-ejecución Selectiva de Suites (Urgentes #5 y #6)
1. Verifica en solo lectura contra MySQL `sgiel` y el código:
   - Parámetros vigentes en `parametro_sistema` (`120` horas FIFO, `15` días seguros EBY, `15` segundos timeout IA), documentando la explicación técnica de cualquier constante de respaldo legado (`72` o `45`).
   - Conciliación nominal exacta de los **18 triggers activos** en MySQL (`SHOW TRIGGERS`) frente a `database/schema.sql` y `database/migrations/`, eliminando la discrepancia documental de "14 vs 18".
   - Estado operativo de `bin/cron.php` (ejecución CLI limpia) y autodetección de modelos en Ollama (`OllamaClient.php`).
2. Ejecuta de forma selectiva y segura las suites de `tests/` modificadas en el corte del 28/11 (grupos 1 a 6 del diagnóstico previo, excluyendo cualquier test no aislado contra `sgiel`) y actualiza `storage/test_plan_evidence.json` vinculando los resultados al commit actual y fecha `28/11/2026`.

#### BLOQUE 4 — Sincronización de `docs/backlog-maestro.md` y Nuevo Diagnóstico Comparativo (Urgente #7)
1. Actualiza `docs/backlog-maestro.md` fijando el commit y fecha actual, eliminando la contradicción interna entre `"56/56"` y `"33/20/3"`, separando claramente lo cerrado con evidencia de lo diferido por `README`, y manteniendo rigor técnico.
2. Verifica sintaxis (`php -l`) en todos los archivos tocados y muestra `git status -s`.

---

### ENTREGABLE FINAL OBLIGATORIO AL TERMINAR
Una vez finalizados los 4 bloques, entrégame un **Nuevo Diagnóstico Comparativo ("Antes vs. Después")** con:
1. Tabla de resolución de cada uno de los **7 pendientes urgentes** (Estado Anterior -> Acción Ejecutada -> Estado Nuevo con Evidencia).
2. Estado actualizado de la **Matriz M1–M12** y de la **Matriz RBAC Directora vs. Auxiliar**.
3. Resultado consolidado de las suites re-ejecutadas y el inventario conciliado de triggers/parámetros.
4. Qué queda únicamente para el tramo final (responsive secundario de Directora y preparación de demo oral).

L2. Decisión del padre sobre seguridad: contra la base real `sgiel`, únicamente `SELECT`/`SHOW`; ejecutar `bin/cron.php` en un entorno aislado; nunca ejecutar `tests/http.php`. La fecha de ejecución de la evidencia será la del reloj real, separada del corte solicitado `2026-11-28`.
