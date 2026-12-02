# Diagnóstico comparativo — cierre urgente acotado

**Resultado:** hay evidencia útil por alcance, no cierre integral de los siete pendientes. Corte solicitado `6566b1c`, fecha solicitada 2026-11-28; candidato de código `9b23af277053f729f0efef603b3b132a3e744d1d`, evidencia operativa `c6973d5` y reconciliación documental pendiente de commit. Última observación operativa 2026-11-28T22:19:17-03:00. Los resultados T1/T2 se atribuyen a sus fuentes y no se reejecutaron en T4.

## Antes → acción → después

| Urgente | Antes | Acción y estado nuevo |
| --- | --- | --- |
| 1. RBAC y datos | Exposición y matriz por comprobar | **Acotado:** render 3 y HTTP 29 PASS para ambos roles, con brechas abajo. [T1](urgent-defense-rbac.md). |
| 2. Escritorio | Contraste y modal por comprobar | **Acotado:** UI 38 y modal 14 PASS; controles muestreados, no inspección visual humana exhaustiva. [T2](urgent-defense-ui-pdf.md). |
| 3. Móvil Auxiliar | Recorrido por comprobar | **Acotado:** recorrido y controles clave incluidos en UI 38; no todos los controles o recorridos. [T2](urgent-defense-ui-pdf.md). |
| 4. Cinco PDF | Generación y paginado por comprobar | **Acotado:** 20 PASS; recibo/cocina/personal/auditoría/memoria 4/4/4/3/3 páginas; servicio y plantillas sintéticas, sin HTTP de controladores ni revisión manual de saltos. [T2](urgent-defense-ui-pdf.md). |
| 5. Operación | Parámetros, triggers, cron y modelos sin conciliación actual | **Bloqueado parcialmente:** 120/15/15 observados; scheduler registrado, último resultado 0; CLI aislada 3/3; Ollama online con tres modelos. Inventario instalado no visible. [T3](urgent-defense-operations.md). |
| 6. Suites | Evidencia histórica no atribuible al candidato actual | **Acotado:** T3 21 comandos numéricos, 902 comprobaciones o líneas PASS; más PHPStan exit 0 solo `models/WhatsAppContact.php`, 22 comandos en total. Sin sumar resultados históricos o PDF duplicados. [T3](urgent-defense-operations.md). |
| 7. Sincronización | 56/56 contradecía 33/20/3 | **Documentado con límites:** catálogo de 56, tablas anteriores históricas, sin certificar todos los CU; evidencia actual en este diagnóstico y backlog. El padre confirmó lectura completa y privacidad del JSON, parseo y 25/25/0 entradas históricas, y cuatro destinos relativos de evidencia; no se afirma validación exhaustiva de anclas. |

## Matriz de módulos — denominaciones del README

La presencia o prueba acotada no acredita aceptación integral de cada CU.

| Módulo | Alcance | Evidencia actual / límite |
| --- | --- | --- |
| M1 | Seguridad y acceso | RBAC 29, parámetros 120/15/15; cobertura incompleta. |
| M2 | Padrón y personal | Suites selectivas; no aceptación integral. |
| M3 | Disponibilidad y ausencias | Flujo móvil y pruebas aisladas; no aceptación integral. |
| M4 | Custodia y fichaje | Pruebas aisladas de custodia/jornadas; no operación integral. |
| M5 | Liquidación | Recibo sintético multipágina; sin revisión humana. |
| M6 | Salas y tutores | Pruebas aisladas; no aceptación institucional. |
| M7 | Encolado FIFO | Valor 120 observado y prueba aislada; sin conciliación de triggers. |
| M8 | Movimientos y legajo | Redacción de infantes acotada; legajo HTTP no ejercitado. |
| M9 | Asistencia y comedor | Recorrido móvil y pruebas de comedor aisladas. |
| M10 | Salud clínica 3FN | Dos POST clínicos denegados; no matriz clínica completa. |
| M11 | Pólizas institucionales | Parámetro 15 días observado; sin aceptación integral. |
| M12 | Alertas y Secretario IA | Cron aislado; Ollama detecta modelos, no generación real. |

## RBAC: rutas observadas, no matriz exhaustiva

En fixture SQLite con login real, Auxiliar obtuvo GET 200 en `/`, `/asistencia`, `/disponibilidad`, `/ausencias`, `/salud-preventiva`, `/infantes`, `/cambiar-contrasena`; GET 403 en `/configuracion`, `/auditoria`, `/personal`, `/liquidacion`, `/seguros`, `/memoria-anual`, `/comedor`, `/infantes/editar`; POST 403 en `/infantes/medica/basica` y `/infantes/medica/componente`. Directora conservó detalles de tutor en `/infantes`; su previsualización Auxiliar los ocultó y rechazó esos dos POST. La prueba también verificó vista pública sin cambio tras rechazos. Son 29 checks en total, no 29 rutas. No se ejercitaron legajo ni POST `/infantes/editar`, ni snapshots completos de almacenamiento y contadores. El tratamiento de `SuperAdmin` y Directora con otro rol en la fuente del dossier queda como seguimiento informativo. [Detalle](urgent-defense-rbac.md).

## Operación y pendientes reales

`SHOW TRIGGERS` e información de esquema devolvieron cero visibles; esto no demuestra ausencia física ni 18 activos. Las 14 declaraciones del schema y 15 nombres únicos con migraciones están en [inventario estático](urgent-defense-operations.md); un lector de metadatos autorizado debe conciliar instalaciones sin ampliar permisos de la aplicación. Las constantes 72 y 45 son respaldos legados, no los valores observados. Scheduler registrado no prueba ejecución productiva en esta unidad; Ollama detectó `qwen2.5:7b`, `llama3.1:8b`, `llama3.2:3b` sin generar texto.

Quedan inventario externo de triggers; revisión manual de saltos PDF y aceptación institucional; advertencias de portabilidad de Chromium y limpieza de tests; brechas RBAC arriba; responsive secundario de Directora y preparación de demo oral. No son únicamente responsive/demo. En ese corte se consideraban diferidos OTP de terminal y entrega SMTP institucional; el [estado posterior](kiosk-temporary-pin.md) documenta el PIN temporal y sus límites de prueba. Los demás diferidos de ese corte incluyen enlaces persistentes, dictado, galería EXIF, multi-proveedor y cola IA. No se ejecutó `tests/http.php` ni se escribieron datos reales.
