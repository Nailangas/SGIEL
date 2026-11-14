-- Canonical SQLite schema fixture for allergy table (CU-33 / T35).
-- Used by tests/allergy.php, tests/medical-clearance.php, and tests/cardiogram.php.
CREATE TABLE alergia_infante (
    id_alergia INTEGER PRIMARY KEY AUTOINCREMENT,
    id_ficha INTEGER NOT NULL,
    alergeno TEXT NOT NULL,
    severidad TEXT NOT NULL CHECK (severidad IN ('Leve', 'Moderada', 'Severa Anafilaxia', 'Severa')),
    menu_sustituto_indicado TEXT NOT NULL,
    activa INTEGER NOT NULL DEFAULT 1 CHECK (activa IN (0, 1)),
    CHECK (length(trim(menu_sustituto_indicado)) > 0)
);
