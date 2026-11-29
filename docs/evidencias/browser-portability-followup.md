# Portabilidad del navegador — F4 (S1/S2)

Los cuatro runners reutilizan `tests/helpers/browser-launch.cjs`: ruta explícita existente, caché Windows del repositorio si existe, o valores predeterminados de Playwright. Una ruta explícita inexistente produce un error con indicación de corregirla o quitarla. No se instala ni descarga un navegador.

## Evidencia

- RED: `node tests/browser-launch-contract.cjs` terminó con código 1 (`MODULE_NOT_FOUND` del helper aún inexistente).
- GREEN: `node tests/browser-launch-contract.cjs` terminó con código 0; cuatro escenarios simulados: explícita, explícita inexistente, caché y fallback administrado.
- `node tests/annual-preview-visual-browser.cjs`: código 0, 12 combinaciones y 4 modales aprobados.
- `node tests/infant-batch-navigation.cjs`: código 0, 1 comprobación aprobada, 0 fallos.
- `node tests/personnel-calendar-browser.cjs`: código 0, 3 temas aprobados.
- `node tests/personnel-web-ui.cjs`: código 0, comportamiento de credenciales aprobado.

Los cuatro runners usaron el navegador instalado en la caché del repositorio; el fallback administrado solo se probó con simulación del sistema de archivos, no con un navegador real en otra plataforma. No se cambió UI ni CSS. La revisión semántica y de contraste anual queda pendiente; F4 es parcial.
