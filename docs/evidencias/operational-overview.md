# T33 / S65 · presentación operativa PHP

## Mapeo del artboard elegido

Referencia: `design/operational-overview/01-operational-overview.html`, manifest único y tokens de `design/system.md`. No se copia su HTML/JS ni se modifica el canvas.

- Cabecera institucional, usuario escapado, tema y logout/CSRF: dashboard reutiliza `views/layout/header.php`, `nav.php` y `footer.php` una sola vez. Footer sin cambios.
- Resumen y paneles: hero institucional, aviso púrpura, tarjetas de secciones y módulos, grid de dos columnas/una en móvil; CSS nuevo exclusivamente bajo `.operational-shell`, con tokens existentes, radios y sombra del sistema. El stylesheet compartido no alcanza login, kiosco ni prototipo autónomos.
- Salas y Cupos: enlace a implementación T32 existente; formularios, ratio, capacidad y estado intactos. Lista de Espera, Asistencia y Comedor enlazan sus vistas existentes según roles ya permitidos por rutas. Se conservan Personal/+Alta, Infantes, Recibos, Memoria IA y todos los enlaces administrativos existentes.
- Navegación compartida: envuelve en móvil, objetivos44px, foco visible, skip link, ubicación `aria-current`, movimiento reducido. No modifica ramas de autorización ni sesión.
- Auditoría real: filtros GET, escape, paginación y filas intactos; región desplazable etiquetada y enfocada por teclado. No carga auditoría ni clínica en el dashboard.

## No implementado / límites explícitos

No se implementa el artboard completo: autocompletado de aspirante, retiro con hora exacta, contador de presencia física ni selector Desayuno/Almuerzo/Merienda necesitan otra unidad backend. Se explican como pendientes, sin controles falsos ni persistencia simulada. No hay métricas suministradas al controlador de inicio: no se inventan números, consultas ni actualizaciones en vivo. El selector Vistas demo NO se incorpora: sin impersonación ni rol Cocina nuevo. No se añade enlace al artboard estático ni se modifica el prototipo existente. Las vistas de espera/asistencia/comedor no se reescriben; solo reciben los hooks compartidos. Prueba de Salas y Asistencia con colecciones vacías, no aceptación de todos sus estados poblados.

## Evidencia observada por el escritor

- RED antes de producción: `php tests/operational-overview.php`, exit1,45 checks/14 fallos; warning esperado por stylesheet aún inexistente. Fallan stylesheet, estados veraces, accesos esperados del dashboard y región de auditoría.
- GREEN mismo comando: exit0,45 checks/0 fallos, sin diagnósticos. Roles sintéticos SuperAdmin/Personal Pedagogico/Administrativo; landmarks únicos, escape, enlaces existentes, logout CSRF, tema y tokens.
- `node tests/operational-overview.cjs`: exit0,68 checks/0 fallos, sin diagnósticos. Chromium instalado, HTML renderizado por PHP real en temporal del sistema, sin servidor/bootstrap/config/DB.320/768/1440: sin overflow de documento, tabla audit con overflow interno, foco/nav, sin cambio de roles ni clínica en dashboard; shell Salas/Asistencia preservado. Red HTTP bloqueada (solo intento de import de iconos preexistente); sin conexiones de aplicación.
- `php tests/space-capacity.php`: exit0,51 checks/0 fallos, sin diagnósticos.
- `php -l` de dashboard/index, layout/header, layout/nav, audit/index, tests/operational-overview y tests/fixtures/operational-overview: seis exit0.
- Presupuesto inicial en aquella ejecución:0/1; continuación corregida debajo consume1/1. No diferencial de comandos CLI: no parser/opción/comando de aplicación cambiado; preservación de presentación compartida mediante roles, vistas renderizadas y Salas51.

## Continuación acotada tras verificación independiente

Padre comunica independiente `mwj9fvob`: PHP45 y Salas51 PASS; browser exit1 después de21 PASS en `320 attendance shared shell preserved`. Reproducción única del escritor: `node tests/operational-overview.cjs` exit1 tras21 PASS, AssertionError en línea56, sin otros diagnósticos del runner. `php tests/fixtures/operational-overview.php SuperAdmin attendance` exit0 mostró dos warnings en stdout: `Undefined variable $rosterSpace`, vista líneas92/105. Esos textos con rutas largas causaban overflow; un header/footer sí estaban presentes. No defecto productivo confirmado.

Contrato público actual contrastado en `AttendanceController::form`: entrega `rosterSpace`, `selectedSpaceId` y `selectedShift`, nullable cuando no hay salas. La fixture antigua solo preparaba `custody`. Única corrección agrupada1/1: agregar esas tres variables null; no editar producción ajena. Runner mantiene sus68 aserciones y agrega12 sobre un main compartido y exactamente un header/footer directo en Salas/Asistencia a los tres anchos. PHP se ejecuta con `display_errors=stderr`, `log_errors=0`, `error_reporting=-1`; stderr no vacío falla, sin ocultar warnings ni pageerrors.

Resultados actuales del escritor (foreground, límite30s por comando):
- `node tests/operational-overview.cjs`: exit0,80 checks/0 fallos, stdout termina `CHECKS 80 FAILURES 0; PHP fixture only, no real auth/DB acceptance`; sin stderr observado.
- `php tests/operational-overview.php`: exit0,45 checks/0 fallos; sin stderr observado.
- `php tests/space-capacity.php`: exit0,51 checks/0 fallos; sin stderr observado.
- `php -l tests/fixtures/operational-overview.php`: exit0, sin errores sintácticos.

Capturas sintéticas regeneradas por la ejecución80, no inspeccionadas nuevamente en esta continuación. No servidor/DB/configuración/instalación; temporales propios retirados por finally. Spotcheck y reevaluación posteriores recibidos del padre se registran debajo. Sin otra corrección autorizada restante. No cambia el alcance pendiente del artboard/backend descrito arriba.

## Cierre documental atribuido al padre y al independiente

T33/S65: **completed_scoped_presentation**, solo presentación/layout compartido. Padre comunica `node tests/operational-overview.cjs` exit0,80 checks/0 fallos, sin errores. Independiente `mwj9r7f1`: **MET** en ese alcance, `php tests/operational-overview.php`45 PASS, `node tests/operational-overview.cjs`80 PASS y `php tests/space-capacity.php`51 PASS. Su preparación aislada falló inicialmente por archivo de test ausente; luego obtuvo PASS. Se conserva ese incidente: no primer pase limpio ni defecto productivo demostrado. Estos resultados son comunicados, no reejecutados en esta unidad documental.

Artboard global **PARTIAL**; handoff de implementación permanece **IN_PROGRESS** por autocompletado, retiro, selector de servicios y presencia actual pendientes. Sin aceptación de auth/DB real ni preview URL productiva. Corrección1/1 agotada intacta; no autorización adicional de fuente. RDD nativo no disponible por untracked, sin aprobación inferida ni replay. Commit `2610398` comunicado corresponde solo al prototipo, NO a producción. Último estado conocido: sin remote, URL del usuario pendiente; no push afirmado. T34/DNI sigue BLOCKED por fixture local sin `e.turno`;273 PASS independiente en copia aislada no es PASS local. Sin cambios de estados CU ni cierre funcional global.

## Inspección visual y alcance de aceptación

Nueve capturas sintéticas en `docs/evidencias/operational-overview-screenshots/`: director/auxiliar/audit a320/768/1440. Inspeccionadas por lectura de imagen: `director-1440.png`, `director-320.png`, `auxiliar-320.png`, `audit-320.png`. Se observa grid/stack, enlaces envueltos legibles, footer y tabla contenida; capturas dashboard incluyen skip link enfocado intencionalmente, auditoría incluye región enfocada. Las otras cinco fueron generadas, no inspeccionadas individualmente. Sin aprobación visual humana inferida.

Preview URL de app en ejecución: **NONE** (fixture file:// temporal eliminado al terminar; canvas no es producción). Temporales propios retirados por finally; ningún servidor lanzado. No prueba de login/index/auth/DB real ni cierre CU/MVP. Riesgo3: layout/nav compartidos; comprobación independiente mwj9r7f1 MET únicamente presentación sintética según atribución anterior, no integración real. Preservados cambios preexistentes en nav/tracker y todos los archivos ajenos, incluidos NUL/scratch sin lectura ni limpieza. Sin commit.
