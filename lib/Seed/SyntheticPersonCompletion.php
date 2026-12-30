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
    public static function digest(array $plan): string { return hash('sha256', json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)); }
    private function row(string $table, mixed $id): array
    {
        $pk=self::FIELDS[$table][0];
        $q=$this->db->prepare('SELECT * FROM '.$table.' WHERE '.$pk.' = ?');
        $q->execute([$id]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if ($row===false) throw new RuntimeException('Missing row');
        return $row;
    }
    public function applyFixture(string $expected, string $journal, string $fixture): array
    {
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') throw new RuntimeException('Recovery gate unavailable');
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $plan=$this->plan();
            if (!hash_equals(self::digest($plan), $expected)) throw new RuntimeException('Plan drift');
            $updated=0; $records=0; $vaccines=0; $refs=[];
            $entry=['version'=>1, 'fixture'=>$fixture, 'id'=>bin2hex(random_bytes(16)), 'digest'=>$expected, 'cells'=>[], 'inserted'=>[]];
            foreach ($plan['patches'] as $p) {
                $pk=self::FIELDS[$p['table']][0];
                $before=$this->row($p['table'], $p['id'])[$p['field']];
                $q=$this->db->prepare('UPDATE '.$p['table'].' SET '.$p['field'].' = ? WHERE '.$pk.' = ? AND ('.$p['field'].' IS NULL OR TRIM('.$p['field'].') = \'\')');
                $q->execute([$p['value'],$p['id']]);
                if ($q->rowCount()!==1) throw new RuntimeException('Patch drift');
                $entry['cells'][]=['table'=>$p['table'], 'id'=>$p['id'], 'field'=>$p['field'], 'before'=>$before, 'after'=>$this->row($p['table'], $p['id'])[$p['field']]];
                $updated++;
            }
            foreach ($plan['proposed_medical_records'] as $r) {
                $symbol=$r['symbol']; unset($r['symbol']);
                $q=$this->db->prepare('INSERT INTO ficha_medica ('.implode(',',array_keys($r)).') VALUES ('.implode(',',array_fill(0,count($r),'?')).')');
                $q->execute(array_values($r)); $refs[$symbol]=$this->db->lastInsertId();
                $entry['inserted'][]=['table'=>'ficha_medica','id'=>$refs[$symbol],'after'=>$this->row('ficha_medica',$refs[$symbol])]; $records++;
            }
            foreach ($plan['proposed_vaccines'] as $r) {
                $r['id_ficha']=$refs[$r['id_ficha_ref']] ?? throw new RuntimeException('Missing ficha reference'); unset($r['id_ficha_ref']);
                $q=$this->db->prepare('INSERT INTO vacuna_infante ('.implode(',',array_keys($r)).') VALUES ('.implode(',',array_fill(0,count($r),'?')).')');
                $q->execute(array_values($r)); $id=$this->db->lastInsertId();
                $entry['inserted'][]=['table'=>'vacuna_infante','id'=>$id,'after'=>$this->row('vacuna_infante',$id)]; $vaccines++;
            }
            $data=json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
            if ($updated || $records || $vaccines) {
                $q=$this->db->prepare('INSERT INTO synthetic_demo_audit (provenance, digest, updated, medical, vaccines) VALUES (?, ?, ?, ?, ?)');
                $q->execute(['DEMO SYNTHETIC — not clinical truth journal '.hash('sha256',$data),$expected,$updated,$records,$vaccines]);
            }
            $handle=fopen($journal, 'x+b');
            if ($handle===false) throw new RuntimeException('Cannot create journal');
            try {
                if (!chmod($journal, 0600)) throw new RuntimeException('Cannot restrict journal');
                if (fwrite($handle,$data)!==strlen($data) || !fflush($handle) || (function_exists('fsync') && !fsync($handle))) throw new RuntimeException('Cannot persist journal');
            } finally { fclose($handle); }
            $this->db->exec('COMMIT');
            return ['provenance'=>'DEMO SYNTHETIC — not clinical truth','updated'=>$updated,'medical'=>$records,'vaccines'=>$vaccines];
        } catch (Throwable $e) { $this->db->exec('ROLLBACK'); throw $e; }
    }
    public function restoreFixture(string $journal, string $fixture): array
    {
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME)!=='sqlite' || is_link($journal) || !is_file($journal)) throw new RuntimeException('Invalid journal');
        $data=(string)file_get_contents($journal);
        $entry=json_decode($data,true,512,JSON_THROW_ON_ERROR);
        if (($entry['version']??null)!==1 || ($entry['fixture']??null)!==$fixture || !preg_match('/\A[0-9a-f]{32}\z/', $entry['id']??'') || !is_array($entry['cells']??null) || !is_array($entry['inserted']??null)) throw new RuntimeException('Invalid journal');
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $q=$this->db->prepare('SELECT COUNT(*) FROM synthetic_demo_audit WHERE provenance = ? AND digest = ?');
            $q->execute(['DEMO SYNTHETIC — not clinical truth journal '.hash('sha256',$data),$entry['digest']??'']);
            if ((int)$q->fetchColumn()!==1) throw new RuntimeException('Uncommitted or invalid journal');
            $qRec=$this->db->prepare('SELECT COUNT(*) FROM synthetic_demo_audit WHERE provenance = ? AND digest = ?');
            $qRec->execute(['DEMO SYNTHETIC recovery',$entry['id']]);
            if ((int)$qRec->fetchColumn()!==0) throw new RuntimeException('Already recovered');
            foreach ($entry['cells'] as $cell) {
                $table=$cell['table']??''; $field=$cell['field']??'';
                if (!isset(self::FIELDS[$table]) || !in_array($field,array_slice(self::FIELDS[$table],1),true) || !array_key_exists('before',$cell) || !array_key_exists('after',$cell) || !isset($cell['id']) || $this->row($table,$cell['id'])[$field]!==$cell['after']) throw new RuntimeException('Cell drift');
            }
            foreach ($entry['inserted'] as $row) {
                if (!in_array($row['table']??'', ['ficha_medica','vacuna_infante'],true) || !isset($row['id'], $row['after']) || $this->row($row['table'],$row['id'])!==$row['after']) throw new RuntimeException('Row drift');
            }
            foreach ($entry['inserted'] as $row) if ($row['table']==='ficha_medica') {
                foreach (['vacuna_infante','alergia_infante'] as $child) {
                    $q=$this->db->prepare('SELECT '.self::FIELDS[$child][0].' FROM '.$child.' WHERE id_ficha = ?');
                    $q->execute([$row['id']]);
                    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $id) {
                        $owned=false;
                        foreach ($entry['inserted'] as $inserted) if ($inserted['table']===$child && (string)$inserted['id']===(string)$id) $owned=true;
                        if (!$owned) throw new RuntimeException('Nonbatch child');
                    }
                }
            }
            foreach ($entry['cells'] as $cell) {
                $pk=self::FIELDS[$cell['table']][0];
                $q=$this->db->prepare('UPDATE '.$cell['table'].' SET '.$cell['field'].' = ? WHERE '.$pk.' = ?');
                $q->execute([$cell['before'],$cell['id']]);
            }
            foreach (['vacuna_infante','ficha_medica'] as $table) foreach ($entry['inserted'] as $row) if ($row['table']===$table) {
                $q=$this->db->prepare('DELETE FROM '.$table.' WHERE '.self::FIELDS[$table][0].' = ?'); $q->execute([$row['id']]);
            }
            $q=$this->db->prepare('INSERT INTO synthetic_demo_audit (provenance, digest, updated, medical, vaccines) VALUES (?, ?, ?, ?, ?)');
            $q->execute(['DEMO SYNTHETIC recovery',$entry['id'],count($entry['cells']),0,0]);
            $this->db->exec('COMMIT');
            return ['provenance'=>'DEMO SYNTHETIC recovery'];
        } catch (Throwable $e) { $this->db->exec('ROLLBACK'); throw $e; }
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
            $medical[]=['symbol'=>$symbol, 'id_infante'=>$r['id_infante'], 'grupo_sanguineo'=>'O', 'factor_rh'=>'+', 'peso_kg'=>round(min(70, 9+2*$age),2), 'talla_cm'=>round(min(170, 75+6*$age),2), 'derivacion_caps23'=>0, 'ultima_actualizacion'=>$today, 'obs_psicopedagogica_confidencial'=>self::DEMO];
            $vaccines[]=['id_ficha_ref'=>$symbol,'nombre_vacuna'=>self::DEMO,'dosis'=>self::DEMO,'estado_vacunacion'=>'Pendiente','fecha_aplicacion'=>null,'lote'=>null,'centro_salud_efector'=>null,'vacuna'=>self::DEMO];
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
                $birth=self::blank($r['fecha_nacimiento']) ? '2020-01-01' : $r['fecha_nacimiento'];
                if(self::blank($birth) || $birth>$today || (new DateTimeImmutable($birth))->diff(new DateTimeImmutable($today))->y<6) $value=null;
            } elseif ($key==='ficha_medica.seguimiento_escuela45' || $key==='ficha_medica.derivacion') $value=null;
            elseif ($key==='vacuna_infante.fecha_aplicacion') {
                $birth=$birthByFicha[(string)$r['id_ficha']]??null;
                $value=$r['estado_vacunacion']==='Aplicada' && !self::blank($birth) && $birth<=$today ? $birth : null;
            } elseif ($key==='vacuna_infante.vacuna') $value=self::blank($r['nombre_vacuna'])?null:$r['nombre_vacuna'];
            elseif ($key==='vacuna_infante.efector') $value=self::blank($r['centro_salud_efector']) ? ($r['estado_vacunacion']==='Pendiente' ? null : self::DEMO) : $r['centro_salud_efector'];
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
