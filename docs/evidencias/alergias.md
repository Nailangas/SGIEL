# CU-33: Registrar Alergias e Intolerancias Alimentarias

## Alcance y Reglas de Negocio
Implementa el registro, validación y consulta de restricciones alimentarias infantiles en la ficha médica fraccionada 3FN (`models/MedicalRecord.php`, `controllers/MedicalController.php`, `views/medical/index.php`), bajo el contrato de almacenamiento actual de la aplicación y documentando la discrepancia estructural con `database/schema.sql`:
- **Autorización:** Exclusiva de Directora activa (`DirectorPolicy`); Auxiliar de Sala, Administrador genérico e Inactiva son rechazados con HTTP 403. En la interfaz `views/medical/index.php`, el formulario de alta se muestra únicamente a usuarios directivos habilitados (`canAddApto`).
- **Contrato de Almacenamiento Actual de la Aplicación:**
  - Tabla: `alergia_infante`.
  - Columnas: `id_alergia` (PK), `id_ficha` (FK), `alergeno_prohibido` (VARCHAR(100)), `dieta_sustituta` (VARCHAR(255)), `nivel_gravedad` (`'Leve'`, `'Moderada'`, `'Severa'`), `activa` (TINYINT DEFAULT 1).
- **Categorías de Gravedad (Dataset Controlado):**
  - Constante de clase: `MedicalRecord::NIVELES_ALERGIA = ['Leve', 'Moderada', 'Severa']`.
  - El valor por defecto en la interfaz es `'Moderada'`.
  - Rechazo estricto sin coerción: Cualquier valor fuera del conjunto permitido, incluyendo `'Severa Anafilaxia'` del esquema canónico o cadenas arbitrarias, es rechazado con HTTP 409 controlado (`InvalidArgumentException`). No se altera la entrada clínica del profesional ni se inventan traducciones automáticas.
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

## Discrepancia Estructural de Base de Datos (Bloqueo Conocido de Despliegue)
Existe una discrepancia conocida entre las columnas utilizadas históricamente por el código de la aplicación y las definidas en `database/schema.sql`:

| Concepto | Contrato Código Actual (`alergia_infante`) | Esquema Canónico (`database/schema.sql`) | Impacto / Tratamiento |
|---|---|---|---|
| Identificador de Ficha | `id_ficha` INT | `id_ficha` int NOT NULL | Coincidente |
| Texto de Alérgeno | `alergeno_prohibido` VARCHAR(100) | `alergeno` varchar(100) NOT NULL | Discrepancia de nombre de columna |
| Dieta / Menú Sustituto | `dieta_sustituta` VARCHAR(255) | `menu_sustituto_indicado` varchar(255) NOT NULL | Discrepancia de nombre de columna |
| Nivel de Severidad | `nivel_gravedad` VARCHAR / TEXT (`'Leve'`, `'Moderada'`, `'Severa'`) | `severidad` enum('Leve','Moderada','Severa Anafilaxia') | Discrepancia de nombre y valor enum |
| Estado Activo | `activa` TINYINT DEFAULT 1 | *(No existe en schema.sql)* | Discrepancia de columna de baja lógica |

**TODO Crítico de Migración Futura:**
- No se reconcilian columnas de forma automática ni se aplican DDLs o migraciones en esta unidad sobre la base de datos real.
- Cualquier migración futura en MySQL 8.4 requerirá:
  1. Respaldo íntegro verificable de la base de datos.
  2. Aprobación y supervisión de DBA / equipo clínico para la conversión del enum `'Severa'` vs `'Severa Anafilaxia'`.
  3. Script de migración idempotente (`RENAME COLUMN` o mapeo con retención de datos históricos) ejecutado en ventana de mantenimiento con reversión ensayada.

## Evidencia y Pruebas
- Suite hermética `tests/allergy.php` ejecutada sobre SQLite reproduciendo el contrato de almacenamiento actual con restricciones CHECK.
- Verificación de 28 comprobaciones de regresión de CU-34 (`tests/medical-clearance.php`) y 41 de CU-35 (`tests/cardiogram.php`).
