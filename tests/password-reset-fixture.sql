CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, username TEXT, password_hash TEXT, activo INTEGER, debe_cambiar_password INTEGER DEFAULT 0);
CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER, nombre TEXT, apellido TEXT);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
INSERT INTO rol VALUES (1,'Directora'),(2,'SuperAdmin'),(3,'Personal Pedagogico');
INSERT INTO personal_voluntario VALUES (1,1,'Directora',1,'D','Activa'),(2,2,'Auxiliar de Sala',1,'A','Activa'),(3,3,'Directora',0,'D','Inactiva'),(4,4,'Administracion',1,'A','Admin'),(5,NULL,'Auxiliar de Sala',1,'Sin','Cuenta');
