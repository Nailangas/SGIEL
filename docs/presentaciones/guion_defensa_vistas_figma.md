# Guion de Defensa de Vistas, Prototipos y Decisiones UX — S.G.I.E.L.

> **Fase:** 6 — Presentaciones & Defensa  
> **Artefactos de Referencia:** [`design/system.html`](../../design/system.html), [`design/system.md`](../../design/system.md), [`design/operational-overview/01-operational-overview.html`](../../design/operational-overview/01-operational-overview.html), [`design/sgiel-audit-navigation/`](../../design/sgiel-audit-navigation/) y [`views/`](../../views/).

---

## 1. Sistema de Diseño y Accesibilidad Visual
- **Tema Dual Persistente (`sgiel-theme`):** Toda la interfaz soporta Modo Claro y Modo Oscuro sin recargar la página (`public/theme.js`), pensado tanto para oficinas administrativas diurnas como para guardias o terminales con baja iluminación.
- **Previsualización Documental A4:** En vistas previas de reportes (como `views/reports/annual.php`), la hoja de previsualización mantiene fondo blanco papel (`#FFFFFF`) y texto oscuro (`#111827`) independientemente del tema oscuro de la aplicación, garantizando fidelidad respecto al PDF final.
- **Responsive Multi-Dispositivo:** Validado en resoluciones desktop (`1440px` / `1280px`), tablet (`768px`) y móvil (`320px` / `360px`), como se observa en las capturas de `design/operational-overview/screenshots/`.

---

## 2. Recorrido por Vistas Clave y Decisiones de UX

### A. Navegación Segmentada por Rol (`views/layout/nav.php` y `design/sgiel-audit-navigation/`)
- **Decisión:** El menú lateral y la barra superior ocultan automáticamente módulos no autorizados según el rol (`SuperAdmin` vs. `Personal Pedagogico`) y muestran badges reactivos (ej. avisos de inasistencia pendientes de revisión en `/ausencias/revision`).
- **Defensa:** Reduce la carga cognitiva del Auxiliar de Sala y refuerza en UI la política RBAC del servidor.

### B. Terminal Táctil de Fichaje — UI-01 (`/fichaje`, `views/kiosk/index.php`)
- **Decisión:** Interfaz limpia de alto contraste, entrada por DNI + código temporal recibido por correo, con temporizador de reseteo automático a los 3 segundos tras confirmar entrada/salida.
- **Defensa:** Evita que el siguiente voluntario vea o modifique la sesión del anterior en una terminal compartida.

### C. Tablero de Asignación y Custodia — UI-02 (`/asignaciones`, `views/assignments/index.php`)
- **Decisión:** Vista matricial de espacios, turnos y disponibilidad de auxiliares, diferenciando asignación puntual diaria de asignación habitual (`asignacion_habitual_sala`).
- **Defensa:** Permite cubrir rápidamente alertas de `'Sala Descubierta'` ante avisos de inasistencia (CU-11 → CU-12).

### D. Toma de Asistencia Móvil — UI-03 (`/asistencia`, `views/attendance/index.php`)
- **Decisión:** Botones grandes táctiles (`Presente`, `Ausente`, `Justificado`) y acceso directo a registro/anulación de retiro anticipado.
- **Defensa:** Diseñada para uso con una mano desde teléfono celular en la puerta de la sala.

### E. Tablero de Comedor vs. Salud Preventiva — UI-04 (`/comedor` vs. `/salud-preventiva`)
- **Decisión:** Separación física de pantallas y rutas: la Directora gestiona raciones y órdenes en `/comedor`, mientras el Auxiliar consulta únicamente alertas alimentarias esenciales en `/salud-preventiva`.
- **Defensa:** Materializa en UX la disociación de datos sensibles exigida por la **Ley N.º 25.326** y la **Ley N.º 26.529**.
