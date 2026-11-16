<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/models/Dni.php';

/** Internal diagnostic metadata: identifiers are revalidated on construction and on emission. */
final class SeedManifestFieldFailure extends InvalidArgumentException
{
    public function __construct(public readonly string $family,public readonly string $field,public readonly string $type) {
        if(!isset(SeedManifest::SHAPES[$family]) || (SeedManifest::fields($family)[$field]??null)!==$type) throw new LogicException('invalid_diagnostic_schema');
        parent::__construct('invalid_manifest');
    }
}

/** Closed import contract; field names are canonical columns, refs are manifest keys. */
final class SeedManifest
{
    // Type DSL: ? nullable, @ typed reference, | exact enum, sN bounded text.
    public const SHAPES = [
        'usuario'=>['id_usuario','id_rol:role username:s50 email:s100 activo:bit creado_en:datetime debe_cambiar_password:bit'],
        'personal_voluntario'=>['id_voluntario','id_usuario:?@usuario dni:dni8 nombre:s80 apellido:s80 telefono_whatsapp:s25 funcion_operativa:Directora|Auxiliar_de_Sala|Cocina_y_Comedor|Mantenimiento_y_Limpieza|Gabinete_Profesional valor_hora:nonnegative activo:bit'],
        'auxiliar_sala'=>['id_auxiliar','id_voluntario:@personal_voluntario especialidad_pedagogica:?s100'],
        'espacio_formativo'=>['id_espacio','nombre_espacio:s80 tipo_espacio:Salita_Maternal|Taller_Apoyo_Escolar|Taller_Comunitario turno:Manana|Tarde cupo_maximo:positive cupo_disponible:nonnegativeInt ratio_recomendado_auxiliar:positive activo:bit'],
        'tutor_responsable'=>['id_tutor','dni:dni8 nombre:s80 apellido:s80 parentesco:s40 telefono_whatsapp:s25 domicilio_barrio:s150'],
        'infante'=>['id_infante','id_tutor:@tutor_responsable dni:dni8 nombre:s80 apellido:s80 fecha_nacimiento:date escuela_contra_turno:?s100 estado_expediente:Aspirante|Activo|Baja_Logica'],
        'matricula'=>['id_matricula','id_infante:@infante id_espacio:@espacio_formativo ciclo_lectivo:year fecha_alta:date estado_matricula:Vigente|Suspendida|Inactiva motivo_baja:?s255'],
        'lista_espera'=>['id_espera','id_infante:@infante id_espacio_solicitado:@espacio_formativo fecha_hora_inscripcion:datetime estado_espera:En_Cola_FIFO'],
        'ficha_medica'=>['id_ficha','id_infante:@infante grupo_sanguineo:A|B|AB|O factor_rh:+|- peso_kg:number talla_cm:number derivacion_caps23:bit seguimiento_escuela45:?bytes65535 ultima_actualizacion:date'],
        'vacuna_infante'=>['id_vacuna','id_ficha:@ficha_medica nombre_vacuna:s100 dosis:s50 estado_vacunacion:Aplicada|Pendiente fecha_aplicacion:?date lote:?s40 centro_salud_efector:?s100'],
        'alergia_infante'=>['id_alergia','id_ficha:@ficha_medica alergeno:s100 severidad:Leve|Moderada|Severa_Anafilaxia|Severa menu_sustituto_indicado:s255 activa:bit'],
        'estudio_cardiograma'=>['id_cardiograma','id_ficha:@ficha_medica fecha_estudio:date cardiologo_firmante:?s100 matricula_profesional:?s40 resultado_diagnostico:Normal|Requiere_Seguimiento|Patologia_Detectada indicaciones_cuidado:?s255'],
        'asignacion_sala_turno'=>['id_asignacion','id_auxiliar:@auxiliar_sala id_espacio:@espacio_formativo fecha_asignacion:date turno:Manana|Tarde estado_cobertura:Activa|Requiere_Suplente|Finalizada asignado_por_directora:actor'],
        'asignacion_custodia_version'=>['id_version','id_asignacion:@asignacion_sala_turno version:positive id_usuario:actor origen_anterior:Inexistente anterior:null capturado_en:datetime'],
        'asistencia_infante'=>['id_asistencia','id_matricula:@matricula id_asignacion_custodia:@asignacion_sala_turno fecha:date estado_presentismo:Presente|Ausente|Justificado hora_registro:time'],
        'orden_comedor'=>['id_orden','fecha:date turno:Manana|Tarde total_presentes:nonnegativeInt raciones_estandar:nonnegativeInt raciones_especiales_alergia:nonnegativeInt detalle_alertas_nominales:null generado_en:datetime'],
        'jornada'=>['id_jornada','id_voluntario:@personal_voluntario fecha:date hora_entrada:time hora_salida:?time horas_trabajadas:hours estado_jornada:Abierta|Cerrada|Inconclusa|Regularizada justificacion_directora:?s255'],
        'poliza_seguro'=>['id_poliza','numero_poliza:s60 compania_aseguradora:s100 tipo_cobertura:Edilicio_EBY|Responsabilidad_Civil|Accidentes_Personales_Voluntariado fecha_vigencia_desde:date fecha_vencimiento:date estado_poliza:Vigente|Proxima_a_Vencer|Vencida'],
    ];
    private function __construct(public readonly array $data) {}
    public static function fields(string $family): array {
        $out=[]; foreach (explode(' ',self::SHAPES[$family][1]) as $item) { [$field,$type]=explode(':',$item,2); $out[$field]=$type; } return $out;
    }
    private static function requireRule(bool $ok): void { if (!$ok) throw new InvalidArgumentException('invalid_manifest'); }
    private static function exact(array $data, array $keys): void { sort($keys); $actual=array_keys($data); sort($actual); self::requireRule($actual===$keys); }
    /** Compare the decoded numeric value exactly to its two-decimal rounding, never coerce it. */
    private static function decimal(mixed $v, float $maximum, bool $positive): bool {
        return (is_int($v) || is_float($v)) && is_finite((float)$v)
            && ($positive ? $v>0 : $v>=0) && $v<=$maximum && round((float)$v,2)===(float)$v;
    }
    private static function value(mixed $v, string $type): bool {
        if ($type[0]==='?') return $v===null || self::value($v,substr($type,1));
        if ($type[0]==='@') return is_string($v) && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,39}$/D',$v)===1;
        if (str_contains($type,'|') || in_array($type,['Inexistente','En_Cola_FIFO'],true)) return in_array($v,explode('|',str_replace('_',' ',$type)),true);
        if (preg_match('/^(s|bytes)([0-9]+)$/D',$type,$m)) return is_string($v) && trim($v)===$v && $v!=='' && !preg_match('/[\x00-\x1f\x7f]/',$v) && ($m[1]==='bytes'?strlen($v):mb_strlen($v,'UTF-8'))<=(int)$m[2];
        if ($type==='date' || $type==='datetime' || $type==='time') {
            if (!is_string($v)) return false;
            $format=['date'=>'Y-m-d','datetime'=>'Y-m-d H:i:s','time'=>'H:i:s'][$type];
            $date=DateTimeImmutable::createFromFormat('!'.$format,$v);
            return $date && $date->format($format)===$v && ($type==='time' || (int)substr($v,0,4)>=1000);
        }
        return match($type) {
            'dni8'=>Dni::valid($v),
            'null'=>$v===null, 'actor'=>$v===2, 'role'=>in_array($v,['SuperAdmin','Personal Pedagogico'],true),
            'bit'=>$v===0 || $v===1, 'positive'=>is_int($v) && $v>0,
            'year'=>is_int($v) && $v>=1901 && $v<=2155,
            'nonnegativeInt'=>is_int($v) && $v>=0,
            'number'=>self::decimal($v,999.99,true),
            'hours'=>self::decimal($v,999.99,false),
            'nonnegative'=>self::decimal($v,99999999.99,false),
            default=>false,
        };
    }
    public static function parse(string $json): self {
        try { $d=json_decode($json,true,64,JSON_THROW_ON_ERROR); self::requireRule(is_array($d));
            self::exact($d,['version','seed_id','as_of','director_id','families','secrets']);
            self::requireRule($d['version']===1 && $d['director_id']===2 && self::value($d['as_of'],'date') && self::value($d['seed_id'],'@seed'));
            self::requireRule(is_array($d['families']) && is_array($d['secrets']));
            self::exact($d['families'],array_keys(self::SHAPES)); self::exact($d['secrets'],['passwords','pins']);
            $index=[];
            foreach (self::SHAPES as $family=>$_) {
                $rows=$d['families'][$family]; self::requireRule(is_array($rows) && array_is_list($rows) && count($rows)<=1000);
                foreach ($rows as $r) {
                    self::requireRule(is_array($r)); self::exact($r,['key',...array_keys(self::fields($family))]);
                    self::requireRule(self::value($r['key'],'@key') && !isset($index[$family][$r['key']]));
                    foreach (self::fields($family) as $field=>$type) {
                        if(!self::value($r[$field],$type)) throw new SeedManifestFieldFailure($family,$field,$type);
                    }
                    $index[$family][$r['key']]=$r;
                }
                $index[$family]??=[];
            }
            foreach (self::SHAPES as $family=>$_) foreach ($index[$family] as $r) foreach (self::fields($family) as $field=>$type) {
                if (str_contains($type,'@') && $r[$field]!==null) self::requireRule(isset($index[ltrim($type,'?@')][$r[$field]]));
                if (in_array(ltrim($type,'?'),['date','datetime'],true) && $r[$field]!==null && !($family==='poliza_seguro' && $field==='fecha_vencimiento')) self::requireRule(substr($r[$field],0,10)<=$d['as_of']);
            }
            foreach (['passwords'=>'usuario','pins'=>'personal_voluntario'] as $kind=>$family) {
                self::requireRule(is_array($d['secrets'][$kind])); self::exact($d['secrets'][$kind],array_keys($index[$family]));
                foreach ($d['secrets'][$kind] as $secret) self::requireRule(is_string($secret) && ($kind==='pins'?preg_match('/^[0-9]{4}$/D',$secret)===1:(strlen($secret)>0 && strlen($secret)<=72 && !str_contains($secret,"\0"))));
            }
            self::coherence($d,$index); return new self($d);
        } catch (Throwable $cause) { throw new InvalidArgumentException('invalid_manifest',0,$cause); }
    }
    /** Opt-in test diagnostics: static source metadata only, never exception text or frame arguments. */
    public static function diagnostic(Throwable $error): array {
        $cause=$error->getPrevious();
        if(!$cause || $error->getFile()!==__FILE__ || $cause->getFile()!==__FILE__ || !in_array(get_class($cause),['InvalidArgumentException','SeedManifestFieldFailure','JsonException','TypeError','Error','RuntimeException'],true)) return ['code'=>'diagnostic_unavailable'];
        $line=$cause->getLine();$function='parse';
        foreach($cause->getTrace() as $frame){
            if(($frame['file']??null)===__FILE__ && ($frame['class']??null)===self::class && ($frame['function']??null)==='requireRule'){
                $line=$frame['line'];$function='requireRule';break;
            }
        }
        $out=['class'=>get_class($cause),'source'=>'SeedManifest.php','line'=>$line,'function'=>$function];
        if($cause instanceof SeedManifestFieldFailure && isset(self::SHAPES[$cause->family]) && (self::fields($cause->family)[$cause->field]??null)===$cause->type) {
            $out+=['rule'=>'field_value_type','family'=>$cause->family,'field'=>$cause->field,'type'=>$cause->type];
        }
        return $out;
    }
    private static function coherence(array $d, array $x): void {
        $seen=[]; $unique=function(string $kind, array $values) use (&$seen): void { $k=$kind.json_encode($values); self::requireRule(!isset($seen[$k])); $seen[$k]=true; };
        foreach (['usuario'=>['username','email'],'personal_voluntario'=>['dni','id_usuario'],'tutor_responsable'=>['dni'],'infante'=>['dni'],'ficha_medica'=>['id_infante'],'auxiliar_sala'=>['id_voluntario'],'poliza_seguro'=>['numero_poliza']] as $f=>$fields) foreach ($x[$f] as $r) foreach ($fields as $col) if ($r[$col]!==null) $unique($f.$col,[$r[$col]]);
        foreach ($x['auxiliar_sala'] as $r) { $p=$x['personal_voluntario'][$r['id_voluntario']]; self::requireRule($p['funcion_operativa']==='Auxiliar de Sala' && $p['activo']===1); }
        $occupied=[]; $enrolled=[];
        foreach ($x['matricula'] as $r) {
            $i=$x['infante'][$r['id_infante']]; self::requireRule($r['fecha_alta']>=$i['fecha_nacimiento'] && (int)substr($r['fecha_alta'],0,4)===$r['ciclo_lectivo']);
            if ($r['estado_matricula']==='Vigente') { $unique('enrollment',[$r['id_infante'],$r['ciclo_lectivo']]); $occupied[$r['id_espacio']]=($occupied[$r['id_espacio']]??0)+1; $enrolled[$r['id_infante']]=true; self::requireRule($i['estado_expediente']==='Activo'); }
        }
        foreach ($x['espacio_formativo'] as $k=>$r) self::requireRule($r['cupo_disponible']===$r['cupo_maximo']-($occupied[$k]??0));
        $last=''; foreach ($x['lista_espera'] as $r) { $unique('queue',[$r['id_infante']]); self::requireRule(!isset($enrolled[$r['id_infante']]) && $x['infante'][$r['id_infante']]['estado_expediente']==='Aspirante' && $x['espacio_formativo'][$r['id_espacio_solicitado']]['cupo_disponible']===0 && $r['fecha_hora_inscripcion']>=$last); $last=$r['fecha_hora_inscripcion']; }
        foreach ($x['ficha_medica'] as $r) self::requireRule($r['ultima_actualizacion']>=$x['infante'][$r['id_infante']]['fecha_nacimiento']);
        foreach (['vacuna_infante','estudio_cardiograma'] as $f) foreach ($x[$f] as $r) {
            $born=$x['infante'][$x['ficha_medica'][$r['id_ficha']]['id_infante']]['fecha_nacimiento'];
            if ($f==='vacuna_infante') { $unique('vaccine',[$r['id_ficha'],$r['nombre_vacuna'],$r['dosis']]); self::requireRule($r['estado_vacunacion']==='Pendiente'?$r['fecha_aplicacion']===null:($r['fecha_aplicacion']!==null && $r['fecha_aplicacion']>=$born)); }
            else self::requireRule($r['fecha_estudio']>=$born && ($r['resultado_diagnostico']==='Normal' || $r['indicaciones_cuidado']!==null));
        }
        foreach ($x['asignacion_sala_turno'] as $r) { $unique('room-shift',[$r['id_espacio'],$r['fecha_asignacion'],$r['turno']]); if ($r['estado_cobertura']==='Activa') $unique('aux-shift',[$r['id_auxiliar'],$r['fecha_asignacion'],$r['turno']]); self::requireRule($r['turno']===$x['espacio_formativo'][$r['id_espacio']]['turno']); }
        foreach ($x['asignacion_custodia_version'] as $r) { $unique('history',[$r['id_asignacion']]); self::requireRule($r['version']===1 && substr($r['capturado_en'],0,10)>=$x['asignacion_sala_turno'][$r['id_asignacion']]['fecha_asignacion']); }
        $present=[]; $special=[];
        foreach ($x['asistencia_infante'] as $r) {
            $m=$x['matricula'][$r['id_matricula']]; $a=$x['asignacion_sala_turno'][$r['id_asignacion_custodia']]; $unique('attendance',[$r['id_matricula'],$r['fecha']]);
            self::requireRule($m['estado_matricula']==='Vigente' && $r['fecha']>=$m['fecha_alta'] && $m['id_espacio']===$a['id_espacio'] && $r['fecha']===$a['fecha_asignacion'] && $a['estado_cobertura']==='Activa');
            if ($r['estado_presentismo']==='Presente') { $k=$r['fecha'].$a['turno']; $present[$k]=($present[$k]??0)+1; $allergic=false; foreach ($x['alergia_infante'] as $l) if ($l['activa']===1 && $x['ficha_medica'][$l['id_ficha']]['id_infante']===$m['id_infante']) $allergic=true; $special[$k]=($special[$k]??0)+(int)$allergic; }
        }
        foreach ($x['orden_comedor'] as $r) { $k=$r['fecha'].$r['turno']; $unique('kitchen',[$k]); self::requireRule($r['total_presentes']===($present[$k]??0) && $r['raciones_especiales_alergia']===($special[$k]??0) && $r['raciones_estandar']+$r['raciones_especiales_alergia']===$r['total_presentes'] && substr($r['generado_en'],0,10)===$r['fecha']); }
        foreach ($x['jornada'] as $r) {
            $unique('day',[$r['id_voluntario'],$r['fecha']]); self::requireRule($r['fecha']<$d['as_of']);
            $closed=in_array($r['estado_jornada'],['Cerrada','Regularizada'],true);
            $seconds=static function(string $time): int { [$h,$m,$s]=array_map('intval',explode(':',$time)); return $h*3600+$m*60+$s; };
            self::requireRule($closed?($r['hora_salida']!==null && $r['hora_salida']>$r['hora_entrada'] && abs(($seconds($r['hora_salida'])-$seconds($r['hora_entrada']))/3600-$r['horas_trabajadas'])<0.005):($r['hora_salida']===null && $r['horas_trabajadas']==0));
            if ($r['estado_jornada']==='Regularizada') self::requireRule($r['justificacion_directora']!==null);
        }
        foreach ($x['poliza_seguro'] as $r) self::requireRule($r['fecha_vigencia_desde']<=$r['fecha_vencimiento'] && ($r['estado_poliza']==='Vencida'?$r['fecha_vencimiento']<$d['as_of']:$r['fecha_vencimiento']>=$d['as_of']));
    }
    public function fingerprint(): string {
        $canonical=function(mixed $v) use (&$canonical): mixed { if (!is_array($v)) return $v; if (!array_is_list($v)) ksort($v); return array_map($canonical,$v); };
        $d=$this->data; foreach ($d['secrets'] as &$set) foreach ($set as &$secret) $secret=hash('sha256',$secret); unset($set,$secret);
        return hash('sha256',json_encode($canonical($d),JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION));
    }
}
