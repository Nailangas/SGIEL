# Documentación del proyecto SGIEL

**Estado: documentación entregada, revisada y sincronizada al 2026-11-21.** Relevamiento, análisis, diseño, testing (catálogo de 150 archivos, 56 suites ejecutadas PASS en aislamiento) y manual de usuario están alineados con los 6 subsistemas, 12 módulos operativos y 56 casos de uso sobre arquitectura MVC en PHP y persistencia relacional MySQL en 3FN.

## Por dónde empezar

1. Consultar la [especificación del proyecto](project-specification.md): base documental de requisitos y diseño; sus afirmaciones no prueban implementación actual.
2. Contrastar alcance y pendientes en el [backlog maestro](backlog-maestro.md): fuente vigente de los 56 CU y sus estados acotados, no aceptación global.
3. Elegir una sección; el [plan documental D1–D6](../odd/tasks/daily-closure-documentation.md) registra alcance, comprobaciones y límites.

## Documentación disponible

| Sección | Entregable | Alcance documental |
| --- | --- | --- |
| Inventario y orientación (D1) | Esta entrada y el plan documental | Fuentes, metadatos y bloqueos, sin cierre de M1. |
| Relevamiento y análisis (D2) | [Relevamiento y requerimientos](relevamiento-requisitos.md) | Actores, procesos, alcance, privacidad, aceptación y trazabilidad a 56 CU; entrevistas históricas atribuidas, no entrevistas nuevas. |
| Diseño (D3) | [Diseño del sistema](diseno-sistema.md) y [paquete de diagramas](diagramas/README.md) | Stack, esquema, roles y flujos; fuentes PlantUML/Mermaid más Draw.io editable. El DER cubre 32 tablas físicas y 40 FK nombradas declaradas hasta 027 (con trazabilidad de jornadas y estado Anulada), no una base viva; no acredita despliegue. |
| Testing: metodología (D4) | [Metodología](testing/metodologia.md) | Criterios rigurosos de clasificación: PASS, FAIL, NOT RUN y BLOCKED para entornos aislados y descartables. |
| Testing: catálogo y evidencia (D4) | [Inventario](testing/inventario.md) | Corte 2026-11-21: 150 archivos físicos enumerados (122 en tests/, 27 en tests/fixtures/, 1 en tests/config/: 133 PHP, 8 CJS, 9 SQL). 56 suites autónomas verificadas PASS en aislamiento, suites con dependencia de loopback TCP/servicios locales registradas como BLOCKED, y correcciones reproducibles verificadas en `views/layout/nav.php` y `tests/pagination-parameters.php`. |
| Manual de usuario (D5) | [Manual en español](manual-usuario.md) | Tareas por rol, con pasos, resultados, errores y privacidad; distingue funciones implementadas de preparación operativa no verificada. |
| Revisión editorial (D6) | Plan documental, Log L3 | Revisión independiente de solo lectura comunicada por el padre: `mwjrfopb-3l-5w4h`, sin bloqueos de contenido; integración de índice/plan y comprobación de enlaces/metadatos. |

## Edición de diagramas

Abrir [el índice del paquete](diagramas/README.md) para elegir la fuente PlantUML/Mermaid o el equivalente `.drawio`. Draw.io puede importar PlantUML/Mermaid desde **Organizar → Insertar → Avanzado**; para conservar formas/conectores individuales y colores institucionales, editar preferentemente el `.drawio` correspondiente y mantener sincronizada su fuente. Los cuerpos no se duplican en este índice.

## Preparación local de correo

La [guía de preparación de correo](email-integration.md) explica cómo el responsable puede crear y completar el archivo privado en su propio equipo, sin compartir credenciales. CU03/OTP ya está implementado y verificado offline (`ef9c098`, `940fe3b`, `c476c56`); no se inspeccionó configuración privada ni se acreditaron SMTP/TLS, recepción, aplicación de la migración 026 o despliegue real. Las frases preparatorias de la guía se conservan como historia. El [handoff M1](evidencias/cierre-tecnico-modulo-1.md) distingue evidencia y operación pendiente.

## Fuentes existentes y cómo interpretarlas

- [Guía documental existente](README.md): procedencia de la especificación versionada; se conserva, no se sustituye.
- [Índice de evidencias](evidencias/README.md) y [matriz histórica](evidencias/matriz.md): informes y referencias históricas. Sus conteos o etiquetas antiguas no desplazan el catálogo vigente del maestro.
- [Plantilla de resultados](evidencias/plantilla-resultado.md) y [condiciones de reproducción](evidencias/reproduccion.md): bases para registrar evidencia; leerlas no autoriza ejecutar comandos.
- [Contingencia manual de fichaje](contingencia-manual-kiosco.md): ayuda existente para resultados desconocidos; no acredita integración ni sincronización automática.
- [Plan secuencial](../odd/tasks/modules-sequential-completion.md): orden funcional y bloqueos de M1. Redactar documentación transversal no cierra M1 ni habilita módulos posteriores.

## Verificación y límites

D1–D5 están entregadas documentalmente; D6 cierra revisión editorial y comprobación de enlaces/metadatos, no aceptación de uso. Los resultados de producto históricos siguen atribuidos a sus fuentes: no se reejecutaron pruebas, servicios ni operaciones. M1 sigue OPEN/parcial, bloqueado operativamente. El histórico33/19/4 no describe el corte2026-11-17: solo CU03 pasa de Pendiente a Parcial en el maestro (33/20/3), sin porcentajes ni cierre global.

**Aceptación humana por tareas: pendiente como limitación.** No se realizó una prueba de usabilidad con personas de cada rol, render independiente del diagrama ni validación institucional de entrevistas. Las menciones de D6 pendiente en los entregables describen su corte de redacción anterior; el Log L3 del plan actualiza el cierre editorial sin afirmar esas comprobaciones humanas. No se crea otra tarea documental pendiente por esta limitación.

**Siguiente paso:** el padre dispone la entrega y su commit documental. Cualquier aceptación humana o comprobación funcional posterior necesita su propio alcance autorizado; estos documentos no habilitan reintentos ni cambios de seguridad.
