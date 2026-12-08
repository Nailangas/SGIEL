<?php
declare(strict_types=1);
require __DIR__ . '/../models/InfantArchival.php';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER); CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, estado_expediente TEXT); CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, cupo_disponible INTEGER, cupo_maximo INTEGER); CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, ciclo_lectivo INTEGER, estado_matricula TEXT); CREATE TABLE parametro_sistema (id INTEGER, vacante_horas INTEGER); CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT, fecha_hora_notificacion TEXT, fecha_hora_vencimiento TEXT, token_confirmacion_tutor TEXT); CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT); INSERT INTO personal_voluntario VALUES (1,1,'Directora',1); INSERT INTO infante VALUES (1,'Activo'); INSERT INTO espacio_formativo VALUES (1,0,1); INSERT INTO matricula VALUES (1,1,1,2026,'Vigente'); INSERT INTO parametro_sistema VALUES (1,48)");
$db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY,nombre_rol TEXT); INSERT INTO rol VALUES (1,'SuperAdmin'); CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER); INSERT INTO usuario VALUES (1,1,1)");
$model = new InfantArchival($db);
$model->archive(1, 1, 1);
if ($db->query('SELECT estado_expediente FROM infante')->fetchColumn() !== 'Baja Logica' || (int)$db->query('SELECT cupo_disponible FROM espacio_formativo')->fetchColumn() !== 1) throw new RuntimeException('Archive must release the seat and archive the dossier');
echo "PASS archive releases seat\n";
$reject = function(int $infant, int $mat, int $actor) use ($model): void { try { $model->archive($infant,$mat,$actor); throw new RuntimeException('Expected rejection'); } catch (DomainException $e) {} };
$before = $db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
$reject(1,1,1); $reject(1,1,2);
if ($db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn() !== $before || (int)$db->query('SELECT cupo_disponible FROM espacio_formativo')->fetchColumn() !== 1) throw new RuntimeException('Rejection mutated state');
echo "PASS repeat and unauthorized unchanged\n";
$db->exec("UPDATE infante SET estado_expediente='Activo'; UPDATE espacio_formativo SET cupo_disponible=0,cupo_maximo=2; INSERT INTO matricula VALUES (2,1,1,2026,'Vigente'),(3,1,1,2027,'Vigente'); INSERT INTO lista_espera VALUES (1,2,1,'En Cola FIFO','2020-01-01 00:00:00',NULL,NULL,NULL),(2,3,1,'En Cola FIFO','2020-01-01 00:00:00',NULL,NULL,NULL)");
$db->exec("INSERT INTO infante VALUES (2,'Activo')");
$reject(2,2,1);
$model = new InfantArchival($db, new DateTimeImmutable('2026-01-01 00:00:00'));
$model->archive(1,2,1);
$rows = $db->query('SELECT estado_espera, fecha_hora_vencimiento, token_confirmacion_tutor FROM lista_espera ORDER BY id_espera')->fetchAll(PDO::FETCH_ASSOC);
if ($db->query('SELECT estado_expediente FROM infante')->fetchColumn() !== 'Activo' || $db->query('SELECT estado_matricula FROM matricula WHERE id_matricula=3')->fetchColumn() !== 'Vigente' || $rows[0]['estado_espera'] !== 'Vacante Notificada' || $rows[0]['fecha_hora_vencimiento'] !== '2026-01-03 00:00:00' || !preg_match('/^[0-9a-f]{32}$/D', $rows[0]['token_confirmacion_tutor']) || $rows[1]['estado_espera'] !== 'En Cola FIFO') throw new RuntimeException('Multiple cycles or FIFO failed');
echo "PASS selected cycle and FIFO configured deadline\n";
$db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit failure'); END");
try { $model->archive(1,3,1); throw new RuntimeException('Expected audit failure'); } catch (PDOException $e) {}
if ($db->query('SELECT estado_matricula FROM matricula WHERE id_matricula=3')->fetchColumn() !== 'Vigente' || $db->query('SELECT estado_espera FROM lista_espera WHERE id_espera=2')->fetchColumn() !== 'En Cola FIFO' || (int)$db->query('SELECT cupo_disponible FROM espacio_formativo')->fetchColumn() !== 1) throw new RuntimeException('Rollback failed');
echo "PASS audit rollback\n";
