<?php
declare(strict_types=1);

/** Read-only proposals are demonstration data, never clinical evidence. */
final class SyntheticPersonCompletion
{
    private const DEMO = 'Dato sintético de demostración';
    private const FIELDS = [
        'infante' => ['id_infante', 'fecha_nacimiento', 'escuela_contra_turno', 'autorizados_retiro', 'observaciones_pedagogicas'],
        'tutor_responsable' => ['id_tutor', 'domicilio', 'observaciones'],
        'personal_voluntario' => ['id_voluntario', 'fecha_nacimiento'],
        'ficha_medica' => ['id_ficha', 'id_infante', 'seguimiento_escuela45', 'obs_psicopedagogica_confidencial', 'derivacion'],
        'vacuna_infante' => ['id_vacuna', 'id_ficha', 'nombre_vacuna', 'estado_vacunacion', 'fecha_aplicacion', 'lote', 'centro_salud_efector', 'vacuna', 'efector'],
        'alergia_infante' => ['id_alergia', 'id_ficha', 'severidad', 'menu_sustituto_indicado', 'protocolo_emergencia', 'menu_sustituto_obligatorio', 'gravedad'],
    ];
    public function __construct(private PDO $db) {}
    private static function blank(mixed $v): bool { return $v === null || (is_string($v) && trim($v) === ''); }
    public function inventory(): array
    {
        $rows=[];
        foreach(self::FIELDS as $table=>$fields) $rows[$table]=$this->db->query('SELECT '.implode(', ', $fields).' FROM '.$table.' ORDER BY '.$fields[0])->fetchAll(PDO::FETCH_ASSOC);
        return $rows;
    }
    public function plan(): array
    {
        $rows=$this->inventory(); $missing=[]; $empty=[]; $patches=[]; $medical=[]; $byInfant=[]; $birthByFicha=[];
        $today=date('Y-m-d'); $hasFicha=[]; $vaccines=[];
        foreach($rows['infante'] as $r) $byInfant[(string)$r['id_infante']]=$r;
        foreach($rows['ficha_medica'] as $r) { $id=(string)$r['id_infante']; $birthByFicha[(string)$r['id_ficha']]=$byInfant[$id]['fecha_nacimiento']??null; $hasFicha[$id]=true; }
        foreach($rows['infante'] as $r) {
            if (isset($hasFicha[(string)$r['id_infante']])) continue;
            $birth=self::blank($r['fecha_nacimiento']) ? '2020-01-01' : $r['fecha_nacimiento'];
            if ($birth>$today || !DateTimeImmutable::createFromFormat('!Y-m-d',$birth)) continue;
            $age=(new DateTimeImmutable($birth))->diff(new DateTimeImmutable($today))->y;
            $symbol='ficha_infante_'.$r['id_infante'];
            $medical[]=['symbol'=>$symbol, 'id_infante'=>$r['id_infante'], 'grupo_sanguineo'=>'O', 'factor_rh'=>'+', 'peso_kg'=>round(min(70, 9+2*$age),2), 'talla_cm'=>round(min(170, 75+6*$age),2), 'derivacion_caps23'=>0, 'ultima_actualizacion'=>$today];
            $vaccines[]=['id_ficha_ref'=>$symbol,'nombre_vacuna'=>self::DEMO,'dosis'=>self::DEMO,'estado_vacunacion'=>'Pendiente','fecha_aplicacion'=>null,'lote'=>null,'centro_salud_efector'=>null];
        }
        $targets=[
            'infante'=>['fecha_nacimiento','escuela_contra_turno','autorizados_retiro','observaciones_pedagogicas'],
            'tutor_responsable'=>['domicilio','observaciones'], 'personal_voluntario'=>['fecha_nacimiento'],
            'ficha_medica'=>['seguimiento_escuela45','obs_psicopedagogica_confidencial','derivacion'],
            'vacuna_infante'=>['fecha_aplicacion','lote','centro_salud_efector','vacuna','efector'],
            'alergia_infante'=>['protocolo_emergencia','menu_sustituto_obligatorio','gravedad'],
        ];
        foreach($targets as $table=>$fields) foreach($rows[$table] as $r) foreach($fields as $field) {
            if(!self::blank($r[$field])) continue;
            $key=$table.'.'.$field; $value=self::DEMO;
            if ($key==='infante.fecha_nacimiento') $value='2020-01-01';
            elseif ($key==='personal_voluntario.fecha_nacimiento') $value='1990-01-01';
            elseif ($key==='infante.escuela_contra_turno') {
                $birth=$r['fecha_nacimiento'];
                if(self::blank($birth) || $birth>$today || (new DateTimeImmutable($birth))->diff(new DateTimeImmutable($today))->y<6) $value=null;
            } elseif ($key==='ficha_medica.seguimiento_escuela45' || $key==='ficha_medica.derivacion') $value=null;
            elseif ($key==='vacuna_infante.fecha_aplicacion') {
                $birth=$birthByFicha[(string)$r['id_ficha']]??null;
                $value=$r['estado_vacunacion']==='Aplicada' && !self::blank($birth) && $birth<=$today ? $birth : null;
            } elseif ($key==='vacuna_infante.vacuna') $value=self::blank($r['nombre_vacuna'])?null:$r['nombre_vacuna'];
            elseif ($key==='vacuna_infante.efector') $value=self::blank($r['centro_salud_efector'])?null:$r['centro_salud_efector'];
            elseif ($key==='vacuna_infante.lote') $value=$r['estado_vacunacion']==='Aplicada'?'DEMO-SINTETICO':null;
            elseif ($key==='vacuna_infante.centro_salud_efector' && $r['estado_vacunacion']==='Pendiente') $value=null;
            elseif ($key==='alergia_infante.gravedad') $value=self::blank($r['severidad'])?null:$r['severidad'];
            elseif ($key==='alergia_infante.menu_sustituto_obligatorio') $value=self::blank($r['menu_sustituto_indicado'])?null:$r['menu_sustituto_indicado'];
            if ($value===null) { $empty[$key]=($empty[$key]??0)+1; continue; }
            $missing[$key]=($missing[$key]??0)+1;
            $patches[]=['table'=>$table,'id'=>$r[self::FIELDS[$table][0]],'field'=>$field,'value'=>$value];
        }
        ksort($missing); ksort($empty);
        return ['missing'=>$missing,'intentionally_empty'=>$empty,'missing_medical_records'=>count($rows['infante'])-count($hasFicha),'patches'=>$patches,'proposed_medical_records'=>$medical,'proposed_vaccines'=>$vaccines,'proposed_allergies'=>[]];
    }
}
