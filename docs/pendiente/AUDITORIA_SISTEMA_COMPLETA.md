# Auditoría Cruzada Completa del Sistema — S.G.I.E.L.

> **Fase:** 4 — Pendiente & Auditoría  
> **Alcance Auditado:** Fases 0 a 3 (`Nota de presentación.md`, `Casos de Uso Extendidos.md`, `Aspectos técnicos modelo dominio.md`, `DSS.md`, `Contratos.md`, `Casos de Uso Reales.md`, `DSD.md`) frente a [`database/schema.sql`](../../database/schema.sql), migraciones `001`–`048`, [`config/routes.php`](../../config/routes.php) y [`controllers/`](../../controllers/).

---

## 1. Métricas de Cobertura y Trazabilidad

| Dimensión Auditada | Total Esperado | Total Verificado | Cobertura |
| :--- | :---: | :---: | :---: |
| **Casos de Uso en Requisitos (`CU-01`..`CU-56`)** | 56 | 56 | **100%** |
| **Casos de Uso en Análisis (`DSS.md` + `Contratos.md`)** | 56 | 56 | **100%** |
| **Casos de Uso en Diseño (`Casos de Uso Reales.md` + `DSD.md`)** | 56 | 56 | **100%** |
| **Coincidencia exacta de firmas (`DSS` ↔ `Contratos` ↔ `DSD`)** | 58 operaciones | 58 operaciones | **100%** |
| **Entidades SQL documentadas (`schema.sql` + `037`..`048`)** | 47 tablas + 1 vista | 47 tablas + 1 vista | **100%** |

> *Nota:* Dos casos de uso compuestos (`CU-03` y `CU-30`) desagregan 2 operaciones canónicas cada uno (`solicitarRecuperacionPassword` / `restablecerPasswordConOtp` en `CU-03`; `registrarAsistenciaSala` / `registrarRetiroAnticipado` en `CU-30`), totalizando 58 contratos y 58 DSDs trazados 1:1.

---

## 2. Hallazgos de Auditoría Cruzada y Gaps Detectados

### 2.1. Relación entre `database/schema.sql` y Migraciones `037`–`048` (Prioridad: Media)
- **Observación:** `database/schema.sql` contiene las tablas base y migraciones hasta `033`/`041`–`046` y finaliza con el bloque `022` (`liquidacion_jornada`), el cual es verificado byte a byte por [`tests/liquidation-module-acceptance.php`](../../tests/liquidation-module-acceptance.php) (`str_ends_with`). Las tablas y columnas de las migraciones `037`, `039`, `040`, `047` y `048` (`fichaje_verificacion_token`, `parametro_operativo_extra`, `asignacion_habitual_sala`, `schema_migrations`, `liquidacion.ajuste_monto`/`ajuste_concepto`, `espacio_formativo.dias_semana`/`horario_inicio`/`horario_fin`/`duracion_horas`, `insurance_incident.created_at`/`updated_at` e índices compuestos) se aplican de forma incremental.
- **Impacto:** No debe modificarse el final de `database/schema.sql` sin actualizar el contrato de prueba; en despliegues limpios debe importarse `schema.sql` seguido de las migraciones incrementales correspondientes.

### 2.2. Atributos / Estados Preparados en SQL con Alcance Diferido (Prioridad: Media)
1. **Deep links JWT en `auxiliar_sala`:** Las columnas `token_deeplink_jwt` y `expiracion_jwt` existen en `schema.sql`, pero el flujo actual de CU-10/CU-13 opera mediante sesión web y PIN temporal en terminal autorizada (`/fichaje`).
2. **Cola asíncrona en `memoria_anual_ia`:** El `ENUM` `estado_documento` contempla `'En Cola Asincrona'`, aunque CU-42 ejecuta de forma síncrona con timeout configurable (`ia_timeout_segundos`) y fallback determinístico offline.
3. **Columnas de compatibilidad heredadas:** `alergia_infante` conserva `menu_sustituto_obligatorio`/`gravedad` junto a `menu_sustituto_indicado`/`severidad`; `apto_fisico` conserva `resultado`/`medico_firmante` (proyectados por la vista `certificado_apto_fisico`); `vacuna_infante` conserva `vacuna`/`efector`/`estado`.

### 2.3. Rutas Auxiliares y Funcionales Adicionales en `config/routes.php` (Prioridad: Baja)
- Existen rutas de soporte probatorio en M10/M12 (`/seguros/adjuntos`, `/seguros/incidencias`, `/redactor-asistente/evidencias`, `/redactor-asistente/incidencias`, `/redactor-asistente/reabrir`, `/vista-rol`) que operan como extensiones documentadas dentro de `CU-37`, `CU-42`, `CU-43`, `CU-44` y `CU-53`.
- Asimismo, las rutas de **Pagos de Liquidaciones** (`/liquidacion/pagos`, `/liquidacion/pagos/registrar`, `/liquidacion/pagos/anular` con tablas `liquidation_payment` y `liquidation_payment_cancellation`, reservadas al rol nativo `SuperAdmin`) operan como extensión financiera de `CU-16`/`CU-17`, y el **Consultor Asistente** (`/consultor`) como extensión de consulta operativa en M12.

---

## 3. Deuda Técnica y Pendientes Priorizados

| Prioridad | Ítem | Descripción y Referencia |
| :---: | :--- | :--- |
| **Alta** | Cierre de auditoría UX S8/T12 y revisión PDF | Completar validación visual de PDFs generados con Dompdf y recorridos CRUD pendientes en [`evidencias/ux-current-checkpoint.md`](../evidencias/ux-current-checkpoint.md). (Recorrido Playwright en Apache local con cuenta `Directora` sobre 20 rutas desktop/móvil verificado sin errores JS ni desbordamiento el 2026-12-16). |
| **Alta** | Validación SMTP institucional, cron y MySQL nativo (`049`/`050`) | Verificar entrega SMTP real (CU-03 / CU-13), programación de `bin/cron.php`, permisos de calendario (`049`) y aplicación/prueba nativa de pagos (`050`) en servidor destino. |
| **Resuelto** | Análisis estático PHPStan Nivel 5 | Ejecución verificada el 2026-12-16 (`composer analyse`) incluyendo `models/`, `controllers/`, `services/`, `middleware/` y `lib/`: **`[OK] No errors`** (exit 0). |
| **Resuelto** | Suite unitaria PHPUnit 11.5.58 | Ejecución verificada el 2026-12-16 (`phpunit --no-coverage`): **`OK (22 tests, 144 assertions)`**. |
| **Resuelto** | Endurecimiento Kiosco, vistas de error y desacoplamiento JS/CSS | Corregidos token mágico inicial de 24 bytes y validación de host en Kiosco, CSRF en formularios de Kiosco, retiro de `/prototipo` público, creación de `views/errors/404.php` y `500.php`, y extracción de JS/CSS inline de pantallas principales a `public/`. |
| **Baja** | Evolución Fase 2 M12 | Implementar dictado por voz `es-AR`, galería semanal EXIF (Semanas 1–5) y adaptador multi-proveedor IA (ganchos preparados en UI). |
