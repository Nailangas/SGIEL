# T22 · UI-01 productiva — evidencia del escritor

> **Actualización:** los estados y flujos de este registro corresponden a su corte histórico. Para el PIN de terminal y correo actuales, consulte [evidencia vigente](kiosk-temporary-pin.md) y [configuración](../email-integration.md).

## Alcance y decisión visual

S22/S40–S42/S46: terminal existente, sin menú administrativo ni rediseño del prototipo.
Se conservan el POST nativo `/fichaje`, DNI de 1–15 dígitos, PIN secreto de 4 y
un único botón Entrada / Salida. El servidor decide la marca y su mensaje PRG;
no hay fetch, arrays de personas, elección cliente de entrada/salida ni éxito inventado.
`public/prototipo.html` y navegación Wireframes permanecen intactos.

Composición de dos columnas que se apila en móvil: guía/reloj institucional verde
bosque, identificación y teclado táctil. CSS autónomo reutiliza paleta, radios y
sombra de `public/style.css` sin cargar su import CDN. Sin nuevas dependencias.
El teclado usa botones reales, selección de campo, límites y borrado; permanece
oculto sin JS y los campos nativos siguen editables. Controles de al menos 48px,
foco visible y reducción de movimiento. No se muestran estados de conectividad
ni datos de colaboradores que el servidor no haya proporcionado.

Solo el mensaje de éxito del servidor genera dialog: ENTRADA verde, SALIDA ámbar,
título/mensaje escapados. JS abre modal nativo, mueve foco y agenda un único
`setTimeout(reset, 3000)`: cierra, elimina confirmación, limpia ambos campos y
refocaliza DNI. Escape no adelanta el reinicio; pagehide limpia temporizadores y
credenciales; pageshow BFCache reinicia de forma segura. El envío normal no se
intercepta; bloqueo de submit repetido no deshabilita los campos enviados.
Sin JS, confirmación visible y enlace al formulario, sin prometer reset automático.
Errores de vista conservados y escapados; 409/422 del controlador siguen siendo
respuestas planas, no se convierten en modal ni en éxitos.

## Pruebas nuevas y resultados observados

- RED antes de fuentes: `php tests/ui01-markup.php`, exit1, 42 checks/13 FAIL.
  11 fallos de UI esperados (script/modal/live/color/error); dos fallos adicionales
  del harness por headers ya enviados, con warnings, no defectos productivos.
  Corrección agrupada 1/2: buffer de salida en el runner para comprobar HTTP sin
  enviar headers prematuramente. Presupuestos históricos intactos.
- GREEN/PRESERVE: mismo comando exit0, `CHECKS 42 FAILURES 0`, stderr vacío.
  Renderiza vista real con ENTRADA/SALIDA/error sintéticos, sin bootstrap ni DB.
  Prueba POST, restricciones, PIN, único submit, escape, ausencia de credenciales,
  modal solo éxito y contratos 409/422 exactos del controlador real usando
  colaboradores de prueba. No prueba transacciones, token ni autenticación real.
- Historia corregida: `node tests/ui01-interaction.cjs` salió exit2 antes y después
  de fuentes, stdout vacío y stderr `UNAVAILABLE: no Playwright Chromium in project browser storage; no external browser lookup or installation.`
  Ese diagnóstico de indisponibilidad fue incorrecto: el runner omitía el default
  `PLAYWRIGHT_BROWSERS_PATH` que ya usa `tests/browser.cjs`. El navegador sí estaba
  disponible en `storage/playwright-browsers` (hallazgo independiente comunicado
  por el padre, mwispk92-18-7dcn). No se requerían permisos externos ni instalación.
- Independiente comunicado: una ejecución con entorno de proyecto pasó 15 checks
  (incluidos 2999/3000, foco y teclado), luego falló la aserción de exactamente un
  POST. No se presenta esa ejecución como resultado propio del escritor.
- Corrección agrupada FINAL 2/2: default de almacenamiento de proyecto antes de
  require Playwright y espera de navegación/respuesta POST armada ANTES del doble
  submit. `waitForLoadState('load')` podía terminar sobre el documento anterior,
  antes de que el route observara la petición; no era prueba de fallo del guard.
  Se conservó íntegro el guard productivo y la aserción `posts === 1`, cuyo contador
  observa peticiones en el límite de routing, no estado interno de la UI.
- Única ejecución corregida del escritor: `node tests/ui01-interaction.cjs`, exit0,
  `CHECKS 21 FAILURES 0`, stderr vacío. Chromium real ejecutó vista PHP y JS/CSS
  productivos con respuestas sintéticas loopback: modal/foco ENTRADA y SALIDA,
  abierto a 2999 y cerrado/confirmación borrada a 3000, ambos campos limpios y DNI
  refocalizado, teclado/límite/borrado, exactamente un POST observado tras doble
  submit, geometría sin overflow y targets >=44px en 360/1280, formulario válido
  nativo con JS desactivado. No certifica POST sin JS ni seguridad de producción.
  Sin herramienta background en esta sesión: corrida foreground acotada a 30s,
  finalizó exit0, sin retry. Browser cerrado en finally, sin scratch propio retenido.
- Preservación posterior: `php tests/ui01-markup.php`, exit0, 42 PASS/0 FAIL,
  stderr vacío. No se ejecutaron suites históricas.

La evidencia anterior es de navegador headless real y DOM/geometría, no revisión
visual humana. No hay screenshots ni aceptación visual de composición acreditada.
No instalaciones, red externa, base real ni cambios backend/token/auth.

## Comandos de verificación

```text
php tests/ui01-markup.php
node tests/ui01-interaction.cjs
php -l views/kiosk/index.php
php -l tests/ui01-markup.php
node --check public/kiosk-ui.js
node --check tests/ui01-interaction.cjs
git diff --check
```

## Límites de entrega

Comportamiento de navegador y temporizador determinista verificados; aceptación
visual humana pendiente. Presupuesto de correcciones UI 2/2 agotado, sin más fixes
o retries autorizados. S41 conserva esa brecha visual; no se declara cierre global.
No reejecutar suites históricas ni inferir aceptación de BM-011/BM-030/MVP.
Formulario público de seguridad compartida aunque backend/token/auth no cambiaron:
la prueba sintética no certifica index/login, transporte, persistencia o concurrencia.
Padre conserva revisión independiente, tracker/maestro, commits y entrega.
Unidad ~400 líneas: pruebas, implementación y evidencia se mantienen juntas;
ningún archivo ajeno ni scratch/NUL preexistentes se modificó.
