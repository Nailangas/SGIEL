# Guion de Presentación y Defensa del Sistema — S.G.I.E.L.

> **Fase:** 6 — Presentaciones & Defensa  
> **Duración Estimada:** 20 minutos (Exposición + Demo en vivo) + 10 minutos de preguntas del tribunal.  
> **Público:** Tribunal Evaluador Académico (FCEQyN - UNaM) / Autoridades de la Fundación "Esperanza de Luz".

---

## Bloque 1: Introducción y Problema de Negocio (Minutos 0:00 – 4:00)

- **Apertura:**
  > *"Buenos días/tardes. Presentamos S.G.I.E.L., el Sistema de Gestión Integral desarrollado para la Fundación Social y Educativa 'Esperanza de Luz', en el Barrio A-4 de Posadas, Misiones."*
- **Contexto y Problemática:**
  - Explicar la operación real: Jardín Maternal *"Rayito de Luz"* y talleres comunitarios bajo convenio con **EBY** y fiscalización de **DGPJRP Misiones**.
  - Destacar los 4 dolores previos: registros fragmentados, ausencia de trazabilidad de custodia infantil, riesgo de exposición de datos médicos sensibles (Ley N.º 25.326 y Ley N.º 26.529) y carga manual de informes legales y liquidaciones.
- **Propuesta de Valor y Metodología:**
  - Proceso Unificado (UP) con trazabilidad 100% encadenada desde `Nota de presentación` hasta `DSD` y `SQL`.
  - **56 Casos de Uso** en **6 Subsistemas** y **12 Módulos Operativos**.

---

## Bloque 2: Demo Funcional Guiada (Minutos 4:00 – 12:00)

1. **Seguridad y Parametrización Dinámica (`/login`, `/configuracion`, `/auditoria`):**
   - Mostrar ingreso con rol Directora (`SuperAdmin`).
   - Abrir `/configuracion`: demostrar que los umbrales (`vacante_horas = 120`, `alerta_seguro_dias = 15`, `comedor_corte_turno_hora = 13:00`, `ia_modelo` autodetectado vía Ollama `/api/tags`) no están hardcodeados y están protegidos por concurrencia optimista **CAS** (`version`).
2. **Cadena de Custodia Ex-Ante y Asistencia (`/asignaciones`, `/asistencia`):**
   - Asignar un auxiliar a una sala y turno en `/asignaciones` (UI-02), generando snapshot en `asignacion_custodia_version`.
   - Mostrar cómo `/asistencia` (CU-30) bloquea la toma de asistencia si no existe custodia activa previa.
3. **Privacidad Clínica y Comedor (`/infantes/medica`, `/comedor`, `/salud-preventiva`):**
   - Mostrar las 5 entidades 3FN del expediente clínico (ficha basal, vacunas, alergias, apto físico, cardiograma).
   - Contrastar la vista de la Directora en `/comedor` (raciones estándar vs. especiales por alergia, sin diagnósticos reservados) con la vista preventiva disociada del Auxiliar en `/salud-preventiva`.
4. **Terminal de Fichaje y Liquidación (`/fichaje`, `/liquidacion`):**
   - Explicar el flujo de terminal autorizada (`dispositivo_fichaje`) con DNI + PIN temporal por correo (`fichaje_verificacion_token`) y el bloqueo automático de liquidación ante jornadas inconclusas (`CU-15` → `CU-16`).
5. **Secretario Administrativo IA Nivel 1 (`/memoria-anual`):**
   - Generar un borrador institucional con notas crudas y Glosario Barrio A-4, destacando **cero PII** hacia Ollama, fallback determinístico offline y aprobación con declaración humana obligatoria (*Human-in-the-loop*, `CU-43`).

---

## Bloque 3: Arquitectura y Modelo de Datos (Minutos 12:00 – 17:00)

- **Stack Tecnológico Offline-First:** PHP 8.2+ MVC nativo, PDO MySQL con consultas preparadas, MySQL 8.4 en **3FN**, Dompdf 3.0 para PDFs A4, gráficos SVG puros sin dependencias de nube.
- **Inmutabilidad en Motor de Base de Datos:**
  - Mostrar (apoyándose en `demo_consultas_profesor.sql`) cómo los triggers `BEFORE UPDATE` y `BEFORE DELETE` impiden alterar `log_auditoria`, `asistencia_evento`, `liquidacion_jornada`, `poliza_seguro_version` y `infante`.
  - Mostrar cómo `trg_validar_y_congelar_liquidacion` congela la tarifa histórica y bloquea liquidaciones con jornadas inconclusas.

---

## Bloque 4: Calidad, Auditoría y Cierre (Minutos 17:00 – 20:00)

- **Control de Calidad:** Pruebas automatizadas (`tests/run-all.php` con 48 suites, `PHPUnit 11`, navegador Playwright) y análisis estático PHPStan Nivel 5.
- **Transparencia Metodológica:** Mencionar la auditoría cruzada (`AUDITORIA_SISTEMA_COMPLETA.md`) y los ítems delimitados para Fase 2 (dictado por voz `es-AR`, galería EXIF, cola asíncrona IA).
- **Cierre:**
  > *"S.G.I.E.L. entrega a la Fundación Esperanza de Luz una herramienta soberana, auditable y respetuosa de la privacidad infantil. Quedamos a disposición del tribunal para consultas técnicas o demostraciones en base de datos."*
