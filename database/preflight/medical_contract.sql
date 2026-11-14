-- Preflight read-only metadata inspection for medical allergy contract.
-- Execute this script before applying migration 014_alergia_contract.sql.
-- Discloses TABLE and COLUMN metadata ONLY; no rows, no health data, no grants.

-- 1. Verify active database
SELECT DATABASE() AS active_database;

-- 2. Verify table existence and engine
SELECT TABLE_SCHEMA, TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_COLLATION
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'alergia_infante';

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
  AND TABLE_NAME = 'alergia_infante'
ORDER BY ORDINAL_POSITION;

-- 4. Verify check constraints and foreign keys on alergia_infante
SELECT
    CONSTRAINT_NAME,
    CONSTRAINT_TYPE
FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'alergia_infante';

-- 5. Verify check constraint expressions
SELECT
    CONSTRAINT_SCHEMA,
    CONSTRAINT_NAME,
    CHECK_CLAUSE
FROM INFORMATION_SCHEMA.CHECK_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE();
