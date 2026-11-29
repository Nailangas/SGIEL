# Seguimiento de observaciones de revisión

Alcance derivado de observaciones previamente comunicadas; las citas de S2 son evidencia de alcance, no nuevos requisitos del usuario.
Seguimiento exclusivamente documental: no autoriza base de datos productiva, instalaciones, publicación ni escrituras de fuente.

## Specs

**S1. Solicitud humana literal**

> continua con todos los pendientes

**S2. Evidencia de alcance existente** — citas literales de `docs/evidencias/review-slices-status.md`:

> - `R2-duplicated-reason-validation`, `models/InfantBatch.php:32-35`: «La validación del motivo para operaciones individuales está duplicada inmediatamente después de la validación general de `baja`/`reactivar`. Esto obliga a mantener dos copias de las mismas reglas de codificación, longitud y caracteres de control, y dificulta distinguir qué validación aplica realmente a cada flujo.»
> - `R3-prg-filter-navigation`, `views/infants/index.php:424-425`: «El flujo JavaScript intercepta el POST del lote y, ante un redirect 303, ejecuta `window.location.reload()` en lugar de navegar a la URL indicada por `Location`. Por tanto, los filtros enviados mediante `return_filters` no se aplican en el navegador: el usuario vuelve a la URL actual, no a la lista con los filtros preservados.»
> - Anual: revisar el alcance amplio de `main` y la dependencia del navegador Windows; causa del incidente real sigue desconocida.
> - Cuentas: revisar límites de sufijos y posible problema de carga del helper.
> - Calendario: revisar duplicación de elegibilidad y disponibilidad malformada.

## Tasks

Todas las unidades se vinculan con S1 y S2; sus commits y disposición de revisión son responsabilidad del padre. Son seguimientos nuevos, no reaperturas de linajes aprobados.

| ID | Alcance | Ruta y estado |
|---|---|---|
| F1 | S1/S2: revisar navegación PRG de infantes y preservación de filtros de retorno, y validación duplicada del motivo. | Commit `4f44e32`; revisión aprobada `81d70679121163a3`. Evidencia: `docs/evidencias/infant-batch-navigation.md`. |
| F2 | S1/S2: revisar disponibilidad malformada del calendario y duplicación de elegibilidad. | Commit `4f96ee4`; proveedor de revisión indisponible, sin reintento. El consentimiento no creó autoridad de revisión. Evidencia: `docs/evidencias/personnel-calendar-followup.md`. |
| F3 | S1/S2: verificar carga del helper de credenciales y límites de sufijos. | Commit `f56279a`; revisión aprobada `aad247e4e90069e6`. Evidencia: `docs/evidencias/personnel-credentials-followup.md`. |
| F4 | S1/S2: revisar alcance semántico de `main` y contraste anual, y portabilidad del navegador. | Portabilidad `fd01106` y anual `98b72f8`; revisión aprobada `4d57a3333a966609`, con portabilidad evaluada después por el padre. Evidencia: `docs/evidencias/browser-portability-followup.md` y `docs/evidencias/annual-semantic-colors-followup.md`. |
| F5 | S1/S2: comprobaciones pertinentes, commits reducidos y revisión nativa de las nuevas unidades. | Parcial y bloqueada: runner `49c2553`, revisión aprobada `da6191d220b87889`; cadena completa no probada, pendiente plan de línea base histórica. Sin omisiones ni debilitamiento de controles o presupuestos. Evidencia: `docs/evidencias/mysql-migrations-disposable.md`. |

## Log

L7. F5: prueba aislada de migraciones observada por el padre con resultado parcial; `003` encontró una columna duplicada en el esquema consolidado y `004`–`035` no se ejecutaron. La lista de auditoría cubre solo `001`–`003`; no se certifica la cadena completa ni una línea base histórica. Detalles en `docs/evidencias/mysql-migrations-disposable.md`. No se modificaron migraciones ni se conectó a la base productiva. La prueba independiente previa sigue indisponible y no se reintenta; la evidencia y las aprobaciones disponibles no la sustituyen.

L8. Avisos informativos persistidos, sin activar correcciones ni ciclo nuevo: anual `optionalstatecrash`, `denseassert` y `emptyclass`; migración `R3-001` (BLOCK frente a NOTRUN).

L9. El padre comunica: `php tests/mysql-migrations-disposable.php --isolated-only --mysqld=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe` exit 1; `001`–`002` reaplicadas, `003` SQLSTATE `42S21` por `tipo_novedad` duplicada, `004`–`035` NOTRUN (32 archivos). Servidor propio detenido y limpieza completada; sin producción. Fixture urgente `4152be5`: 31 PASS, incluida evidencia JSON existente. No se acredita migración completa.

L6. F4: aviso fallback reutiliza el estilo anual existente; navegador verifica 12 combinaciones y cuatro modales. Evidencia y límites: `docs/evidencias/annual-semantic-colors-followup.md`.

L5. F4 parcial: los cuatro runners reutilizan un resolvedor de navegador; pruebas de contrato y navegador real aprobadas. Semántica y contraste anual siguen pendientes. Evidencia: `docs/evidencias/browser-portability-followup.md`.

L4. F2: disponibilidad sin pares válidos usa «No cargada» y la elegibilidad se calcula una vez por fila. Se reutilizan el renderizador y estilos existentes. Requisito humano literal: «recuerda cuando se trate del front, hay que reciclar. reciclar lo que ya funciona, lo que se ve bien.» Evidencia y límites: `docs/evidencias/personnel-calendar-followup.md`.

L3. F1: POST nativo con CSRF y filtros, conservando el 303 del servidor; validación de motivo unificada sin cambiar sus condiciones. Comparación diferencial pública de `input()`: 288 casos, 0 diferencias frente a HEAD `8e3f86d`. Evidencia RED/GREEN y límites en `docs/evidencias/infant-batch-navigation.md`. No se ejecutaron migraciones ni se usó base productiva en esta unidad.

L1. Solicitud humana literal:

> continua con todos los pendientes

L2. El T2 público anual anterior está agotado: no reiniciar ni resetear su límite. El verificador independiente está indisponible y no se reintenta. Los linajes actualmente aprobados no se reabren; los seguimientos son unidades nuevas. PDF productivo y concurrencia completa no están verificados; esta constancia no concede permiso automático para producción.
