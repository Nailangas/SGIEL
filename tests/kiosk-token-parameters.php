<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/ParametroSistema.php';
function checkToken(bool $ok, string $label): void { if (!$ok) throw new RuntimeException('FAIL '.$label); echo "PASS $label\n"; }
function tokenDb(bool $legacy = false): PDO {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $column = $legacy ? '' : ', kiosco_token_dias INTEGER NOT NULL DEFAULT 30';
    $db->exec("CREATE TABLE parametro_sistema (id INTEGER, version INTEGER, vacante_horas INTEGER, disponibilidad_horas INTEGER, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT, faltas_limite INTEGER, tarifa_hora TEXT, ia_modelo TEXT DEFAULT 'llama3', ia_timeout_segundos INTEGER DEFAULT 45, paginacion_filas INTEGER DEFAULT 20, alerta_seguro_dias INTEGER DEFAULT 7, comedor_corte_turno_hora TEXT DEFAULT '13:00' $column); INSERT INTO parametro_sistema (id,version,vacante_horas,disponibilidad_horas) VALUES (1,1,72,12); CREATE TABLE log_auditoria (id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT)");
    return $db;
}
$input = ['vacante_horas'=>'72','disponibilidad_horas'=>'12','manana_inicio'=>'','manana_fin'=>'','tarde_inicio'=>'','tarde_fin'=>'','faltas_limite'=>'','tarifa_hora'=>''];
$db=tokenDb(); $model=new ParametroSistema($db);
checkToken((int)$model->current()['kiosco_token_dias']===30, 'default 30');
foreach ([2,45,1,365] as $days) {
    $values=ParametroSistema::validate($input+['kiosco_token_dias'=>(string)$days]);
    checkToken($model->save($values,(int)$model->current()['version'],1) && (int)$model->current()['kiosco_token_dias']===$days, "saved $days");
}
checkToken($model->save(ParametroSistema::validate($input),(int)$model->current()['version'],1) && (int)$model->current()['kiosco_token_dias']===365, 'old client preserves value');
$before=$model->current(); $count=(int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn();
foreach (['0','366','-1','1.5','',[], '999999999999999999'] as $invalid) {
    $rejected=false; try { ParametroSistema::validate($input+['kiosco_token_dias'=>$invalid]); } catch (InvalidArgumentException) { $rejected=true; }
    checkToken($rejected && $model->current()===$before && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===$count, 'invalid preserves state');
}
checkToken(!$model->save(ParametroSistema::validate($input+['kiosco_token_dias'=>'2']),1,1) && $model->current()===$before && (int)$db->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===$count, 'stale version preserves state');
$legacyDb=tokenDb(true); $legacy=new ParametroSistema($legacyDb);
checkToken((int)$legacy->current()['kiosco_token_dias']===30, 'legacy column default');
$failed=false; try { $legacy->save(ParametroSistema::validate($input),1,1); } catch (PDOException) { $failed=true; }
checkToken($failed && (int)$legacy->current()['version']===1 && (int)$legacyDb->query('SELECT COUNT(*) FROM log_auditoria')->fetchColumn()===0, 'legacy save fails closed');
