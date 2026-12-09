# Estado del Sistema — Versión 0.1 (`estado_sistema_v.0.1.md`)

> **Fase:** 5 — Estado del Sistema  
> **Fecha de Corte:** 2026-12-09  
> **Línea Base de Datos:** [`database/schema.sql`](../../database/schema.sql) + migraciones `001`–`048`  
> **Referencia de Seguimiento Operativo:** [`docs/backlog-maestro.md`](../backlog-maestro.md)

---

## 1. Resumen Ejecutivo de la Versión `v.0.1`

En esta versión **v.0.1** se consolida la **Documentación Encadenada completa (Proceso Unificado)** de S.G.I.E.L. sobre el estado vivo del código fuente (MVC PHP 8.2+) y el modelo relacional MySQL 8.4 (3FN):
- **Integración:** Se generaron y encadenaron las Fases 0 a 4 cubriendo los **56 Casos de Uso**, **58 operaciones de sistema/contratos/DSD**, **47 tablas de dominio/ledger + 1 vista** y **104 entradas de ruta** de `config/routes.php`.
- **Correcciones / Alineación:** Se reconcilió `database/schema.sql` con las migraciones `037`–`048`, documentando la discrepancia de consolidación DDL y los alcances diferidos (JWT deep links, cola asíncrona IA, Fase 2 M12) en [`AUDITORIA_SISTEMA_COMPLETA.md`](../pendiente/AUDITORIA_SISTEMA_COMPLETA.md).
- **Nota de Gobernanza:** El estado `Implementado / En Pruebas` indica presencia verificable en controladores, modelos, vistas y suites del repositorio, no certificación integral de producción ni aceptación institucional final (regida por `BM-030` en `backlog-maestro.md`).

---

## 2. Matriz General de Casos de Uso (56 CU)

| CU | Nombre | Módulo | Estado Documental UP | Estado de Implementación |
| :--- | :--- | :---: | :--- | :--- |
| **CU-01** | Iniciar sesión | MOD-F-01 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-02** | Cerrar sesión | MOD-F-01 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-03** | Recuperar contraseña de acceso web | MOD-F-01 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-04** | Configurar parámetros del sistema | MOD-F-01 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-05** | Consultar historial de auditoría | MOD-F-01 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-06** | Buscar personal voluntario | MOD-F-02 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-07** | Registrar personal voluntario | MOD-F-02 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-08** | Modificar personal voluntario | MOD-F-02 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-09** | Dar de baja personal voluntario | MOD-F-02 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-10** | Registrar disponibilidad de auxiliar | MOD-F-03 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-11** | Informar inasistencia de auxiliar | MOD-F-03 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-12** | Asignar auxiliar a sala y turno | MOD-F-03 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-13** | Registrar entrada de personal | MOD-F-04 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-14** | Registrar salida de personal | MOD-F-04 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-15** | Resolver jornada laboral inconclusa | MOD-F-04 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-16** | Liquidar honorarios semanales | MOD-F-05 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-17** | Generar recibo de liquidación | MOD-F-05 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-18** | Buscar infante | MOD-F-06 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-19** | Registrar tutor responsable | MOD-F-06 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-20** | Modificar tutor responsable | MOD-F-06 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-21** | Registrar sala o taller | MOD-F-06 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-22** | Inscribir aspirante en lista de espera | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-23** | Confirmar vacante asignada | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-24** | Matricular infante en sala | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-25** | Modificar datos de infante | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-26** | Dar de baja infante | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-27** | Trasladar infantes de sala o turno en lote | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-28** | Consultar legajo de infante | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-29** | Consultar responsable a cargo de infante | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-30** | Tomar asistencia de infantes | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-31** | Registrar datos básicos de ficha médica | MOD-F-08 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-32** | Registrar vacuna de infante | MOD-F-08 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-33** | Registrar alergia alimentaria | MOD-F-08 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-34** | Registrar apto físico | MOD-F-08 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-35** | Registrar estudio de cardiograma | MOD-F-08 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-36** | Emitir orden de comedor con alertas alimentarias | MOD-F-09 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-37** | Registrar póliza de seguro | MOD-F-10 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-38** | Emitir alerta por vencimiento de seguros | MOD-F-11 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-39** | Emitir alerta por inasistencias reiteradas | MOD-F-11 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-40** | Cerrar entradas de personal sin salida | MOD-F-04 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-41** | Vencer vacante no confirmada | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-42** | Generar borrador de memoria anual con IA | MOD-F-12 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-43** | Aprobar memoria anual | MOD-F-12 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-44** | Descargar memoria anual aprobada en PDF | MOD-F-12 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-45** | Restablecer PIN de fichaje | MOD-F-01 / 02 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-46** | Dar de baja infantes en lote | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-47** | Reactivar matrículas en lote | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-48** | Modificar póliza de seguro | MOD-F-10 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-49** | Renovar póliza de seguro | MOD-F-10 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-50** | Emitir alerta por vencimiento de apto físico | MOD-F-08 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-51** | Emitir alerta por omisión de asistencia de sala | MOD-F-11 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-52** | Consultar tablero de comedor | MOD-F-09 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-53** | Revisar y editar borrador de memoria anual | MOD-F-12 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-54** | Descartar borrador de memoria anual | MOD-F-12 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-55** | Registrar observaciones pedagógicas de infante | MOD-F-07 | Diseñado (Real + DSD) | Implementado / En Pruebas |
| **CU-56** | Restablecer administrativamente cuenta web de personal | MOD-F-01 | Diseñado (Real + DSD) | Implementado / En Pruebas |

---

## 3. Cambios Arquitectónicos Respecto a la Línea Base Histórica (43 CU)
1. **Expansión 43 → 56 CU:** Incorporación de gestión en lote (`CU-46`, `CU-47`), versionado/renovación de pólizas (`CU-48`, `CU-49`), alertas de apto vencido y omisión de asistencia (`CU-50`, `CU-51`), tablero de comedor (`CU-52`), edición/descarte/reapertura de memoria IA (`CU-53`, `CU-54`), observaciones pedagógicas (`CU-55`) y reset administrativo de cuentas web (`CU-56`).
2. **Inmutabilidad Reforzada en Motor:** Incorporación de triggers `BEFORE UPDATE`/`BEFORE DELETE` en tablas de auditoría, eventos de asistencia/retiro, versiones de custodia/pólizas, liquidación por jornada y reaperturas de memoria anual.
3. **Migración de Fichaje Kiosco:** Evolución desde esquema QR/móvil hacia terminal autorizada (`dispositivo_fichaje`) con DNI + PIN temporal por correo (`fichaje_verificacion_token`).
