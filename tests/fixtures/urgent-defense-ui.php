<?php
declare(strict_types=1);
// Shared synthetic SQLite seed and UI router.
$root = dirname(__DIR__, 2);
$dir = getenv('URGENT_HTTP_DIR');
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === '--seed') {
$db=new PDO('sqlite:'.$dir.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE rol(id_rol INTEGER,nombre_rol TEXT); INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Auxiliar de Sala');
CREATE TABLE usuario(id_usuario INTEGER,id_rol INTEGER,activo INTEGER,password_hash TEXT,debe_cambiar_password INTEGER,username TEXT);
CREATE TABLE personal_voluntario(id_voluntario INTEGER,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT);
INSERT INTO personal_voluntario VALUES(1,1,'Directora',1,'Directora','Prueba',NULL),(2,2,'Auxiliar de Sala',1,'Auxiliar','Prueba','555123');
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER,id_voluntario INTEGER); INSERT INTO auxiliar_sala VALUES(1,2);
CREATE TABLE parametro_sistema(id INTEGER,id_parametro INTEGER,tarifa_hora REAL,paginacion_filas INTEGER,disponibilidad_horas INTEGER,manana_inicio TEXT,manana_fin TEXT,tarde_inicio TEXT,tarde_fin TEXT,comedor_corte_turno_hora TEXT);
INSERT INTO parametro_sistema VALUES(1,1,NULL,20,24,'08:00','12:00','13:30','17:30','23:59');
CREATE TABLE tutor_responsable(id_tutor INTEGER,dni TEXT,nombre TEXT,apellido TEXT,telefono_whatsapp TEXT,parentesco TEXT,domicilio_barrio TEXT);
CREATE TABLE infante(id_infante INTEGER,id_tutor INTEGER,dni TEXT,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,estado_expediente TEXT,escuela_contra_turno TEXT);
CREATE TABLE matricula(id_matricula INTEGER,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT,ciclo_lectivo INTEGER,fecha_alta TEXT);
CREATE TABLE espacio_formativo(id_espacio INTEGER,nombre_espacio TEXT,tipo_espacio TEXT DEFAULT 'Sala',turno TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER,activo INTEGER DEFAULT 1);
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
CREATE TABLE disponibilidad_auxiliar(id_auxiliar INTEGER,dia_semana TEXT,turno TEXT,disponible INTEGER);
CREATE TABLE aviso_inasistencia(id_aviso INTEGER,id_auxiliar INTEGER,fecha_ausencia TEXT,turno TEXT,tipo_novedad TEXT,motivo TEXT,observacion TEXT,estado TEXT,id_asignacion_original INTEGER,id_alerta_cobertura INTEGER);
CREATE TABLE alerta_sistema(id_alerta INTEGER,prioridad TEXT);
CREATE TABLE asistencia_infante(id_asistencia INTEGER,id_matricula INTEGER,fecha TEXT,estado_presentismo TEXT,hora_registro TEXT);
CREATE TABLE ficha_medica(id_ficha INTEGER,id_infante INTEGER);
CREATE TABLE alergia_infante(id_ficha INTEGER,alergeno TEXT,menu_sustituto_indicado TEXT,severidad TEXT,activa INTEGER);
CREATE TABLE log_auditoria(id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
INSERT INTO tutor_responsable VALUES(1,'99887766','Contacto','Prueba','555987','Madre','DOMICILIO_SECRETO');
INSERT INTO infante VALUES(1,1,'11111111','Infante','Prueba','2021-01-01','Activo',NULL);
INSERT INTO espacio_formativo VALUES(1,'Sala Prueba','Sala','Manana',20,19,1); INSERT INTO matricula VALUES(1,1,1,'Vigente',2026,'2026-01-01');");
$hash=password_hash('synthetic-password',PASSWORD_BCRYPT); $q=$db->prepare('INSERT INTO usuario VALUES(?,?,1,?,0,?)');
$q->execute([1,1,$hash,'director']); $q->execute([2,2,$hash,'aux']);
$q=$db->prepare("INSERT INTO asignacion_sala_turno VALUES(1,1,1,?,'Manana','Activa')"); $q->execute([date('Y-m-d')]);
$db->exec("ALTER TABLE asistencia_infante ADD COLUMN id_asignacion_custodia INTEGER;
CREATE TABLE asistencia_evento(id_evento INTEGER PRIMARY KEY, id_asistencia INTEGER,id_usuario INTEGER,fecha TEXT,hora_registro TEXT,estado_presentismo TEXT,id_asignacion INTEGER,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY,fecha TEXT,turno TEXT,total_presentes INTEGER,raciones_estandar INTEGER,raciones_especiales_alergia INTEGER,detalle_alertas_nominales TEXT,generado_en TEXT);");
$q=null; $db=null;

    if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) exit;
    return;
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_starts_with($path, '/public/') && is_file($root . $path)) return false;
require $root . '/tests/fixtures/urgent-defense-http.php';
