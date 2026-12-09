# Prototipos Visuales y Sistema de Diseño — S.G.I.E.L.

> **Fase:** 3 — Diseño (UI/UX y Prototipos)  
> **Referencias:** [`design/system.md`](../../design/system.md), [`design/system.html`](../../design/system.html)

---

## 1. Sistema de Diseño Base
- **Especificación de Tokens y Componentes:** [`design/system.md`](../../design/system.md)
- **Catálogo Visual Interactivo:** [`design/system.html`](../../design/system.html)
- **Tema Dual (Claro / Oscuro):** Persistente en `localStorage` (`sgiel-theme`) mediante [`public/theme.js`](../../public/theme.js), con soporte para papel A4 blanco (`#FFFFFF` / `#111827`) en previsualizaciones documentales.

---

## 2. Prototipos HTML Navegables Existentes

| Prototipo | Archivo HTML | Capturas de Referencia | Cobertura |
| :--- | :--- | :--- | :--- |
| **Resumen Operativo y Comedor (UI-04)** | [`01-operational-overview.html`](../../design/operational-overview/01-operational-overview.html) | [`overview-1440.png`](../../design/operational-overview/screenshots/overview-1440.png), [`overview-768.png`](../../design/operational-overview/screenshots/overview-768.png), [`overview-320.png`](../../design/operational-overview/screenshots/overview-320.png), [`kitchen-1440.png`](../../design/operational-overview/screenshots/kitchen-1440.png) | Tablero operativo, responsive desktop/tablet/móvil y vista de comedor. |
| **Navegación y Auditoría — Barra de Tareas** | [`01-barra-tareas.html`](../../design/sgiel-audit-navigation/01-barra-tareas.html) | — | Cabecera superior, accesos rápidos y selector de tema. |
| **Navegación y Auditoría — Barra Lateral** | [`02-barra-lateral.html`](../../design/sgiel-audit-navigation/02-barra-lateral.html) | — | Menú lateral segmentado por rol (`SuperAdmin` / `Personal Pedagogico`). |
| **Navegación y Auditoría — Inicio y Tareas** | [`03-inicio-tareas.html`](../../design/sgiel-audit-navigation/03-inicio-tareas.html) | — | Flujo de inicio y tareas prioritarias de Dirección y Auxiliar. |

---

## 3. Vistas Productivas Implementadas (`views/`)
Todas las pantallas especificadas en [`Casos de Uso Reales.md`](Casos%20de%20Uso%20Reales.md) cuentan con plantilla PHP nativa en [`views/`](../../views/), organizadas por dominio (`auth/`, `dashboard/`, `personnel/`, `availability/`, `absences/`, `assignments/`, `kiosk/`, `jornadas/`, `liquidation/`, `tutors/`, `spaces/`, `infants/`, `attendance/`, `kitchen/`, `medical/`, `insurance/`, `alerts/`, `reports/`, `settings/`, `audit/`).
