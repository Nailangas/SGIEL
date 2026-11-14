<?php
declare(strict_types=1);
ob_start();
require dirname(__DIR__) . '/models/ParametroSistema.php';
require dirname(__DIR__) . '/models/VacancyReservations.php';
require dirname(__DIR__) . '/models/DirectorPolicy.php';
require dirname(__DIR__) . '/models/LogAuditoria.php';
require dirname(__DIR__) . '/controllers/SettingsController.php';
function check72(bool $ok, string $name): void { if (!$ok) throw new RuntimeException('FAIL ' . $name); echo "PASS $name\n"; }
$values = ['vacante_horas'=>'72','disponibilidad_horas'=>'12','manana_inicio'=>'','manana_fin'=>'','tarde_inicio'=>'','tarde_fin'=>'','faltas_limite'=>'','tarifa_hora'=>''];
check72(ParametroSistema::validate($values)['vacante_horas'] === 72, '72 accepted');
foreach (['48', '96', '120'] as $hours) {
    $values['vacante_horas'] = $hours;
    check72(ParametroSistema::validate($values)['vacante_horas'] === (int)$hours, "$hours accepted");
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE parametro_sistema (id INTEGER, vacante_horas INTEGER, tarifa_hora TEXT); INSERT INTO parametro_sistema VALUES (1,120,NULL)');
check72((new VacancyReservations($db))->hours() === 120, 'stored deadline used');
check72((int)(new ParametroSistema($db))->current()['vacante_horas'] === 120, 'settings display stored deadline');
foreach (['0', '-1', 'text', '99999', []] as $invalid) {
    $values['vacante_horas'] = $invalid; $rejected = false;
    try { ParametroSistema::validate($values); } catch (InvalidArgumentException) { $rejected = true; }
    check72($rejected, 'invalid deadline rejected');
}

// Exercise the real controller and policy against an isolated database; this is not HTTP routing.
function validCsrf(): bool { return ($_POST['csrf'] ?? '') === 'valid'; }
function redirectTo(string $path): void { http_response_code(303); }
function renderView(string $view, array $data): void { echo json_encode($data['settings'], JSON_THROW_ON_ERROR); }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE parametro_sistema (id INTEGER, vacante_horas INTEGER, disponibilidad_horas INTEGER, manana_inicio TEXT, manana_fin TEXT, tarde_inicio TEXT, tarde_fin TEXT, faltas_limite INTEGER, tarifa_hora TEXT, version INTEGER, alerta_seguro_dias INTEGER DEFAULT 7, comedor_corte_turno_hora TEXT DEFAULT '13:00', kiosco_token_dias INTEGER DEFAULT 30, ia_modelo TEXT DEFAULT 'llama3', ia_timeout_segundos INTEGER DEFAULT 45, paginacion_filas INTEGER DEFAULT 20); INSERT INTO parametro_sistema VALUES (1,72,12,NULL,NULL,NULL,NULL,NULL,NULL,1,7,'13:00',30,'llama3',45,20); CREATE TABLE personal_voluntario (id_voluntario INTEGER, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER); INSERT INTO personal_voluntario VALUES (1,1,'Directora',1),(2,2,'Auxiliar',1); CREATE TABLE usuario (id_usuario INTEGER, username TEXT); INSERT INTO usuario VALUES (1,'director'),(2,'admin'); CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP)");
$model = new ParametroSistema($db); $controller = new SettingsController($model); $audit = new LogAuditoria($db);
$filters = ['usuario'=>'','accion'=>'','desde'=>'','hasta'=>''];
$request = function(array $input, int $user) use ($controller): array { $_POST=$input; http_response_code(200); ob_start(); $controller->save(['id_usuario'=>$user]); return [http_response_code(),ob_get_clean()]; };
$show = function() use ($controller): array { ob_start(); $controller->show(); return json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR); };
$base = ['csrf'=>'valid','version'=>'1','vacante_horas'=>'48','disponibilidad_horas'=>'12','manana_inicio'=>'','manana_fin'=>'','tarde_inicio'=>'','tarde_fin'=>'','faltas_limite'=>'','tarifa_hora'=>''];
check72((int)$show()['vacante_horas']===72, 'default visible');
foreach (['48','96'] as $hours) {
    $base['vacante_horas']=$hours;
    check72($request($base,1)===[303,''], "director saves $hours");
    $shown=$show(); check72((int)$shown['vacante_horas']===(int)$hours && (int)$shown['disponibilidad_horas']===12, "saved $hours visible; availability preserved");
    $base['version']=(string)$shown['version'];
}
$before=$show(); $count=$audit->history($filters,1)['total'];
$rejectedInput=$base; $rejectedInput['vacante_horas']='120';
check72($request($rejectedInput,2)===[403,'Solo la Directora activa puede modificar parámetros.'], 'non-director forbidden');
foreach (['0','-1','1.5','99999',[]] as $invalid) {
    $rejectedInput=$base; $rejectedInput['vacante_horas']=$invalid;
    check72($request($rejectedInput,1)===[422,'Parámetros inválidos. Revisá los valores y los horarios.'], 'controller rejects invalid deadline');
    check72($show()===$before && $audit->history($filters,1)['total']===$count, 'rejection preserves settings and audit');
}
check72($show()===$before && $audit->history($filters,1)['total']===$count, 'non-director preserves settings and audit');
