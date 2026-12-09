# Prompts Estructurados para Diapositivas (Gamma / Marp) — S.G.I.E.L.

> **Fase:** 6 — Presentaciones & Defensa  
> **Uso:** Copiar y pegar en Gamma.app o utilizar como base para presentación Markdown en Marp.

---

## Prompt 1: Presentación Ejecutiva / Defensa Académica (Gamma)

```text
Crea una presentación profesional de defensa académica (12 diapositivas) sobre "S.G.I.E.L. — Sistema de Gestión Integral Esperanza de Luz", un sistema web desarrollado bajo Proceso Unificado para la Fundación Social y Educativa Esperanza de Luz (Barrio A-4, Posadas, Misiones, convenio EBY y fiscalización DGPJRP).

Estructura obligatoria:
1. Portada: Título, subtítulo institucional, metodología Proceso Unificado.
2. Contexto y Problemática: Fragmentación de legajos, custodia sin trazabilidad, exposición de datos clínicos y carga administrativa.
3. Solución y Valor Diferencial: Arquitectura offline-first, trazabilidad ex-ante, privacidad por diseño (Ley 25.326 y 26.529) y parametrización dinámica CAS.
4. Mapa de Subsistemas y Módulos: 6 Subsistemas, 12 Módulos Operativos, 56 Casos de Uso.
5. Arquitectura Técnica: PHP 8.2+ MVC nativo, MySQL 8.4 en 3FN (47 tablas de dominio + triggers de inmutabilidad), Dompdf 3.0 y gráficos SVG puros.
6. Cadena de Custodia Ex-Ante y Terminal de Fichaje: Asignación previa -> toma de asistencia -> retiros auditados -> kiosco con PIN temporal y liquidación congelada.
7. Expediente Clínico 3FN y Tablero Bromatológico: 5 entidades médicas normalizadas + separación estricta entre /comedor (Dirección) y /salud-preventiva (Auxiliar).
8. Pólizas EBY y Alertas Preventivas No Punitivas: Versionado inmutable de pólizas, adjuntos probatorios y alertas con enlace WhatsApp directo.
9. Secretario Administrativo IA Local (Nivel 1): 6 plantillas oficiales EBY/DGPJRP, Glosario Barrio A-4, cero PII hacia Ollama local, fallback offline y validación humana obligatoria.
10. Diseño UI/UX y Accesibilidad: Tema Dual Claro/Oscuro, vistas responsive, previsualización A4.
11. Aseguramiento de Calidad y Auditoría: 48 suites de prueba, PHPUnit 11, Playwright, PHPStan Nivel 5 y trazabilidad 100% Requisitos-Análisis-Diseño.
12. Conclusiones y Evolución (Fase 2): Impacto institucional y próximos pasos (dictado es-AR, galería EXIF, cola asíncrona).

Estilo visual: Limpio, institucional, paleta azul marino y cálido acento ámbar, con diagramas claros y poco texto por diapositiva.
```

---

## Prompt 2: Plantilla Base Marp (`slides.md`)

```markdown
---
marp: true
theme: default
paginate: true
header: "S.G.I.E.L. — Fundación Esperanza de Luz"
footer: "Proceso Unificado | PHP 8.2 + MySQL 8.4 (3FN)"
---

# S.G.I.E.L.
## Sistema de Gestión Integral "Esperanza de Luz"
Defensa de Proyecto — Proceso Unificado (56 Casos de Uso)

---

## Problemática y Objetivos
- Centralizar personal, infantes, asistencia, salud, comedor y marco legal EBY/DGPJRP.
- Garantizar **cadena de custodia ex-ante** e **inmutabilidad en base de datos**.
- Proteger datos sensibles según **Ley N.º 25.326** y **Ley N.º 26.529**.

---

## Arquitectura y Modelo de Datos (3FN)
- **Backend:** PHP 8.2+ MVC nativo + PDO MySQL.
- **Base de Datos:** MySQL 8.4 (47 tablas de dominio/ledger, 1 vista, triggers `BEFORE UPDATE/DELETE`).
- **Offline-First:** Dompdf 3.0, SVG nativo y Ollama local con fallback determinístico.

---

## Trazabilidad Encadenada (100%)
- **Fase 0:** Nota de Presentación (`OBJ-01..09`, `RI-01..09`, `MOD-F-01..12`)
- **Fase 1:** 56 Casos de Uso Extendidos
- **Fase 2:** Modelo de Dominio + 58 DSS + 58 Contratos
- **Fase 3:** 56 Casos de Uso Reales + 58 DSD + Prototipos
- **Fases 4–6:** Auditoría Cruzada, Estado `v.0.1` y Material de Defensa
```
