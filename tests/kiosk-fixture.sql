CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, username TEXT, password_hash TEXT, activo INTEGER);
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER, nombre TEXT, apellido TEXT, dni TEXT, pin_fichaje TEXT);
CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, estado_jornada TEXT, horas_trabajadas REAL);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE dispositivo_fichaje (id_dispositivo INTEGER PRIMARY KEY, id_usuario INTEGER, token_hash TEXT UNIQUE, vence_en INTEGER, revocado_en INTEGER);
INSERT INTO rol VALUES (1,'Directora'),(2,'SuperAdmin'),(3,'Personal Pedagogico');
INSERT INTO personal_voluntario VALUES (1,1,'Directora',1,'D','Activa','100001',''),(2,2,'Directora',0,'D','Inactiva','100002',''),(3,3,'Administracion',1,'A','Admin','100003','');
