-- Synthetic SQLite fixture only; never a deployment migration or backfill.
CREATE TABLE asignacion_custodia_version (
 id_version INTEGER PRIMARY KEY AUTOINCREMENT,
 id_asignacion INTEGER NOT NULL REFERENCES asignacion_sala_turno(id_asignacion),
 version INTEGER NOT NULL CHECK(version > 0),
 id_usuario INTEGER NOT NULL REFERENCES usuario(id_usuario),
 origen_anterior TEXT NOT NULL CHECK(origen_anterior IN ('Inexistente','Desconocido','Observado')),
 anterior TEXT CHECK(anterior IS NULL OR json_valid(anterior)),
 posterior TEXT NOT NULL CHECK(json_valid(posterior)),
 capturado_en TEXT NOT NULL,
 UNIQUE(id_asignacion,version)
);
CREATE TRIGGER asignacion_version_no_update BEFORE UPDATE ON asignacion_custodia_version
BEGIN SELECT RAISE(ABORT,'Assignment versions are immutable'); END;
CREATE TRIGGER asignacion_version_no_delete BEFORE DELETE ON asignacion_custodia_version
BEGIN SELECT RAISE(ABORT,'Assignment versions are immutable'); END;
