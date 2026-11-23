# Continuar SGIEL

**Primero:** leer el [mapa canónico](documentacion-proyecto.md), después el [backlog maestro](backlog-maestro.md). El catálogo actual comprende **6 subsistemas, 12 módulos y 56 CU**; los estados son acotados, no aceptación global. La [especificación de 43 CU](project-specification.md) es histórica y conserva su numeración.

## Elegir el siguiente documento

| Necesidad | Destino |
| --- | --- |
| Alcance, actores y reglas de negocio | [Requisitos](relevamiento-requisitos.md) |
| Arquitectura MVC, datos 3FN / 3NF y esquema preparado frente a instalado | [Diseño](diseno-sistema.md) y [diagramas](diagramas/README.md) |
| CU03 local/SMTP institucional, cambio voluntario/obligatorio, personal | [Manual](manual-usuario.md) |
| Suites exactas S68 y significado de PASS / FAIL / NOT RUN / BLOCKED | [Inventario](testing/inventario.md) y [metodología](testing/metodologia.md) |
| Resultados atribuidos T35 y continuidad T36/S68 | [Seguimiento funcional](../odd/tasks/functional-completion.md) |
| Historia y evidencia por operación | [Índice de evidencias](evidencias/README.md) y [continuidad histórica](evidencias/continuidad-historica.md) |

## Handoff actual

T35 registra cierre acotado de recuperación local y auditoría anterior; no demuestra SMTP institucional ni cierre del MVP. T36 distingue recuperación/cambio, personal, inventario de residuos, consolidación documental y verificación final. T36d consolida documentación sin ejecutar suites ni cambiar estados CU/BM; los resultados anteriores no son PASS nuevos.

Antes de continuar, se debe inspeccionar Git, preservar cambios ajenos y delimitar una unidad desde el maestro y su tracker. No se debe inferir despliegue a partir de DDL preparado, instalar scheduler por la mera existencia de cron ni aplicar migraciones a ciegas. Se deben conservar archivos protegidos, configuración privada, respaldos, scratch y cuentas; este handoff no autoriza lecturas privadas, limpieza, DB, reintentos ni operaciones Git terminales.
