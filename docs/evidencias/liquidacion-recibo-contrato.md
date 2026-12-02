# CU16/17 — pertenencia exacta del recibo (T18)

**Estado vigente S71/T39c — alcance acotado:** incidencias conocidas de T39c resueltas en el alcance observado. El escritor `mx6d25i4-17-5ujz` comunicó una corrección exclusiva de separación de registros CRLF del fixture y una única ejecución `php tests/liquidation-receipt-contract.php --public-http`: exit 0, `CHECKS: 14`, `FAILURES: 0`, stderr vacío. El oráculo puro equipara LF/CRLF y rechaza mensaje, archivo, línea adicional o espacio alterados; raíz temporal propia y socket limpiados. Sin cambio productivo. PHPStan exit 0 y modo predeterminado 27/27 son evidencia histórica válida, no reejecutada. Commit de esta continuación pendiente del padre, sin hash atribuido. La verificación más amplia sigue parcial: MySQL nativo, SMTP, rendimiento y accesibilidad global requieren evidencia adicional; no hay certificación integral ni afirmación de base real.


## Continuación CRLF S71 / T39c

Decisión literal «continua»: una corrección agrupada del fixture y una ejecución HTTP, sin reiniciar otros límites. Dividir por LF dejaba CR terminal en registros CRLF; ahora se separan LF/CRLF sin recortar otros espacios ni descartar líneas desconocidas. Se conservan mensaje, raíz, archivo y línea numérica esperados, exactamente dos diagnósticos y stdout vacío. El autocontrol puro cubre equivalencia LF/CRLF y rechaza mensaje, archivo, línea adicional y espacio alterados; diagnóstico de fallo sanea la raíz temporal antes de limpiar.

`php tests/liquidation-receipt-contract.php --public-http`: exit 0, 14 PASS, `CHECKS: 14`, `FAILURES: 0`; stderr vacío. Socket cerrado y fixture temporal retirado. RED previo observado: exit 1, 13 PASS/1 FAIL, 14 checks. Sin cambios productivos; no se repitieron modo predeterminado, PDF, browser ni PHPStan. Esta comprobación sintética no implica aceptación integral.

**Cierre histórico S71/T39c (2026-12-02, anterior a la continuación CRLF):** fixture y evidencia en `a0c19c0`; revisión aprobada con advisory informativo no bloqueante sobre CRLF. HTTP sigue 13/14, FAIL; todas las ejecuciones concedidas consumidas. [Revisión, claim y límites](reproduccion.md#cierre-final-nativo-s71--t39c).

## Oráculo Windows — ejecución única S71 / T39c

Decisión `authorize_windows_path_oracle_once`: «Sí, corregir rutas y verificar una vez». Se normalizaron exclusivamente separadores del diagnóstico completo y raíz esperada; el autocontrol rechaza mensaje, archivo y línea adicional alterados. Se conserva el sufijo numérico y el conteo estricto.

Única ejecución `php tests/liquidation-receipt-contract.php --public-http`: exit 1, 14 checks, 13 PASS/1 FAIL; `CHECKS: 14`, `FAILURES: 1`. Diagnóstico real: `errors count=2, knownErrors=0, knownTransport=1, stdoutEmpty=1`. La única línea desconocida mostrada abajo conserva el diagnóstico sintético completo salvo el nombre del perfil local, sustituido para no registrar datos personales; terminó con CR antes del salto de línea:

```text
UNRECOGNIZED ERROR: [02-Dec-2026 16:39:26 UTC] SGIEL: request failed (RuntimeException): La emisión requiere la migración 022 de jornadas de liquidación. in C:\Users\[perfil-local]\AppData\Local\Temp\gpo5kIHc\ga6lxFPO\sgiel-receipt-120ef8a1189012a6\models\WeeklyLiquidation.php:383
```

El socket propio cerró y el fixture temporal se retiró. Los controles HTML completo, JSON/texto, estado y redirect 303 con longitud cero pasaron; el oráculo de stderr no pasó. No se hace otra corrección ni ejecución; no hay aceptación global.

## Oráculo HTML — autorización única S71 / T39c

Decisión `authorize_html_oracle_fix_once`: «Sí, corregir y ejecutar una vez — recomendado». Se quitó exclusivamente la normalización del timestamp PDF, inexistente en HTML; se compara el cuerpo HTML entero sin normalización, incluida la fecha de emisión almacenada del fixture. El presupuesto anterior 2/2 no se reinicia.

Única ejecución `php tests/liquidation-receipt-contract.php --public-http`: exit 1, stdout 13 checks, 12 PASS y 1 FAIL; `CHECKS: 13`, `FAILURES: 1`. La comparación HTML completa pasó, al igual que las respuestas JSON/texto/redirect y limpieza. Stderr antes de limpiar: `errors count=2, knownErrors=0, knownTransport=1, stdoutEmpty=1`, con dos líneas `UNRECOGNIZED ERROR` del RuntimeException esperado, ambas con sufijo `in [directorio temporal propio]/models/WeeklyLiquidation.php:383` (se omite la ruta local completa). El runner reportó socket cerrado y fixture temporal retirado. No se ejecutó otra corrección ni otra regresión; HTTP sigue parcial, sin aceptación integral.

## Continuación acotada HTTP S71 / T39c

Solicitud literal y alcance registrados en el tracker. RED HTTP: 13 checks, un fallo, exit 1; ambas líneas esperadas incluían `in .../models/WeeklyLiquidation.php:383`, y transporte observado usaba `Accepted`/`Closing` sin corchetes, además de `Closed without sending a request; it was probably just an unused speculative preconnection` para el sondeo. stdout servidor vacío. Se añadieron diagnóstico previo a limpieza, extracción sin ejecutar bootstrap del helper real (SHA256 `0f76909d6715f329d300921c6682b909a4808bad8fdc704d4a701565035a331a`), expectativas 303/longitud cero, allowlist y normalización limitada de fecha.

Resultado parcial: primera corrección agrupada no encontró helper por espacio inexistente antes de `}`; segunda corrigió esa expresión, pero HTTP sigue exit 1 con 5 checks y `RuntimeException: Expected exactly one receipt emission timestamp`. No se observó la causa concreta de esa ausencia; no afirmar GREEN ni ejecutar más correcciones en este alcance. Modo predeterminado 27/27 exit 0; lint y `git diff --check` exit 0. No se modificó producto ni se reabrieron PDF/browser. La aceptación HTTP permanece pendiente del padre.

## Resultado histórico comunicado S71 / T39c (2026-12-02)

S71/T39c permanece **parcial**: la última ejecución HTTP `php tests/liquidation-receipt-contract.php --public-http` terminó exit 1, 14 checks, 13 PASS/1 FAIL. Las respuestas públicas HTML/JSON/texto, estado de sesión y redirect pasaron, pero el resultado HTTP global falla por el oráculo de logs. El modo predeterminado anterior conserva 27/27; PHPStan anterior exit 0, `[OK] No errors`, no se repitió en esta consolidación.

El fixture ya extrae `redirectTo` real del bootstrap y comprueba 303 y `Content-Length: 0`; compara HTML completo estricto, sin normalización PDF, y captura diagnóstico antes de limpiar. La allowlist exige exactamente dos errores conocidos con mensaje, archivo y raíz esperados, normalizando separadores de ruta; sus oráculos negativos pasaron. En la última ejecución: `errors count=2, knownErrors=0, knownTransport=1, stdoutEmpty=1`. El diagnóstico observado contiene CR terminal al dividir por LF; la incompatibilidad de separadores de ruta y ese CR son los hechos observados, no una teoría de sufijo extra ni un defecto productivo demostrado. Detalle y línea saneada en la evidencia de liquidación.

Continuaciones y ejecución única autorizadas consumidas; no se cambia fuente ni se ejecuta otra prueba aquí. Propuesta mínima futura, sujeta a nueva delimitación: dividir CRLF o retirar solo el CR terminal, sin recortar otros espacios y manteniendo rechazo estricto de errores desconocidos. No se implementa ni implica compromiso de ejecución. Sin aceptación integral.


## Corrección acotada T35/S67 — assets web fuera del PDF

El servidor HTTP sintético reprodujo HTTP503 al descargar el recibo. La plantilla cargaba `public/style.css` también en PDF; su import de Font Awesome provocaba registro de fuentes innecesarias. En el entorno mínimo del servidor propio, Dompdf fallaba con ValueError de ruta vacía en `FontMetrics.php:228` al escribir el temporal de fuente. No se alteró vendor, PdfService ni la configuración ambiental para ocultar el fallo.

La plantilla PDF ahora omite CSS y JavaScript del navegador; HTML conserva ambos, y PDF conserva estilos inline A4, contenido congelado y firmas. El cambio visual staged preexistente de `.receipt-container` permanece intacto. Regresión nueva: modo PDF sin assets web, contenido presente y assets HTML preservados; RED `php tests/liquidation-receipt-contract.php` exit1,27 checks/1 fallo; GREEN exit0,27/0. Aceptación `php tests/liquidation-module-acceptance.php` pasó158 checks, PDF real2414 bytes/una página A4 vertical y diagnósticos PHP ausentes. No acredita aceptación visual, base real ni cierre T35/CU global. Los servidores de aceptación dirigen explícitamente error_log al stderr capturado; las comprobaciones estrictas de diagnósticos se conservan.

## Contrato y despliegue preparado

Cubre functional-completion S32, S34 y el alcance T18 de S35, enlazado a S29; S33 es exclusivamente la unidad clínica ajena. Continúa T15 sin reiniciar su presupuesto. Auditoría existente obligatoria: se conserva `Emitir Liquidacion`, actor, tabla, ID, JSON e IP y se escribe en la misma transacción que liquidación y jornadas.

**Dependencia de despliegue:** preparar y revisar `database/migrations/022_liquidacion_jornadas.sql` antes de habilitar emisión; NO se ejecutó en ninguna base real. `database/schema.sql` incorpora exactamente las mismas definiciones aditivas. Requiere SELECT/INSERT de runtime en `liquidacion_jornada`, sin UPDATE/DELETE; triggers preparados prohíben modificación/borrado y FK/UNIQUE preservan pertenencia única. El operador/padre debe autorizar por separado ventana, permisos, aplicación y validación nativa022. Esta evidencia no es autorización de despliegue.

Nuevas emisiones guardan ID exacto, fecha, entrada, salida, horas y estado de cada jornada; recibo consulta solo ese snapshot. Editar la jornada o tarifa después no modifica el comprobante. La selección se repite dentro de la transacción tras bloqueo del voluntario (FOR UPDATE en MySQL); UNIQUE de jornada protege contra doble pertenencia. No se cambia tarifa/monto congelados ni el trigger previo de liquidación.

Legado sin snapshots: solo agregados congelados, con literal visible **Detalle histórico no disponible.** No backfill ni reconstrucción por rango. Para evitar repago del legado se conserva exclusión por sus períodos; liquidaciones nuevas excluyen por ID, permitiendo liquidar una jornada que cierre después. Sin022, preview/emisión fallan cerrados antes de escribir con `La emisión requiere la migración 022 de jornadas de liquidación.`; consulta de recibo histórico sigue disponible. Solo ausencia real de tabla habilita ese fallback; otros errores de almacenamiento se propagan.

Vista mantiene HTML imprimible no fiscal, membrete, firmas y formato; se explicita `@page A4 portrait`. No se añade dependencia PDF ni se cambia controlador/rutas/auth. El enlace PDF preexistente permanece intacto: no constituye aceptación de descarga PDF en esta unidad.

## Ejecución del escritor

Modo original del runner: `php tests/liquidation-receipt-contract.php` (26 checks). Manifest público explícito: modelo, vista,022 y schema. SQLite `:memory:` sintético; no archivos temporales, servidores, red, datos reales, configuración local ni credenciales. Al finalizar o fallar termina el proceso con código explícito después de capturar excepciones; no hay recursos externos que limpiar.

- RED antes de fuentes: exit1, CHECKS9/FAILURES5. Falla pertenencia exacta, snapshots, congelación ante edición y jornada cerrada después. Stderr: `DomainException: El colaborador no registra horas pendientes de liquidación en el período seleccionado.`; el caso posterior no se alcanzó. No se afirma RED independiente de todos los casos.
- GREEN inicial: exit0,23 checks/0 failures, stderr vacío.
- GREEN/PRESERVE final: exit0,26 checks/0 failures, stderr vacío. Incluye estado completo de éxito, auditoría JSON exacta, datos fuente sin cambios; rechazo por inconclusa, cero horas, repetición, fechas y colaborador inexistente; rollback de snapshot/auditoría con excepción exacta y todas las filas/secuencias sin cambios; histórico con/sin022 y lectura sin efectos; exclusión otro colaborador/jornada abierta; nuevo cierre posterior; snapshot frente a edición y tarifa; plantilla escapada, totales, firmas, impresión y sincronización estructural de DDL.

Runner afirma contrato público del modelo por retorno/excepción y stdout vacío, usando tablas de fixture solo como oráculo adicional de efectos. Errores inyectados comparan mensaje PDO exacto. Código de proceso final0 y stdout determinista de26 PASS más `CHECKS: 26`/`FAILURES: 0`; fallos terminan1. No se ejecutó HTTP: status409/422, autenticación, autorización y CSRF permanecen en controlador/rutas sin cambios, pero no están acreditados runtime por estas pruebas. Tampoco se acredita visual de navegador, MySQL022/triggers, concurrencia real ni integración global.

No se añadió opción diferencial ni se invocó historia Git: no hay parser/helper CLI compartido ni comandos hermanos alterados. Preservación del modelo y plantilla en el runner; suites antiguas/HTTP global no autorizadas para ejecución. RED es de las reglas nuevas; reglas previas correctas se prueban como PRESERVE, sin fallos artificiales.

Presupuesto inicial: implementación GREEN,0/2 correcciones agrupadas consumidas. Ampliación de aserciones de preservación posterior sin corrección de producto y GREEN26 observado; límites históricos intactos. Padre conserva revisión, verificación independiente, tracker/maestro y Git. No cierre BM-012/CU16/17/MVP ni despliegue inferido.

## Primera continuación — contrato público sin022

Padre comunica verificador independiente26 PASS; no prueba nativa022. Se contrastó `index.php` (solo lectura): su catch global de Throwable emite **HTTP503**, cuerpo exacto `Servicio temporalmente no disponible. Intentá nuevamente más tarde.` y diagnóstico privado. La RuntimeException de dependencia ausente deliberadamente llega a esa frontera; NO es un defecto del controlador ni corresponde mostrar nombres de tablas/migración al usuario. No se modificaron fuentes, controlador, migración ni vista en esta continuación.

Nueva opción documentada en ayuda ejecutable y encabezado: `php tests/liquidation-receipt-contract.php --public-http`. El modo normal conserva26 checks. `--help` describe ambos modos. Manifest del modo HTTP: este runner, WeeklyLiquidation, LiquidationController y plantilla de recibo; de index se extrae SOLO el catch global final literal a un archivo propio temporal, sin ejecutar bootstrap/configuración/rutas/auth reales. Se ejercitan métodos reales del controlador con entradas HTTP (incluido filter_input), actor y CSRF de fixture explícitos; no se acredita autenticación real. El catch ejecutado es el de producción, no una respuesta503 fabricada por el router.

SQLite en memoria por request, sin022 y con recibo legado conocido; cada respuesta verifica todas las filas, auditoría y secuencias antes/después, sin transacción pendiente. GET preview y POST emitir:503/cuerpo genérico exacto; POST sin CSRF:403/`Solicitud inválida.` exacto; GET recibo legado:200, totales70.00 y ausencia histórica explícita. Dos diagnósticos privados RuntimeException esperados, ningún fatal y stdout servidor vacío. Stderr de transporte del servidor se mantiene separado: no se afirma vacío. Cierre comprobado mediante socket rechazado después de detener el proceso propio y directorio propio retirado; limpieza en finally también ante error, sin reutilizar residuos previos.

Excepción RED: acceptance-only del contrato público YA correcto; primer HTTP pasó6 checks/exit0, pero mostró deprecación por `$http_response_header`. Se corrigió el runner usando `http_get_last_response_headers()` y se agregó comprobación de socket cerrado. Segunda ejecución:7 checks/0 fallos, exit0, stdout siete PASS y CHECKS7/FAILURES0, stderr vacío. No se inventa RED funcional ni se cambia producto para satisfacer un señalamiento no confirmado. Preservación posterior: modo normal26 PASS/exit0, stderr vacío.

Esta es la primera corrección agrupada del ciclo existente: **1/2 consumida**, no reinicio. Solo runner/evidencia cambiados. No se reejecutó nativo ni se acredita022 aplicado, login/index completos o visual.
