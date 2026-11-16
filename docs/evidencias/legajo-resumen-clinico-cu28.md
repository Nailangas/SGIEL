# CU28 — proyección clínica acotada del legajo (T19)

## Contrato y alcance

Implementación de S33 y preservación S34, dentro de S30/S35 del tracker funcional. S32 corresponde exclusivamente a recibos/T18 y no se implementa aquí. No cierra BM-014, CU20, la política clínica global ni el MVP.

- Directora **operativa activa**, comprobada con `DirectorPolicy`, recibe resumen de ficha básica, alergias (incluidas inactivas identificadas como tales), vacunas, aptos y cardiogramas persistidos. Funciona también con rol web pedagógico ya permitido por la ruta.
- Auxiliar con función canónica `Auxiliar de Sala`, activa y vinculada al usuario, con rol web `Personal Pedagogico`, recibe únicamente alérgeno, gravedad y dieta de alergias `activa = 1`, más tipo de alerta preventiva pendiente vinculada explícitamente. No se seleccionan diagnósticos, estudios, mensajes libres de alerta ni ficha básica para esa proyección.
- Los demás usuarios ya admitidos conservan datos no clínicos, sin adquirir clínica por etiqueta SuperAdmin o pedagógica. Directora inactiva, auxiliar inactiva y usuario sin vínculo operativo no reciben clínica.
- Las alertas identificables por infante en el contrato actual son las vinculadas por `vacuna_infante.id_alerta_pendiente`, con dosis Pendiente, tipo Dosis Pendiente y `leida = 0`. No se buscan alertas por nombres/textos ni se infiere historia. No se transforma una indicación cardiológica libre en alerta preventiva.
- Las consultas seleccionan columnas explícitas por nivel antes de consultar los datos. Publicación atómica del payload clínico: un campo/tabla faltante descarta toda proyección parcial y presenta `Resumen clínico no disponible: esquema incompleto.`. Ausencia real de ficha no fabrica historia. Errores distintos de esquema se propagan al manejador existente.
- Lectores previos que llaman `dossier($id)` mantienen por defecto nivel ninguno. No se cambia alta/matrícula ni sus mutadores.
- Se conserva toda auditoría preexistente: no se elimina ni altera ninguna escritura. El camino lector de legajo inspeccionado (modelo/controlador/dispatch) no tenía inserción propia de auditoría; no se atribuye esto a una decisión humana «sin auditoría». La auditoría anterior permanece exactamente igual en consultas y rechazos. La preservación no clínica comprueba además auditoría exacta de edición y rollback ante fallo. No se añade contenido clínico libre a logs.

## Pruebas y comandos observados (escritor)

Runner nuevo: `php tests/infant-dossier-clinical.php`, sin opciones. Su encabezado y error de uso documentan esa invocación; no hay nueva opción CLI.

1. RED antes de fuentes: comando anterior exit1, stderr `FAIL actor 1 exact projection mode and all rows/audit/counters unchanged\n`; stdout solo CLEANUP normal (PID19148, stopped/socket_closed/temp_removed yes). Falta observada de proyección completa. El runner es fail-fast: este RED no demuestra fallos observados separados de todas las reglas restantes.
2. Primera ejecución tras implementación: exit1 después de35 PASS; stderr `FAIL real auth denial exact response no effects 9\n`, teardown normal yes (PID18760). La expectativa de fixture era incorrecta: Usuario mapea Operativo a null y AuthMiddleware redirige a login, no403. Se corrige el oráculo para preservar comportamiento real. En el mismo grupo se corrige el chequeo de null de ficha ausente (el operador `??` no distingue null de clave inexistente). **Una corrección agrupada T19 consumida (1/2), no cambios productivos en esa corrección.** No se reinicia T16 no clínico1/2 ni otro presupuesto.
3. GREEN: `php tests/infant-dossier-clinical.php` exit0,47 PASS, última línea `CHECKS 47`; stderr de comando vacío. HTTP real loopback con rutas, Usuario/AuthMiddleware y DirectorPolicy reales; establecimiento de sesión sintético, no login/index real. Se observa payload entregado por controlador y HTML real. Comparaciones exactas de status/body/Location para rechazos y estado JSON completo antes/después (filas, auditoría y sqlite_sequence); éxitos verifican nivel, marcadores permitidos y prohibidos y escape. No se afirma comparación byte-a-byte del HTML completo. Stdout servidor exactamente vacío, stderr limitado a líneas reconocidas del transporte; diagnósticos PHP vacíos.
4. PRESERVE **una sola ejecución**: `php tests/infant-edit-dossier-contract.php` exit0,60 PASS, `CHECKS 60`, stderr vacío. Runner anterior intacto. Identidad/hermanos, tutor, matrícula/custodia, controles por rol, CSRF, edición válida/no-op/auditoría/rollback y respuestas anteriores conservados. Su esquema clínico incompleto muestra indisponibilidad, no filtra marcadores privados.
5. `php -l models/InfantMatriculation.php`: exit0, No syntax errors detected.
6. `php -l controllers/MatriculationController.php`: exit0, No syntax errors detected.
7. `php -l views/infants/dossier.php`: exit0, No syntax errors detected.
8. `php -l tests/infant-dossier-clinical.php`: exit0, No syntax errors detected.
9. `git diff --check`: exit0, stdout/stderr vacíos.

Todos los comandos funcionales en primer plano, cota30s, sin timeout. No suite global, instalación, DB real, conexión externa ni Git write. No diferencial Git: la firma lectora conserva defaults no clínicos, sin cambiar helpers/parser compartidos ni comandos hermanos; mutadores intactos. Evidencia solo del escritor; aceptación independiente y entrega pertenecen al padre.

## Aislamiento y teardown

Manifest explícito de fuentes públicas en el runner; sin bootstrap, .env, configuración local, respaldos, fixtures globales ni modificación de pruebas previas. SQLite sintética creada en temporal fresco propio. Solo127.0.0.1. Proceso hijo con allowlist de entorno. El router nunca despacha rutas mutadoras.

GREEN nuevo: PID2692 normal y PID19188 fallo controlado; stopped/socket_closed/temp_removed yes para ambos. Temporales `sgiel-clinical-2b60de540fae4342` y `sgiel-clinical-1265fe7e3ed3d41c` retirados bajo `C:/Users/naila/AppData/Local/Temp/gp303rMn/ga1XwaYg/`. También retirados los dos temporales de ejecuciones fallidas indicadas arriba. Preservación: PID11212 normal y PID26300 fallo controlado; ambos tres controles yes y temporales `sgiel-infant-contract-d64aab1efb8188fe` / `sgiel-infant-contract-ca5f7870548ff7e7` retirados. No quedan temporales propios conocidos.

## Límites y riesgo adyacente

`config/routes.php:39` permite GET `/infantes/medica` a SuperAdmin y Personal Pedagogico; `MedicalController::show` entrega `MedicalRecord::getFullRecord` sin la proyección de este legajo. El enlace existente continúa presente. **Fuera de alcance y sin corregir**: esta unidad NO acredita RBAC clínico global ni impide acceso por esa ruta adyacente. Ninguna ampliación de permiso clínico global realizada.

Sin prueba MySQL, despliegue, navegador/visual, login o index reales ni concurrencia; prueba de esquema faltante acotada a columna activa ausente en SQLite. Pruebas de rol y marcadores son sintéticas. Tracker/maestro/Git son del padre. `NUL` y `odd/scratch/kitchen-b986bb3b23e4/` preexistentes permanecen sin lectura ni alteración; cambios concurrentes T18 ajenos también se preservan.
