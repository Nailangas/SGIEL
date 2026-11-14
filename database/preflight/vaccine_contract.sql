-- Preflight read-only metadata inspection for medical vaccine contract (CU-32 / T36).
-- Execute this script before applying migration 015_vacuna_contract.sql.
-- Discloses TABLE, COLUMN, CONSTRAINT and INDEX metadata ONLY; no rows, no health data, no grants.

-- 1. Verify active database
SELECT DATABASE() AS active_database;

-- 2. Verify table existence, table type, engine and collation
SELECT TABLE_SCHEMA, TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_COLLATION
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'vacuna_infante';

-- 3. Verify column structure, data types, nullability, defaults and extra attributes
SELECT
    COLUMN_NAME,
    ORDINAL_POSITION,
    COLUMN_DEFAULT,
    IS_NULLABLE,
    DATA_TYPE,
    COLUMN_TYPE,
    COLUMN_KEY,
    EXTRA
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'vacuna_infante'
ORDER BY ORDINAL_POSITION;

-- 4. Audit unexpected columns against canonical allowlist (8 columns: 5 base + 3 optional)
SELECT COLUMN_NAME, DATA_TYPE, COLUMN_TYPE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'vacuna_infante'
  AND COLUMN_NAME NOT IN ('id_vacuna', 'id_ficha', 'nombre_vacuna', 'dosis', 'fecha_aplicacion', 'estado_vacunacion', 'lote', 'centro_salud_efector');

-- 5. Audit generated columns (virtual or stored)
SELECT COLUMN_NAME, EXTRA, GENERATION_EXPRESSION
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'vacuna_infante'
  AND (EXTRA LIKE '%GENERATED%' OR (GENERATION_EXPRESSION IS NOT NULL AND GENERATION_EXPRESSION <> ''));

-- 6. Verify constraints and enforcement on vacuna_infante
SELECT
    CONSTRAINT_NAME,
    CONSTRAINT_TYPE,
    ENFORCED
FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'vacuna_infante';

-- 7. Verify check constraint expressions
SELECT
    CONSTRAINT_SCHEMA,
    CONSTRAINT_NAME,
    CHECK_CLAUSE
FROM INFORMATION_SCHEMA.CHECK_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE();

-- 8. Verify key column usage and ordered shapes for primary, foreign and unique keys
SELECT
    CONSTRAINT_NAME,
    COLUMN_NAME,
    ORDINAL_POSITION,
    POSITION_IN_UNIQUE_CONSTRAINT,
    REFERENCED_TABLE_SCHEMA,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'vacuna_infante'
ORDER BY CONSTRAINT_NAME, ORDINAL_POSITION;

-- 9. Verify referential constraints definition and update/delete rules
SELECT
    CONSTRAINT_SCHEMA,
    CONSTRAINT_NAME,
    TABLE_NAME,
    REFERENCED_TABLE_NAME,
    UPDATE_RULE,
    DELETE_RULE
FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND TABLE_NAME = 'vacuna_infante';

-- 10. Verify statistics, index subpart lengths and expressions
SELECT
    TABLE_NAME,
    INDEX_NAME,
    NON_UNIQUE,
    SEQ_IN_INDEX,
    COLUMN_NAME,
    COLLATION,
    SUB_PART,
    PACKED,
    NULLABLE,
    INDEX_TYPE,
    COMMENT,
    INDEX_COMMENT,
    EXPRESSION
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'vacuna_infante'
ORDER BY INDEX_NAME, SEQ_IN_INDEX;
