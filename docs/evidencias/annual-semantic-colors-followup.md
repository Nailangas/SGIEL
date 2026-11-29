# Seguimiento de colores semánticos anuales

F4, S1/S2. La clase existente `annual-warning` se reutiliza para el aviso de fallback; la regla existente ya alcanza ambos selectores oscuros y tiene especificidad suficiente, sin añadir CSS. Se conserva el estrechamiento previo de clases semánticas. El botón de descarte ya usa `btn-danger` y mantiene texto rojo en ambas variantes.

RED en navegador: `body.dark-mode [style*="background: #fff"]` (`public/style.css:2455`) coincide con el `background: #fffbeb` en línea por prefijo y aplica fondo `#171424` y texto `#F1F5F9` con `!important`. `getComputedStyle` observó `rgb(241, 245, 249)` / `rgb(23, 20, 36)`, no el ámbar previsto. Las reglas coincidentes se registraron mediante CSSOM. La regla anual con ID supera esa especificidad.

GREEN: `node tests/annual-preview-visual-browser.cjs`: 12 combinaciones, 8 controles semánticos oscuros y 4 modales; contrato PHP 6/6; sintaxis de la vista sin errores. El test ajusta la expectativa de la insignia de cabecera a blanco, su color heredado real tras quitar la clase semántica amplia; no cambia las aserciones semánticas de estado o descarte. Sin base productiva ni migraciones. No se determinó la causa del incidente original ni se verificó PDF productivo.
