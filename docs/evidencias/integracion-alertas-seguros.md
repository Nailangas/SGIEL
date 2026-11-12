# Integración de anticipación de alertas de seguros (T31)

Este documento registra la especificación, evidencia técnica del autor, trazabilidad Git y el resultado de la verificación independiente del candidato aislado de alertas de seguro. No certifica entrega de módulo, despliegue en producción ni revisión RDD aprobada.

## 1. Reglas de negocio y alcance del candidato

La anticipación para emitir alertas de pólizas de seguro próximas a vencer se configura en Parámetros del sistema en días (rango 1–365, valor inicial 7 días). El proceso de automatización evalúa las pólizas vigentes con fecha de vencimiento dentro de la ventana configurada respecto a la fecha actual y genera alertas críticas nominales, deduplicando avisos no leídos para evitar repeticiones en el mismo día.

En una instalación nueva se aplica la migración 001 y posteriormente la 008 en orden numérico. En una instalación existente con 001 aplicada, la migración 008 añade exclusivamente la columna `alerta_seguro_dias`. Verificar respaldo y compatibilidad con MySQL 8.4 antes de migrar. Ante esquemas heredados sin la columna, la lectura utiliza el valor por defecto de 7 días y la operación de guardado falla de forma segura (fail-closed) sin modificar el registro ni registrar auditoría espuria.

La configuración conserva versión y auditoría (`log_auditoria`, acción `Modificar Parametros`) mediante el modelo `ParametroSistema`. Conserva campos omitidos (si un cliente omite `alerta_seguro_dias`, se preserva el valor almacenado previo). Rechaza entradas inválidas (valores negativos, cero, cadenas alfanuméricas, valores superiores a 365 y tipos no escalares) lanzando `InvalidArgumentException` sin mutar el registro ni añadir eventos de auditoría.

No modifica la vigencia de vacantes (120hs en esquema histórico y 72hs por defecto configurable) ni altera el corte de turno de comedor (13:00). La automatización en `CronAutomations` añade exclusivamente la comprobación de seguros dentro de `runAll()`, preservando intactos los métodos y flujos ajenos (cierre de jornadas, inasistencias de personal y vacantes).

La verificación del autor se ejecuta en SQLite en memoria aislado; no demuestra integración HTTP completa, concurrencia en MySQL 8.4 ni programador de tareas en producción.

## 2. Artefactos del candidato aislado sobre HEAD 24d2981

El candidato fue construido de forma hermética sobre HEAD `24d2981`, sin tocar archivos del árbol productivo de trabajo:
- **Directorio de aislamiento:** `odd/candidates/insurance-alert/`
- **Parche Git:** `odd/candidates/insurance-alert.patch`
- **Manifiesto:** `odd/candidates/insurance-alert-manifest.json`
- **Total de cambios:** 7 archivos (80 inserciones, 9 eliminaciones):
  1. `database/migrations/008_alerta_seguro_dias.sql` (ADD exclusivo de la columna `alerta_seguro_dias INT NOT NULL DEFAULT 7`)
  2. `docs/evidencias/alertas-seguros.md` (documentación de reglas de negocio y parámetros)
  3. `models/CronAutomations.php` (lectura de `alerta_seguro_dias` y generación nominal deduplicada)
  4. `models/ParametroSistema.php` (validación 1–365, lectura fallback 7, fail-closed y auditoría)
  5. `tests/dining-cutoff-parameters.php` (regresión mínima de comedor en fixture adaptado)
  6. `tests/insurance-alert-parameters.php` (suite enfocada de 16 comprobaciones)
  7. `views/settings/index.php` (campo numérico en formulario de configuración de Directora)

## 3. Evidencia del autor (GREEN + PRESERVE + LINT + DIFERENCIAL)

1. **RED:** En la línea base limpia de HEAD `24d2981`, guardar una anticipación de 14 días no tiene efecto por ausencia del campo en el modelo y en el esquema.
2. **GREEN (16 PASS):** `php tests/insurance-alert-parameters.php` en SQLite aislado aprueba 16 comprobaciones deterministas:
   - Valor predeterminado 7 días en esquema con migración.
   - Guardado exitoso de 14 días, avance de versión a 2 y registro exacto en `log_auditoria`.
   - Disparo correcto del límite a 14 días en `CronAutomations::runAll()`.
   - Deduplicación estricta de alertas críticas no leídas en la misma fecha (0 alertas en segunda corrida).
   - Conservación de valor almacenado (14) cuando la solicitud omite el campo.
   - Guardado exitoso y disparo correcto de límite a 30 días.
   - Rechazo de valores inválidos (`0`, `-1`, `bad`, `366`, enteros gigantescos, arrays) con preservación exacta de versión y auditoría.
   - Compatibilidad hacia atrás con esquema legado sin columna: lectura devuelve 7 por defecto.
   - Límite legado de 7 días operativo en cron.
   - Falla cerrada (*fail-closed*) ante guardado en esquema legado: `PDOException` capturada, versión 1 inalterada y cero filas espurias en `log_auditoria`.
3. **PRESERVE (21 PASS):** `php tests/dining-cutoff-parameters.php` conserva sus 21 comprobaciones de corte de comedor sin regresiones tras agregar la columna en el fixture.
4. **LINT (5 PASS):** Comprobación sintáctica `php -l` aprobada en los 5 archivos PHP modificados.
5. **Diferencial de contratos compartidos:** Script diferencial ejecutado contra copia base de HEAD `24d2981` y candidato; demostró paridad estricta (stdout, stderr y exit 0 idénticos) para métodos públicos no vinculados de `CronAutomations` y validación de disponibilidad 12/24.

## 4. Incidente de verificación independiente y prueba incontrastable de fuentes

El padre indexó selectivamente los 7 archivos del candidato y comprobó la aplicabilidad del parche con `git apply --cached --check`. Posteriormente, se invocó al verificador independiente `mwe3tuzq-55-2v37`.

El verificador independiente se detuvo ejecutando **0 pruebas**, citando textualmente como motivo de bloqueo:
> `tests/insurance-alert-parameters.php requires VacancyReservations absent payload`

### Prueba de lectura de archivo en el índice (`git show`)

El padre inspeccionó inmediatamente la fuente exacta presente en el índice Git mediante el comando:
```bash
git show :tests/insurance-alert-parameters.php
```

El contenido exacto verificado de las líneas 1 a 6 de `tests/insurance-alert-parameters.php` en el índice es:
```php
<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/ParametroSistema.php';
require dirname(__DIR__) . '/models/CronAutomations.php';
function checkInsurance(bool $ok, string $name): void { if (!$ok) throw new RuntimeException('FAIL ' . $name); echo "PASS $name\n"; }
```

**Conclusión incontrastable:**
1. El archivo de prueba `tests/insurance-alert-parameters.php` requiere **única y exclusivamente** `models/ParametroSistema.php` y `models/CronAutomations.php`.
2. En ninguna línea del archivo existe una sentencia `require`, `include` ni uso de la clase `VacancyReservations`.
3. La supuesta dependencia no existía en la fuente del índice. La alegación del verificador contradijo el candidato exacto, tratándose de un incidente de selección de fuentes o contaminación ambiental del arnés de verificación (por ejemplo, lectura errónea de archivos del espacio de trabajo sucio circundante fuera del índice).
4. El incidente es el primer fallo de selección de fuentes con 0 pruebas ejecutadas en el arnés independiente para este módulo; no constituye un fallo de ejecución ni un error del código aplicativo.

## 5. Acciones de Git y preservación del árbol

- Conforme a la disciplina de pruebas, **no se realizó ningún reintento automático** bajo las mismas restricciones.
- El padre retiró del índice únicamente sus 7 rutas mediante `git restore --staged -- ...`.
- El índice de Git quedó completamente **vacío**.
- HEAD permanece intacto en `24d2981`.
- No se realizó ningún commit nuevo de código ni escrituras en archivos productivos del árbol de trabajo.
- Se preserva la evidencia del autor (16+21 PASS), pero no se da por aceptada como verificación independiente.
- La evaluación RDD nativa no se ejecutó sobre este candidato; la declaración previa de inasequibilidad por archivos no rastreados permanece separada.

## 6. Advertencia arquitectónica contra contaminación de alcance

**Queda estrictamente prohibido agregar una dependencia ficticia a `VacancyReservations`** en `tests/insurance-alert-parameters.php` o en el manifiesto para intentar resolver la lectura errónea del verificador. Hacerlo arrastraría indebidamente el modelo `VacancyReservations` y la lógica compleja de baja lógica de matrículas (CU26 / T10), cuyo alcance se encuentra actualmente bloqueado e incompleto. Los artefactos de producción y prueba del candidato no deben ser mutados incorrectamente.

## 7. Estado actual y requisitos para desbloqueo

- **Estado:** T31 — Candidato aislado de alerta de seguros: **pendiente de verificación / bloqueado**.
- **Desbloqueo requerido:** Un nuevo intento independiente acotado explícito, autorizado formalmente, que asegure que el entorno de verificación extraiga única y exclusivamente la raíz exacta de los blobs indexados (`git checkout-index` o archivo tar hermético del índice), con verificación previa de guardas y sin contaminar el fixture con archivos no rastreados del árbol de trabajo.
- **Pendientes de producción:** Validación y aplicación de la migración 008 en MySQL 8.4 real, integración con controladores y vistas HTTP con autenticación de Directora y CSRF, y revisión independiente de seguridad.
