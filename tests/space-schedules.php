<?php
declare(strict_types=1);
// Synthetic in-memory fixtures only; the injected transport never contacts an AI service.
foreach (['SpaceRegistry', 'ParametroSistema', 'AnnualReportAI'] as $class) require dirname(__DIR__).'/models/'.$class.'.php';
$checks=0; $fails=0;
function checkSchedule(bool $ok, string $label): void { global $checks,$fails; ++$checks; if (!$ok) ++$fails; echo ($ok?'PASS ':'FAIL ').$label."\n"; }
function scheduleFixture(bool $schedule): PDO {
    $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $columns=$schedule?', dias_semana VARCHAR(80), horario_inicio TIME, horario_fin TIME, duracion_horas DECIMAL(4,2)':'';
    $db->exec("CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,tipo_espacio TEXT,turno TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER,ratio_recomendado_auxiliar INTEGER,activo INTEGER,descripcion TEXT $columns);
        INSERT INTO espacio_formativo(id_espacio,nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible,ratio_recomendado_auxiliar,activo,descripcion) VALUES(1,'Sala Azul','Salita Maternal','Manana',10,9,10,1,'Perfil');
        CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,estado_matricula TEXT,ciclo_lectivo INTEGER);
        INSERT INTO matricula VALUES(1,1,1,'Vigente',2026),(2,1,1,'Suspendida',2026);
        CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY,fecha TEXT,horas_trabajadas REAL,estado_jornada TEXT);
        CREATE TABLE orden_comedor(id_orden INTEGER PRIMARY KEY,fecha TEXT,total_presentes INTEGER,raciones_especiales_alergia INTEGER);
        CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,nombre TEXT,apellido TEXT,dni TEXT);
        INSERT INTO infante VALUES(1,'NombreConfidencial','ApellidoPrivado','91234567');
        CREATE TABLE log_auditoria(id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
        CREATE TABLE parametro_sistema(id INTEGER,version INTEGER,vacante_horas INTEGER,disponibilidad_horas INTEGER,manana_inicio TEXT,manana_fin TEXT,tarde_inicio TEXT,tarde_fin TEXT,faltas_limite INTEGER,tarifa_hora TEXT,ia_modelo TEXT,ia_timeout_segundos INTEGER);
        INSERT INTO parametro_sistema(id,version,vacante_horas,disponibilidad_horas,ia_modelo,ia_timeout_segundos) VALUES(1,1,72,12,'fixture',1);
        CREATE TABLE memoria_anual_ia(id_memoria INTEGER PRIMARY KEY,anio_ejercicio INTEGER,prompt_metricas_anonimas TEXT,borrador_generado_ollama TEXT,estado_documento TEXT,declaracion_revision_humana INTEGER DEFAULT 0)");
    return $db;
}
$edit=['id'=>'1','cupo'=>'10','ratio'=>'10','activo'=>'1'];
$db=scheduleFixture(true); $registry=new SpaceRegistry($db);
$registry->update($edit+['dias_semana'=>' Martes y Jueves ','horario_inicio'=>'08:30:00','horario_fin'=>'10:30:00','duracion_horas'=>'2.00'],1);
$row=$registry->all()[0];
checkSchedule($row['dias_semana']==='Martes y Jueves' && $row['horario_inicio']==='08:30' && $row['horario_fin']==='10:30' && $row['duracion_horas']===2.0 && $row['horario_resumen']==='Martes y Jueves · 08:30–10:30 hs · (2 hs)' && $row['ocupados']===1,'schedule save and formatted public listing');
$registry->update(array_replace($edit,['cupo'=>'12']),1); $row=$registry->all()[0];
checkSchedule($row['horario_resumen']==='Martes y Jueves · 08:30–10:30 hs · (2 hs)' && (int)$row['cupo_disponible']===11 && $row['descripcion']==='Perfil','omitted schedule preserved on capacity edit');
$payloads=[]; $ai=new AnnualReportAI($db,static function(string $payload,int $timeout) use (&$payloads): array { $payloads[]=json_decode($payload,true,512,JSON_THROW_ON_ERROR); return ['{"response":"borrador"}','']; });
$metrics=$ai->getMetrics(2026); $detail='Sala Azul [Salita Maternal · Turno Mañana · Martes y Jueves 08:30-10:30 hs (2 hs) · 1/12 cupos]';
checkSchedule(($metrics['espacios_detalle']??null)===[$detail],'annual metrics contain active schedule and occupancy');
$draft=$ai->generateDraftWithOllama(2026,null,null,['incluir_cuadros_estadisticos'=>true,'incluir_ddjj_polizas'=>false]); $prompt=$payloads[0]['prompt']??'';
checkSchedule($draft==='borrador' && count($payloads)===1 && str_contains($prompt,$detail),'offline injected transport receives schedule in prompt');
$serialized=json_encode([$metrics,$payloads],JSON_THROW_ON_ERROR);
checkSchedule(!str_contains($serialized,'NombreConfidencial') && !str_contains($serialized,'ApellidoPrivado') && !str_contains($serialized,'91234567'),'metrics and captured prompt exclude synthetic personal data');
$registry->update($edit+['dias_semana'=>' ','horario_inicio'=>'','horario_fin'=>'','duracion_horas'=>''],1); $row=$registry->all()[0];
checkSchedule($row['dias_semana']==='' && $row['horario_inicio']==='' && $row['horario_fin']==='' && $row['duracion_horas']===null && $row['horario_resumen']==='','blank schedule clears and formats empty');
$legacy=scheduleFixture(false); $old=new SpaceRegistry($legacy); $old->update(array_replace($edit,['cupo'=>'11','dias_semana'=>'Martes','horario_inicio'=>'08:30','horario_fin'=>'10:30','duracion_horas'=>'2']),1); $row=$old->all()[0];
checkSchedule((int)$row['cupo_maximo']===11 && (int)$row['cupo_disponible']===10 && $row['horario_resumen']==='' && $row['descripcion']==='Perfil','legacy schema accepts edit without schedule columns');
$legacyMetrics=(new AnnualReportAI($legacy))->getMetrics(2026);
checkSchedule(($legacyMetrics['espacios_detalle']??null)===[] && str_contains($legacyMetrics['espacios_resumen']??'','Salita Maternal'),'legacy report preserves aggregate without schedule columns');
echo "CHECKS $checks FAILURES $fails\n"; exit($fails?1:0);
