# T8 — evidencia responsive parcial

S3/S4: hipótesis nueva de geometría del layout compartido completo con tres vistas reales renderizadas con datos sintéticos, sin controladores ni base. Una ejecución `node tests/responsive-view-contract.cjs`: Chromium 158.0.8127.18, 989 comprobaciones, 9 fallos, salida 1. Sin correcciones ni repetición. No se ejecutaron UI-01/UI-02 históricos.

Recursos observados: `public/style.css`, `public/operational-overview.css`, Font Awesome CSS y fuentes solid/regular woff2, Tailwind local, `public/theme.js` y, en ausencias, select-arrow-light.svg. Sin fallos inesperados de recursos. `public/sgiel-ui.js` bloqueado intencionalmente por T3 no certificado: modal e interacciones de navegación dependientes quedan no disponibles; no se afirma equivalencia geométrica con ese script. Sin red externa. Zoom nativo 200% NO DISPONIBLE, sin sustituto CSS.

## Raíz y formularios (viewport × 900)

| Vista y estado sintético | 320: raíz/body | 768: raíz/body | 1440: raíz/body |
|---|---:|---:|---:|
| settings lleno | 447/447 fallo | 848/848 fallo | 1440/1440 |
| settings vacío | 447/447 fallo | 848/848 fallo | 1440/1440 |
| spaces lleno | 375/375 fallo | 768/768 | 1440/1440 |
| spaces vacío | 375/375 fallo | 768/768 | 1440/1440 |
| absences lleno | 375/375 fallo | 768/768 | 1440/1440 |
| absences vacío | 375/375 fallo | 768/768 | 1440/1440 |

Son 18 mediciones raíz, no 56 aprobaciones. En settings 320 diez o más campos miden aproximadamente x=41..321 con bordes 1px; el umbral admite 1px, pero el documento desborda. En ausencias 320 los campos medidos quedan x=45..275, bordes 1px salvo checkbox; el documento igualmente desborda. Las tablas registraron envoltorio sin tabindex; no se demostró desplazamiento horizontal por teclado. La inspección de tablas no prueba accesibilidad. `observacion` en ausencias lleno 768 quedó y=879..924 en viewport de 900 durante Tab, fallo; varios controles registran outline `none` y sombra transparente, sin demostrar foco visual. Se registraron estilos computados, no una verificación visual completa; no se certifica foco. Las plantillas de salas son modales ocultos y no se abrieron.

La muestra de settings vacío conserva defaults de plantilla y modelo sintético; no representa configuración real vacía. El recorrido tiene tope 65 tabs y puede repetir controles al llegar al final; no se afirma cobertura completa. Los límites de borde se midieron geométricamente y por estilo, no mediante inspección de píxeles ni oclusión. Sin conclusión causal de los desbordes.

## Corrección posterior confirmada — UNVERIFIED

La corrección local `local3gridcorrection` quedó en el commit `b525c83`, sin verificación funcional. En `views/settings/index.php` se sustituyeron únicamente las tres declaraciones `repeat(auto-fit, minmax(280px, 1fr))` por `repeat(auto-fit, minmax(min(100%, 280px), 1fr))`. Esto elimina el mínimo estructural fijo de 280px cuando el ancho disponible es menor, conservándolo hasta ese ancho; no demuestra la causa ni la resolución de los desbordes 447/848. Sin nueva ejecución de navegador, render ni suite responsive; GREEN funcional no observado. Los 9 fallos históricos y sus límites permanecen vigentes para los bytes anteriores; T8 no está cerrada.

## Diagnóstico estático posterior de salas y ausencias

El explorador `mwxrvuq4` informó solo inspección estática: los desbordes de raíz 375 px a viewport 320 en salas y ausencias mantienen causa desconocida. Las tablas ya tienen `overflow: auto`; en salas, grids de 210/170 px están dentro de plantillas de modal ocultas que no se abrieron. El grid de 220 px de ausencias es una posibilidad, no una causa total demostrada. No se justifica una corrección global a ciegas ni se ejecutó navegador, prueba o repetición.

## Diagnóstico aislado adicional 320

Una preparación y una ejecución del nuevo `tests/diagnose-responsive-320.cjs` terminaron exit 0; Chromium del proyecto, viewport 320×900, fixtures llenos de salas y ausencias: raíz y body 375 px en ambos. Render PHP sintético, sin bootstrap ni base; scripts de aplicación y modal no ejecutados, Tailwind local sí. En ausencias, la salida observada mostró `main` con rectángulo 313.59375 px, ancho computado 313.594 px, min-width 0, padding 20px 16px 28px y border-box; body tiene rectángulo de 320 px y scrollWidth 375. Desbordes en tablas con overflow auto y texto de footer recortado no prueban la causa de raíz. Causa total desconocida; no se cambió CSS ni se certifica T8.

Los artefactos anteriores se escribieron en temporales del proceso, pero el parent informó que ya no los encuentra; no se afirma su disponibilidad actual. Lint PHP y versión tuvieron exit 0. El intento previo de copiar el repositorio completo agotó el tiempo y no produjo mediciones válidas. Por error propio de ejecución, los canales del navegador no se conservaron separados; no es un defecto de producto. El runner fue endurecido para guardar futuros artefactos y canales bajo `odd/scratch/verification-artifacts/responsive-320/`, con manifest; este cambio no se verificó en runtime. No repetir la ejecución autorizada: el límite original de un intento permanece.

## Episodio causal aislado 320

Una preparación y una ejecución nuevas autorizadas, exit 0; Chromium 158.0.8127.18, páginas sintéticas llenas, 320×900. En ambas, raíz/body 375 px. Único candidato exterior no recortado: `html:nth-of-type(1) > body:nth-of-type(1) > div:nth-of-type(2)` (`.header-nav-shell`), rectángulo/ancho computado 320 px, min-width auto, padding 0, border-box, overflow-x visible, scrollWidth 375 y clientWidth 320; sus pseudoelementos tienen content none. Al pausar animaciones la raíz siguió en 375; al aplicar temporalmente `display:none` a ese contenedor bajó a 320 y, al restaurarlo y reanudar animaciones, volvió a 375 en ambas vistas. La perturbación también oculta íntegramente encabezado y navegación: localiza la contribución al subárbol, no identifica el descendiente ni justifica ocultarlo como corrección. No se alteró CSS de producto ni se probó una solución; causa específica y corrección siguen pendientes de revisión.

Artefactos de ejecución: `odd/scratch/verification-artifacts/responsive-320/run-IlwevK/` (JSON completo, capturas, logs separados y manifest exit 0); preparación `odd/scratch/verification-artifacts/responsive-320/run-da98Fg/`. El fixture incluye encabezado dinámico con roles sintéticos distintos; no se omitió. Tablas conservadas sin cambios, modal y UI JS no ejecutados. No se repitió suite anterior ni se probó zoom.

## Contrafactual específico del nombre

Una ejecución autorizada adicional, Chromium 158.0.8127.18, salas y ausencias llenas a 320×900: `.user-role-capsule__name` (`views/layout/header.php:100`) inicialmente mide 340.0625 px, x=34.578125..374.640625, white-space nowrap; su padre mide 269.625 px y scrollWidth 350. El nowrap del padre está en `public/style.css:1240-1253`; la regla del nombre en 1267 y la adaptación móvil del padre en 1501-1510. Solo se aplicó temporalmente `white-space: normal !important` al nombre: raíz 375→320→375 al restaurar en ambas páginas; nombre candidato 246.84375 px, dos rectángulos de texto visibles dentro del viewport, mismo texto, padre 269.625 px y scrollWidth 268. El padre creció de 81 a 100.1875 px de alto. Anchos/scrollWidth observados de navegación (320/320) y tabla (salas 229.59375/1651; ausencias 229.59375/1123) no cambiaron; no se afirma prueba interactiva ni ausencia de otros efectos.

Evidencia `odd/scratch/verification-artifacts/responsive-320/run-XGxwRZ/`: manifest y etapas exit 0, stderr navegador vacío, JSON y capturas. Propuesta para revisión, no cambio aplicado: evaluar `white-space: normal` limitado a `.user-role-capsule__name` en la regla móvil; el experimento usó `!important`, por lo que la cascada de una regla final aún requiere comprobación. CSS compartido Risk 3 y presupuesto de fuente previo no reabierto; parent decide ruta y verificación independiente.

## Nueva unidad acotada — causa previa a implementación

El contrafactual anterior identifica el nombre largo con nowrap heredado como contribuyente al ancho raíz 375 en ambos fixtures a 320; normalizar únicamente su espacio redujo la raíz a 320 y restaurar devolvió 375. Se autoriza una unidad móvil nueva con prueba propia; no reinicia la corrección de settings ni cierra T8. CSS compartido Risk 3 requiere verificación independiente.

## Unidad móvil del nombre — evidencia local

`node --check tests/header-name-reflow-contract.cjs` exit 0. RED `node tests/header-name-reflow-contract.cjs before`: exit 1, 6/12 fallos esperados (raíz, límites y texto en dos vistas); lint y ambos renders exit 0. Se añadió únicamente `white-space: normal` al nombre en el media max-width 640 de `public/style.css`. GREEN `node tests/header-name-reflow-contract.cjs after`: exit 0, 12/12, stderr navegador vacío; raíz y texto a 320, geometría de navegación y tablas, nowrap a 768/1280 para ambas vistas. Artefactos, logs separados y capturas before/after: `odd/scratch/verification-artifacts/header-reflow/before-xu9LYC/` y `odd/scratch/verification-artifacts/header-reflow/after-pGnqcC/`. Datos sintéticos, sin UI JS ni modal; preservación limitada a las observaciones declaradas. Risk 3: verificación independiente y disposición del parent pendientes; no cierra T8 ni invalida los nueve fallos históricos.

## Inventario estático (55 rutas; no implica verificación visual)

La lista corresponde al inventario rastreado T5 cotejado con `git ls-files`; únicamente las tres vistas indicadas se midieron bajo las limitaciones anteriores. Todo lo demás permanece pendiente, incluidos los parciales del layout.

| Vista | Estado T8 |
|---|---|
| views/absences/form.php | medición parcial, fallos |
| views/absences/review.php | pendiente |
| views/alerts/expired-medicals.php | pendiente |
| views/alerts/index.php | pendiente |
| views/alerts/room-attendance-omissions.php | pendiente |
| views/assignments/index.php | pendiente |
| views/attendance/index.php | pendiente |
| views/audit/index.php | pendiente |
| views/audit/pdf.php | pendiente |
| views/auth/change_password.php | pendiente |
| views/auth/login.php | pendiente |
| views/auth/password_recovery.php | pendiente |
| views/auth/password_recovery_reset.php | pendiente |
| views/availability/index.php | pendiente |
| views/dashboard/auxiliary.php | pendiente |
| views/dashboard/index.php | pendiente |
| views/infants/archive.php | pendiente |
| views/infants/batch.php | pendiente |
| views/infants/create.php | pendiente |
| views/infants/custody.php | pendiente |
| views/infants/dossier.php | pendiente |
| views/infants/edit.php | pendiente |
| views/infants/index.php | pendiente |
| views/infants/matriculate.php | pendiente |
| views/infants/observations.php | pendiente |
| views/infants/waitlist.php | pendiente |
| views/insurance/edit.php | pendiente |
| views/insurance/index.php | pendiente |
| views/jornadas/inconclusas.php | pendiente |
| views/kiosk/index.php | pendiente |
| views/kiosk/status.php | pendiente |
| views/kiosk/terminal.php | pendiente |
| views/kitchen/index.php | pendiente |
| views/kitchen/pdf.php | pendiente |
| views/layout/footer.php | parcial compartido, no certificado |
| views/layout/header.php | parcial compartido, no certificado |
| views/layout/modal.php | pendiente T3 |
| views/layout/nav.php | parcial compartido, interacciones pendientes |
| views/layout/particles.php | parcial compartido, no certificado |
| views/liquidation/index.php | pendiente |
| views/liquidation/receipt.php | pendiente |
| views/medical/index.php | pendiente |
| views/medical/preventive-list.php | pendiente |
| views/personnel/create.php | pendiente |
| views/personnel/deactivate.php | pendiente |
| views/personnel/edit.php | pendiente |
| views/personnel/index.php | pendiente |
| views/personnel/pdf_list.php | pendiente |
| views/personnel/pin.php | pendiente |
| views/personnel/reset_web.php | pendiente |
| views/reports/annual.php | pendiente |
| views/settings/index.php | medición parcial, fallos |
| views/spaces/create.php | medición parcial, fallos |
| views/tutors/create.php | pendiente |
| views/tutors/edit.php | pendiente |
