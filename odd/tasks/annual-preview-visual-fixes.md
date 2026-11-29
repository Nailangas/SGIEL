# Correcciones visuales y funcionales: memoria anual y previsualización

Seguimiento parcial: cortes comprometidos y aprobados de forma nativa, sin aceptación integral ni verificación independiente.
Esta escritura es exclusivamente documental y no autoriza cambios de producto, pruebas, base de datos ni commits.

## Specs

Las citas S1–S3 reproducen literalmente las secciones correspondientes de la solicitud; la solicitud completa se conserva en L1.

**S1.**

> ### 1. Reparar Reapertura Auditada de Memoria Anual (`controllers/AnnualReportController.php`, `models/AnnualReport.php` y `views/reports/annual.php`)
> - Diagnostica por qué pulsar **"Reabrir documento aprobado"** en `Memoria Anual Institucional (2026)` muestra el error `"No se pudo reabrir la memoria. Verificá que el historial esté disponible e intentá nuevamente"`.
> - Verifica que:
>   1. El botón y/o modal de reapertura envíen correctamente `id_memoria_anual` (el ID real del registro aprobado en `memoria_anual_ia`), el token CSRF válido y el motivo de reapertura (`motivo_reapertura`, con valor por defecto auditado si el modal envía texto libre).
>   2. Si la tabla `memoria_anual_ia` en MySQL no tuviera aún alguna columna opcional (como `motivo_reapertura`), el modelo maneje la actualización de estado (`estado_documento = 'borrador_editable'`, `declaracion_revision_humana = 0`) sin fallar por columna inexistente, registrando el evento y el motivo en `log_auditoria`.
>   3. Una vez reabierta, la Memoria Anual 2026 pase inmediatamente a modo edición y permita regenerar el borrador con las métricas reales vigentes de 2026 (`44` infantes, `61.0` horas, `4` raciones, `3` dietas) o aprobarla nuevamente.

**S2.**

> ### 2. Corregir Contraste y Legibilidad en Modo Oscuro en Secretario Institucional (`views/reports/annual.php` y `public/assets/css/style.css`)
> - Revisa todas las tarjetas, banners, alertas (`Checklist Legal Preventivo`), selectores, textareas, bloques de vista previa y badges dentro de `views/reports/annual.php` en **Modo Oscuro** (`body.dark-mode` / `[data-theme="dark"]`):
>   - Elimina cualquier color de texto oscuro fijo (`#1E293B`, `#334155`, `#000`, `color: inherit` sobre fondos oscuros) o fondos claros sin contraste en Modo Oscuro.
>   - Garantiza que en Modo Oscuro los textos principales usen `#F8FAFC`, los textos secundarios/ayudas usen `#CBD5E1`, los avisos ámbar/preventivos tengan fondo oscuro translúcido (`rgba(245, 158, 11, 0.14)`) con texto `#FDE68A`, y la hoja A4 de documento aprobado tenga fondo blanco `#FFFFFF` con texto negro `#111827` explícito para que sea 100% legible en ambos temas.

**S3.**

> ### 3. Arreglar Encabezado y Cambio Real de Vista `Directora -> Auxiliar de Sala` (`views/layout/header.php`, `views/layout/nav.php`, `controllers/AuthController.php` / middleware de sesión y `public/assets/css/style.css`)
> - **Funcionamiento real del cambio de vista a `Auxiliar de Sala`:**
>   - Verifica el endpoint que procesa el `<select>` de cambio de rol en `views/layout/header.php` (`onchange="this.form.submit()"`).
>   - Cuando la Directora (`SuperAdmin`) selecciona **`Auxiliar de Sala`**, guarda el rol de previsualización en sesión (ej. `$_SESSION['preview_role'] = 'Personal Pedagogico'`) y **redirige al inicio (`/`)** para que cargue inmediatamente el **Inicio Operativo de Auxiliar de Sala**, el menú acotado de Auxiliar en `views/layout/nav.php` (ocultando los 6 menús de Dirección) y los permisos/restricciones de Auxiliar en los controladores.
>   - Cuando esté activa la previsualización como Auxiliar, muestra en la cápsula del encabezado el selector con `Auxiliar de Sala` seleccionado (y un botón compacto `Volver a Directora`) para regresar con un clic a `SuperAdmin` y redirigir a `/`.
> - **Alineación y márgenes del encabezado:**
>   - Asegura que el contenedor derecho del encabezado (`Inicio`, `Terminal`, `Modo Claro/Oscuro`, cápsula `naila.lesiw | Directora ▾` y `Salir`) tenga suficiente margen derecho (`padding-right`), no se corte en el borde en resoluciones de notebook (`1366px`), y mantenga todos los botones exactamente a la misma altura (`38px`) tanto en Modo Claro como en Modo Oscuro.

## Tasks

| ID | Alcance y dependencia | Estado y riesgo |
|---|---|---|
| T1 | S1: diagnosticar reapertura preservando historial, auditoría y atomicidad. | Parcial: commit `575909351fb4ca939b86caf3d029f2d476773b02`, revisión nativa aprobada con acuse; causa real, navegación y métricas productivas sin verificar. |
| T2 | S2: contraste anual y hoja aprobada en ambos temas. | Parcial: commit `8319a85e82eadb6e6abe18beca2e2eacb83bbf43`, revisión nativa aprobada con acuse; cobertura visual no exhaustiva. |
| T3 | S3: sesión, permisos, navegación y encabezado. | Parcial: evidencia sintética y navegador en Windows; integración real no verificada. |
| T4 | Comprobaciones independientes, revisión nativa y lint. | Parcial: pruebas frescas y lint informados por el padre; aprobaciones nativas no sustituyen al verificador independiente indisponible, sin reintento. |

Las rutas reales a considerar son `models/AnnualReportAI.php` y `public/style.css`, aunque la cita original mencione otras; confirmar superficies y dependencias antes de delegar. La ejecución futura requiere autorización explícita del padre para rutas y comandos exactos. No tocar base productiva. Las métricas citadas son expectativas reportadas, no datos verificados. La unidad previa y sus límites se conservan en `odd/tasks/annual-report-reopening.md`; sus cuatro casos faltantes son ausencia de prueba, no fallos demostrados.

## Log

L11. Usuario: «continua». Cortes, pruebas frescas, límites y parada nativa documentados en `docs/evidencias/review-slices-status.md`; no se declara terminada la tarea anual.

L10. El primer corte de reapertura quedó en el commit `5759093`, revisado y aprobado con acuse consumido `review-9ce2e16df6995f13`. El corte visual anual es el siguiente pendiente; evidencia y límites en `docs/evidencias/annual-visual-slice.md`. El padre hará la verificación fresca y seleccionará solo el alcance anual del CSS compartido.

L9. El «continua» humano autoriza la propuesta de dividir el trabajo. Se planifica primero el corte de compatibilidad de T1 con evidencia independiente del alcance completo; commit y revisión propios pendientes. T1 no está terminado y no se presume aprobación nativa por linaje previo.

L8. Resuelto el bloqueo independiente del modal; revisión nativa `review-25d65a2ebab16598` aprobada y acuse consumido. Persisten brechas funcionales de S1, S2 y S3; no hay finalización global.

L7. T2: corregido el contraste del modal de borrador montado fuera de la raíz anual; navegador abre el modal y comprueba ambos selectores oscuros. La hoja aprobada permanece blanca y negra. Detalle y límites en evidencia; S2 sigue parcial, sin aprobación ni commit.

L6. Fixture aislado renderiza vista y encabezado reales: 12 combinaciones pasan, incluyendo ambos selectores oscuros y geometría de cápsula/select. Clases sustituyen selectores inline; cobertura aún muestrea componentes y no ejercita modal de vista previa, por lo que T2/T3 permanecen parciales. Detalle en evidencia; sin aprobación ni commit.

L5. T2–T3 siguen parciales: navegador existente resuelto y fixture sintético pasa dos temas; faltan estados reales, selector data-theme y medición completa. Cápsula y retorno ajustados, contrato estructural 5/5; persisten selectores anuales frágiles por atributos inline. Detalle en evidencia; sin aprobación ni commit.

L4. La prueba de sesión de HEAD reproducida en temporal falla tras 3 PASS por expectativa obsoleta; actualizada a GET de infantes permitido y escritura médica denegada, pasa 32 comprobaciones. HTTP confirma redacción y denegación de escrituras 31/31. Sin navegador encontrado bajo storage; métricas sintéticas y mensaje específico siguen pendientes. Sin aprobación ni commit.

L3. Diagnóstico sintético parcial: ausencia de `annual_report_reopenings` produce excepción SQL y rollback; sin `motivo_reapertura` la reapertura funciona con historial y auditoría. No se conoce la excepción del incidente real ni se afirma su causa. Núcleo 31/31, guardado 55/55, descarte 46/46 y compatibilidad 5/5; detalle, primer fallo de fixture y límites en `docs/evidencias/annual-preview-visual-fixes.md`. Sin cambios de producto, acceso MySQL, aprobación ni commit; métricas y redirección quedan sin prueba nueva.

L1. Solicitud completa literal:

> Actúa como Desarrollador PHP Full-Stack y Especialista UI/UX Senior. Corrige los 4 problemas visuales y funcionales detectados en `C:\laragon\www\SGIEL` sin tocar la base de datos productiva ni romper pruebas existentes:
>
> ### 1. Reparar Reapertura Auditada de Memoria Anual (`controllers/AnnualReportController.php`, `models/AnnualReport.php` y `views/reports/annual.php`)
> - Diagnostica por qué pulsar **"Reabrir documento aprobado"** en `Memoria Anual Institucional (2026)` muestra el error `"No se pudo reabrir la memoria. Verificá que el historial esté disponible e intentá nuevamente"`.
> - Verifica que:
>   1. El botón y/o modal de reapertura envíen correctamente `id_memoria_anual` (el ID real del registro aprobado en `memoria_anual_ia`), el token CSRF válido y el motivo de reapertura (`motivo_reapertura`, con valor por defecto auditado si el modal envía texto libre).
>   2. Si la tabla `memoria_anual_ia` en MySQL no tuviera aún alguna columna opcional (como `motivo_reapertura`), el modelo maneje la actualización de estado (`estado_documento = 'borrador_editable'`, `declaracion_revision_humana = 0`) sin fallar por columna inexistente, registrando el evento y el motivo en `log_auditoria`.
>   3. Una vez reabierta, la Memoria Anual 2026 pase inmediatamente a modo edición y permita regenerar el borrador con las métricas reales vigentes de 2026 (`44` infantes, `61.0` horas, `4` raciones, `3` dietas) o aprobarla nuevamente.
>
> ### 2. Corregir Contraste y Legibilidad en Modo Oscuro en Secretario Institucional (`views/reports/annual.php` y `public/assets/css/style.css`)
> - Revisa todas las tarjetas, banners, alertas (`Checklist Legal Preventivo`), selectores, textareas, bloques de vista previa y badges dentro de `views/reports/annual.php` en **Modo Oscuro** (`body.dark-mode` / `[data-theme="dark"]`):
>   - Elimina cualquier color de texto oscuro fijo (`#1E293B`, `#334155`, `#000`, `color: inherit` sobre fondos oscuros) o fondos claros sin contraste en Modo Oscuro.
>   - Garantiza que en Modo Oscuro los textos principales usen `#F8FAFC`, los textos secundarios/ayudas usen `#CBD5E1`, los avisos ámbar/preventivos tengan fondo oscuro translúcido (`rgba(245, 158, 11, 0.14)`) con texto `#FDE68A`, y la hoja A4 de documento aprobado tenga fondo blanco `#FFFFFF` con texto negro `#111827` explícito para que sea 100% legible en ambos temas.
>
> ### 3. Arreglar Encabezado y Cambio Real de Vista `Directora -> Auxiliar de Sala` (`views/layout/header.php`, `views/layout/nav.php`, `controllers/AuthController.php` / middleware de sesión y `public/assets/css/style.css`)
> - **Funcionamiento real del cambio de vista a `Auxiliar de Sala`:**
>   - Verifica el endpoint que procesa el `<select>` de cambio de rol en `views/layout/header.php` (`onchange="this.form.submit()"`).
>   - Cuando la Directora (`SuperAdmin`) selecciona **`Auxiliar de Sala`**, guarda el rol de previsualización en sesión (ej. `$_SESSION['preview_role'] = 'Personal Pedagogico'`) y **redirige al inicio (`/`)** para que cargue inmediatamente el **Inicio Operativo de Auxiliar de Sala**, el menú acotado de Auxiliar en `views/layout/nav.php` (ocultando los 6 menús de Dirección) y los permisos/restricciones de Auxiliar en los controladores.
>   - Cuando esté activa la previsualización como Auxiliar, muestra en la cápsula del encabezado el selector con `Auxiliar de Sala` seleccionado (y un botón compacto `Volver a Directora`) para regresar con un clic a `SuperAdmin` y redirigir a `/`.
> - **Alineación y márgenes del encabezado:**
>   - Asegura que el contenedor derecho del encabezado (`Inicio`, `Terminal`, `Modo Claro/Oscuro`, cápsula `naila.lesiw | Directora ▾` y `Salir`) tenga suficiente margen derecho (`padding-right`), no se corte en el borde en resoluciones de notebook (`1366px`), y mantenga todos los botones exactamente a la misma altura (`38px`) tanto en Modo Claro como en Modo Oscuro.
>
> ### Verificación Final
> - Ejecuta `php -l` en todos los archivos PHP modificados y comprueba que no haya errores de sintaxis. Lista los archivos modificados y explica brevemente la causa raíz encontrada en la reapertura de la memoria anual.

L2. Estado inicial observado: HEAD `410ad204562f7f6dcc99f1661c4f1cc3a31498c5`, árbol limpio salvo cuatro archivos previamente modificados y preservados: `docs/backlog-maestro.md`, `storage/test_plan_evidence.json`, `tests/urgent-defense-http.php` y `tests/fixtures/urgent-defense-ui.php`. Sin cambios de fuente ni commit en esta unidad documental.
