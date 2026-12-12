# Variantes de guía del Redactor Asistente

La prueba aislada `tests/consultant-assistant.php` llama a la interfaz pública `ConsultantAssistant::answer` con cada pregunta y una intención de guía simulada que contiene el mismo tema:

- `cómo uso el Redactor Asistente`
- `quiero utilizar Redactor Asistente`
- `puedo usar Redactor Asistente`

Para cada variante comprueba respuesta exitosa, el título «Selección de Período y Plantilla Legal», la fuente exacta «Manual de usuario: 2.7 Menú 6. Alertas e IA (M11–M12)» y la ausencia de PIN y Contingencias. Conserva también la comprobación anterior de ausencia de «Solicitar y usar el PIN temporal».

El fixture usa SQLite en memoria, reloj fijo y transporte de modelo simulado. No verifica Ollama real, servicios reales ni interpretación de lenguaje por un modelo; la intención simulada se proporciona explícitamente para cada pregunta.
