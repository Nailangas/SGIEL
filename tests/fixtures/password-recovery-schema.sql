PRAGMA foreign_keys = ON;
CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT NOT NULL);
CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER REFERENCES rol, username TEXT, email TEXT,
 password_hash TEXT NOT NULL, activo INTEGER NOT NULL DEFAULT 1, debe_cambiar_password INTEGER DEFAULT 0,
 token_recuperacion TEXT, expiracion_token TEXT);
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER UNIQUE REFERENCES usuario,
 dni TEXT UNIQUE NOT NULL, activo INTEGER NOT NULL DEFAULT 1, funcion_operativa TEXT);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY, id_usuario INTEGER REFERENCES usuario, accion TEXT,
 tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT,
 fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
-- Active verifier/expiry stay in the existing usuario columns; this is auxiliary state only.
CREATE TABLE password_recovery_state (id_usuario INTEGER PRIMARY KEY REFERENCES usuario,
 revision INTEGER NOT NULL DEFAULT 0, password_snapshot TEXT, attempts INTEGER NOT NULL DEFAULT 0);
CREATE TABLE password_recovery_request (id INTEGER PRIMARY KEY, account_key TEXT NOT NULL,
 ip_key TEXT NOT NULL, requested_at INTEGER NOT NULL);
CREATE INDEX recovery_account_window ON password_recovery_request(account_key, requested_at);
CREATE INDEX recovery_ip_window ON password_recovery_request(ip_key, requested_at);
INSERT INTO rol VALUES (1,'Directora'),(2,'Auxiliar de Sala'),(3,'Cocina y Comedor'),(4,'SuperAdmin'),(5,'Personal Pedagogico');
