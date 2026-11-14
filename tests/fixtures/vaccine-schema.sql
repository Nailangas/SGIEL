-- Canonical SQLite schema fixture for vaccine table (CU-32 / T36).
CREATE TABLE vacuna_infante (
    id_vacuna INTEGER PRIMARY KEY AUTOINCREMENT,
    id_ficha INTEGER NOT NULL,
    nombre_vacuna TEXT NOT NULL,
    dosis TEXT NOT NULL,
    estado_vacunacion TEXT NOT NULL DEFAULT 'Aplicada' CHECK (estado_vacunacion IN ('Aplicada', 'Pendiente')),
    fecha_aplicacion DATE,
    lote TEXT,
    centro_salud_efector TEXT,
    id_alerta_pendiente INTEGER UNIQUE REFERENCES alerta_sistema(id_alerta),
    UNIQUE (id_ficha, nombre_vacuna, dosis),
    CONSTRAINT chk_vacuna_estado_fecha CHECK ((estado_vacunacion = 'Aplicada' AND fecha_aplicacion IS NOT NULL) OR (estado_vacunacion = 'Pendiente' AND fecha_aplicacion IS NULL))
);
