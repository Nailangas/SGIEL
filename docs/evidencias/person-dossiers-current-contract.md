# T6 — contratos actuales de fichas y selección: parcial

Alcance S3/S4: contratos sintéticos de fichas y selección verificados de forma acotada; T6 sigue parcial por CU-18 y otros flujos. La aceptación de navegador se limita al fixture de selección descrito abajo. Una ejecución por comando, límite 20 s, sin reintentos. Las cuatro pruebas siguientes terminaron con código 0:

| Comando | Resultado |
|---|---|
| `timeout 20s php tests/infant-dossier-clinical.php` | 47/47; proyecciones clínicas por actor, escape, denegaciones y sin cambios; servidores y temporales retirados. |
| `timeout 20s php tests/infant-dossier-alert-permission.php` | 33/33; denegación de consulta simulada, proyección y diagnóstico; temporal retirado. |
| `timeout 20s php tests/infant-edit-dossier-contract.php` | 60/60; edición, legajo, permisos, CSRF, reversión y preservación; servidores y temporales retirados. |
| `timeout 20s php tests/tutor-edit-contract.php` | 70/70, 0 fallos; edición, seis campos, permisos, CSRF, auditoría y reversión; temporal retirado. |

Inspección previa: SQLite sintético en memoria o directorio temporal propio; sin conexión MySQL ni cuentas reales. Las rutas usan `config/routes.php`, no configuración de conexión. El contrato de tutor lee el texto de `config/bootstrap.php` y evalúa solo su sección de helpers, sin ejecutar sus includes de bootstrap; usa `Database` sustituida por PDO SQLite. La excepción MySQL del contrato de alertas es simulada. `tests/personnel-browser-acceptance.cjs` y su fixture fueron leídos, no ejecutados: deshabilitan JavaScript y no demuestran selección. Estos cuatro contratos no probaron modal global ni selección en navegador.

## Fuente CU-18 y selección (no evidencia funcional)

`docs/project-specification.md:841-856` pide en cada resultado DNI, nombre completo, edad, salita/turno, tutor y estado. `views/infants/index.php:128-205` contiene esas columnas en la fila: edad `(int)$row['edad']` y estado `estado_expediente`; `models/InfantRegistry.php:61-79` obtiene fecha/estado y calcula edad. No falta edad ni estado en esa fuente; exactitud de cálculo, valores almacenados y equivalencia entre estado de expediente y estado de matrícula quedan sin verificar. El formulario contiene DNI infante, nombre/apellido, DNI tutor, espacio, turno y estado; no contiene filtro explícito por apellido del tutor requerido en CU-18 paso 1 y alternativa 2a: **CONFIRMED_SOURCE**. `controllers/InfantController.php:9-17` no recibe tal filtro; `models/InfantRegistry.php:25-33` busca nombre/apellido del infante o DNI del tutor, no apellido del tutor. Es una brecha de fuente respecto de CU-18; falta reproducción funcional y corrección, no se infiere una falla HTTP observada.

Infantes: `#check-all-infants`, `.infant-batch-check:not(:disabled)`, `.infant-batch-check:checked`, `#infant-batch-bar`, `#infant-batch-count`, `#infant-batch-count-btn` y `#btn-clear-infant-batch`; cada valor es `id_infante:id_matricula` y se deshabilita sin matrícula. Personal: `#check-all-personnel`, `.personnel-select-check`, `.personnel-select-check:checked`, `#personnel-batch-bar`, `#selected-personnel-count` y `#btn-clear-selection`; copiar usa `#btn-copy-selected-dnis`. El código de fuente no demuestra ejecución ni interacción por teclado. Los enlaces GET individuales de legajo, médica, custodia y acciones de personal requieren cotejo por rol; no se presume equivalencia de operaciones masivas.

## Selección real aislada — evidencia del writer

`node tests/person-selection-contract.cjs`: 29/29, código 0, Chromium instalado, con limpieza del directorio temporal propio. Las dos plantillas reales se copian intactas a un espejo temporal con layouts compartidos mínimos; se ejecutan sus scripts inline sin `public/sgiel-ui.js`, servidor, base de datos ni recursos de red. Se comprobaron selección individual y por teclado, deselección, seleccionar todo, estado indeterminado, limpiar, identificadores, contadores, visibilidad de barra/acción, habilitación de acción visible, matrícula ausente deshabilitada y contenido de tabla preservado. Un nuevo render simula resultados filtrados y reinicia la selección; no prueba que el servidor acepte filtros HTTP. No se abrió ni probó modal. El parent repitió `node tests/person-selection-contract.cjs` una vez: 29/29, código 0 y limpieza confirmada (job 6). No es prueba de modal, aceptación de filtros HTTP ni paginación.

Los cuatro contratos anteriores y el spot-check aportado por el parent de edición de infantes 60/60 cubren únicamente sus escenarios sintéticos; no prueban la totalidad de flujos por rol ni el modal. El filtro de apellido del tutor fue implementado y verificado independientemente en una unidad posterior acotada; ver `docs/evidencias/infant-tutor-surname-contract.md`. Revisión nativa Risk 3 no disponible; sin aprobación ni entrega.

El parent informó 210/210 comprobaciones de los cuatro contratos (47+33+60+70) y el spot separado 60/60 de edición de infantes; no sumar este último como contrato distinto. La selección añade 29/29 en ejecución separada. Candidato de commit para el parent: solo los dos archivos de prueba de selección y los tres documentos T6; excluir todos los artefactos de T3, especialmente `public/sgiel-ui.js`. Sin commit en esta unidad.

## Pendiente finito

1. Selección aislada cubierta arriba; quedan rutas GET individuales por rol, paginación y datos visibles frente a fixture guardado fuera de esa prueba. No ejecutar acciones masivas ni credenciales reales. Cualquier prueba de modal queda bloqueada por T3.
2. Filtro CU-18 verificado independientemente; revisión nativa no disponible y candidato sin entregar. Evidencia y límites en `docs/evidencias/infant-tutor-surname-contract.md`. T6 sigue parcial: contraste de datos visibles, edad y estados, espera, matrícula, baja individual y lote con autorizaciones/CSRF y datos sintéticos; los flujos dependientes del modal esperan T3. Estados y acciones transversales corresponden a T7, responsive y teclado a T8, y permisos y navegación por rol a T12.
3. Ejecutar aceptación de personal solo tras autorización específica y revisión de seguridad/alcance; su prueba preparada con JavaScript deshabilitado no cubre selección. Verificación independiente restante según el parent antes de cualquier cierre integral.

T3: `public/sgiel-ui.js` permanece modificado y sin certificar. PRESERVE 9/10 tiene una aserción compuesta fallida y prueba faltante; presupuesto de corrección previo agotado, no reiniciar. La posible regresión de transición/animación es tarea separada para el parent; no se afirma preservación modal; la selección en navegador solo se afirma dentro del fixture acotado descrito.
