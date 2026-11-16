# UI-02 — salas y custodia ex-ante (T23)

Alcance: S22, S40, S43 y S46 de `odd/tasks/functional-completion.md`.
Implementación en la vista productiva, no en el prototipo de sección 4.5.
El maestro sigue siendo la única agenda; esta evidencia no declara BM/CU/MVP completos.

## Presentación y uso

- Fecha y Turno Mañana/Tarde explícitos en el contexto respondido por el servidor.
- `Ver tablero` consulta los filtros por GET. `Actualizar tablero` vuelve a consultar
  la fecha/turno de la respuesta, independientemente de cambios no enviados en los filtros.
- Tarjetas compactas por sala: cupo, estado textual, responsable y asignación.
- `Requiere Suplente` es una alerta accesible cuando las filas recibidas carecen de
  asignación o su cobertura no es Activa. No se infieren avisos ni asignaciones nuevas.
- No timestamp inventado, polling, promesa de tiempo real ni JS nuevo.
- Estilos dedicados reutilizan tokens institucionales y permiten reflow, foco visible
  y controles de al menos 44px. No se ocultan datos esenciales en móvil.
- Disponibles y no disponibles siguen seleccionables con sus etiquetas originales;
  `Forzar si no está disponible` conserva el envío explícito `forzar=1`.
  El servidor sigue siendo dueño de validación, autorización, historia y auditoría.

## Comandos reproducibles (sin instalación)

Desde la raíz del proyecto, con PHP/DOM y Playwright/Chromium ya disponibles:

```text
php tests/ui02-markup.php
node tests/ui02-interaction.cjs
php -l views/assignments/index.php
php -l tests/ui02-markup.php
node --check tests/ui02-interaction.cjs
git diff --check
```

El PHP admite `--render [estado] [fecha] [turno]` para el navegador. Estados sintéticos:
`mixed`, `covered`, `empty`, `noaux`, `error`, `success`, `long`.
Incluye la vista real y sus layouts públicos, sin bootstrap, auth, configuración o DB.
El CJS fija el almacenamiento de browsers del proyecto antes de cargar Playwright;
si no existe Chromium local, informa indisponibilidad (exit2), sin instalar ni buscar otro.
Intercepción de todas las solicitudes: solo HTML/CSS públicos explícitos en loopback;
se aborta el import externo de iconos heredado. POST se intercepta con texto neutro,
sin invocar controlador ni fingir una asignación guardada. Browser cerrado en `finally`.

## Evidencia observada del escritor

- RED antes de editar vista: markup exit1, `CHECKS 83 FAILURES 28`, stderr vacío.
  Faltaban CSS dedicado, contexto, refresh, alerta agregada y vacíos explícitos.
  Los contratos de payload existentes pasaban.
- RED navegador exit1: stdout vacío; stderr `AssertionError [ERR_ASSERTION]: manual refresh available`
  con stack. Chromium local efectivamente ejecutado, sin timeout ni retry por timeout.
- GREEN markup exit0: `CHECKS 83 FAILURES 0`, stderr vacío.
- Primera ejecución browser postimplementación: 17 PASS y exit1; stderr
  `AssertionError [ERR_ASSERTION]: native keyboard filter order` con stack.
  El date input nativo tiene segmentos internos; una corrección agrupada del harness
  comprueba Tab desde turno hacia submit, no supone un único foco para fecha.
- GREEN browser exit0: `CHECKS 20 FAILURES 0; DOM geometry only, no human visual approval`,
  stderr vacío. GET exacto, contexto/refresco, POST serializado con y sin force,
  disponibilidad intacta, cobertura sin falsa alerta, geometría 1280/360px al 100/200%
  (CSS zoom), controles visibles, orden/foco teclado. JavaScript deshabilitado.
- Ambos lints PHP exit0: `No syntax errors detected in` su archivo respectivo.
  `node --check tests/ui02-interaction.cjs` exit0 sin stdout/stderr.
- Preservación integrada en ambos runners: métodos/actions, CSRF y los tres hidden
  de contexto/espacio, opciones de disponibilidad, force omitido/1, escape y scripts.
  No código compartido de backend modificado; no diferencial Git ni suites históricas.

Presupuesto nuevo UI-02: intento inicial y 1/2 correcciones agrupadas consumidas,
solo del test de teclado. Sin reinicio de presupuestos históricos.
Sin temporales propios persistentes ni capturas. No se acredita inspección visual
humana, zoom nativo del navegador, login/index/auth real, DB, concurrencia o aceptación
integrada. Riesgo de revisión principal: conservar exactamente el contrato del
formulario compartido con el controlador real. Prototipo, modelos y controlador intactos.
