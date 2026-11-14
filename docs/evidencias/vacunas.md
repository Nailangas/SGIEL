# Evidencia de Implementación: Carnet de Vacunación Infantil (CU-32 / T36)

## 1. Contexto y Objetivos

- **Caso de Uso**: CU-32 (Registrar vacuna de infante), Contrato 16 (`registrarVacunaInfante`), Especificación Tabla 18.
- **Objetivo**: Proveer un registro sanitario preventivo y no punitivo de dosis de vacunas aplicadas y pendientes asociadas a la Ficha Médica del menor en 3FN, garantizando integridad referencial, seguridad de roles, auditoría atómica con privacidad y control de duplicados y transiciones de estado.
- **Alcance acotado**: Implementación del contrato estricto de registro y actualización en la aplicación, DDL canónico aditivo, migración preparada y suite de pruebas determinista en SQLite.

---

## 2. Contrato de Datos y Compatibilidad

### 2.1. Estructura física en base de datos (`vacuna_infante`)
- `id_vacuna`: INT UNSIGNED AUTO_INCREMENT PK.
- `id_ficha`: INT UNSIGNED FK a `ficha_medica(id_ficha)`.
- `nombre_vacuna`: VARCHAR(100) NOT NULL (longitud del esquema canónico base).
- `dosis`: VARCHAR(50) NOT NULL (longitud del esquema canónico base).
- `estado_vacunacion`: ENUM('Aplicada', 'Pendiente') NOT NULL DEFAULT 'Aplicada' (compatible con el estado físico preexistente en código y vistas; el concepto documental `estado_dosis` se satisface mediante alias aditivo en el modelo).
- `fecha_aplicacion`: DATE DEFAULT NULL (nullable para soportar dosis en estado Pendiente; las filas históricas existentes con fecha conservan su valor y asumen 'Aplicada').
- `lote`: VARCHAR(40) DEFAULT NULL (opcional, longitud Unicode acotada).
- `centro_salud_efector`: VARCHAR(100) DEFAULT NULL (opcional, longitud Unicode acotada).
- `uk_ficha_vacuna_dosis`: Clave única compuesta `(id_ficha, nombre_vacuna, dosis)`.
- `chk_vacuna_estado_fecha`: Restricción CHECK de invariante de estado y fecha: `((estado_vacunacion = 'Aplicada' AND fecha_aplicacion IS NOT NULL) OR (estado_vacunacion = 'Pendiente' AND fecha_aplicacion IS NULL))`. Garantiza a nivel de base de datos que ninguna fila pueda registrar 'Aplicada' sin fecha ni 'Pendiente' con fecha.

### 2.2. Firma pública de `MedicalRecord::addVaccine`
Se preserva la compatibilidad con los 6 argumentos legados, admitiendo parámetros opcionales al final:
```php
public function addVaccine(
    int $idFicha,
    string $nombre,
    string $dosis,
    string $estado,
    ?string $fecha,
    int $userId,
    ?int $idInfante = null,
    ?string $lote = null,
    ?string $centroSalud = null
): int
```
Cuando `$idInfante` no es provisto por el llamador, se resuelve la filiación mediante la cabecera `ficha_medica` garantizando la validación de fecha de nacimiento.

### 2.3. Lectura pública en `MedicalRecord::getFullRecord`
`getFullRecord` provee claves de compatibilidad aditivas para no quebrar interfaces existentes:
- `estado_dosis`: alias proyectado desde `estado_vacunacion`.
- `centro_salud`: alias proyectado desde `centro_salud_efector`.

---

## 3. Reglas de Negocio y Seguridad

1. **Autorización Directiva**:
   - Solo la Directora activa (`DirectorPolicy` con verificación de `personal_voluntario.funcion_operativa = 'Directora' AND activo = 1` y bloqueo de fila con `FOR UPDATE` en MySQL) tiene permisos para registrar o actualizar vacunas.
   - Peticiones de otros roles (Auxiliar de Sala, Personal Administrativo genérico o Directoras inactivas) son rechazadas con HTTP 403 (`DomainException`).

2. **Correspondencia Ficha-Infante**:
   - Se valida que `id_ficha` pertenezca efectivamente a `id_infante`. En caso de discordancia se rechaza con HTTP 409 (`InvalidArgumentException`).

3. **Validación de Fechas**:
   - Formato estricto calendario `Y-m-d` con año en rango `1000..9999` (rechazo de fechas bisiestas inválidas o nulos embebidos).
   - Se exige que el infante posea fecha de nacimiento registrada.
   - La fecha de aplicación debe ser posterior o igual a la fecha de nacimiento del menor (`>= fecha_nacimiento`).
   - No se impone una restricción arbitraria no solicitada de `<= hoy`.

4. **Tratamiento por Estado**:
   - **Aplicada**: Requiere fecha real obligatoria.
   - **Pendiente**: Exige `fecha_aplicacion = NULL`. Si se envía una fecha junto a un estado 'Pendiente', el sistema la rechaza como contradictoria con HTTP 409 (no se descarta silenciosamente).
   - En la interfaz (`views/medical/index.php`), se eliminó el valor predeterminado `today` y el atributo `required` incondicional en el selector de fecha.

5. **Transición Pendiente a Aplicada**:
   - Cuando se ingresa una vacuna cuya combinación `(id_ficha, nombre_vacuna, dosis)` ya existe como 'Pendiente' y se envía como 'Aplicada' con fecha válida:
     - Se actualiza la fila existente conservando el mismo `id_vacuna`.
     - Se genera una única entrada de auditoría atómica (`accion = 'Actualizar Dosis Vacuna'`).

6. **Control de Duplicados**:
   - **Aplicada duplicada**: Si la dosis ya figura como 'Aplicada', se rechaza con HTTP 409 informando la fecha real asentada. No se mutan datos ni contadores de auditoría.
   - **Pendiente duplicada**: Si ya figura como 'Pendiente', se rechaza con HTTP 409. No se mutan datos ni auditoría.

7. **Privacidad en Auditoría**:
   - En cumplimiento de la Ley N° 25.326, el detalle de auditoría (`detalle_cambio`) omite deliberadamente datos clínicos sensibles (no se asienta el nombre de la vacuna, número de lote ni centro de salud).

8. **Atomicidad y Fallo Seguro**:
   - Cualquier error de inserción en `log_auditoria` provoca rollback transaccional completo (`PDO::rollBack()`), retornando HTTP 500 genérico sin revelar excepciones de base de datos internas.

---

## 4. Brechas Funcionales Documentadas (Gaps)

1. **Catálogo Oficial Nacional**:
   - CU-32 menciona un catálogo oficial (BCG, Hepatitis B, etc.). Para evitar fingir un catálogo fijo e inventar restricciones no especificadas en la base de datos física, se implementó entrada textual libre con límites Unicode estrictos (nombre <= 100, dosis <= 50, lote <= 40, centro <= 100).
2. **Alertas de Acompañamiento Social**:
   - El CU-32 menciona desactivar alertas de acompañamiento al aplicar una dosis pendiente. El motor de alertas de seguimiento social pediátrico permanece segregado y pendiente fuera de este caso acotado.

---

## 5. DDL y Migración

- `database/schema.sql`: Hunk exclusivo en `vacuna_infante` añadiendo `estado_vacunacion`, `fecha_aplicacion` nullable, `lote`, `centro_salud_efector` y la restricción named CHECK `chk_vacuna_estado_fecha`.
- `database/migrations/015_vacuna_contract.sql`: Procedimiento `sgiel_migrate_015()` fail-closed que valida exhaustivamente antes de cualquier DDL:
  1. Base de datos activa seleccionada (`DATABASE() IS NOT NULL`).
  2. Existencia de la tabla base `vacuna_infante` con motor InnoDB (`TABLE_TYPE = 'BASE TABLE'`, `ENGINE = 'InnoDB'`).
  3. Rechazo estricto de columnas generadas virtuales o almacenadas (`EXTRA LIKE '%GENERATED%'` o `GENERATION_EXPRESSION IS NOT NULL`).
  4. Lista blanca canónica de 8 columnas (`id_vacuna`, `id_ficha`, `nombre_vacuna`, `dosis`, `fecha_aplicacion`, `estado_vacunacion`, `lote`, `centro_salud_efector`): aborta inmediatamente ante cualquier columna inesperada ajena.
  5. Atributos estructurales de columnas base: `id_vacuna` (int NOT NULL AUTO_INCREMENT sin DEFAULT, signed), `id_ficha` (int NOT NULL sin DEFAULT), `nombre_vacuna` (varchar(100) NOT NULL sin DEFAULT), `dosis` (varchar(50) NOT NULL sin DEFAULT).
  6. Clave primaria exacta: exactamente una columna y debe ser `id_vacuna`.
  7. Clave única ordenada exacta: exactamente una restricción UNIQUE en `TABLE_CONSTRAINTS`, exactamente 3 columnas en orden `(id_ficha, nombre_vacuna, dosis)`, sin columnas extra y validación en `STATISTICS` de ausencia de prefijos parciales (`SUB_PART IS NULL`) o expresiones funcionales (`EXPRESSION IS NULL`).
  8. Clave foránea única exacta: exactamente una restricción FOREIGN KEY, columna única `id_ficha` referenciando a `ficha_medica(id_ficha)` en la base de datos activa (`v_active_db`), verificada además en `REFERENTIAL_CONSTRAINTS`.
  9. Columnas aditivas/nulleables: validación exhaustiva de `fecha_aplicacion` (date DEFAULT NULL), `estado_vacunacion` (enum('Aplicada','Pendiente') NOT NULL DEFAULT 'Aplicada'), `lote` (varchar(40) NULL DEFAULT NULL), `centro_salud_efector` (varchar(100) NULL DEFAULT NULL).
  10. Prevalidación de filas históricas incompatibles (`v_inconsistent_rows = 0`) antes de cualquier DDL.
  11. Validación de `chk_vacuna_estado_fecha` enforzada con `ENFORCED = 'YES'` y forma semántica normalizada.
  12. Retención intencional de rutina sin `DROP PROCEDURE` ejecutable.
- `database/preflight/vaccine_contract.sql`: Script de inspección previa de solo lectura de metadatos incluyendo `TABLES`, `COLUMNS`, auditoría de lista blanca de columnas inesperadas, auditoría de columnas generadas, `TABLE_CONSTRAINTS`, `CHECK_CONSTRAINTS` (expresiones), `KEY_COLUMN_USAGE` (formas ordenadas de claves foráneas, únicas y PK), `REFERENTIAL_CONSTRAINTS` y `STATISTICS` (subpartes y expresiones de índices).
- `tests/fixtures/vaccine-schema.sql`: Fixture canónico SQLite con la restricción named CHECK `chk_vacuna_estado_fecha`.

---

## 6. Evidencia de Pruebas TDD

- **Fase RED (Ciclo nuevo de guardas SQL S48/L101-L102)**: `php tests/vaccine.php` falló deterministamente con exit code 255:
  `Fatal error: Uncaught RuntimeException: FAIL: migration 015 rejects unexpected columns using canonical 8-column allowlist before DDL in tests/vaccine.php:43`
- **Fase GREEN (tras implementación completa de guardas fail-closed)**: 84 comprobaciones unitarias, estructurales, SQL sintético y de integración HTTP pasando con exit code 0.
  - Aserciones de metadatos agregadas en `tests/vaccine.php`: rechazo de columnas ajenas a allowlist canónica de 8, validación de BASE TABLE e InnoDB, rechazo de columnas generadas, atributos estructurales de `id_vacuna` (int, signed, AUTO_INCREMENT), aserción de PRIMARY KEY exacta `(id_vacuna)`, aserción de forma ordenada de clave única `(id_ficha, nombre_vacuna, dosis)` sin subpartes/expresiones, aserción de clave foránea `id_ficha -> ficha_medica.id_ficha` en la base activa con `REFERENTIAL_CONSTRAINTS`, precedencia estricta de todas las guardas antes de cualquier sentencia ALTER TABLE, y cobertura exhaustiva de preflight con `REFERENTIAL_CONSTRAINTS` y `STATISTICS`.
  - Comprobaciones sintéticas SQLite: intentos directos de `INSERT ('Aplicada', NULL)` y `INSERT ('Pendiente', '2022-01-01')` son rechazados directamente por la restricción CHECK `chk_vacuna_estado_fecha` sin alterar los contadores de filas.
- **Regresiones (7 suites médicas)**:
  - `tests/medical-basic.php`: 28 PASS.
  - `tests/medical-basic-http.php`: 10 PASS.
  - `tests/kitchen-rations.php`: 6 PASS.
  - `tests/allergy.php`: 36 PASS.
  - `tests/medical-clearance.php`: 28 PASS.
  - `tests/cardiogram.php`: 41 PASS.
  - `tests/database-contract.php`: 21 PASS.
  - **Total general**: 254 comprobaciones PASS (84 enfocadas + 170 regresiones, 8 comandos exit code 0, stderr vacío).
  - **Sintaxis y estilo**: 8 lints PHP limpios y `git diff --check` limpio.
- **Límites de prueba**: Sin ejecución en MySQL 8.4 productivo ni concurrencia probada en entorno de producción; las pruebas estáticas de SQL no demuestran ejecución real en MySQL. Catálogo oficial nacional y alertas de seguimiento social pediátrico permanecen pendientes fuera de este alcance acotado.

## Verificación independiente y estado del ciclo

- Ciclo histórico previo L99-L100: verificador `mwf8ywh9-6a-ztq7` reportó 242 PASS; corrección agrupada previa agotada y preservada intacta.
- Nuevo ciclo acotado S48 / L101-L102: guardas SQL de migración 015 y preflight completadas cerrando las brechas de lista blanca de columnas, motor InnoDB, rechazo de columnas generadas, forma exacta de clave primaria, forma ordenada exacta de clave única compuesta sin prefijos ni expresiones funcionales, y clave foránea estricta referenciando `ficha_medica.id_ficha` en la base activa con `REFERENTIAL_CONSTRAINTS`. Total verificado por el autor: 254 comprobaciones PASS (84 vacunas + 170 regresiones), 8 comandos exit 0, 8 lints PASS, diff limpio. Sin ejecución en MySQL real, sin commit ni push.

## S48: guardas estructurales y evidencia pendiente

Escritor mwf981kf-6b-sb2d agregó inventario canónico, validación de tabla y columnas generadas, PK/UK/FK exactas antes del primer ALTER y preflight ampliado. RED255 observado antes de implementar allowlist; escritor254PASS y ocho lints.

Independiente mwf9kg2h-6c-1wes confirmó las guardas estáticas y siete suites aprobadas:84+28+10+6+36+28+41=233 controles; ocho lints aprobados. Su resumen173 es un error aritmético, no otro total ejecutado. El octavo comando database-contract falló exit255 antes de sus comprobaciones porque su copia aislada omitió el archivo existente database/preflight/medical_contract.sql. No hubo reintento ni modificación correctiva de la aplicación. Falta nueva autorización acotada para ejecutar ese contrato tras preparar el manifiesto completo.

Esto sustituye el anterior bloqueo de guardas SQL: implementadas y revisadas estáticamente, pero el conjunto de evidencia independiente no está completo. MySQL real, concurrencia, catálogo y alertas continúan pendientes. Sin commit/push/base real.

## Cierre de la evidencia acotada S49

Nuevo intento autorizado: independiente mwfal1qo-6d-95w1 completó database-contract (21 PASS, exit0, stderr vacío) con nueve archivos y hashes verificados antes/después. Completa233+21=254 controles independientes del candidato sin cambios, ejecutados en dos intentos documentados; no equivale a una sola corrida de254. La preparación fallida anterior se conserva como historia, no defecto funcional. Registro de vacunas y guardas estáticas acreditados dentro del alcance descrito; catálogo, alertas, revisión nativa y ejecución MySQL siguen separados.

## T44: sugerencias oficiales locales

La vista ofrece ocho nombres de vacunas presentes en la [fuente oficial del Ministerio de Salud](https://www.argentina.gob.ar/salud/vacunas/vacunacion-lactantes) y las denominaciones de dosis del CU32 mediante datalists editables en el propio archivo de vista. Son sugerencias de un subconjunto, no un catálogo oficial exhaustivo ni un calendario clínico. Se conserva entrada libre para denominaciones históricas y otras indicaciones. No hay peticiones de red durante la carga de la ficha ni cambios en reglas del servidor.

RED exit255 al faltar datalist; GREEN cinco controles de renderizado/entrada libre más199 regresiones, job17 exit0; dos lints y diffcheck aprobados. Ejecutar `php tests/vaccine-suggestions.php`. No se probaron navegadores reales ni despliegue. Risk T44: none — opciones de ayuda no restrictivas, sin cambios en ayudantes compartidos o datos persistidos.

## Alertas internas vinculadas por dosis — T1, S1–S4

Implementación acotada actual: cada dosis **nueva** Pendiente crea una alerta `Dosis Pendiente`, prioridad `Media`, mensaje fijo «Hay una dosis pendiente de seguimiento.», sin identidad, vacuna, fecha clínica ni enlace externo. La dosis guarda `id_alerta_pendiente`; UNIQUE/FK preparados impiden reutilizar el vínculo. Al aplicar esa misma dosis se marca `leida = 1` únicamente su alerta por ID y tipo. Las dosis históricas sin vínculo permanecen sin vínculo: no se inventa una resolución ni se hace backfill.

Se reutiliza `MedicalRecord::addVaccine` y su transacción/auditoría, preservando autorización Directora activa con bloqueo, correspondencia ficha/infante, validaciones y rechazo de transacción ya iniciada por el llamador. El patrón de inserción y enlace sigue `NoticeOfAbsence`; no existe helper general de creación de alertas ni se introduce un `SystemAlert` sin consumidores. No cambian lectores generales ni otros tipos de alerta; el nuevo mensaje no requiere desanonimización ni enlaces médicos.

Preparados, **no ejecutados**: migración [016](../../database/migrations/016_vaccine_pending_alert.sql) y [preflight](../../database/preflight/vaccine_pending_alert.sql). Aplicación posterior a 015, respaldo y mantenimiento exclusivo necesarios: valida inventario/tipos/defaults/generadas, PK/UK/FK, CHECK enforzado y filas antes de DDL. Rechaza variantes, despliegues parciales y repetición; conserva rutina para inspección DBA. DDL MySQL no es atómico: ante fallo parcial detenerse y decidir recuperación, nunca limpiar/reintentar automáticamente. La 015 histórica rechaza columnas nuevas de 016; no volver a ejecutar 015 después de 016.

Evidencia propia sintética: `php tests/vaccine-pending-alerts.php` RED exit 255 al faltar alerta vinculada; GREEN 28 PASS exit 0. Incluye independencia, legado sin enlace, rechazo sin mutación de dosis/alertas/auditoría/secuencias, fallo de creación/resolución/auditoría y transacción del llamador. `php tests/vaccine.php`: 84 PASS; sugerencias 5; básica 28; alergias 36; apto 28; cardiograma 41; contrato 29, todos exit 0. El runner de contrato ahora informa explícitamente SKIP de MySQL real por decisión humana; no cuenta comprobaciones de motor como aprobadas.

Sin inferencia de atrasos/calendario, mensajes externos, cambios UI ni consultas reales. Las comprobaciones de migración son estáticas; ejecución MySQL, serialización de metadatos y concurrencia **no verificadas**. T2 independiente completada según la evidencia siguiente; T3 revisión nativa/entrega completada para el candidato acotado según el cierre siguiente; no equivale a cierre de módulo.

Verificación independiente `mwgzjw1h-5-jjkx`, informada por el padre: S1–S4 cumplidas en aislamiento sintético, **279 PASS** (28 nuevas + 84 vacunas + 5 sugerencias + 28 básica + 36 alergias + 28 apto + 41 cardiograma + 29 contrato); cuatro lints y diffcheck exit 0. Seis regresiones médicas baseline coincidieron en stdout/exit; spot check del padre 28 PASS. No existe lector general de alertas para ejercitar: observación consultiva, no defecto UI solicitado. SQL no ejecutado y MySQL real/concurrencia no verificados. Actualización final exclusivamente documental, sin alterar comportamiento, pruebas ni SQL verificados.

Cierre informado por el padre: documentación en `ef4ed376e7c12ed133288bde1d8a3f13c4aabb6e`, funcionalidad en `a5178fcc35d4953d8afc1a949c0ca45c01c3a685`, sin push. Revisión nativa del slice exacto committedOnly cerrada con cuatro revisores y sin hallazgos devueltos; acknowledgement completado y autoridad burned. Evidencia terminal y hashes en [L10 del seguimiento](../../odd/tasks/vaccine-pending-alerts.md#log); no consultar ni repetir la revisión consumida. T1/T2/T3 done solo para entrega sintética acotada. SQL real, concurrencia y despliegue permanecen fuera de este ciclo y no verificados.
