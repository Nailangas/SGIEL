<?php
declare(strict_types=1);
require_once __DIR__.'/SeedManifest.php';

/** Private narrative format v1. No private values or source excerpts in diagnostics. */
final class GhibliManifest
{
    public const RUNTIME_PATH='database/datos_prueba_ghibli_sgiel.txt';
    private static function fail(string $field): never { throw new InvalidArgumentException('dataset_'.$field); }
    private static function norm(string $s): string { return mb_strtolower(trim($s," -*\t\r\n"),'UTF-8'); }
    private static function parts(string $line): array {
        $out=[]; foreach (explode('|',$line) as $p) { $a=explode(':',$p,2); if(count($a)!==2) { $out[]=['',trim($p)]; continue; } $out[]=[self::norm($a[0]),trim($a[1])]; } return $out;
    }
    private static function date(string $s,string $field): string { if (!preg_match('/\b([0-9]{4}-[0-9]{2}-[0-9]{2})\b/',$s,$m)) self::fail($field); return $m[1]; }
    private static function num(string $s,string $field): int|float { if (!preg_match('/^[0-9]+(?:\.[0-9]{1,2})?$/D',$s)) self::fail($field); return str_contains($s,'.')?(float)$s:(int)$s; }
    private static function row(string $key,array $values,string $family): array { $fields=array_keys(SeedManifest::fields($family)); if(count($fields)!==count($values)) self::fail('row_shape'); return ['key'=>$key]+array_combine($fields,$values); }
    public static function fromRuntimeFile(string $path,bool $omitWaitingList=false): SeedManifest {
        if ($path!==self::RUNTIME_PATH) throw new InvalidArgumentException('invalid_dataset_path');
        $root=dirname(__DIR__,2); $full=$root.'/'.$path;
        if (!is_file($full)||is_link($full)||realpath(dirname($full))!==realpath($root.'/database')) throw new InvalidArgumentException('invalid_dataset_path');
        if (filesize($full)>1048576) self::fail('size');
        $bytes=file_get_contents($full); if($bytes===false||!mb_check_encoding($bytes,'UTF-8')) self::fail('encoding');
        return self::parse($bytes,omitWaitingList:$omitWaitingList);
    }
    /** Extract only one assignment, not a full manifest. Dictionaries retain duplicate labels. */
    public static function extractAssignment(string $line,array $rooms,array $staff): array {
        $segments=explode('|',$line);
        if(count($segments)!==3 || !preg_match('/^Fecha:\s*([0-9]{4}-[0-9]{2}-[0-9]{2})$/D',trim($segments[1]),$date)
            || !preg_match('/^Turno:\s*(Manana|Tarde)\s*->\s*([^|]+)$/D',trim($segments[2]),$shift)
            || substr_count($segments[2],'->')!==1) self::fail('assignment_reference');
        $parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date[1]);
        if(!$parsed || $parsed->format('Y-m-d')!==$date[1]) self::fail('assignment_reference');
        $resolve=static function(array $dictionary,string $label,bool $coverageAnnotation=false): string {
            $matches=[];
            foreach($dictionary as $entry) {
                if(!is_array($entry) || !isset($entry['name'],$entry['key']) || !is_string($entry['name']) || !is_string($entry['key'])) self::fail('assignment_reference');
                if($entry['name']===$label) $matches[]=$entry['key'];
            }
            // An exact full identity wins, including legitimate parentheses; duplicates never fall back.
            if(count($matches)===0 && $coverageAnnotation && preg_match('/^([^()]+) \\(Titular, Activa\\)$/Du',$label,$annotation)) {
                foreach($dictionary as $entry) if($entry['name']===$annotation[1]) $matches[]=$entry['key'];
            }
            if(count($matches)!==1) self::fail('assignment_reference');
            return $matches[0];
        };
        // Strip one documented narrative list marker, not characters belonging to a name.
        $roomLabel=preg_replace('/^- /','',trim($segments[0]),1);
        return ['room'=>$resolve($rooms,$roomLabel),'staff'=>$resolve($staff,trim($shift[2]),true),'date'=>$date[1],'shift'=>$shift[1]];
    }
    /** One explicit clinical record; absent optional flag uses canonical DEFAULT 0, followup NULL. */
    public static function extractClinical(string $line,string $key,string $infant): array {
        $line=preg_replace('/^- /','',trim($line),1);
        if(!preg_match('/^Ficha Médica \\(Actualizada: ([0-9]{4}-[0-9]{2}-[0-9]{2})\\): (.+)$/Du',$line,$heading)) self::fail('clinical_reference');
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$heading[1]);
        if(!$date||$date->format('Y-m-d')!==$heading[1] || !preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,39}$/D',$infant)) self::fail('clinical_reference');
        $fields=[];
        foreach(explode('|',$heading[2]) as $segment){
            $segment=trim($segment);$field='';$value=null;
            if(preg_match('/^Grupo (AB|A|B|O)$/D',$segment,$m)){$field='grupo_sanguineo';$value=$m[1];}
            elseif(preg_match('/^Factor ([+-])$/D',$segment,$m)){$field='factor_rh';$value=$m[1];}
            elseif(preg_match('/^(Peso|Talla): ([0-9]+(?:\\.[0-9]{1,2})?)(?:\\s*(kg|cm))?$/D',$segment,$m)){if(isset($m[3])&&$m[3]!==($m[1]==='Peso'?'kg':'cm'))self::fail('clinical_reference');$field=$m[1]==='Peso'?'peso_kg':'talla_cm';$value=(float)$m[2];if($value<=0||$value>999.99)self::fail('clinical_reference');}
            elseif(preg_match('/^Derivación CAPS 23: (Sí|No)$/Du',$segment,$m)){$field='derivacion_caps23';$value=$m[1]==='Sí'?1:0;}
            elseif(preg_match('/^Seguimiento Escuela 45: (.+)$/Du',$segment,$m)){$field='seguimiento_escuela45';$value=$m[1];if(trim($value)!==$value||$value==='NULL'||strlen($value)>65535||preg_match('/[\\x00-\\x1f\\x7f]/',$value))self::fail('clinical_reference');}
            else self::fail('clinical_reference');
            if(array_key_exists($field,$fields))self::fail('clinical_reference');$fields[$field]=$value;
        }
        foreach(['grupo_sanguineo','factor_rh','peso_kg','talla_cm'] as $required)if(!array_key_exists($required,$fields))self::fail('clinical_reference');
        return self::row($key,[$infant,$fields['grupo_sanguineo'],$fields['factor_rh'],$fields['peso_kg'],$fields['talla_cm'],$fields['derivacion_caps23']??0,$fields['seguimiento_escuela45']??null,$heading[1]],'ficha_medica');
    }
    /** Narrative commentary is not part of the canonical policy status enum. */
    public static function extractPolicyState(string $text): string {
        if(!preg_match('/^(Vigente|Proxima a Vencer|Vencida)(?: \\([^()\\x00-\\x1f\\x7f]+\\))?$/Du',$text,$m))self::fail('policy_state');
        return $m[1];
    }
    /** ISO único normativo; el día semanal entre paréntesis es comentario descriptivo. */
    public static function extractReference(string $bytes): string {
        if(strlen($bytes)>1048576 || !mb_check_encoding($bytes,'UTF-8')) self::fail('reference_date');
        $references=[];
        foreach(preg_split('/\R/u',$bytes) as $line) {
            $line=trim($line);
            if(!preg_match('/^(?:Fecha|FECHA DE REFERENCIA DEL SEED)\s*:/iu',$line)) continue;
            if(!preg_match('/^(?:Fecha|FECHA DE REFERENCIA DEL SEED):\s*([0-9]{4}-[0-9]{2}-[0-9]{2})(?:\s+\([\p{L} ]+\))?$/Diu',$line,$m)) self::fail('reference_date');
            $date=DateTimeImmutable::createFromFormat('!Y-m-d',$m[1]);
            if(!$date || $date->format('Y-m-d')!==$m[1] || (int)substr($m[1],0,4)<1000) self::fail('reference_date');
            $references[]=$m[1];
        }
        if(count($references)!==1) self::fail('reference_date');
        return $references[0];
    }
    /** Runtime-only content; accepts the documented narrative, never evaluates it. */
    public static function parse(string $bytes,bool $omitWaitingList=false): SeedManifest {
        $f=array_fill_keys(array_keys(SeedManifest::SHAPES),[]); $secrets=['passwords'=>[],'pins'=>[]];
        $lines=preg_split('/\R/u',$bytes); $asOf=preg_match('/^(?:Fecha|FECHA DE REFERENCIA DEL SEED)\s*:/imu',$bytes)?self::extractReference($bytes):''; $staff=null; $staffNames=[]; $roomNames=[]; $roomReferences=[]; $assignNames=[]; $tutor=null; $infant=null; $jStaff=null; $n=0; $medical=0; $roomCount=0;
        foreach ($lines as $line) {
            $line=trim($line); if($line==='')continue;
            if (preg_match('/^-\s*DNI\s*:/u',$line)) {
                $p=self::parts($line); if(count($p)<5) {
                    if(count($f['personal_voluntario'])>=6) self::fail('staff_count');
                    $staff='p'.count($f['personal_voluntario']); $staffNames[]=['name'=>$p[1][1].' '.$p[2][1],'key'=>$staff];
                    $f['personal_voluntario'][]=self::row($staff,[null,$p[0][1],$p[1][1],$p[2][1],$p[3][1],'',0,1],'personal_voluntario'); continue;
                }
                $staff=null; $infant='i'.count($f['infante']);
                if($tutor===null)self::fail('infant_tutor');
                $state=end($p)[1]; $f['infante'][]=self::row($infant,[$tutor,$p[0][1],$p[1][1],$p[2][1],self::date($p[3][1],'birth_date'),null,$state],'infante'); continue;
            }
            if (str_starts_with(self::norm($line),'función operativa:')) {
                if($staff===null)self::fail('staff_function'); $p=self::parts($line); $i=count($f['personal_voluntario'])-1; $f['personal_voluntario'][$i]['funcion_operativa']=$p[0][1];
                if(count($p)===2) $f['auxiliar_sala'][]=self::row('a'.count($f['auxiliar_sala']),[$staff,$p[1][1]],'auxiliar_sala');
                else { $secrets['pins'][$staff]=$p[1][1]; $f['personal_voluntario'][$i]['valor_hora']=self::num($p[2][1],'hour_rate'); if($p[3][1]!=='Activo')self::fail('staff_state'); } continue;
            }
            if(str_starts_with(self::norm($line),'usuario web:') && str_contains($line,'|')) {
                $p=self::parts($line); $u='u'.count($f['usuario']);
                // Narrative label is explicitly accepted as the display alias of the existing canonical role.
                if(!in_array($p[3][1],['Personal Pedagógico','Personal Pedagogico'],true))self::fail('web_role');
                $f['usuario'][]=self::row($u,['Personal Pedagogico',$p[0][1],$p[1][1],1,$asOf.' 00:00:00',0],'usuario'); $secrets['passwords'][$u]=$p[2][1]; $f['personal_voluntario'][count($f['personal_voluntario'])-1]['id_usuario']=$u; continue;
            }
            if(str_starts_with(self::norm($line),'pin fichaje:')) { $p=self::parts($line); $secrets['pins'][$staff]=$p[0][1];$f['personal_voluntario'][count($f['personal_voluntario'])-1]['valor_hora']=self::num($p[1][1],'hour_rate'); if($p[2][1]!=='Activo')self::fail('staff_state'); continue; }
            if(str_contains($line,'Cupo Máximo:')) {
                $p=self::parts($line); $key='s'.$roomCount++; $roomNames[$p[0][1]]=$key; $roomReferences[]=['name'=>$p[0][1],'key'=>$key];
                $f['espacio_formativo'][]=self::row($key,[$p[0][1],$p[1][1],$p[2][1],self::num($p[3][1],'capacity'),0,self::num($p[4][1],'ratio'),1],'espacio_formativo'); continue;
            }
            if(str_contains($line,'| Fecha:') && str_contains($line,'| Turno:')) {
                $reference=self::extractAssignment($line,$roomReferences,$staffNames);
                $aux=$reference['staff']; $room=$reference['room'];
                $ai=array_search($aux,array_column($f['auxiliar_sala'],'id_voluntario'),true); if($ai===false)self::fail('assignment_auxiliary');
                $key='g'.count($f['asignacion_sala_turno']); $assignNames[$room]=$key;
                $date=$reference['date'];
                $f['asignacion_sala_turno'][]=self::row($key,['a'.$ai,$room,$date,$reference['shift'],'Activa',2],'asignacion_sala_turno');
                $f['asignacion_custodia_version'][]=self::row('h'.count($f['asignacion_custodia_version']),[$key,1,2,'Inexistente',null,$date.' 00:00:00'],'asignacion_custodia_version'); continue;
            }
            if(str_contains(self::norm($line),'jornadas') && str_contains($line,'DNI')) {
                $jStaff=null; foreach($f['personal_voluntario'] as $p)if(str_contains($line,$p['dni']))$jStaff=$p['key']; if($jStaff===null)self::fail('journey_staff'); continue;
            }
            if(preg_match('/^-\s*[0-9]{4}-[0-9]{2}-[0-9]{2}\s*:/',$line)) {
                $p=self::parts($line); $date=self::date($p[0][0],'journey_date');
                preg_match('/\b([0-9]{2}:[0-9]{2})(?::([0-9]{2}))?\b/',$p[0][1],$in);
                preg_match('/\b([0-9]{2}:[0-9]{2})(?::([0-9]{2}))?\b/',$p[1][1],$out);
                if(!$in||$jStaff===null)self::fail('journey_entry'); $closed=$p[3][1]==='Cerrada';
                $f['jornada'][]=self::row('j'.count($f['jornada']),[$jStaff,$date,$in[1].':'.($in[2]??'00'),$closed?($out[1]??self::fail('journey_exit')).':'.($out[2]??'00'):null,$closed?self::num($p[2][1],'journey_hours'):0,$p[3][1],null],'jornada'); continue;
            }
            if(str_starts_with(self::norm($line),'tutor:')) {
                $p=self::parts($line); $tutor='t'.count($f['tutor_responsable']); $name=preg_split('/\s+/u',$p[0][1],2);if(count($name)!==2)self::fail('tutor_name');
                $f['tutor_responsable'][]=self::row($tutor,[$p[1][1],$name[0],$name[1],$p[2][1],$p[3][1],$p[4][1]],'tutor_responsable');continue;
            }
            if(str_starts_with(self::norm($line),'matrícula:')) {
                $p=self::parts($line); if(!isset($roomNames[$p[0][1]]))self::fail('enrollment_room'); $r=$roomNames[$p[0][1]];
                $f['matricula'][]=self::row('m'.count($f['matricula']),[$infant,$r,self::num($p[2][1],'cycle'),self::date($p[3][1],'enrollment_date'),$p[4][1],null],'matricula');continue;
            }
            if(str_starts_with(self::norm($line),'ficha médica')) {
                if($infant===null)self::fail('clinical_reference');
                if(in_array($infant,array_column($f['ficha_medica'],'id_infante'),true))self::fail('clinical_duplicate');
                $f['ficha_medica'][]=self::extractClinical($line,'f'.$medical++,$infant);continue;
            }
            if(str_contains($line,'| Dosis:')) {
                $p=self::parts($line); $f['vacuna_infante'][]=self::row('v'.count($f['vacuna_infante']),['f'.($medical-1),preg_replace('/^[-*]\\s*/u','',$p[0][1]),$p[1][1],$p[2][1],$p[2][1]==='Pendiente'?null:self::date($p[3][1],'vaccine_date'),$p[4][1]??null,$p[5][1]??null],'vacuna_infante');continue;
            }
            if(str_contains($line,'| Severidad:')) {
                $p=self::parts($line); $f['alergia_infante'][]=self::row('l'.count($f['alergia_infante']),['f'.($medical-1),$p[0][1],$p[1][1],$p[2][1],self::num($p[3][1],'allergy_active')],'alergia_infante');continue;
            }
            if(str_starts_with(self::norm($line),'cardiograma:')) {
                $p=self::parts($line);$f['estudio_cardiograma'][]=self::row('c'.count($f['estudio_cardiograma']),['f'.($medical-1),self::date($p[0][1],'cardio_date'),$p[1][1],$p[2][1],$p[3][1],$p[4][1]==='Ninguna'?null:$p[4][1]],'estudio_cardiograma');continue;
            }
            if(str_starts_with(self::norm($line),'asistencia')) {
                if(!preg_match('/\b(Presente|Ausente|Justificado)\b/u',$line,$state)||!preg_match('/\b([0-9]{2}:[0-9]{2})\b/',$line,$time))self::fail('attendance_fields');
                $mi=count($f['matricula'])-1;$m=$f['matricula'][$mi];if(!isset($assignNames[$m['id_espacio']]))self::fail('attendance_custody');
                $f['asistencia_infante'][]=self::row('e'.count($f['asistencia_infante']),[$m['key'],$assignNames[$m['id_espacio']],self::date($line,'attendance_date'),$state[1],$time[1].':00'],'asistencia_infante');continue;
            }
            if(str_contains(self::norm($line),'lista espera')&&str_contains($line,'|')) {
                $p=self::parts($line);if(count($p)!==4 || !isset($roomNames[$p[0][1]]))self::fail('queue_room');
                $queueRoom=$roomNames[$p[0][1]]; $queueRoomRow=$f['espacio_formativo'][(int)substr($queueRoom,1)];
                if($p[1][1]!==$queueRoomRow['turno'])self::fail('queue_shift');
                if(!preg_match('/\b([0-9]{4}-[0-9]{2}-[0-9]{2})\s+([0-9]{2}:[0-9]{2})(?::([0-9]{2}))?\b/',$p[2][1],$dt))self::fail('queue_date');
                $f['lista_espera'][]=self::row('q',[$infant,$roomNames[$p[0][1]],$dt[1].' '.$dt[2].':'.($dt[3]??'00'),$p[3][1]],'lista_espera');continue;
            }
            if(str_contains($line,'| Cobertura:')) {
                $p=self::parts($line);preg_match_all('/\b[0-9]{4}-[0-9]{2}-[0-9]{2}\b/',$p[3][1],$dates); if(count($dates[0])!==2)self::fail('policy_dates');
                $f['poliza_seguro'][]=self::row('z'.count($f['poliza_seguro']),[$p[0][1],$p[1][1],$p[2][1],$dates[0][0],$dates[0][1],self::extractPolicyState($p[4][1])],'poliza_seguro');continue;
            }
        }
        foreach(['personal_voluntario'=>6,'usuario'=>3,'auxiliar_sala'=>3,'espacio_formativo'=>3,'tutor_responsable'=>5,'infante'=>6,'matricula'=>5,'lista_espera'=>1,'ficha_medica'=>5,'estudio_cardiograma'=>5,'poliza_seguro'=>3] as $family=>$count)if(count($f[$family])!==$count)self::fail($family.'_count');
        foreach($f['espacio_formativo'] as &$r){$used=count(array_filter($f['matricula'],fn($m)=>$m['id_espacio']===$r['key']&&$m['estado_matricula']==='Vigente'));$r['cupo_disponible']=$r['cupo_maximo']-$used;}unset($r);
        if($omitWaitingList){
            // Explicit approved policy for this version only; validate source before omission.
            $q=$f['lista_espera'][0];$i=$f['infante'][5];$room=$f['espacio_formativo'][(int)substr($q['id_espacio_solicitado'],1)];
            $dt=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$q['fecha_hora_inscripcion']);
            $enrolled=array_filter($f['matricula'],fn($m)=>$m['id_infante']===$i['key']);
            $used=array_filter($f['matricula'],fn($m)=>$m['id_espacio']===$room['key']&&$m['estado_matricula']==='Vigente');
            if($q['id_infante']!==$i['key']||$i['estado_expediente']!=='Aspirante'||$enrolled||$q['estado_espera']!=='En Cola FIFO'||!$dt||$dt->format('Y-m-d H:i:s')!==$q['fecha_hora_inscripcion']||substr($q['fecha_hora_inscripcion'],0,10)>$asOf||substr($q['fecha_hora_inscripcion'],0,10)<$i['fecha_nacimiento']||$room['cupo_maximo']!==15||count($used)!==2||$room['cupo_disponible']!==13)self::fail('omit_waiting_list_policy');
            $f['lista_espera']=[];
        }
        // Kitchen is derived only for explicitly recorded attendance, never invented for absent data.
        $meals=[]; foreach($f['asistencia_infante'] as $a){if($a['estado_presentismo']!=='Presente')continue;$m=$f['matricula'][(int)substr($a['id_matricula'],1)];$room=$f['espacio_formativo'][(int)substr($m['id_espacio'],1)];$k=$a['fecha'].$room['turno'];$meals[$k]??=['date'=>$a['fecha'],'shift'=>$room['turno'],'total'=>0,'special'=>0];$meals[$k]['total']++;foreach($f['alergia_infante'] as $l)if($l['activa']===1&&$f['ficha_medica'][(int)substr($l['id_ficha'],1)]['id_infante']===$m['id_infante']){$meals[$k]['special']++;break;}}
        foreach($meals as $meal)$f['orden_comedor'][]=self::row('k'.count($f['orden_comedor']),[$meal['date'],$meal['shift'],$meal['total'],$meal['total']-$meal['special'],$meal['special'],null,$asOf.' 23:59:59'],'orden_comedor');
        if($asOf==='') self::fail('reference_date');
        return SeedManifest::parse(json_encode(['version'=>1,'seed_id'=>'runtimeNarrativeV1','as_of'=>$asOf,'director_id'=>2,'families'=>$f,'secrets'=>$secrets],JSON_THROW_ON_ERROR));
    }
}
