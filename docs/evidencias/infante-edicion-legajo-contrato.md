# CU25 / CU28 no clínico — contrato sintético acotado

## Alcance y cobertura

T16 **funcional** de `odd/tasks/functional-completion.md`, S22/S28/S30–S31. No es T16 histórico CU56. El padre seleccionó subdivisión A: aceptación de CU25 y del legajo **no clínico existente**, no una nueva política clínica. S30 queda **parcial**. No se declara BM-014 completo, CU28 completo, aceptación integrada ni cierre MVP. Maestro/tracker/Git quedan a cargo del padre.

Excepción acceptance-only a RED: no se reprodujo defecto productivo en este subconjunto. No se modificaron modelos, controladores, vistas, rutas, esquema ni pruebas anteriores. No se fabricó RED. El runner nuevo prueba interfaz HTTP de los controladores y vistas reales con autenticación/CSRF explícitos de fixture y roles de la tabla real de rutas; no usa login, index ni middleware productivos.

## Prueba observada

Comando: `php tests/infant-edit-dossier-contract.php`.

- Intento inicial: exit 0, 60 PASS; salida contaminada por deprecación PHP 8.5 de `curl_close()` en el propio runner. No se considera una ejecución limpia. Limpieza normal PID2084 y fallo controlado PID23936: `stopped=yes socket_closed=yes temp_removed=yes`.
- Corrección agrupada **1/2**: liberar el objeto CurlHandle con `unset`, sin ocultar diagnósticos. Segunda ejecución: exit 0, **60 PASS**, salida termina exactamente en `CHECKS 60\n`, sin diagnósticos/deprecaciones observados. No hubo corrección de negocio. Queda 1/2 del presupuesto de esta unidad; no reinicia ningún presupuesto histórico.
- Stdout del servidor exactamente vacío; stderr del servidor validado contra allowlist estricta de líneas de transporte loopback (inicio, Accepted, Closing y conexión de sondeo cerrada sin petición). No se presenta ese transporte como stderr vacío.
- El runner informa PASS por regla y dos líneas CLEANUP con PID/ruta variables. Los rechazos comparan status HTTP, cuerpo exacto, Location exacto y snapshot completo antes/después por endpoint exclusivo de fixture. La observación incluye filas completas de todas las tablas sintéticas y `sqlite_sequence`, no solamente conteos.

### Probado dinámicamente (sintético)

- Edición prellenada, tutor seleccionado, token CSRF y escape HTML en vista real.
- Edición válida con cambio de nombre y tutor: 303, cuerpo vacío, Location exacta; snapshot esperado completo, un único log con actor/IP/before/after y avance único de secuencia. Tutores existentes, hermana, matrícula, capacidad, custodia, clínica sintética, asistencia y observaciones previas permanecen intactos. Repetición no-op sin log adicional.
- DNI duplicado/inválido/excesivo, nombre vacío/excesivo/control/array, apellido/escuela excesivos, fecha inválida/futura, tutor inexistente/inválido y seis campos ausentes: 422 exacto, sin efectos ni avance de contadores.
- CSRF ausente/incorrecto/array: 403 exacto sin efectos. IDs inválidos/desconocidos: 400/404 exactos. Fallo de auditoría inducido: 503 exacto y rollback de filas/auditoría/secuencias.
- GET/POST de edición denegados a invitado, Auxiliar, Directora inactiva, SuperAdmin no Directora y rol Operativo según las guardas existentes.
- Legajo no clínico: filiación escapada, tutor/contacto/domicilio, sala/ciclo, turno de custodia actual y auxiliar/contacto; sin mutaciones. Hermana conserva tutor original tras cambiar solo el vínculo del primer infante. Rama sin matrícula preservada.
- Roles web existentes SuperAdmin/Personal Pedagogico conservan consulta; invitado y Operativo rechazados. Se preserva distinción existente: baja solo Directora activa; enlace de matriculación según rol web SuperAdmin, no según DirectorPolicy. Esto no valida una nueva política de cuentas inactivas: esas identidades son fixture del controlador, no sesiones reales.
- Ningún marcador `PRIVATE-` de los cinco componentes clínicos ni de otras historias sintéticas aparece en HTML del legajo ni se incorpora a auditoría. Lecturas de legajo no agregan log. Esto prueba ausencia de divulgación del contenido sembrado en esta consulta, no privacidad de endpoints clínicos no ejecutados.

### Limpieza propia comprobada

Segunda ejecución:

- Normal: PID15996, `stopped=yes socket_closed=yes temp_removed=yes`; temporal `C:\Users\naila\AppData\Local\Temp\gp303rMn\gajd8xHN/sgiel-infant-contract-7e0075170e23edef`.
- Excepción controlada después de iniciar servidor: PID10992, mismas tres condiciones; temporal `C:\Users\naila\AppData\Local\Temp\gp303rMn\gajd8xHN/sgiel-infant-contract-e549d0b1769d6950`.

El `finally` se ejecuta tanto por fallo de comprobación como por excepción de preparación posterior a mkdir. Cierra PDO y proceso propio, comprueba estado del proceso/socket y retira únicamente entradas de su directorio recién creado. No inspecciona ni limpia residuos anteriores. La excepción controlada se captura después del teardown, sin `exit` dentro del try. No se crearon backups ni copias del árbol.

## Hallazgos estáticos y límites pendientes

- `docs/project-specification.md:553` pide resumen médico/alergias en CU28; `:1566` limita la Auxiliar a alertas preventivas. La elección de contenido clínico por rol sigue reservada a decisión humana coordinada por el padre.
- `models/InfantMatriculation.php`, método `dossier`, consulta filiación/tutor/matrícula/custodia; `views/infants/dossier.php` no muestra resumen clínico/alergias. La ausencia actual no se convierte en una política aprobada de ocultación total ni se corrige en esta subdivisión.
- La ficha médica tiene enlace existente, no aceptación de su destino. No se probó búsqueda CU18, observaciones CU55, CU20/TutorEditing ni su diferencial agotado. No se ejecutaron suites históricas ni ciclos de kiosco/IA/nativo.
- Clínica/historias de fixture son tablas mínimas con marcadores sintéticos: permiten detectar filtración accidental de esos contenidos y comparar conservación íntegra, no acreditar paridad de columnas/DDL MySQL reales.
- Contacto se prueba como texto escapado con teléfono sintético no numérico; no se invoca biblioteca telefónica ni red externa. No se verificó generación real de enlace wa.me.
- Sin base real, datos privados, .env/config local, instalación, red externa, operación Git mutante, visual/navegador, concurrencia, MySQL ni revisión independiente. No hay evidencia de despliegue.
- Diferencial `--preserve-differential` no aplica: no hubo cambio productivo ni helper compartido modificado.
