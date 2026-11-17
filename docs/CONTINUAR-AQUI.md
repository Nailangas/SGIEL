# Continuar SGIEL con otra IA

**Entrada vigente:** comenzar por el [backlog maestro](backlog-maestro.md). Es la agenda canónica: **6 subsistemas, 56 CU; 33 Completado, 20 Parcial y 3 Pendiente**. Los estados son resultados acotados, no porcentajes de aceptación, despliegue ni operación real. BM-030 continúa Pendiente.

## Corte documental vigente

- CU03 tiene flujo OTP, transporte de correo y migración 026 implementados, con evidencia offline atribuida. **No están verificados** SMTP/TLS, recepción, configuración privada, aplicación de 026 en la base viva ni despliegue.
- CU50/CU51 y CU53/CU54 ya tienen código/rutas y pruebas acotadas en el árbol actual. Las migraciones 023–025 preparan descarte de memoria, alertas de apto vencido y omisión de asistencia. Esto no acredita que estén aplicadas, que el scheduler esté instalado ni que exista aceptación integrada. Para preservar el corte canónico, CU50/CU51/CU54 siguen Pendiente y CU53 Parcial.
- El esquema tiene historia reconstruible acotada hasta 022; no se debe inferir paridad de una base viva ni ejecutar 023–026 a ciegas. El estado vivo de 006 también sigue sin acreditarse documentalmente.
- La arquitectura actual es una aplicación PHP 8.2 MVC integrada, con sesiones PHP, PDO/MySQL, vistas PHP, Dompdf, tarea CLI de cron y Ollama local opcional. No es una arquitectura de microservicios; Docker/JWT siguen siendo propuestas, y la existencia de `bin/cron.php` no demuestra scheduler instalado.
- El inventario de testing registra **128 archivos físicos**: 95 scripts de prueba, 6 diagnósticos, 18 helpers/routers/workers y 9 fixtures SQL. Todos están **NOT RUN en la unidad documental**; los PASS citados pertenecen a evidencias históricas atribuidas y no se suman como cobertura actual.
- El material que habla de 43 CU —incluidos `project-specification.md`, `plan-de-cierre.md`, `implementation-ledger.md` y matrices/evidencias antiguas— es histórico. Se preserva sin reescritura; no desplaza el catálogo vigente de 56 CU.

## Fuentes y límites

1. [Documentación del proyecto](documentacion-proyecto.md): índice canónico.
2. [Relevamiento](relevamiento-requisitos.md): necesidades, actores y trazabilidad.
3. [Diseño](diseno-sistema.md): arquitectura y despliegue, con límites.
4. [Manual](manual-usuario.md): recorridos actuales por rol.
5. [Inventario de testing](testing/inventario.md) y [metodología](testing/metodologia.md): catálogo y reglas de evidencia.
6. [Índice de evidencias](evidencias/README.md): procedencia; distingue material vigente de snapshots de 43 CU.

La continuidad histórica extensa se conserva en [evidencias/continuidad-historica.md](evidencias/continuidad-historica.md) y en los trackers ODD. Sus commits, conteos y resultados mantienen la atribución original; no son ejecuciones nuevas ni autorización para repetir pruebas, acceder a datos privados, aplicar migraciones o cambiar operación.

## Reanudación segura

1. Inspeccionar estado Git y preservar cambios ajenos, archivos privados, scratch y artefactos sin propietario confirmado.
2. Elegir una sola unidad desde el backlog y leer su evidencia atribuida y dependencias.
3. No consultar configuración privada, credenciales ni datos personales; no asumir el estado de DB, SMTP, cron, TLS o respaldos.
4. No ejecutar migraciones 023–026 ni otras migraciones por numeración ciega. BM-032/BM-033 requieren operador, ventana, permisos, respaldo y verificación propios.
5. Mantener separados: código presente, prueba histórica, revisión independiente, migración aplicada, despliegue y aceptación institucional.

Este handoff es documental. No acredita tests ejecutados, servicios iniciados, DB inspeccionada, migraciones aplicadas, commit ni publicación.
