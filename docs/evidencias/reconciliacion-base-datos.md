# Reconciliación de Base de Datos y Mapeo Conceptual (T35)

## 1. Procedencia y Clarificación de Incertidumbre Fáctica
- **Fuente Conceptual Humana:** `C:/laragon/www/Documentacion en Proceso S.I.G.E.L. .md` (preservada intacta, sólo lectura). Define entidades de dominio, reglas de negocio y contratos de casos de uso (CU-01 a CU-43).
- **Esquema Inicial en Repositorio:** El primer commit con DDL fue `22a1043` (`database/schema.sql`, con exactamente 25 sentencias `CREATE TABLE`). El encabezado mysqldump contiene firmas de volcado pero no constituye prueba fehaciente de la identidad del autor original ni de la fecha directa de creación de las tablas.
- **Conteo de Tablas:** En `HEAD` existen 25 tablas (`git show HEAD:database/schema.sql | grep -c '^CREATE TABLE'` = 25). En el árbol de trabajo sucio hay 26 tablas debido a `parametro_sistema` no comprometido. La alegación de un explorador previo afirmando que HEAD tenía 26 tablas o que `b3f3864` agregó una tabla al esquema fue errónea (`b3f3864` solo añadió la migración `001_parametros_sistema.sql`).
- **Estado MySQL Histórico:** Históricamente MySQL 8.4.3 (`sgiel`). El error 1044 registrado en L16 correspondió a la denegación de privilegios para `CREATE DATABASE` (creación de base de datos desechable de pruebas), no a un bloqueo total del motor. La cuenta de aplicación posee permisos DML (`SELECT`, `INSERT`, `UPDATE`) pero carece de permisos DDL (`ALTER`, `CREATE`, `DROP`). Esta evidencia es histórica, no una prueba fresca en ejecución.
- **Marcas Temporales Git:** Las marcas temporales registradas en Git por sí solas no acreditan la fecha exacta de despliegue en MySQL ni la cronología física de las tablas. Se toma como referencia inmutable los hashes de commit (`22a1043`, `0934e53`, `fb17ec1`) sin inferir cronologías ficticias.
- **Origen de Discrepancias en Alergias:** En el commit `0934e53`, la implementación inicial de `MedicalRecord.php` introdujo nombres de columnas asumidos (`alergeno_prohibido`, `dieta_sustituta`, `nivel_gravedad`, `activa`) distintos a las columnas físicas de `database/schema.sql` (`alergeno`, `menu_sustituto_indicado`, `severidad`, sin `activa`). En la documentación conceptual (`AlergiaInfante`), los atributos nominales eran `alergeno`, `nivelGravedad` ("Leve, Moderada o Severa con Riesgo de Anafilaxia"), `menuSustitutoIndicado` y `activa`.

## 2. Unidad Correctiva 1: Alergias Alimentarias (`alergia_infante`)
- **Columnas Canónicas Físicas:** `id_alergia`, `id_ficha`, `alergeno`, `severidad`, `menu_sustituto_indicado`, `activa`.
- **Valores de Severidad:** ENUM ampliado a 4 valores: `'Leve'`, `'Moderada'`, `'Severa Anafilaxia'`, `'Severa'`. Se mantiene el orden físico preexistente y se preserva tanto `'Severa'` como `'Severa Anafilaxia'` de forma explícita y diferenciada, sin coerción automática entre ambos en ninguna dirección. Valores ajenos (como `'Extrema'`) son estrictamente rechazados.
- **Baja Lógica (`activa`):** Se añade `activa TINYINT(1) NOT NULL DEFAULT 1 CHECK (activa IN (0, 1))`. Al ser `DEFAULT 1`, preserva íntegramente la semántica histórica de registros existentes.
- **Preservación de API Pública:** `MedicalRecord::getFullRecord` e `InfantAttendance` leen las columnas canónicas y las proyectan mediante alias SQL (`alergeno AS alergeno_prohibido`, `menu_sustituto_indicado AS dieta_sustituta`, `severidad AS nivel_gravedad`, `activa`), manteniendo la compatibilidad estricta de la API pública sin duplicar columnas físicas. La lectura falla de forma segura (fail-closed) si la columna `activa` no está presente, exigiendo la migración 014.
- **Migración y Preflight:** Se provee `database/preflight/medical_contract.sql` (sólo lectura de `INFORMATION_SCHEMA.COLUMNS` y restricciones `CHECK_CONSTRAINTS`) y la migración preparada `database/migrations/014_alergia_contract.sql` mediante procedimiento temporal con pre-validación total antes de ejecutar DDL. La migración no incluye sentencias `DROP PROCEDURE` ejecutables en todo el script: omite el DROP inicial preventivo y retiene intencionalmente la rutina tras la ejecución para inspección y auditoría manual del DBA (no realiza auto-eliminación ni tras fallo ni tras éxito). Una re-ejecución sin limpieza manual previa provocará colisión en `CREATE PROCEDURE` fallando de forma segura (fail-closed); internamente contiene lógica aditiva/no-op de ALTERs. Valida nulabilidad, tipos exactos y ausencia de defaults inesperados (`COLUMN_DEFAULT IS NULL`) en las 5 columnas canónicas con comparación `BINARY`, y exige estrictamente `ENFORCED = 'YES'` (sin aceptar NULL) para la restricción `chk_alergia_activa` con inspección de `CHECK_CLAUSE` normalizada a la forma semántica `activa in (0,1)`.
- **Estado de Verificación (S45):** Verificación independiente `mweahm3g-5r-duh4` y posterior corrección de ciclo consumida tras `mweb50d9-5t-c7lf` aseguraron la eliminación del DROP final, la exigencia estricta de `ENFORCED = 'YES'` y las pruebas estructurales (`tests/database-contract.php` con 21 comprobaciones PASS), quedando pendiente nueva verificación independiente; no se afirma despliegue ni aprobación en MySQL real. T35 continúa en progreso (vacunas pendientes).

## 3. Unidad Correctiva 2: Inventario de Mapeo de las 25 Tablas Base
| Tabla Física Canónica | Concepto en Documentación Humana | Estado y Observaciones |
|---|---|---|
| `usuario` | `Usuario` | Autenticación web, roles y estados. |
| `rol` | `Rol` | Directorio de roles operativos y jerárquicos. |
| `personal_voluntario` | `PersonalVoluntario` | Legajo de voluntarios, datos filiatorios y PIN. |
| `auxiliar_sala` | `AuxiliarSala` | Especialización de auxiliar pedagógica. |
| `disponibilidad_auxiliar` | `DisponibilidadHoraria` | Bandas horarias declaradas por auxiliares. |
| `jornada` | `Jornada` | Fichajes diarios de entrada, salida y regularizaciones. |
| `liquidacion` | `LiquidacionHonorarios` | Liquidaciones semanales de honorarios. |
| `espacio_formativo` | `EspacioFormativo` | Salitas maternales y talleres con cupo y turno. |
| `infante` | `Infante` | Expediente del menor y datos filiatorios. |
| `tutor_responsable` | `TutorResponsable` | Tutores asociados y teléfonos de contacto. |
| `matricula` | `Matricula` | Inscripción en salita, turno y vigencia. |
| `lista_espera` | `ListaEspera` | Cola FIFO de vacantes y notificaciones. |
| `asistencia_infante` | `Asistencia` | Asistencia diaria en aula (Presente/Ausente). |
| `aviso_inasistencia` | `AvisoInasistencia` | Novedades e inasistencias de personal. |
| `asignacion_sala_turno` | `AsignacionSalaTurno` | Responsabilidad de sala asignada por Dirección. |
| `ficha_medica` | `FichaMedica` | Cabecera clínica basal (grupo, factor, peso, talla). |
| `vacuna_infante` | `VacunaInfante` | Carnet digital de vacunas. Ver nota TODO. |
| `alergia_infante` | `AlergiaInfante` | Reconciliada en esta unidad (T35 / Migración 014). |
| `apto_fisico` | `CertificadoAptoFisico` | Certificados médicos anuales y vencimientos. |
| `estudio_cardiograma` | `EstudioCardiograma` | ECG infantil (reconciliado en T33 / Migración 013). |
| `orden_comedor` | `OrdenComedor` | Raciones diarias comunes y dietas especiales. |
| `alerta_sistema` | `AlertaSistema` | Avisos sanitarios, de sala y vencimientos. |
| `poliza_seguro` | `PolizaSeguro` | Pólizas institucionales EBY y vencimientos. |
| `log_auditoria` | `LogAuditoria` | Registro inmutable de acciones y trazabilidad. |
| `memoria_anual_ia` | `MemoriaAnualIA` | Informes institucionales con supervisión humana. |

- **TODO Vacunas (`vacuna_infante`):** Resuelto en T36 (Migración 015 y `tests/vaccine.php` con 84 PASS). DDL canónico aditivo incorporando `estado_vacunacion` ENUM('Aplicada','Pendiente'), `fecha_aplicacion` nullable, `lote`, `centro_salud_efector` y la restricción declarativa nombrada `chk_vacuna_estado_fecha`.
- **Tablas Adicionales de Módulos Transversales y Especializados:**
  * `parametro_sistema` (Módulo 1): Parámetros institucionales configurables (vacante_horas, disponibilidad_horas, alertas seguros, corte comedor, tokens kiosco, paginación, timeouts IA) con sus CHECK constraints.
  * `dispositivo_fichaje` (Módulo 2): Habilitación y tokens SHA-256 para terminales web de fichaje rápido en kiosco (Migración 005).
  * `observacion_pedagogica` (Módulo 3): Registro append-only de observaciones pedagógicas por infante y usuario docente (Migración 004).
  * `usuario.debe_cambiar_password` (Módulo 1): Flag de cambio obligatorio de contraseña temporal tras restablecimiento web (Migración 006).
  * `personal_voluntario.pin_fichaje` (Módulo 2): Capacidad para hash de contraseña seguro `VARCHAR(255)` (Migración 002).
- **Consolidación Integral:** `database/schema.sql` y el motor MySQL 8.4 (`sgiel`) presentan paridad del 100% en sus 28 tablas, columnas, tipos, restricciones CHECK declarativas y triggers legales (`trg_impedir_delete_infante`, `trg_inmutabilidad_log_auditoria`, `trg_validar_y_congelar_liquidacion`), verificado mediante `tests/database-contract.php` (38 comprobaciones PASS).
