# Búsqueda de aspirantes en lista FIFO

La Directora activa puede buscar desde Lista de Espera por DNI exacto de ocho dígitos, incluidos ceros iniciales. Solo se muestran infantes en estado Aspirante y los datos de identidad necesarios del infante y su tutor. Luego seleccione una salita sin vacantes y pulse «Encolar aspirante». Los datos mostrados son de lectura; si el estado cambió antes del envío, la operación se rechaza. La inscripción tradicional de un infante nuevo continúa disponible.

La prueba aislada `php tests/aspirant-lookup-contract.php` usa SQLite en memoria, controlador y vista reales con auxiliares sintéticos; no accede a configuración privada ni datos reales.

## Evidencia de T1

Según el informe independiente `mwxteo5o`, S1 está cumplida: el runner terminó con 15 PASS, salida de error vacía y lints satisfactorios. Una prueba compuesta aislada adicional observó rechazo por capacidad sin cambios, una entrada previa FIFO seguida de la seleccionada y rechazo del duplicado seleccionado sin cambios. El padre también informó 15 PASS, OK y salida 0 del runner, y `git diff --check` satisfactorio. Esto subsana únicamente esas partes de la prueba faltante previamente señalada.

En aquel corte quedaban sin prueba el navegador y la sustitución directa del ID oculto; tampoco se probaron autenticación real, `index.php` ni MySQL. La evidencia posterior de navegador se detalla abajo; no prueba sustitución del ID. El directorio temporal del verificador `/tmp/tmp.jUf2N5fR1a` permanece sin limpieza.

## Evidencia T4 S1: búsqueda conectada en navegador

El explorador independiente `mwygoqy9` evaluó MET S1–S7 en alcance sintético; T4 está `done_scoped`, no producción. Resultado `46ad581`: 8 PASS writer y parent; ver veredicto por spec en `odd/tasks/aspirant-lookup-departures.md`.

`node --check tests/aspirant-lookup-browser-contract.cjs` y `php -l tests/fixtures/aspirant-lookup-browser.php` salieron 0; una ejecución de `node tests/aspirant-lookup-browser-contract.cjs` salió 0, stderr vacío, 8 PASS. Chromium llenó y envió el formulario GET nativo real con `00001234`; el controlador y vista reales mostraron infante, tutor `00123456`, campos de lectura e ID canónico oculto 1. El formulario apunta a `/infantes/espera/encolar`; no se ejecutó POST. El estado sintético inicial y final coincide, pero SQLite en memoria se recrea por solicitud, por lo que ese readback no demuestra persistencia entre solicitudes. El contrato backend previo no se repitió.

Fixture con Directora y despacho sintéticos, sin autenticación real ni bootstrap; JavaScript deshabilitado y CSS/red externos bloqueados, sin afirmación visual. No acredita MySQL, concurrencia ni despliegue; estos límites no son prerrequisitos generales de UX. Artefactos: `odd/scratch/verification-artifacts/aspirant-lookup-browser/1795752443175-16476/`. Temporal retenido: `C:\Users\naila\AppData\Local\Temp\gpk1KZjv\gasVd2Vl\sgiel-aspirant-browser-q724Md`.
