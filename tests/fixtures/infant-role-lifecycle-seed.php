<?php
declare(strict_types=1);
function seedInfantLifecycle(PDO $db): void {
    // Minimal clone of the archival/batch schemas, augmented for real login and list rendering.
    $db->exec("CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
        INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Personal Pedagogico');
        CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,username TEXT,email TEXT,password_hash TEXT,activo INTEGER,debe_cambiar_password INTEGER);
        CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER);
        INSERT INTO personal_voluntario VALUES(1,1,'Directora',1),(2,2,'Auxiliar',1);
        CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY,vacante_horas INTEGER,tarifa_hora TEXT); INSERT INTO parametro_sistema VALUES(1,48,NULL);
        CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,turno TEXT,activo INTEGER,cupo_maximo INTEGER,cupo_disponible INTEGER);
        INSERT INTO espacio_formativo VALUES(1,'Sala A','Manana',1,2,1);
        CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY,dni TEXT,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT);
        INSERT INTO tutor_responsable VALUES(1,'00000123','Tutor','Prueba','');
        CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,id_tutor INTEGER,dni TEXT,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,estado_expediente TEXT);
        INSERT INTO infante VALUES(1,1,'00000101','Uno','Prueba','2022-01-01','Activo');
        CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,fecha_alta TEXT,estado_matricula TEXT,motivo_baja TEXT DEFAULT NULL);
        INSERT INTO matricula VALUES(1,1,1,2026,'2026-01-01','Vigente',NULL);
        CREATE TABLE lista_espera(id_espera INTEGER PRIMARY KEY AUTOINCREMENT,id_infante INTEGER,id_espacio_solicitado INTEGER,estado_espera TEXT,fecha_hora_inscripcion TEXT,fecha_hora_notificacion TEXT,fecha_hora_vencimiento TEXT,token_confirmacion_tutor TEXT);
        CREATE TABLE log_auditoria(id INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);");
    $q=$db->prepare('INSERT INTO usuario VALUES(?,?,?,?,?,1,0)');
    $q->execute([1,1,'fixture.admin','admin@example.test',password_hash('FixtureAdmin42!',PASSWORD_DEFAULT)]);
    $q->execute([2,2,'fixture.aux','aux@example.test',password_hash('FixtureAux42!',PASSWORD_DEFAULT)]);
}
