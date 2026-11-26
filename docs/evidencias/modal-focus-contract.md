# Modal global: evidencia parcial

Fixture sintético sin base ni red: `tests/fixtures/modal-focus.php` incluye la vista real y carga `public/sgiel-ui.js`; Playwright intercepta solicitudes y sirve CSS local. Chromium 158.0.8127.18.

Antes del cambio, `node tests/modal-focus-contract.cjs` terminó con código 1: 14 comprobaciones, 8 fallidas, incluidos Shift+Tab desde el diálogo y Tab desde el último control. Tras el cambio mínimo y una corrección para visibilidad durante la transición, terminó con código 0: 14 comprobaciones, 0 fallidas.

PRESERVE: `node tests/modal-focus-contract.cjs --preserve-only --baseline C:/Users/naila/AppData/Local/Temp/gpk1KZjv/sgiel-modal-baseline-obwHki.js` terminó código 1, 9/10: los nueve contrastes de salida entre base y candidato coinciden para los scripts inline reales de terminal e historial de seguros, API PDF, API modal sintética, Escape, backdrop y botón; la aserción compuesta de validez falló sin identificar cuál condición. Los scripts se extraen íntegros de las vistas y se ejecutan con DOM sintético y red bloqueada, no se renderizan vistas completas ni se envían formularios. Falta diagnosticar la aserción y demostrar resultados significativos antes de afirmar PRESERVE. La revisión independiente Risk 3 y verificación del parent permanecen pendientes.

La transición se desactiva temporalmente porque la visibilidad inicial de CSS impidió enfocar el diálogo en el RED; esta solución también omite la animación de apertura y borra un valor inline anterior de transición. No se ha demostrado preservación de animación ni de ese valor; requiere revisión del parent. No se afirma cierre de T3.
