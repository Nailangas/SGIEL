-- Synthetic general alert sink, including unrelated alert types.
CREATE TABLE alerta_sistema (
    id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,
    tipo_alerta TEXT NOT NULL,
    prioridad TEXT NOT NULL,
    mensaje TEXT NOT NULL,
    enlace_whatsapp_uri TEXT,
    leida INTEGER NOT NULL DEFAULT 0,
    fecha_creacion TEXT DEFAULT CURRENT_TIMESTAMP
);
