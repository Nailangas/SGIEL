# Corte de calendario de personal (T2, S2)

## Contexto de revisión
- Las píldoras de día filtran por `dia` y conservan los filtros existentes. Tabla y ficha reutilizan el mismo renderizador de cinco píldoras; sin disponibilidad se mantiene `No cargada`.
- La ficha muestra usuario web y ofrece restablecimiento solo a roles elegibles. En filas activas hay exactamente tres controles; los iconos de edición y baja miden 34 × 34 px. Las guardas previas ocultan edición y baja en filas inactivas.

## Evidencia previa y límites
- `php tests/personnel-calendar-ui.php`: 18/18; `node tests/personnel-calendar-browser.cjs`: navegador en tres temas, incluyendo tamaño de iconos, filtros y ficha. Resultados previamente registrados, no reejecutados en esta unidad documental.
- Fixture sintético: no acredita autenticación completa ni aceptación integral. T2/S2 sigue parcial; sin verificador independiente disponible ni reintento.
