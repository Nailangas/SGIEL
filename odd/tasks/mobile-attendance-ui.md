# UI-03 — asistencia móvil

Preparación acotada de T24 para la presentación existente de asistencia; [especificación y orden del padre](functional-completion.md). No es un backlog paralelo ni autoriza implementación por sí sola.

## Specs

S1. Requisito humano literal registrado en S40 del padre: «excelente si, Orden: UI-01 → UI-02 → UI-03 móvil → acceso
 autenticado por Deep Link. y luego la Maquetas PDF A4 (PDF-01 y PDF-02):

Objetivo: Implementar la renderización formal en formato A4 vertical de los dos documentos oficiales del sistema:

PDF-01 (Recibo Interno de Liquidación Semanal): Con membrete de la fundación, desglose diario de horas y la tarifa horaria congelada.

PDF-02 (Memoria Anual Institucional Foliada): Con las tablas de métricas anónimas y el sello de validación por supervisión humana (Human-in-the-loop).»

## Tasks

T1 | S1; padre S40,S43,S46 | Implementación, pruebas y documentación UI-03 | Estado: in_progress_partial — browser sintético 9 escenarios PASS, cobertura de contratos y verificación independiente pendientes | Commit: pendiente del padre.

Superficies candidatas futuras exactas, sujetas a autorización del padre y a verificar que no existan conflictos: `views/attendance/index.php`; opcional NUEVO `public/attendance-ui.css` exclusivamente de alcance de vista, si no basta CSS propio inline; NUEVO `tests/fixtures/attendance-mobile-ui.php`; NUEVO `tests/attendance-mobile-ui-browser.cjs`; NUEVO `docs/evidencias/attendance-mobile-ui.md`. No editar el CSS global ni helpers compartidos. Si se necesita otra superficie, STOP y elevarla al padre. Este documento no autoriza escritura de fuentes ni pruebas.

Aceptación técnica del padre, no cita humana adicional: presentación de la asistencia existente en 320, 375 y 768 CSS px sin desbordamiento horizontal de página; estados reales existentes, controles táctiles de aproximadamente 44×44 CSS px cuando sea posible, foco visible y etiquetas accesibles. Preservar privacidad y convenciones de UI-02 aprobada, sin inventar estados de producto ni ocultar datos necesarios. Conservar selección sala/turno, custodia, estados y prevención existentes, así como contratos visibles y acciones existentes; sin nuevos flujos, permisos, modelos, controladores o rutas. Mantener literalmente la prohibición del padre S43: «no rehacer proveniencia ni convertir guardar asistencia en emisión automática de comedor por una leyenda del wireframe».

Pruebas futuras por interfaz pública con fixture sintética y browser para estados reales y preservación; evidencia separada de ejecución y visual efectiva. El padre delimita previamente comandos seguros y validación, revisión y commit; no prometer prueba visual antes de ejecutar navegador. T25 espera verificación de T24; no adelantar implementación Deep Link.

## Log

- Continuación UI-03: implementación y fixture ya presentes en el árbol antes de esta sesión; no se atribuye RED inicial a ellas. El runner sintético no escribe capturas fuera de las superficies permitidas. `node tests/attendance-mobile-ui-browser.cjs`: fallo real en alerta médica a 320 px (340 > 276 px); tras permitir ajuste de la badge, exit 0, 9 escenarios PASS para cubierta, descubierta y consulta en 320/375/768. No se realizó evaluación visual ni prueba con datos reales. Quedan pendientes cobertura completa de acciones/estados, diferencial de preservación y verificación independiente; T24 no está completada.

- Proveniencia: cita humana original en padre S40, reproducida sin cambios en S1; S43 describe «UI-03 móvil de asistencia, mandato sala/turno, estados y prevención con privacidad» y fija la prohibición anterior como delimitación del padre, no como cita humana nueva. S40 ordena UI-01 → UI-02 → UI-03 → Deep Link; T23 figura verificada. T24 estuvo pausada por prioridad T28, no cancelada.
- Decisión T25 resuelta según el padre: navegación autenticada al destino separada de UI-03, documentada en [su tarea hija](authenticated-destination-navigation.md); implementación sigue esperando T24 verificada.
- Antecedentes: el tracker no registra un límite histórico específico de intentos o correcciones para T24; no se agrega uno arbitrario ni se reinician límites de otras unidades.
- Delimitación documental: vista actual con selección de turno/sala, tabla y estados de custodia, asistencia, prevención y retiros; `public/style.css` contiene estilos compartidos y `tests/room-custody-ui-browser.cjs` ejemplifica fixture y comprobaciones de foco y responsive. No se ejecutó browser. Sondeo local de existencia: paquete `@playwright/test` resoluble y `storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe` existente; existencia no demuestra lanzamiento o funcionamiento.
