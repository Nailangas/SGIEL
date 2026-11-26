# Historial de seguros: teclado (T2, done_keyboard_scoped)

Base `1f56c59`; datos sintéticos, plantilla y estilos reales; sin aplicación HTTP ni base real. Chromium 158.0.8127.18 desde `storage/playwright-browsers`, Playwright instalado. Se interceptaron solicitudes; no se accedió a red externa. El control posterior es sintético.

Preflight `chromium.executablePath()` y `existsSync`: la ruta predeterminada de ambos paquetes no existía; con `PLAYWRIGHT_BROWSERS_PATH=storage/playwright-browsers`, ambos apuntaban a `chromium-1254/chrome-win64/chrome.exe`, existente. El primer intento del harness falló al buscar el headless shell predeterminado por configuración tardía; se corrigió el ejecutable y no se instaló nada.

Baseline: `node tests/insurance-history-keyboard-contract.cjs`, salida 4/10, seis fallos de región. En 320 y 768, para zoom CSS 1 y 2, el wrapper no fue alcanzado con Tab y no se midió overflow en ese wrapper. En 1440, a ambos zooms, Chromium lo enfocó nativamente, mostró outline y desplazó 0→40 y 0→20 respectivamente; carecía de rol, nombre e indicación. No se atribuye ausencia de foco universal al navegador.

Tras el cambio: mismo comando, 10/10. En 320, 768 y 1440, con zoom CSS computado 1 y 2, Tab alcanzó la región nombrada y descrita, outline sólido 3 px, y llegó al control posterior. Solo hubo overflow del wrapper en 1440: ArrowRight desplazó 0→40 a zoom 1 y 0→20 a zoom 2. Los cuatro controles de render comprobaron acción, CSRF, revisión, tabla, versiones y escape en edición y renovación.

PRESERVE sin navegador: `node tests/insurance-history-keyboard-contract.cjs --render-only --baseline C:/Users/naila/AppData/Local/Temp/gpk1KZjv/sgiel-insurance-baseline-Pva0AX.php` terminó con exit 0 y 3/3: edición y renovación con historial, edición sin historial. El archivo baseline fue suministrado por el parent desde `1f56c59`; la prueba no lee Git. Se compara el HTML completo renderizado, eliminando exclusivamente la indicación y atributos agregados. La fixture usa el directorio original para resolver el layout en ambos renders; contenido, formularios, CSRF, acciones y JSON renderizado quedan incluidos en la comparación.

Spot-check del parent, job 5: exit 0, Chromium 158; 10/10 comprobaciones de teclado y 3/3 de render integral contra el baseline. Evaluación nativa no disponible: estado ODD preexistente desconocido, no aprobación; cambio local de bajo riesgo, sin verifier independiente requerido. Commit pendiente del parent.

El cierre es únicamente `done_keyboard_scoped`. Zoom CSS 2 no es zoom nativo 200%; este último no fue verificado y queda para T8. El overflow medido del wrapper fue cero en 320 y 768; no se afirma corrección de geometría exterior al wrapper.
