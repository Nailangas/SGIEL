# Reproducción y límites

## Corte S71 — 2026-12-02

Snapshot Git observado antes y después: `741da07b347ff2104547aa0c736ea0951e6019cc`; `?? nul` preexistente, conservado. No garantiza ausencia de cambios concurrentes entre observaciones. Los resultados son de este corte, no certificación de las suites completas. El output completo quedó en la salida del harness; no se creó archivo de log propio. Las salidas abajo son extractos sin datos privados; stderr vacío donde se indica.

| Comando | Estado / salida |
| --- | --- |
| `php tests/phone.php` | PASS, exit 0; stdout `PASS: 8 phone cases; no network or database access.`; stderr vacío. |
| `php tests/dni-contract.php` | BLOCKED por fixture, exit 255; numerosos PASS anteriores, sin total final; `no such column: m2.ciclo_lectivo`, `tests/dni-contract.php:16,88`, consulta `models/InfantRegistry.php:79`. La tabla sintética `matricula` del fixture carece de esa columna; no demuestra defecto productivo ni se reintentó. |
| `php tests/rbac-infants-clinical-http.php` | PASS, exit 0; stdout `CHECKS 33 FAILURES 0`; stderr vacío. SQLite sintético, loopback efímero, roles/CSRF y privacidad clínica; no DB real. |
| `node tests/operational-overview.cjs` | PASS, exit 0; stdout `CHECKS 80 FAILURES 0; PHP fixture only, no real auth/DB acceptance`; stderr vacío. Tres anchuras, navegación y foco; no autenticación real ni accesibilidad completa. |
| `git status --short; git rev-parse HEAD; date -Iseconds; where mysqld` | exit 1 por `where mysqld` sin resultados en PATH; fecha `2026-12-02T02:24:37-03:00`. No prueba inexistencia en disco. |

El verificador anterior comunicó PHP lint 433 PASS, PHPUnit integración 8 tests/45 assertions PASS y unit 14 tests/80 assertions con una discrepancia de array exacto de métricas AnnualReport; son evidencia comunicada, sin logs ni snapshot atribuidos aquí, no nueva ejecución. Esa discrepancia requiere diagnóstico independiente, no se clasifica como defecto de producción sin reproducción y análisis. PHPStan BLOCKED: preparación agotada (opción `--tmp-dir` no soportada y configuración corregida sin tempfile stdout); no reintentado. Kiosco browser, UI01 y recuperación permanecen excluidos por sus límites previos. Sin correcciones de código en esta unidad.

**NOT RUN:** otras suites de contratos, integración, E2E, migraciones/idempotencia, MySQL descartable, correo/Mailpit, reportes/PDF, scheduler, cupos/asignaciones/bajas/reactivaciones, filtros/modales/contraste, rendimiento y errores generales. No se verificó disponibilidad Mailpit. No se ejecutaron `run-all` ni niveles completos: hijos no todos inspeccionados, exclusiones agotadas y Apache real; tampoco `tests/http.php` por riesgo previamente documentado. El alcance de DNI y clínico no certifica todos los flujos de personas, asistencia o seguridad. No se conectó DB de trabajo ni se enviaron mensajes. Un escritor separado debe revisar el fixture DNI y la discrepancia PHPUnit sin debilitar pruebas.

Esta guía no registra una nueva ejecución. Desde la raíz del proyecto, inspeccionar primero el estado y la revisión; las órdenes Git siguientes son de lectura y no cambian el árbol:

```text
git status --short
git log --oneline -6
git show --stat 78a5d84265fcf29daf2682e769f5be3485efa63c
git show 78a5d84265fcf29daf2682e769f5be3485efa63c:tests/tutor-registration.php
```

El `HEAD` histórico `78a5d84` corresponde al informe acumulativo de 138 aserciones. El árbol de trabajo incluye cambios CU20 sin commit y el informe de 179 corresponde a ese candidato, no al HEAD limpio. Registrar commit, estado y revisión exacta de prueba y archivos de código; un hash de commit por sí solo no identifica cambios sin commit. No sobrescribir salidas previas ni presentar una repetición como prueba histórica original.

## Solo con autorización humana para una ejecución nueva

La prueba enfocada usa archivos explícitos, fixture SQLite sintético en el directorio temporal del sistema, servidor local y limpieza propia. Requiere PHP 8.2 o superior, extensiones PDO SQLite, cURL y mbstring, procesos habilitados y dependencias `vendor` ya disponibles; el entorno histórico informado usó PHP 8.5.12. No instalar dependencias ni usar MySQL de ejecución para esta guía. Revisar previamente el [fixture](../../tests/tutor-registration.php), las dependencias explícitas y sus archivos opcionales del árbol; no incluir configuración local ni credenciales. Una ejecución puede fallar por diferencias de entorno o archivos pendientes.

Elegir el intérprete disponible en el entorno del proyecto. El siguiente comando funcional se muestra únicamente para una futura ejecución autorizada, no se ejecutó al escribir este documento:

```text
php tests/tutor-registration.php
```

Capturar stdout y stderr por separado en archivos **nuevos**, fuera del repositorio y en ubicación privada, verificando que no existan antes; registrar el código de salida inmediatamente. Ejemplo de captura del código tras el comando, sin redirección prescrita:

```powershell
$codigo = $LASTEXITCODE
```

```bash
codigo=$?
```

En PowerShell nativo usar `1> ruta-nueva-stdout 2> ruta-nueva-stderr`; en Bash `> ruta-nueva-stdout 2> ruta-nueva-stderr`, sustituyendo por rutas privadas nuevas y verificadas. Redactar antes de compartir: no incluir secretos, PIN reales, datos personales, identidad de base real ni configuración. Registrar los campos de la [plantilla](plantilla-resultado.md), con desconocidos como «no disponible».

No ejecutar aquí la suite amplia `tests/http.php`: el registro L26–L27 advierte copia recursiva y `nul`. No archivar recursivamente el árbol ni incluir `.env`, `config/local.php` u otros archivos sensibles. No usar comandos destructivos Git ni cambiar de revisión sobre trabajo pendiente. Una reproducción independiente de un commit requiere una copia aislada preparada y autorizada, sin modificar el árbol actual ni incorporar configuración privada; no equivale a recuperar logs históricos. Los bloqueos diferenciales y de revisión requieren su propia resolución, no un rerun automático.
