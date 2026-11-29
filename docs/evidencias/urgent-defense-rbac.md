# Evidencia acotada: RBAC y minimización de datos (T1)

Esta evidencia corresponde a S1–S2 de [cierre urgente](../../odd/tasks/urgent-defense-closure.md). T1 se registra como terminado en su alcance verificado, no como prueba de todas las variantes de S2; el commit queda pendiente del padre.

## Resultados observados

- Contrato de render: **3 PASS**. La matriz principal solicitada de rutas HTTP se verificó con **29 PASS**, tanto por el padre como de forma independiente, con inicios de sesión reales mediante POST para Directora y Auxiliar.
- La primera preparación independiente terminó con código **255** y cero sondas; tras una corrección de `TEMP`/`TMP`, una ejecución independiente produjo **29 PASS** y stderr vacío.
- La preparación inicial de una prueba inexistente falló y no constituye RED. El primer RED real fue una fuga en el render de Auxiliar, con salida 1; posteriormente el render quedó en **3 PASS**.
- En la corrección de fuente de la revisión nativa R3 se cambiaron dos líneas del diff: la condición de rol exacto `SuperAdmin` pasó a `!previewRole` junto con `DirectorPolicy`. La verificación final registró HTTP **29 PASS** y render **3 PASS**.
- Revisión nativa `review-cdaf5dc8085d148c`: aprobada, ACK consumido; target `sha256:23d813ce07c5c925e5a4c2780135520841cdbb7c1b0b37f30dd7716aefc6674b`, revisión `3761dfe36765810879d055c0324b6a92d70bd068f637247d7eefde0b5426895d`.

## Límites y seguimiento

No se ejercitaron por HTTP el legajo ni `POST /infantes/editar`; no se afirma cobertura de esas variantes. Tampoco se realizó una aserción completa de datos almacenados y contadores: se usaron snapshots públicos. Por ello no se presenta esta evidencia como cumplimiento completo de todas las rutas de edición clínica/infantil ni como prueba completa de ausencia de cambios persistidos.

Como observación separada, queda para seguimiento el tratamiento del rol exacto `SuperAdmin` y de Directora con otro rol en la fuente del dossier; fue una recomendación, no un bloqueo de la revisión nativa.
