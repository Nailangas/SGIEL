# CU28 — frontera pública médica (T1)

## Alcance y política

Corrección sintética acotada de `/infantes/medica`, sin bootstrap privado, DB real, migraciones ni expansión de rutas. `MedicalController::show()` selecciona `MedicalRecord::getPublicRecord()` antes de cualquier ficha clínica completa. `DirectorPolicy` vigente habilita a la Directora operativa activa con rol web admitido; SuperAdmin genérico no confiere autorización clínica.

Personal Pedagogico vinculado a personal activo con función Auxiliar de Sala recibe únicamente alergias activas y tipos de alertas pendientes explícitamente vinculadas, reutilizando **sin modificar** `InfantMatriculation::dossier()`. «Vinculado» significa la relación existente `personal_voluntario.id_usuario`, no una nueva regla de asignación de sala. No se inventó una restricción por sala que el dossier no aplica. Inactivos, usuarios sin vínculo y otras funciones reciben exactamente HTTP 403 `Acceso denegado.` antes de leer tablas médicas. El permiso preventivo no supone autorización clínica global.

La proyección no carga ficha completa, observaciones de aptos, resultados/indicaciones cardiológicas, alergias inactivas ni historia vacunal. Solo el tipo `Dosis Pendiente` de una alerta vinculada, pendiente y no leída se muestra; nunca mensaje libre, vacuna, lote o centro. Sin ficha se informa ausencia de datos preventivos registrados, no salud/diagnóstico. El fallback opcional del dossier se conserva, pero no se ejecutó ni se usa como prueba de autorización. Los flashes clínicos no se leen, consumen ni muestran para auxiliares.

## Evidencia observada

- `php tests/medical-privacy-cu28.php` RED, antes de fuentes: exit 1, 29 checks, 15 fallos previstos; divulgación, lecturas prohibidas y falta de rechazo. Sin errores del harness.
- Mismo comando GREEN después de la implementación inicial: exit 0, 29 checks, 0 fallos. Cero correcciones agrupadas consumidas del máximo uno.
- `php -l controllers/MedicalController.php && php -l models/MedicalRecord.php && php -l views/medical/index.php && php -l tests/medical-privacy-cu28.php && php -l tests/fixtures/medical-privacy-cu28-router.php`: exit 0, cinco archivos sin errores de sintaxis.

Runner nuevo: subprocesos CLI aislados, SQLite `:memory:`, configuración de rutas pública real, controlador/modelos/vista reales. No usa servidor HTTP, login real ni navegador. La respuesta preventiva se compara byte por byte; denegaciones comprueban status/cuerpo exactos y cero lecturas médicas. Se registran consultas preparadas para probar que no se cargan campos prohibidos; snapshots íntegros del fixture incluyen tablas, auditoría y `sqlite_sequence`, sin cambios. Sesión preservada en preventivo/rechazos. La fixture contiene alergia inactiva, vacuna aplicada, pendiente sin vínculo, alerta resuelta y otro infante para excluir falsos positivos. Verifica Director completo, formularios existentes, errores 400/404 y proyección dossier exacta. No crea archivos temporales ni cachés.

Mutaciones y sus políticas no fueron modificadas; esta prueba no pretende volver a aceptar los recorridos de escritura. No se reejecutaron suites históricas. No hay aceptación visual, MySQL operativo, despliegue, commit ni revisión independiente acreditada.

## Specs y riesgos

- S2: implementado y verificado sintéticamente en T1; Director completo preservado, auxiliar preventivo y rechazos sin efectos. Aceptación/revisión independiente pertenece al padre.
- S1: autorización de implementación proviene de la delegación T1 posterior; el registro original de preparación documental se preserva, no se reescribe como autorización histórica de fuentes.
- S5: respetado en este alcance: aislamiento, límites y cambios ajenos preservados; sin suites agotadas ni migraciones.
- S3/S4: no cubiertos; T2 y T3 permanecen pendientes.
- Risk item2: frontera de acceso/datos clínicos sensibles; requiere disposición y prueba independiente del padre, no basta el fallback de alertas ni ocultamiento visual.
- Risk item3: cambia el contrato de lectura público de `show` y agrega selector de modelo; no cambia contrato `getFullRecord`, dossier, rutas ni mutaciones. Verificados Director y errores preexistentes; políticas de escritura intactas por diff, no revalidadas dinámicamente. No se modificó helper compartido usado por comandos hermanos; no aplica contraste diferencial de comandos.
