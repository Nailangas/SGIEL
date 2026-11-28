# Paquete versionado de diagramas SGIEL

Versión documental: **1.2 (corte actualizado 2026-11-28)**. Colores institucionales: Ginura Green `#1E4D2B` y Velvet Purple `#4A235A`.

Este paquete conserva el corte público del catálogo canónico de 56 CU; el DER y el diagrama de arquitectura reflejan el estado sincronizado del código y el esquema MySQL `sgiel` hasta las migraciones `034` y `035` (`annual_report_reopenings`, `retiro_infante`, `retiro_evento`, Secretario Administrativo Nivel 1 en `memoria_anual_ia` y `ia_modelo` multi-modelo en `parametro_sistema`), totalizando **40 tablas base** (las **38 tablas de dominio** declaradas en `database/schema.sql` con **49 FK nombradas** más las **2 tablas de control de semilla** `seed_run` y `seed_owned` con **1 FK** = **50 FK** y **27 CHECK**), **1 vista** (`certificado_apto_fisico`), **1 procedimiento** (`sgiel_migrate_018`) y **18 triggers activos**. Estado y evidencia en [BM-035](../backlog-maestro.md#bm-035); la validación estructural automática no sustituye la revisión visual ni certifica servicios externos (SMTP institucional u Ollama).

## Inventario y correspondencia

| Salida | Fuente editable | Draw.io editable | Autoridad / regla |
| --- | --- | --- | --- |
| Catálogo general (56 CU) | [casos-uso-general.puml](src/casos-uso-general.puml) | [casos-uso-general.drawio](drawio/casos-uso-general.drawio) | Nombres, módulo y estados exactos de `docs/backlog-maestro.md#catalogo--cobertura-completa-de-56-cu`; cada CU01–CU56 aparece una vez. |
| M1–M6 | [src/](src/) (`M1-`…`M6-`) | [drawio/](drawio/) (`M1-`…`M6-`) | Partición canónica 7/12/15/8/3/11; unión = 56 sin duplicados. Actores se contrastan con `config/routes.php` y políticas/código público; «Tutor» y «Tarea programada» marcan fronteras externas del flujo. |
| Arquitectura MVC/contenedores | [arquitectura.mmd](src/arquitectura.mmd) | [arquitectura.drawio](drawio/arquitectura.drawio) | `index.php`, `config/routes.php` (78 rutas), `controllers/`, `models/`, `views/`, `middleware/AuthMiddleware.php`, `services/PdfService.php`, `models/CronAutomations.php`, `bin/cron.php`, PDO/MySQL (`sgiel`: 40 tablas base, 1 vista, 1 proc, 18 triggers) y `models/AnnualReportAI.php`. |
| DER declarado | [der-ddl-declarado.mmd](src/der-ddl-declarado.mmd) | [der-ddl-declarado.drawio](drawio/der-ddl-declarado.drawio) | 38 tablas de dominio en `database/schema.sql` (`001`–`035`, 49 FK nombradas) + `seed_run`/`seed_owned` (1 FK), vista `certificado_apto_fisico`, 1 procedimiento y 18 triggers activos. |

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
