# Matriz inicial de paridad administrativa

## Verificación aislada posterior — edición de infante (T3/S1 acotado)

El parent creó el worktree registrado limpio `.worktrees/infant-verifier-94cd2bb` en `94cd2bb`, resolviendo el overlay dirty. El verificador `mxeuq0gw` preparó el helper: paridad 22 y custodia 13 PASS. Edición tuvo 67 checks, 53 fallos y salida del hijo 255 por falta de `vendor/autoload.php`: fallo de preparación, no funcional. El writer `mxeusikr` enlazó mediante junction el vendor principal existente, sin instalar. La continuación del mismo verificador `mxeutqbh` ejecutó solo edición: 67 PASS, 0 fallos, exit 0, stderr CGI 0. Spot del parent: `cd .worktrees/infant-verifier-94cd2bb && php tests/infant-edit-contract.php`, exit 0, CHECKS 67 FAILURES 0; sin datos de producción. El intento previo `mxefbmse` con 0 probes se conserva como historia.

Se cierra solo esta prueba acotada de infante; no T3 completo, S1 global, clínica ni revisión nativa. Sin cambios de código ni nueva autoridad de revisión. Commit documental pendiente del parent.

## Checkpoint posterior — respaldo, no aceptación

- HEAD informado `17d167a`; commits nuevos `7c22d1a`, `71d86e4`, `ab624ac`, `bfbb30a`, `60d4fc6`, `65762cf`, `17d167a`. Origin quedó 38 detrás tras fetch anterior (31 más siete); sin push.
- `review-f59e30329324699c` escaló `unknown_causality`, `R3-001`, `native_stop_required`: no aprobada. Recuperación autorizada por humano devolvió `native-input-required` con seis campos exactos requeridos, sin mutación; no se ejecutó reset ni recuperación. Los estados históricos inferiores no sustituyen este resultado.
- Intento independiente nuevo de infante, expresamente autorizado: fallo de setup con 0 probes por tres untracked omitidos; guarda de corrección denegó reset/clean, sin rerun automático. Los 22/13/67 PASS locales anteriores no acreditan ese candidato aislado exacto.
- Kiosco: 53, paridad 19 y bloqueo nativo de cuenta 14 PASS independientes; alcance fail-closed limitado, no estrés. S1 y entrega global siguen pendientes.
- `gh` no encontrado: reporte de defecto autorizado no presentado, sin operaciones GitHub. El checkpoint Git solicitado es respaldo, no entrega ni aceptación de fuentes; se excluyen clínica retenida, secretos, `nul`, `.worktrees/` y capturas desconocidas.

Estado: T1/T2 implementados y verificados localmente donde observó el parent; T3 parcial, bloqueado en clínica; T4 parcial por cobertura independiente. Verificación y entrega bloqueadas; no desplegada. No se afirma S1 completo ni aprobación independiente completa.

## Edición de infante: diagnóstico local (T3, S1 parcial)

- `php tests/infant-edit-contract.php` identificó solo `heading` entre los componentes de la aserción GET: 66 PASS, 1 FAIL, código 1, stderr vacío. La vista `views/infants/edit.php:14` incluye el título y ayuda anidada; `views/layout/header.php:149` añade otro `h1`. El test exigía erróneamente un único `h1` en todo el documento. Ahora exige exactamente un encabezado con el texto directo esperado, excluyendo la ayuda; conserva todas las demás comprobaciones y diagnósticos por componente, sin cambiar producto.
- Después: el mismo comando 67 PASS, código 0; `php tests/admin-infant-parity.php` 22 PASS y `php tests/admin-infant-custody-parity.php` 13 PASS, ambos código 0; `php -l tests/infant-edit-contract.php` sin errores, código 0. Stderr vacío en cada comando. No se ejecutó custodia legacy. Es evidencia local aislada, no revisión independiente ni paridad global; riesgos 2 (permisos) y 3 (consultas compartidas) pendientes.

## Kiosco y restablecimiento: verificación local (T3, S1 parcial)

- El fixture legacy distingue Admin genérico y cuenta Directora inactiva de SuperAdmin activo y personal inactivo. Antes de corregirlo, `php tests/kiosk-terminal.php` falló con código 255 tras 16 PASS en `admin denied enrollment`: el actor era SuperAdmin activo. Las denegaciones ahora comprueban rechazo de login 422 y redirección de sesión 303 a `/login` para GET y POST, con estado completo sin cambios; no se alteró producto.
- Después: `php tests/kiosk-terminal.php` 53 PASS; `php tests/admin-kiosk-parity.php` 19 PASS, incluyendo GET, CSRF y habilitación para SuperAdmin activo con personal inactivo; `php tests/admin-personnel-reset-parity.php` y `php tests/personnel-web-reset.php` 15 comprobaciones cada uno, sin fallos. Los cuatro comandos salieron con código 0 y stderr vacío; son pruebas locales, no revisión independiente.
- Riesgos 2 (permisos) y 3 (contratos legacy) requieren revisión independiente. Riesgo 4: la semántica de bloqueo de fila de cuenta y concurrencia nativa no está verificada por estas pruebas SQLite. S1 global permanece incompleto.

## Contrato de vista de matriculación: corrección local del test (T3, S1 parcial)

- `php tests/matriculation-shift-view-contract.php` reprodujo tres FAIL preexistentes (mañana, tarde y turno desconocido), código 1, stdout vacío; stderr contiene exactamente las tres líneas `FAIL` de esas comprobaciones. El parent comunicó los mismos fallos en base aislada `ab624ac` y candidato `mxe10m1t-h-fjr5`.
- La vista emite espacio antes de `>`; el test ahora comprueba semánticamente opciones únicas en el selector, sus etiquetas y ausencia de elementos hijos, manteniendo comprobación de escape y añadiendo un nombre con comillas y `<script>`. Sin cambios de producto. Después, 13 comprobaciones PASS, código 0, stdout `PASS: matriculation shift view contract`, stderr vacío; `php -l tests/matriculation-shift-view-contract.php` sin errores, código 0 y stderr vacío. Evidencia local del test, no revisión independiente de la corrección ni prueba de S1 global; clínica y demás trabajo pendientes.

## Archivo: evaluación local de dependencias (T3, S1 parcial)

- En HEAD `ab624ac` (lista de espera; fundamentos `71d86e4`), `php tests/infant-archival.php` pasó 4 comprobaciones y `php tests/infant-archival-http.php` pasó 49; ambos código 0 y stderr vacío. El servidor HTTP comprobó stdout vacío y stderr sin errores PHP, aunque incluye registro de transporte. Son pruebas del árbol sucio, no de un candidato aislado.
- La ruta `/infantes/baja` ya existe en HEAD. El controlador de archivo modificado requiere además las dos líneas de conexión modificadas en `index.php`; la reactivación delega en `models/InfantBatch.php`, que usa `models/InfantMatriculation.php`; ambos están modificados y comprueban autorización administrativa. No se incluyen las adiciones ajenas de rutas ni de informes/adjuntos. Falta aislar y verificar una unidad cerrada; no se afirma RED/GREEN ni revisión independiente de archivo.
- `php tests/infant-batch.php`: 69 PASS, código 0, stderr vacío; servidor con stdout vacío y stderr solo de transporte. `php tests/matriculation-shift-view-contract.php`: código 1, stdout vacío y stderr con tres FAIL: opciones de mañana, tarde y turno desconocido. La vista y el controlador de matriculación no tienen cambios respecto a HEAD; la vista emite un espacio antes de `>` en cada opción, mientras las tres expresiones del test exigen `>` inmediatamente después del valor. En aquel momento no se había probado el comando sobre una copia aislada de HEAD; la verificación posterior comunicada por el parent confirmó los tres fallos en base `ab624ac` y candidato `mxe10m1t-h-fjr5`.
- La unidad con controlador batch requiere además dos conexiones batch en `index.php`, además de las dos de archivo. Ambas rutas ya existen en HEAD. La corrección posterior del test se documenta arriba; no acredita por sí sola la unidad de archivo/lote.
- El parent comunicó revisión nativa aprobada y verificación independiente de fundamentos y lista de espera en `71d86e4` y `ab624ac`, respectivamente; no extiende esas aprobaciones a archivo.

## Corrección local de regresión de lista de espera (T3, S1 parcial)

- El verificador independiente `mxe0n87p-c-31e5` reportó `php tests/vacancy-offers-http.php` con código 255 en `public acceptance`; comunicó 52 PASS para la base `71d86e4`. Se reprodujo localmente el mismo fallo antes de corregir el fixture: faltaban tablas `rol` y `usuario` usadas por la política administrativa.
- El fixture ahora incluye cuentas y roles sintéticos coherentes con sus actores, sin cambiar aserciones ni producto. Después: `php tests/vacancy-offers-http.php` 52 PASS, código 0; `php tests/admin-waitlist-parity.php` 23 PASS, código 0; `php -l tests/fixtures/vacancy-offers-router.php` sin errores, código 0. Stderr vacío en las tres ejecuciones exitosas. El parent comunica verificación independiente dirigida y aprobación nativa para el commit `ab624ac`; no demuestra paridad global.
- La revisión de fundamentos en `71d86e4` fue aprobada según el parent; cubre sus fundamentos, no navegación ni S1 completo. Riesgos 2 (permisos) y 3 (contrato de lista de espera) requieren revisión del candidato de esta corrección.

## Evidencia local de fundamentos T1 (S1 parcial)

- `php tests/admin-access-foundation.php`: salida 27 comprobaciones PASS, 0 fallos; código 0, stderr vacío. `php -l tests/admin-access-foundation.php`: sin errores de sintaxis, código 0, stderr vacío. Solo prueba `AdminAccessPolicy`, alias/denegaciones de `AuthMiddleware` y función operacional de `DirectorPolicy`, con datos SQLite sintéticos y servidor local. No verifica navegación, rutas, CSRF ni paridad global.
- Dependencias de producto: `models/AdminAccessPolicy.php` (nuevo), `middleware/AuthMiddleware.php` (modificado) y `models/DirectorPolicy.php` (sin cambios respecto a HEAD). El router y el doble de `Usuario` viven en el propio test; no usa fuentes de navegación ni otras fuentes no confirmadas. No hay RED: el comportamiento de fundamentos ya estaba implementado. La revisión de fundamentos en `71d86e4` fue aprobada según el parent; no extiende su cobertura a navegación ni paridad global.

## Evidencia comunicada por el parent

- Job 110: informes/evidencia PASS; job 111: cocina 85, historial 40 y presencia diaria 44 PASS; job 112: matriz no clínica de diez comandos PASS en 13 s.
- Últimas pruebas no clínicas: seguros 51/56; ausencia 24; archivo 4/49 y batch 69; alertas 23/19; asignaciones 21, historial 31 y HTTP 34; administración 47 y kiosco 16; restablecimientos 15/15; infantes 22, custodia 13 y lista de espera 23; salida 30, contrato 37 y CGI 16 PASS. Los jobs 110/111/112 son subconjuntos exactos comunicados, no sumar suites duplicadas.
- Independiente: 27+27+34 = 88 PASS; detectó problemas en navegación/kiosco corregidos después por otro writer (47/16), sin nueva prueba independiente de esas correcciones.
- La prueba legacy de custodia falló en preparación por Missing CSRF, con 0 comprobaciones: NO VERIFICADA; presupuesto agotado, sin reintento. Para algunas unidades no estaba disponible el diferencial histórico: se conservan casos negativos explícitos, no se afirma equivalencia byte a byte.
- `MedicalRecord`, `MedicalController` y vistas clínicas permanecen sin cambios por paridad, retenidos por revisión `4e6a91`; la paridad clínica no se aplicó. STATUS actual correction_required, scope_changed, acción recover manual; forecast permite binding de selección untracked prevista, sin selección presentada, autoridad de mutación ni recuperación ejecutada. ASSESS unassessable por declaración explícita de untracked; INSPECT exclude ready no inició por candidato incompleto que mezclaba clínica y omitía untracked. Sin nuevo resultado de revisión; presupuesto original 125 líneas cambiadas, corrección lógica 63 restantes.
- Riesgos 2/3 candidatos por alcance amplio: falta evaluación nativa y cobertura independiente. Se conservan cuenta activa, sesión y CSRF; `DirectorPolicy` mantiene la función operacional. Migraciones 041–044 no aplicadas en DB real.
