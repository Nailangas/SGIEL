# Evidencia UI-03 — Asistencia Móvil (`views/attendance/index.php`)

## Alcance verificado
- Vista responsiva de asistencia (`views/attendance/index.php`) con hoja de estilos dedicada (`public/attendance-ui.css`), servida también en `$allowedStatic` de `index.php`.
- Preservación de selección sala/turno, custodia, estados de presentismo, prevención y retiros sin alterar modelos, controladores ni rutas.

## Verificación automatizada
- Fixture aislada: `tests/fixtures/attendance-mobile-ui.php`
- Runner de navegador (Playwright Chromium): `node tests/attendance-mobile-ui-browser.cjs`
- Resultado observado: **9/9 escenarios PASS** (`covered`, `uncovered`, `readonly` en viewports `320`, `375` y `768` CSS px), sin desbordamiento horizontal, con controles táctiles accesibles, foco visible y preservación de contratos.
