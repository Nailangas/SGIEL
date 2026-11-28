# Paquete versionado de diagramas SGIEL

Versión documental: **1.1 (corte actualizado 2026-11-27)**. Colores institucionales: Ginura Green `#1E4D2B` y Velvet Purple `#4A235A`.

Este paquete conserva el corte público del catálogo canónico de 56 CU, no un inventario generado del árbol actual; el DER incorpora el delta declarado hasta `033`. Estado y evidencia de la alineación estructural en [BM-035](../backlog-maestro.md#bm-035); la aceptación visual sigue pendiente. No certifica ejecución, despliegue, scheduler, SMTP, Ollama ni aceptación integral. El DER es **DDL declarado/no live**: representa las **38 tablas físicas y 49 restricciones FK nombradas** del `database/schema.sql` acumulado por las migraciones declaradas `001`–`033` (incluyendo `password_recovery_*`, `annual_report_reopenings`, `retiro_infante` y `retiro_evento`), más la vista `certificado_apto_fisico` y 18 triggers. Esta validación no acredita por sí sola despliegue en entornos externos.

## Inventario y correspondencia

| Salida | Fuente editable | Draw.io editable | Autoridad / regla |
| --- | --- | --- | --- |
| Catálogo general (56 CU) | [casos-uso-general.puml](src/casos-uso-general.puml) | [casos-uso-general.drawio](drawio/casos-uso-general.drawio) | Nombres, módulo y estados exactos de `docs/backlog-maestro.md#catalogo--cobertura-completa-de-56-cu`; cada CU01–CU56 aparece una vez. |
| M1–M6 | [src/](src/) (`M1-`…`M6-`) | [drawio/](drawio/) (`M1-`…`M6-`) | Partición canónica 7/12/15/8/3/11; unión = 56 sin duplicados. Actores se contrastan con `config/routes.php` y políticas/código público; «Tutor» y «Tarea programada» marcan fronteras externas del flujo. |
| Arquitectura MVC/contenedores | [arquitectura.mmd](src/arquitectura.mmd) | [arquitectura.drawio](drawio/arquitectura.drawio) | `index.php`, `config/routes.php`, `controllers/`, `models/`, `views/`, `middleware/AuthMiddleware.php`, `services/PdfService.php`, `models/CronAutomations.php`, `bin/cron.php`, PDO/MySQL y `models/AnnualReportAI.php`. |
| DER declarado | [der-ddl-declarado.mmd](src/der-ddl-declarado.mmd) | [der-ddl-declarado.drawio](drawio/der-ddl-declarado.drawio) | Resultado acumulado declarado en `database/schema.sql` para `001`…`033`: 38 tablas separadas, 49 FK nombradas y anotaciones PK/FK/UK; no es introspección live. |

## Edición e importación

- **PlantUML:** editar `.puml`; abrir con extensión/servidor local de PlantUML. En Draw.io: **Organizar → Insertar → Avanzado → PlantUML** para una importación visual. Esa importación puede regenerar formas; el `.drawio` versionado mantiene formas y conectores mxGraph editables individualmente.
- **Mermaid:** editar `.mmd`; previsualizar con un renderer Mermaid. En Draw.io: **Organizar → Insertar → Avanzado → Mermaid**. Para preservar la edición individual y el estilo institucional, mantener también el equivalente `.drawio`.
- **Draw.io:** abrir directamente los archivos de `drawio/`. Son XML mxGraph sin compresión ni capturas embebidas; cada CU/entidad/conector es editable.
- Tras cambiar el backlog, regenerar sincronizadamente la fuente y su Draw.io; nunca cambiar estados solo en un diagrama.

## Reglas de validación

1. Parsear cada `.drawio` como XML; exigir raíz `mxfile`, al menos un `diagram`, IDs de `mxCell` únicos por página y endpoints existentes para toda arista.
2. Comparar el catálogo con `docs/backlog-maestro.md`: general exactamente 56 IDs únicos y subsistemas exactamente la misma unión, con nombres/estados/módulos idénticos.
3. Exigir balance `@startuml`/`@enduml`; para Mermaid, marcador de tipo único (`flowchart` o `erDiagram`) y ausencia de fences Markdown dentro de `.mmd`.
4. Exigir `#1E4D2B` y `#4A235A`, enlaces relativos resolubles y referencias de este manifiesto existentes.
5. Ejecutar `node docs/diagramas/validar.mjs`. Es un validador pasivo y acotado: extrae únicamente las formas declaradas de `database/schema.sql` y la tabla CATALOGO, y usa PHP SimpleXML como parser XML real; no pretende ser un parser SQL general.
6. Renderizar PlantUML/Mermaid cuando haya renderer disponible; de lo contrario, registrar validación estructural solamente. La revisión visual humana sigue pendiente aunque el parser pase.
