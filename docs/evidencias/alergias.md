# CU-33: Registrar Alergias e Intolerancias Alimentarias

## Alcance y Reglas de Negocio
Implementa el registro, validación y consulta de restricciones alimentarias infantiles en la ficha médica fraccionada 3FN (`models/MedicalRecord.php`, `controllers/MedicalController.php`, `views/medical/index.php`), bajo el contrato de almacenamiento actual de la aplicación y documentando la discrepancia estructural con `database/schema.sql`:
- **Autorización:** Exclusiva de Directora activa (`DirectorPolicy`); Auxiliar de Sala, Administrador genérico e Inactiva son rechazados con HTTP 403. En la interfaz `views/medical/index.php`, el formulario de alta se muestra únicamente a usuarios directivos habilitados (`canAddApto`).
- **Contrato de Almacenamiento Reconciliado (T35 / Migración 014):**
  - Tabla canónica: `alergia_infante`.
  - Columnas físicas: `id_alergia` (PK), `id_ficha` (FK), `alergeno` (VARCHAR(100)), `severidad` (ENUM `'Leve'`, `'Moderada'`, `'Severa Anafilaxia'`, `'Severa'`), `menu_sustituto_indicado` (VARCHAR(255)), `activa` (TINYINT NOT NULL DEFAULT 1).
  - Proyección de API Pública: Las consultas (`MedicalRecord::getFullRecord` e `InfantAttendance`) utilizan alias SQL para proyectar `alergeno AS alergeno_prohibido`, `menu_sustituto_indicado AS dieta_sustituta`, `severidad AS nivel_gravedad` y `activa`, preservando las claves públicas sin duplicación de columnas físicas.
- **Categorías de Gravedad (Dataset Controlado de 4 Valores):**
  - Constante de clase: `MedicalRecord::NIVELES_ALERGIA = ['Leve', 'Moderada', 'Severa', 'Severa Anafilaxia']`.
  - El valor por defecto en la interfaz es `'Moderada'`.
  - Distinción estricta sin coerción: Se soportan tanto `'Severa'` como `'Severa Anafilaxia'` de forma explícita y diferenciada, persistiendo exactamente el valor provisto sin traducción automática en ninguna dirección. Valores no reconocidos (como `'Extrema'`) son rechazados con HTTP 409 controlado (`InvalidArgumentException`).
- **Validaciones de Entrada:**
  - Alérgeno y dieta sustituta obligatorios tras `trim()`.
  - Longitud Unicode máxima: `alergeno_prohibido` <= 100 caracteres, `dieta_sustituta` <= 255 caracteres (`mb_strlen`).
  - Rechazo de caracteres nulos (`\0`) y tipos no escalares (arreglos en POST) con HTTP 400 y mensaje exacto: `Datos de alergia alimentaria inválidos.`.
  - Correspondencia ficha/infante: Se valida que `id_ficha` pertenezca al `id_infante` indicado; mismatch rechazado con HTTP 409.
- **Privacidad y Auditoría Atómica:**
  - Transacción PDO atómica con inserción en `alergia_infante` y `log_auditoria`.
  - Secrecía clínica estricta: `log_auditoria.detalle_cambio` contiene exclusivamente metadatos institucionales (`Ficha $idFicha, Alergia registrada`) y omite el nombre del alimento/alérgeno, la dieta sustituta y la severidad clínica, preservando la privacidad del menor.
  - Rollback completo ante fallo de auditoría, devolviendo HTTP 500 genérico sin divulgar detalles internos SQL.
- **Compatibilidad de Firma Pública:**
  - `MedicalRecord::addAllergy(int $idFicha, string $alergeno, string $dieta, string $gravedad, int $userId, ?int $idInfante = null): void`.
  - Preserva compatibilidad con llamadores existentes de 5 argumentos (`return void`).
- **Interacción con Comedor (CU-36):**
  - Las consultas de asistencia y raciones detectan alergias activas al reemitir informes diarios. No se generan efectos colaterales de persistencia automática de pedidos dentro de la transacción de auditoría de ficha médica (CU-36 permanece pendiente de sincronización en vivo).
  - La dieta sustituta es una regla de negocio clínica obligatoria e inderogable (no parametrizable para desactivación).

## Reconciliación de Base de Datos y Migración 014
La discrepancia histórica entre las columnas físicas de `database/schema.sql` y el código de la aplicación ha sido resuelta bajo la tarea T35:

| Concepto | Columnas Físicas Canónicas | Clave en API Pública (Alias) | Estado T35 / Migración 014 |
|---|---|---|---|
| Identificador de Ficha | `id_ficha` int NOT NULL | `id_ficha` | Coincidente |
| Texto de Alérgeno | `alergeno` varchar(100) NOT NULL | `alergeno_prohibido` | Reconciliado vía alias SQL |
| Dieta / Menú Sustituto | `menu_sustituto_indicado` varchar(255) NOT NULL | `dieta_sustituta` | Reconciliado vía alias SQL |
| Nivel de Severidad | `severidad` enum('Leve','Moderada','Severa Anafilaxia','Severa') | `nivel_gravedad` | Reconciliado vía alias SQL y 4.º enum |
| Estado Activo | `activa` tinyint(1) NOT NULL DEFAULT 1 | `activa` | Reconciliado con DEFAULT 1 y CHECK |

- **Artefactos Preparados:**
  1. `database/preflight/medical_contract.sql`: Script de sólo lectura para inspeccionar metadatos de columnas en `INFORMATION_SCHEMA.COLUMNS`.
  2. `database/migrations/014_alergia_contract.sql`: Procedimiento almacenado preparado con pre-validación total antes de DDL, agregando `activa` si falta y extendiendo `severidad` al 4.º valor ENUM de forma aditiva/no-op; retiene intencionalmente la rutina tras la ejecución sin sentencias `DROP PROCEDURE` ejecutables en todo el script, requiriendo acción manual del DBA antes de cualquier re-ejecución.
  3. `tests/fixtures/medical-schema.sql`: DDL SQLite canónico compartido entre todas las suites médicas (`allergy.php`, `medical-clearance.php`, `cardiogram.php`).
  4. `tests/database-contract.php`: Suite estructural que valida la presencia de las 25 tablas base, la ausencia de columnas variantes de la aplicación en el DDL físico, la correcta proyección de alias y la verificación documental.

## Evidencia y Pruebas
- **Pruebas del Autor T35 (Reconciliación y Contrato Canónico):**
  - 36 comprobaciones de registro y validación de alergias alimentarias (`tests/allergy.php`: SQLite compartido + loopback HTTP, exit 0, stderr 0) PASS.
  - 41 comprobaciones de estudio de cardiograma (`tests/cardiogram.php`: SQLite compartido, exit 0, stderr 0) PASS.
  - 28 comprobaciones de certificado de apto físico infantil (`tests/medical-clearance.php`: SQLite compartido, exit 0, stderr 0) PASS.
  - 21 comprobaciones de contrato de base de datos (`tests/database-contract.php`: parseo estructural de 25 tablas, PDO canónico, guardas estrictas de migración 014 y verificación documental, exit 0, stderr 0) PASS.
- **Diagnóstico y Corrección de Guardas 014 (S45):**
  - Los verificadores independientes `mweahm3g-5r-duh4` y `mweb50d9-5t-c7lf` auditaron el candidato; se corrigió la permisividad de NULL en `tc.ENFORCED` exigiendo estrictamente `tc.ENFORCED = 'YES'`, se eliminó el DROP final tras CALL para retener intencionalmente la rutina para inspección del DBA (forzando colisión fail-closed en re-ejecución), se exigió `CHECK_CLAUSE` con forma semántica `activa in (0,1)` y `COLUMN_DEFAULT IS NULL` en columnas base. Corrección del autor preparada pendiente de nueva verificación independiente; no se afirma despliegue ni aprobación productiva. T35 permanece en progreso (vacunas y MySQL productivo pendientes bajo T4).
- **Límites de Ejecución y Datos:**
  - Sin ejecución real de consultas SQL ni escrituras en base de datos MySQL 8.4 productiva.
  - Sin comportamiento de persistencia automática de pedidos ni sincronización con comedor (CU-36 permanece pendiente y segregado).
  - La discrepancia estructural de columnas y enums entre la aplicación y `database/schema.sql` permanece como bloqueo técnico documentado para despliegue bajo T4; no se realiza traducción automática que altere o degrade diagnósticos clínicos.
- **Evaluación Nativa RDD y Seguridad:**
  - Clasificada HIGH (ítem 2 de seguridad), declarada inasequible por requerir declaración explícita de archivos no rastreados en el workspace; sin START, aprobación ni cambio de consentimiento; la ruta de riesgo independiente quedó plenamente satisfecha para el alcance acotado.
  - Sugerencia externa del verificador sobre `component_type[]` malformado: activa la guarda genérica previa de `addComponent` devolviendo HTTP 400 con `'Datos de apto físico inválidos.'`; se mantiene dicha guarda existente sin alteraciones (sugerencia cosmética, no nuevo defecto confirmado ni bloqueador; no se requieren reintentos y el alcance de T34 está en verde).
- **Alcance Institucional:**
  - Código confirmado en commit `fb17ec1` (`fix(medical): authorize and audit food allergy registration`). T34 completada en implementación acotada; despliegue e integración en MySQL segregados bajo T4. No se afirma entrega integral de CU-33 ni del Módulo 4 de extremo a extremo.
