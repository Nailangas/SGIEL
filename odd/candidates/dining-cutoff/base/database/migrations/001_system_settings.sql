CREATE TABLE IF NOT EXISTS parametro_sistema (
    id INT NOT NULL PRIMARY KEY,
    version INT NOT NULL DEFAULT 1,
    vacante_horas INT NOT NULL DEFAULT 72,
    disponibilidad_horas INT NOT NULL DEFAULT 12,
    manana_inicio VARCHAR(5) NULL,
    manana_fin VARCHAR(5) NULL,
    tarde_inicio VARCHAR(5) NULL,
    tarde_fin VARCHAR(5) NULL,
    faltas_limite INT NULL,
    tarifa_hora DECIMAL(10,2) NULL,
    CHECK (id = 1),
    CHECK (version > 0),
    CHECK (vacante_horas BETWEEN 1 AND 9999),
    CHECK (disponibilidad_horas BETWEEN 1 AND 9999),
    CHECK (faltas_limite IS NULL OR faltas_limite BETWEEN 1 AND 9999),
    CHECK (tarifa_hora IS NULL OR tarifa_hora > 0)
);
INSERT INTO parametro_sistema (id) SELECT 1 WHERE NOT EXISTS (SELECT 1 FROM parametro_sistema WHERE id = 1);
