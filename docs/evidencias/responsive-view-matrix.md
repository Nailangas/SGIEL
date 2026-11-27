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
