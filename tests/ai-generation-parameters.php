<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/ParametroSistema.php';
require dirname(__DIR__) . '/models/AnnualReportAI.php';
function checkAI(bool $ok, string $label): void { if (!$ok) throw new RuntimeException('FAIL '.$label); echo "PASS $label\n"; }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE parametro_sistema (id INTEGER, version INTEGER, vacante_horas INTEGER, disponibilidad_horas INTEGER, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT, faltas_limite INTEGER, tarifa_hora TEXT, alerta_seguro_dias INTEGER DEFAULT 7, comedor_corte_turno_hora TEXT DEFAULT '13:00', kiosco_token_dias INTEGER DEFAULT 30, ia_modelo TEXT DEFAULT 'llama3', ia_timeout_segundos INTEGER DEFAULT 45, paginacion_filas INTEGER DEFAULT 20); INSERT INTO parametro_sistema (id,version,vacante_horas,disponibilidad_horas,ia_modelo,ia_timeout_segundos) VALUES (1,1,72,12,'local/model:v2',90); CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT); CREATE TABLE matricula (id_infante INTEGER, ciclo_lectivo INTEGER); CREATE TABLE jornada (horas_trabajadas REAL, fecha TEXT, estado_jornada TEXT); CREATE TABLE orden_comedor (total_presentes INTEGER, raciones_especiales_alergia INTEGER, fecha TEXT); CREATE TABLE memoria_anual_ia (id_memoria INTEGER PRIMARY KEY, anio_ejercicio INTEGER, prompt_metricas_anonimas TEXT, borrador_generado_ollama TEXT, estado_documento TEXT, declaracion_revision_humana INTEGER DEFAULT 0)");
$calls=[];
$ai=new AnnualReportAI($db, function(string $payload, int $timeout) use (&$calls): array { $calls[]=[json_decode($payload,true),$timeout]; return ['{"response":"borrador"}', '']; });
$draft=$ai->generateDraftWithOllama(2025);
checkAI($calls[0][0]['model']==='local/model:v2' && $calls[0][1]===90, 'configured model and timeout');
checkAI($draft==='borrador', 'draft returned');
$row=$db->query('SELECT estado_documento, declaracion_revision_humana FROM memoria_anual_ia')->fetch(PDO::FETCH_ASSOC);
checkAI($row['estado_documento']==='Borrador Preliminar' && (int)$row['declaracion_revision_humana']===0, 'human approval remains required');
$ai->generateDraftWithOllama(2025,'explicit:model');
checkAI($calls[1][0]['model']==='explicit:model' && $calls[1][1]===90, 'explicit override');
$input=['vacante_horas'=>'72','disponibilidad_horas'=>'12','manana_inicio'=>'','manana_fin'=>'','tarde_inicio'=>'','tarde_fin'=>'','faltas_limite'=>'','tarifa_hora'=>''];
$settings=new ParametroSistema($db);
checkAI($settings->save(ParametroSistema::validate($input),1,1) && $settings->current()['ia_modelo']==='local/model:v2' && (int)$settings->current()['ia_timeout_segundos']===90, 'omitted fields preserved');
foreach ([['ia_modelo'=>'invalid model'],['ia_modelo'=>''],['ia_modelo'=>str_repeat('a',101)],['ia_timeout_segundos'=>'0'],['ia_timeout_segundos'=>'301'],['ia_timeout_segundos'=>'1.5']] as $bad) { $rejected=false; try { ParametroSistema::validate($input+$bad); } catch (InvalidArgumentException) { $rejected=true; } checkAI($rejected,'invalid settings rejected'); }
foreach (['1','300'] as $n) checkAI(ParametroSistema::validate($input+['ia_timeout_segundos'=>$n])['ia_timeout_segundos']===(int)$n,'timeout boundary');
$values=ParametroSistema::validate($input+['ia_modelo'=>'llama3:latest','ia_timeout_segundos'=>'120']);
checkAI($settings->save($values,1,1) && $settings->current()['ia_modelo']==='llama3:latest' && (int)$settings->current()['ia_timeout_segundos']===120, 'new values saved and audited');
checkAI((int)$db->query("SELECT COUNT(*) FROM log_auditoria WHERE accion='Modificar Parametros'")->fetchColumn()===1
    && (int)$db->query("SELECT COUNT(*) FROM log_auditoria WHERE accion='Generar Borrador Memoria IA'")->fetchColumn()===2
    && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===3, 'audit recorded');
$legacy=new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$legacy->exec("CREATE TABLE parametro_sistema (id INTEGER, version INTEGER, vacante_horas INTEGER, disponibilidad_horas INTEGER, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT, faltas_limite INTEGER, tarifa_hora TEXT); INSERT INTO parametro_sistema (id,version,vacante_horas,disponibilidad_horas) VALUES (1,1,72,12)");
$old=new ParametroSistema($legacy); $row=$old->current();
checkAI($row['ia_modelo']==='llama3' && $row['ia_timeout_segundos']===45, 'legacy defaults');
$failed=false; try { $old->save(ParametroSistema::validate($input),1,1); } catch (PDOException) { $failed=true; }
checkAI($failed && (int)$old->current()['version']===1, 'legacy save fails closed');
