# Búsqueda de aspirantes en lista FIFO

La Directora activa puede buscar desde Lista de Espera por DNI exacto de ocho dígitos, incluidos ceros iniciales. Solo se muestran infantes en estado Aspirante y los datos de identidad necesarios del infante y su tutor. Luego seleccione una salita sin vacantes y pulse «Encolar aspirante». Los datos mostrados son de lectura; si el estado cambió antes del envío, la operación se rechaza. La inscripción tradicional de un infante nuevo continúa disponible.

La prueba aislada `php tests/aspirant-lookup-contract.php` usa SQLite en memoria, controlador y vista reales con auxiliares sintéticos; no accede a configuración privada ni datos reales.

## Evidencia de T1

Según el informe independiente `mwxteo5o`, S1 está cumplida: el runner terminó con 15 PASS, salida de error vacía y lints satisfactorios. Una prueba compuesta aislada adicional observó rechazo por capacidad sin cambios, una entrada previa FIFO seguida de la seleccionada y rechazo del duplicado seleccionado sin cambios. El padre también informó 15 PASS, OK y salida 0 del runner, y `git diff --check` satisfactorio. Esto subsana únicamente esas partes de la prueba faltante previamente señalada.

Quedan sin prueba de navegador y sin prueba directa de sustitución del ID oculto; tampoco se probaron autenticación real, `index.php` ni MySQL. La verificación independiente no sustituye la revisión nativa pendiente; T1 no está cerrada ni tiene commit. El directorio temporal del verificador `/tmp/tmp.jUf2N5fR1a` permanece sin limpieza.
