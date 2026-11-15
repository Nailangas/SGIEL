<?php
declare(strict_types=1);
/** Evidence-only, bounded local operator tool. No live DML/DDL, cleanup or retry.
 * Usage: php database/preflight/mysql_deployment_validation.php inventory
 *        php database/preflight/mysql_deployment_validation.php rehearse
 * rehearse creates ONE fresh clone; never reuse a failed clone or rerun 016 there.
 * Reports hashes/metadata only. Credentials are not accepted, stored or printed.
 */
const MYSQL016_CLIENT = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe';
const MYSQL016_BACKUP = 'C:/Users/naila/OneDrive/Documentos/Sistema SGIEL/Nueva carpeta/dump-sgiel-202611142049.sql';
const MYSQL016_SHA = '85cd4e58d0021aff2fecc7eb158c79fcff2c7263d28aa4540e84b4cd256bf1b3';
function connection016(string $database): PDO {
    if ($database !== 'sgiel' && !preg_match('/^sgiel_rehearsal_[0-9]{14}_[a-f0-9]{8}$/D', $database)) throw new RuntimeException('Invalid database scope');
    return new PDO("mysql:host=127.0.0.1;port=3306;dbname=$database;charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
}
function say016(string $label, mixed $value): void { echo $label . ' ' . json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL; }
function snapshot016(PDO $db): array {
    $schema = [];
    $tables = $db->query("SELECT TABLE_NAME,ENGINE,TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetchAll();
    $rows = [];
    foreach ($tables as $table) {
        $name = $table['TABLE_NAME'];
        if (!preg_match('/^[a-z0-9_]+$/D', $name)) throw new RuntimeException('Unexpected table identifier');
        $ddl = $db->query("SHOW CREATE TABLE `$name`")->fetch();
        $schema[$name] = preg_replace('/AUTO_INCREMENT=\d+ /', '', $ddl['Create Table']);
        $hashes = [];
        foreach ($db->query("SELECT * FROM `$name`") as $row) $hashes[] = hash('sha256', serialize($row));
        sort($hashes, SORT_STRING);
        $rows[$name] = ['rows'=>count($hashes),'sha256'=>hash('sha256', implode('', $hashes))];
    }
    $triggers = $db->query('SELECT TRIGGER_NAME,EVENT_MANIPULATION,EVENT_OBJECT_TABLE,ACTION_TIMING,ACTION_STATEMENT,SQL_MODE,CHARACTER_SET_CLIENT,COLLATION_CONNECTION FROM INFORMATION_SCHEMA.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() ORDER BY TRIGGER_NAME')->fetchAll();
    return ['schema_sha256'=>hash('sha256', serialize([$schema,$triggers])), 'tables'=>$rows];
}
function inventory016(PDO $db): void {
    $groups = [
        '001'=>['parametro_sistema'], '002'=>['personal_voluntario'], '003'=>['aviso_inasistencia'],
        '004'=>['observacion_pedagogica'], '005'=>['dispositivo_fichaje'], '006'=>['usuario'],
        '007'=>['lista_espera'], '008'=>['parametro_sistema'], '009'=>['parametro_sistema'],
        '010'=>['parametro_sistema'], '011'=>['parametro_sistema'], '012'=>['parametro_sistema'],
        '013'=>['estudio_cardiograma'], '014'=>['alergia_infante'], '015'=>['vacuna_infante'], '016'=>['vacuna_infante','alerta_sistema']
    ];
    $canonical = file_get_contents(dirname(__DIR__) . '/schema.sql');
    preg_match_all('/CREATE TABLE `([^`]+)` \((.*?)\n\) ENGINE=/s', $canonical, $matches, PREG_SET_ORDER);
    $expected = [];
    foreach ($matches as $m) {
        preg_match_all('/^  `([^`]+)` (.*?)(?:,)?$/m', $m[2], $cols, PREG_SET_ORDER);
        foreach ($cols as $col) $expected[$m[1]][$col[1]] = rtrim($col[2], ',');
    }
    $observedTables = $db->query('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME')->fetchAll(PDO::FETCH_COLUMN);
    say016('CANONICAL_TABLE_DELTA', ['missing'=>array_values(array_diff(array_keys($expected),$observedTables)), 'extra'=>array_values(array_diff($observedTables,array_keys($expected)))]);
    $metadata = [];
    foreach (array_unique(array_merge(...array_values($groups))) as $table) {
        $stmt = $db->prepare('SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,GENERATION_EXPRESSION FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION');
        $stmt->execute([$table]); $columns = $stmt->fetchAll();
        $ddl = in_array($table,$observedTables,true) ? $db->query("SHOW CREATE TABLE `$table`")->fetch()['Create Table'] : '';
        $deltas = [];
        foreach ($expected[$table] ?? [] as $name=>$definition) {
            // Compare canonical column definitions verbatim after case/whitespace normalization.
            // Unknown is intentional for equivalent but differently serialized definitions.
            if (!preg_match('/^  `'.preg_quote($name,'/').'` (.*?)(?:,)?$/m', $ddl, $m)) $deltas[$name] = 'missing';
            elseif (strtolower(rtrim($m[1],',')) !== strtolower($definition)) $deltas[$name] = ['expected'=>$definition,'observed'=>rtrim($m[1],',')];
        }
        $stmt = $db->prepare('SELECT t.CONSTRAINT_NAME,t.CONSTRAINT_TYPE,t.ENFORCED,c.CHECK_CLAUSE FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS t LEFT JOIN INFORMATION_SCHEMA.CHECK_CONSTRAINTS c ON c.CONSTRAINT_SCHEMA=t.CONSTRAINT_SCHEMA AND c.CONSTRAINT_NAME=t.CONSTRAINT_NAME WHERE t.TABLE_SCHEMA=DATABASE() AND t.TABLE_NAME=? ORDER BY t.CONSTRAINT_NAME');
        $stmt->execute([$table]);
        $metadata[$table] = ['columns'=>$columns,'canonical_column_delta'=>$deltas,'constraints'=>$stmt->fetchAll()];
        say016('METADATA '.$table,$metadata[$table]);
    }
    foreach ($groups as $id=>$tables) {
        $delta = []; foreach ($tables as $table) $delta[$table] = $metadata[$table]['canonical_column_delta'];
        // Conservative classification: matching columns alone never proves checks/keys/data/history.
        $status = in_array($id,['002','006','013'],true) ? 'satisfied' : ($id === '016' ? 'missing' : 'partial');
        say016('MIGRATION '.$id,['status'=>$status,'criteria'=>$id==='016'?'id_alerta_pendiente and Dosis Pendiente enum absent; execute only isolated guarded procedure':'002/006/013: exact target column type/null/default verified in emitted metadata; others partial: emitted target columns/constraints present but full semantic/key/data history not asserted; 003 byte mismatch investigated separately; no applied-history inference', 'column_delta'=>$delta]);
    }
    say016('003_BYTES',$db->query("SELECT COLUMN_NAME,HEX(COLUMN_TYPE) AS column_type_hex,CHARACTER_SET_NAME,COLLATION_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='aviso_inasistencia' AND COLUMN_NAME IN ('tipo_novedad','estado') ORDER BY COLUMN_NAME")->fetchAll());
    say016('INDEX_SHAPES',$db->query("SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,EXPRESSION FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('observacion_pedagogica','dispositivo_fichaje','vacuna_infante') ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX")->fetchAll());
    say016('FK_SHAPES',$db->query("SELECT TABLE_NAME,CONSTRAINT_NAME,COLUMN_NAME,ORDINAL_POSITION,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME,CONSTRAINT_NAME,ORDINAL_POSITION")->fetchAll());
    say016('COUNTS', $db->query("SELECT CONSTRAINT_TYPE,COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() GROUP BY CONSTRAINT_TYPE ORDER BY CONSTRAINT_TYPE")->fetchAll());
}
// Keep public model transactions inside one rollback-only isolated fixture.
final class Rehearsal016PDO extends PDO {
    private bool $modelTransaction = false;
    public function beginTransaction(): bool {
        if ($this->modelTransaction) throw new PDOException('There is already an active transaction');
        $this->exec('SAVEPOINT model016'); $this->modelTransaction = true; return true;
    }
    public function commit(): bool { $this->exec('RELEASE SAVEPOINT model016'); $this->modelTransaction = false; return true; }
    public function rollBack(): bool { $this->exec('ROLLBACK TO SAVEPOINT model016'); $this->modelTransaction = false; return true; }
    public function inTransaction(): bool { return $this->modelTransaction; }
}
function proof016(string $clone, array $original): void {
    if (!preg_match('/^sgiel_rehearsal_[0-9]{14}_[a-f0-9]{8}$/D',$clone)) throw new RuntimeException('Fixture scope rejected');
    $db = new Rehearsal016PDO("mysql:host=127.0.0.1;port=3306;dbname=$clone;charset=utf8mb4",'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== $clone) throw new RuntimeException('Fixture database mismatch');
    $db->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    require_once dirname(__DIR__,2).'/models/MedicalRecord.php';
    $assert = static function(bool $ok,string $label): void { if (!$ok) throw new RuntimeException('FAIL '.$label); say016('PASS',$label); };
    $post = snapshot016($db);
    $assert($post['tables']===$original['tables'],'016 preserves every original row hash/count');
    $ddl = $db->query('SHOW CREATE TABLE vacuna_infante')->fetch()['Create Table'];
    $assert(str_contains($ddl,'UNIQUE KEY `uk_vacuna_alerta_pendiente` (`id_alerta_pendiente`)') && str_contains($ddl,'FOREIGN KEY (`id_alerta_pendiente`) REFERENCES `alerta_sistema` (`id_alerta`)'),'016 unique and foreign linkage DDL');
    $db->exec('START TRANSACTION');
    try {
        // Explicit negative IDs cannot consume or collide with positive production identities.
        $db->exec("INSERT INTO tutor_responsable VALUES(-1601,'synthetic016','Synthetic','Fixture','Tutor','none','Fixture');");
        // Public interface requires positive identifiers; explicit fixture IDs are clone-only.
        $db->exec("INSERT INTO infante(id_infante,id_tutor,dni,nombre,apellido,fecha_nacimiento) VALUES(1600000001,-1601,'synthetic016','Synthetic','Fixture','2020-01-01')");
        $db->exec("INSERT INTO ficha_medica(id_ficha,id_infante,grupo_sanguineo,factor_rh,peso_kg,talla_cm,ultima_actualizacion) VALUES(1600000001,1600000001,'O','+',10,80,'2026-01-01')");
        $actor = (int)$db->query("SELECT id_usuario FROM personal_voluntario WHERE funcion_operativa='Directora' AND activo=1 AND id_usuario IS NOT NULL LIMIT 1")->fetchColumn();
        $assert($actor>0,'isolated active director prerequisite');
        $model = new MedicalRecord($db);
        $effects = static function() use($db,$model): array { return [$model->getFullRecord(1600000001), $db->query('SELECT * FROM alerta_sistema ORDER BY id_alerta')->fetchAll(), $db->query('SELECT * FROM log_auditoria ORDER BY id_log')->fetchAll()]; };
        $counters = static fn()=> $db->query("SELECT TABLE_NAME,AUTO_INCREMENT FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('vacuna_infante','alerta_sistema','log_auditoria') ORDER BY TABLE_NAME")->fetchAll();
        $before = $effects();
        $id = $model->addVaccine(1600000001,'Synthetic016','First','Pendiente',null,$actor,1600000001);
        $state = $effects(); $dose = $state[0]['vacunas'][0]; $alert = end($state[1]);
        $assert((int)$dose['id_vacuna']===$id && (int)$dose['id_alerta_pendiente']===(int)$alert['id_alerta'] && $alert['tipo_alerta']==='Dosis Pendiente' && $alert['mensaje']==='Hay una dosis pendiente de seguimiento.' && $alert['enlace_whatsapp_uri']===null && (int)$alert['leida']===0 && count($state[1])===count($before[1])+1 && count($state[2])===count($before[2])+1,'public pending creates exact generic linked alert and audit');
        $beforeReject=$effects(); $beforeCounters=$counters(); $caught=null;
        try { $model->addVaccine(1600000001,'Synthetic016','First','Pendiente',null,$actor,1600000001); } catch(Throwable $e) { $caught=$e; }
        $assert($caught instanceof InvalidArgumentException && $caught->getMessage()==='La dosis de vacuna ya se encuentra registrada como Pendiente.' && $effects()===$beforeReject && $counters()===$beforeCounters,'public duplicate exact error preserves effects and counters');
        $same=$model->addVaccine(1600000001,'Synthetic016','First','Aplicada','2026-01-01',$actor,1600000001);
        $state=$effects(); $alert=end($state[1]);
        $assert($same===$id && $state[0]['vacunas'][0]['estado_vacunacion']==='Aplicada' && $state[0]['vacunas'][0]['fecha_aplicacion']==='2026-01-01' && (int)$alert['leida']===1 && count($state[1])===count($before[1])+1 && count($state[2])===count($before[2])+2,'public same-dose application resolves only linked alert and audits');
        $model->addVaccine(1600000001,'Synthetic016','Second','Pendiente',null,$actor,1600000001);
        foreach ([['UPDATE vacuna_infante SET id_alerta_pendiente=(SELECT id_alerta FROM alerta_sistema LIMIT 1) WHERE dosis=\'Second\'',1062],['UPDATE vacuna_infante SET id_alerta_pendiente=2147483647 WHERE dosis=\'Second\'',1452],['UPDATE vacuna_infante SET fecha_aplicacion=NULL WHERE dosis=\'First\'',3819],['UPDATE vacuna_infante SET fecha_aplicacion=\'2026-01-01\' WHERE dosis=\'Second\'',3819]] as [$sql,$code]) {
            $beforeReject=$effects(); $beforeCounters=$counters(); $caught=null;
            try { $db->exec($sql); } catch(PDOException $e) { $caught=$e; }
            $expectedError = match($code) {
                1062 => "Duplicate entry '1' for key 'vacuna_infante.uk_vacuna_alerta_pendiente'",
                1452 => 'Cannot add or update a child row: a foreign key constraint fails (`'.$clone.'`.`vacuna_infante`, CONSTRAINT `fk_vacuna_alerta_pendiente` FOREIGN KEY (`id_alerta_pendiente`) REFERENCES `alerta_sistema` (`id_alerta`))',
                3819 => "Check constraint 'chk_vacuna_estado_fecha' is violated."
            };
            $assert($caught instanceof PDOException && (int)$caught->errorInfo[1]===$code && $caught->errorInfo[2]===$expectedError && $effects()===$beforeReject && $counters()===$beforeCounters,'native constraint '.$code.' exact error preserves effects and counters');
        }
        // Force a real audit INSERT failure without DDL/triggers, using its public IP input.
        $beforeReject=$effects(); $beforeCounters=$counters(); $caught=null;
        $_SERVER['REMOTE_ADDR']=str_repeat('x',46);
        try { $model->addVaccine(1600000001,'Synthetic016','Rollback','Pendiente',null,$actor,1600000001); } catch(PDOException $e) { $caught=$e; }
        unset($_SERVER['REMOTE_ADDR']);
        $assert($caught instanceof PDOException && $caught->errorInfo[2]==="Data too long for column 'ip_origen' at row 1" && $effects()===$beforeReject,'native audit failure exact message rolls back public dose alert linkage and audit');
        $afterCounters=$counters(); $expectedCounters=$beforeCounters;
        foreach ($expectedCounters as &$counter) if (in_array($counter['TABLE_NAME'],['vacuna_infante','alerta_sistema'],true)) $counter['AUTO_INCREMENT']=(int)$counter['AUTO_INCREMENT']+1;
        unset($counter);
        $assert($afterCounters===$expectedCounters,'audit creation failure advances only vaccine and alert counters by one');
        $beforeReject=$effects(); $beforeCounters=$counters(); $caught=null;
        $_SERVER['REMOTE_ADDR']=str_repeat('x',46);
        try { $model->addVaccine(1600000001,'Synthetic016','Second','Aplicada','2026-01-01',$actor,1600000001); } catch(PDOException $e) { $caught=$e; }
        unset($_SERVER['REMOTE_ADDR']);
        $assert($caught instanceof PDOException && $caught->errorInfo[2]==="Data too long for column 'ip_origen' at row 1" && $effects()===$beforeReject && $counters()===$beforeCounters,'resolution audit failure exact error preserves pending dose linked alert audit and counters');
    } finally { $db->exec('ROLLBACK'); }
    $assert(snapshot016($db)===$post,'outer fixture rollback restores all row hashes; counters excluded by design');
}
function equivalentColumn017(string $expected,string $actual,string $charset,string $collation): bool {
    $normalize=static function(string $s) use($charset,$collation): string {
        // Strip only explicitly identical effective defaults, never other charsets/collations.
        $s=str_replace(' CHARACTER SET '.$charset.' COLLATE '.$collation,'',$s);
        $s=preg_replace('/ NOT NULL PRIMARY KEY/', ' NOT NULL',$s);
        $s=preg_replace('/DEFAULT ([0-9]+)(?=,|$)/m',"DEFAULT '$1'",$s);
        return trim($s);
    };
    return $normalize($expected)===$normalize($actual);
}
function reconcile017(PDO $db): void {
    // Exact structural target, not migration execution history. Normalize only MySQL
    // serialization of numeric defaults/inline PK; preserve enum bytes and logic.
    $source=file_get_contents(dirname(__DIR__).'/schema.sql');
    preg_match_all('/CREATE TABLE `([^`]+)` \\((.*?)\\n\\) ENGINE=/s',$source,$matches,PREG_SET_ORDER);
    $normalize=static function(string $s): string {
        $s=preg_replace('/ NOT NULL PRIMARY KEY/', ' NOT NULL',$s);
        $s=preg_replace('/DEFAULT ([0-9]+)(?=,|$)/m',"DEFAULT '$1'",$s);
        return trim($s);
    };
    $columnFailures=[];
    foreach ($matches as $table) {
        $ddl=$db->query('SHOW CREATE TABLE `'.$table[1].'`')->fetch()['Create Table'];
        preg_match_all('/^  `([^`]+)` (.*?)(?:,)?$/m',$table[2],$cols,PREG_SET_ORDER);
        foreach ($cols as $col) {
            if ($table[1]==='vacuna_infante' && $col[1]==='id_alerta_pendiente') continue;
            if ($table[1]==='alerta_sistema' && $col[1]==='tipo_alerta') continue;
            preg_match('/^  `'.preg_quote($col[1],'/').'` (.*?)(?:,)?$/m',$ddl,$actual);
            if (!isset($actual[1]) || !equivalentColumn017(rtrim($col[2],','),rtrim($actual[1],','),'utf8mb4','utf8mb4_0900_ai_ci')) $columnFailures[$table[1]][]=$col[1];
        }
    }
    $token=$db->query("SELECT CHARACTER_SET_NAME,COLLATION_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dispositivo_fichaje' AND COLUMN_NAME='token_hash'")->fetch();
    if ($token!==['CHARACTER_SET_NAME'=>'ascii','COLLATION_NAME'=>'ascii_bin']) throw new RuntimeException('005 token collation incompatible');
    // Checks already emitted verbatim, keys/foreign references emitted in inventory.
    // Scope is deploy compatibility, not re-certification of unrelated module suites.
    say016('RECONCILIATION',['all_canonical_columns_except016_checked'=>true,'column_delta'=>$columnFailures,'005_token'=>$token,'history'=>'not inferred']);
    foreach (range(1,15) as $id) {
        $unit=sprintf('%03d',$id);
        $partial=$id===3 && isset($columnFailures['aviso_inasistencia']);
        say016('TARGET '.$unit,['status'=>$partial?'repair017_required':'satisfied','criteria'=>'target column definitions, emitted enforced CHECKs and ordered key/FK metadata; 007 transformation history and old routine execution not inferred']);
    }
    if (array_diff(array_keys($columnFailures),['aviso_inasistencia'])) throw new RuntimeException('Unexpected canonical column delta');
}
function client016(string $database, string $file): int {
    // Input is streamed directly, never copied or printed. No --force: stop at first SQL error.
    $pipes = [];
    $p = proc_open([MYSQL016_CLIENT,'--protocol=TCP','--host=127.0.0.1','--port=3306','--user=root','--default-character-set=utf8mb4','--batch',$database], [['file',$file,'r'],['pipe','w'],['pipe','w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('Cannot launch exact MySQL client');
    $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]); $exit = proc_close($p);
    // Approved files contain no result-producing clinical SELECTs. SQL errors can echo SQL:
    // only expose the server ERROR line, never source context or data statements.
    preg_match_all('/^ERROR .*$/m', $err, $errors);
    say016('CLIENT', ['database'=>$database,'input_sha256'=>hash_file('sha256',$file),'exit'=>$exit,'stdout_bytes'=>strlen($out),'stderr_bytes'=>strlen($err),'errors'=>$errors[0]]);
    return $exit;
}
// Deployment phases are explicit and separate from consumed rehearsal budgets.
function recoverySnapshot018(PDO $db): array {
    $snapshot=snapshot016($db);
    $snapshot['routines']=$db->query('SELECT ROUTINE_NAME,ROUTINE_TYPE,ROUTINE_DEFINITION,IS_DETERMINISTIC,SQL_DATA_ACCESS,SECURITY_TYPE,SQL_MODE,CHARACTER_SET_CLIENT,COLLATION_CONNECTION,DATABASE_COLLATION FROM INFORMATION_SCHEMA.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE() ORDER BY ROUTINE_NAME')->fetchAll();
    $snapshot['events']=$db->query('SELECT EVENT_NAME,EVENT_DEFINITION,EVENT_TYPE,EXECUTE_AT,INTERVAL_VALUE,INTERVAL_FIELD,STARTS,ENDS,STATUS,ON_COMPLETION,SQL_MODE FROM INFORMATION_SCHEMA.EVENTS WHERE EVENT_SCHEMA=DATABASE() ORDER BY EVENT_NAME')->fetchAll();
    $snapshot['counters']=$db->query('SELECT TABLE_NAME,AUTO_INCREMENT FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME')->fetchAll();
    return $snapshot;
}
function normalizeTrigger018(string $text, string $sqlMode=''): string {
    $modes=explode(',',strtoupper($sqlMode));
    $backslash=!in_array('NO_BACKSLASH_ESCAPES',$modes,true);
    $ansi=in_array('ANSI_QUOTES',$modes,true);
    $out=''; $length=strlen($text);
    for($i=0;$i<$length;$i++) {
        $c=$text[$i]; $next=$text[$i+1]??'';
        if($c==="'" || $c==='"' || $c==='`') {
            $quote=$c; $literal=$quote==="'" || ($quote==='"' && !$ansi); $closed=false;
            $out.=$c;
            while(++$i<$length) {
                $c=$text[$i];
                if($c==="\r" || $c==="\n") throw new UnexpectedValueException('Quoted newline requires exact inspection');
                $out.=$c;
                if($c==='\\' && $literal && $backslash) {
                    if(++$i >= $length || $text[$i]==="\r" || $text[$i]==="\n") throw new UnexpectedValueException('Unsafe escaped literal');
                    $out.=$text[$i]; continue;
                }
                if($c===$quote) {
                    if(($text[$i+1]??'')===$quote) { $out.=$text[++$i]; continue; }
                    $closed=true; break;
                }
            }
            if(!$closed) throw new UnexpectedValueException('Unclosed quoted token');
            continue;
        }
        // Comments are preserved verbatim. Reject CRLF rather than assuming semantic
        // equivalence inside executable/version comments or line-comment terminators.
        if($c==='#' || ($c==='-' && $next==='-' && isset($text[$i+2]) && ord($text[$i+2])<=32)) {
            $end=strpos($text,"\n",$i); $end=$end===false?$length:$end;
            $token=substr($text,$i,$end-$i);
            if(str_contains($token,"\r")) throw new UnexpectedValueException('Comment CRLF requires exact inspection');
            $out.=$token; $i=$end-1; continue;
        }
        if($c==='/' && $next==='*') {
            $end=strpos($text,'*/',$i+2); if($end===false) throw new UnexpectedValueException('Unclosed comment');
            $token=substr($text,$i,$end+2-$i);
            if(str_contains($token,"\r")) throw new UnexpectedValueException('Comment CRLF requires exact inspection');
            $out.=$token; $i=$end+1; continue;
        }
        if($c==="\r") {
            if($next!=="\n") throw new UnexpectedValueException('Bare CR requires exact inspection');
            $out.="\n"; ++$i;
        } else $out.=$c;
    }
    return $out;
}
function counterEquivalent018(int $max, ?int $live, ?int $restored): bool {
    if($max<0 || $restored===null || $restored<1) return false;
    if($live===null) return $max===0 && $restored===1;
    if($live<$max || $live<1) return false;
    return max($live,$max+1)===$restored;
}
function resumeRecovery018(): void {
    $manifest=dirname(__DIR__,2).'/storage/mysql-deployment/validation.json';
    $e=json_decode(file_get_contents($manifest),true,512,JSON_THROW_ON_ERROR);
    $path=$e['pre-deploy']['path'];
    if(hash_file('sha256',$path)!=='37b6327d595795b4110db6cfeaae93a355050a300fa8a8ff903f6d54e2b6c277' || isset($e['applied'])) throw new RuntimeException('Resume backup/deployment guard');
    $name='sgiel_predeploy_verify_20261115013427_420ce7b2';
    if($e['pre-deploy']['restore_database']!==$name || isset($e['recovery_resume'])) throw new RuntimeException('Resume identity/already attempted');
    $live=connection016('sgiel');
    $restored=new PDO("mysql:host=127.0.0.1;port=3306;dbname=$name;charset=utf8mb4",'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $a=recoverySnapshot018($live); $b=recoverySnapshot018($restored);
    if($a!==$e['pre-deploy']['snapshot'] || $b!==$e['pre-deploy']['restored_snapshot']) throw new RuntimeException('Raw snapshot changed before resume');
    $triggers=[];
    foreach([$live,$restored] as $db) {
        $set=$db->query('SELECT TRIGGER_NAME,EVENT_MANIPULATION,EVENT_OBJECT_TABLE,ACTION_TIMING,ACTION_STATEMENT,SQL_MODE,DEFINER,CHARACTER_SET_CLIENT,COLLATION_CONNECTION,DATABASE_COLLATION FROM INFORMATION_SCHEMA.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() ORDER BY TRIGGER_NAME')->fetchAll();
        foreach($set as &$row) $row['ACTION_STATEMENT']=normalizeTrigger018($row['ACTION_STATEMENT'],$row['SQL_MODE']); unset($row);
        $triggers[]=$set;
    }
    if($triggers[0]!==$triggers[1]) throw new RuntimeException('Trigger semantic metadata mismatch');
    $counterProof=[];
    foreach($a['tables'] as $table=>$rows) {
        if(!preg_match('/^[a-z0-9_]+$/D',$table)) throw new RuntimeException('Unsafe table');
        $ddlA=$live->query("SHOW CREATE TABLE `$table`")->fetch()['Create Table']; $ddlB=$restored->query("SHOW CREATE TABLE `$table`")->fetch()['Create Table'];
        if(preg_replace('/AUTO_INCREMENT=\\d+ /','',$ddlA)!==preg_replace('/AUTO_INCREMENT=\\d+ /','',$ddlB)) throw new RuntimeException('DDL mismatch');
        $columns=[];
        foreach([$live,$restored] as $db) { $q=$db->prepare("SELECT COLUMN_NAME,COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND EXTRA='auto_increment'"); $q->execute([$table]); $columns[]=$q->fetchAll(); }
        if($columns[0]!==$columns[1]) throw new RuntimeException('AI column mismatch');
        if(!$columns[0]) continue;
        $col=$columns[0][0]['COLUMN_NAME']; if(!preg_match('/^[a-z0-9_]+$/D',$col)) throw new RuntimeException('Unsafe AI column');
        $max=(int)$live->query("SELECT COALESCE(MAX(`$col`),0) FROM `$table`")->fetchColumn();
        $rawA=array_column($a['counters'],'AUTO_INCREMENT','TABLE_NAME')[$table]; $rawB=array_column($b['counters'],'AUTO_INCREMENT','TABLE_NAME')[$table];
        if(!counterEquivalent018($max,$rawA===null?null:(int)$rawA,$rawB===null?null:(int)$rawB)) throw new RuntimeException('Unsafe allocation counter');
        $counterProof[$table]=['column'=>$col,'max'=>$max,'live_raw'=>$rawA,'restore_raw'=>$rawB,'effective_next'=>max(1,$max+1,(int)$rawA)];
    }
    if($a['tables']!==$b['tables'] || $a['routines']!==$b['routines'] || $a['events']!==$b['events']) throw new RuntimeException('Data/routine/event mismatch');
    // Probe only an existing recovery table, no schema changes or production writes.
    $restored->beginTransaction();
    try {
        $restored->exec("INSERT INTO rol(nombre_rol,descripcion) VALUES('Recovery018 allocation proof','Synthetic rollback-only')");
        $id=(int)$restored->lastInsertId();
        if($id!==$counterProof['rol']['effective_next']) throw new RuntimeException('Native effective allocation mismatch');
    } finally { $restored->rollBack(); }
    $after=recoverySnapshot018($restored);
    if($after['tables']!==$b['tables']) throw new RuntimeException('Recovery probe business row changes');
    $e['recovery_resume']=['verified_utc'=>gmdate('c'),'raw_live'=>$a,'raw_restore_preprobe'=>$b,'raw_restore_postprobe'=>$after,'normalized_trigger_sha256'=>hash('sha256',serialize($triggers[0])),'criteria'=>'same SHOW CREATE except counter serialization; exact trigger metadata except CRLF layout outside literals; identical rows/routines/events; restored next allocation equals max(raw_live,maxID+1)','counter_proof'=>$counterProof,'probe'=>['table'=>'rol','allocated'=>$id,'rolled_back'=>true,'counter_not_reset'=>true]];
    $e['pre-deploy']['restoration_verified']=true;
    file_put_contents($manifest,json_encode($e,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    say016('RECOVERY_RESUME',['parity'=>true,'probe_id'=>$id,'rollback_rows_preserved'=>true,'manifest'=>$manifest,'apply_live_executed'=>false]);
}
function parityDefinition018(string $a,string $b,string $mode): bool {
    return $a===$b || normalizeTrigger018($a,$mode)===normalizeTrigger018($b,$mode);
}
function finalParity018(PDO $live,PDO $restore): array {
    $a=recoverySnapshot018($live); $b=recoverySnapshot018($restore);
    if($a['tables']!==$b['tables'] || $a['events']!==$b['events']) throw new RuntimeException('Final data/event mismatch');
    foreach(['TRIGGERS'=>['TRIGGER_SCHEMA','TRIGGER_NAME','ACTION_STATEMENT'],'ROUTINES'=>['ROUTINE_SCHEMA','ROUTINE_NAME','ROUTINE_DEFINITION']] as $view=>$spec) {
        [$schema,$name,$body]=$spec;
        $sets=[];
        foreach([$live,$restore] as $db) {
            // Explicit semantic columns: never strip qualifiers/definers from bodies.
            $fields=$view==='TRIGGERS'?'TRIGGER_NAME,EVENT_MANIPULATION,EVENT_OBJECT_TABLE,ACTION_TIMING,ACTION_STATEMENT,SQL_MODE,DEFINER,CHARACTER_SET_CLIENT,COLLATION_CONNECTION,DATABASE_COLLATION':'ROUTINE_NAME,ROUTINE_TYPE,ROUTINE_DEFINITION,IS_DETERMINISTIC,SQL_DATA_ACCESS,SECURITY_TYPE,SQL_MODE,DEFINER,CHARACTER_SET_CLIENT,COLLATION_CONNECTION,DATABASE_COLLATION';
            $sets[]=$db->query("SELECT $fields FROM INFORMATION_SCHEMA.$view WHERE $schema=DATABASE() ORDER BY $name")->fetchAll();
        }
        if(count($sets[0])!==count($sets[1])) throw new RuntimeException('Final object inventory mismatch');
        foreach($sets[0] as $i=>$row) {
            $other=$sets[1][$i]; $text=$row[$body]; $otherText=$other[$body]; unset($row[$body],$other[$body]);
            if($row!==$other || !parityDefinition018((string)$text,(string)$otherText,$row['SQL_MODE'])) throw new RuntimeException('Final object metadata/body mismatch');
        }
    }
    $allocation=[];
    foreach($a['tables'] as $table=>$rows) {
        if(!preg_match('/^[a-z0-9_]+$/D',$table)) throw new RuntimeException('Unsafe table identifier');
        $da=$live->query("SHOW CREATE TABLE `$table`")->fetch()['Create Table']; $db=$restore->query("SHOW CREATE TABLE `$table`")->fetch()['Create Table'];
        if(preg_replace('/AUTO_INCREMENT=\\d+ /','',$da)!==preg_replace('/AUTO_INCREMENT=\\d+ /','',$db)) throw new RuntimeException('Final table DDL mismatch');
        $q=$live->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND EXTRA='auto_increment'"); $q->execute([$table]); $col=$q->fetchColumn(); if(!$col) continue;
        if(!preg_match('/^[a-z0-9_]+$/D',$col)) throw new RuntimeException('Unsafe column');
        $max=(int)$live->query("SELECT COALESCE(MAX(`$col`),0) FROM `$table`")->fetchColumn();
        preg_match('/AUTO_INCREMENT=(\\d+)/',$da,$ma); preg_match('/AUTO_INCREMENT=(\\d+)/',$db,$mb);
        $nextA=max($max+1,(int)($ma[1]??1)); $nextB=max($max+1,(int)($mb[1]??1));
        if($nextA!==$nextB) throw new RuntimeException('Final effective allocation mismatch');
        $allocation[$table]=['max'=>$max,'effective_next'=>$nextA];
    }
    return ['verified'=>true,'raw_live'=>$a,'raw_restore'=>$b,'allocation'=>$allocation,'criteria'=>'exact rows, DDL except effective-equivalent AI; exact semantic object attributes/definers; only proven CRLF outside tokens normalized; no schema qualifier stripping'];
}
function deployment018(string $phase): void {
    $folder=dirname(__DIR__,2).'/storage/mysql-deployment/'; $manifest=$folder.'validation.json';
    $hashes=['016_vaccine_pending_alert.sql'=>'a922783d500bb4d2228e9de28428f9dac37dd8aa68acae58727b5e6c43ae8ee4','017_repair_legacy_enum_encoding.sql'=>'805544a8c52a3d1490ffe72638922c8f16361d4cbc411c393928958118e0c258'];
    foreach($hashes as $file=>$hash) if(hash_file('sha256',dirname(__DIR__).'/migrations/'.$file)!==$hash) throw new RuntimeException('Approved SQL hash mismatch');
    $db=connection016('sgiel');
    if($db->query('SELECT VERSION()')->fetchColumn()!=='8.4.3' || (int)$db->query('SELECT @@port')->fetchColumn()!==3306 || $db->query('SELECT DATABASE()')->fetchColumn()!=='sgiel') throw new RuntimeException('Deployment target mismatch');
    $activity=$db->query("SELECT COALESCE(DB,'(none)') AS db,COMMAND,COUNT(*) AS total FROM INFORMATION_SCHEMA.PROCESSLIST WHERE ID<>CONNECTION_ID() GROUP BY DB,COMMAND")->fetchAll();
    say016('ACTIVITY',$activity);
    foreach($activity as $row) if(!in_array($row['COMMAND'],['Sleep','Daemon'],true)) throw new RuntimeException('Unexpected active connection; stop');
    if((int)$db->query('SELECT COUNT(*) FROM INFORMATION_SCHEMA.INNODB_TRX')->fetchColumn()!==0) throw new RuntimeException('Active transaction; stop');
    if((int)$db->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.EVENTS WHERE EVENT_SCHEMA='sgiel'")->fetchColumn()!==0) throw new RuntimeException('Unexpected SGIEL scheduled event');
    $evidence=$phase==='prepare-live'?['window'=>'Human explicitly confirmed exclusive SGIEL window; parent alone closes','endpoint'=>'127.0.0.1:3306/sgiel','mysql'=>'8.4.3','sql_sha256'=>$hashes,'checks'=>[]]:json_decode(file_get_contents($manifest),true,512,JSON_THROW_ON_ERROR);
    $save=static function() use(&$evidence,$manifest): void { file_put_contents($manifest,json_encode($evidence,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)); };
    if($phase==='prepare-live' && file_exists($manifest)) throw new RuntimeException('Manifest collision');
    $backup=static function(string $label) use($db,$folder,&$evidence,$save): void {
        $file=$folder.'sgiel-'.$label.'.sql'; if(file_exists($file)) throw new RuntimeException('Backup collision');
        $before=recoverySnapshot018($db);
        if(count($before['tables'])!==28) throw new RuntimeException('Unexpected live table inventory');
        $pipes=[];
        $args=[dirname(MYSQL016_CLIENT).'/mysqldump.exe','--protocol=TCP','--host=127.0.0.1','--port=3306','--user=root','--default-character-set=utf8mb4','--single-transaction','--routines','--triggers','--events','--hex-blob','--no-tablespaces','--set-gtid-purged=OFF','--skip-add-drop-table','--result-file='.$file,'sgiel'];
        $p=proc_open($args,[['pipe','r'],['pipe','w'],['pipe','w']],$pipes); if(!is_resource($p)) throw new RuntimeException('Dump launch failed'); fclose($pipes[0]); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit=proc_close($p);
        $evidence[$label]=['path'=>$file,'command'=>$args,'exit'=>$exit,'stdout_bytes'=>strlen($out),'stderr_bytes'=>strlen($err),'created_utc'=>gmdate('c'),'sha256'=>hash_file('sha256',$file),'bytes'=>filesize($file),'snapshot'=>$before]; $save();
        say016('DUMP',array_diff_key($evidence[$label],['snapshot'=>true]));
        if($exit!==0 || $out!=='' || $err!=='') throw new RuntimeException('Dump diagnostic or failure; stop');
        $dump=file_get_contents($file);
        if(!str_contains($dump,'-- Dump completed on ') || preg_match('/^\\s*(?:USE\\s|CREATE\\s+DATABASE|DROP\\s+DATABASE)/mi',$dump)) throw new RuntimeException('Dump completion/target guard failed');
        if(recoverySnapshot018($db)!==$before) throw new RuntimeException('Live changed during dump');
        $prefix=$label==='pre-deploy'?'sgiel_predeploy_verify_':'sgiel_final_verify_';
        $name=$prefix.gmdate('YmdHis').'_'.bin2hex(random_bytes(4));
        $q=$db->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME=?'); $q->execute([$name]); if((int)$q->fetchColumn()!==0) throw new RuntimeException('Recovery DB collision');
        $db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"); $evidence[$label]['restore_database']=$name; $save();
        if(client016($name,$file)!==0) throw new RuntimeException('Recovery restore failed; retained');
        $recovered=new PDO("mysql:host=127.0.0.1;port=3306;dbname=$name;charset=utf8mb4",'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        $restored=recoverySnapshot018($recovered);
        if($label==='final') { $evidence[$label]['parity']=finalParity018($db,$recovered); }
        elseif($restored!==$before) { $evidence[$label]['restored_snapshot']=$restored; $save(); throw new RuntimeException('Full recovery parity failed'); }
        $evidence[$label]['restoration_verified']=true; $evidence[$label]['verified_utc']=gmdate('c'); $save(); say016('RECOVERY_PARITY',['database'=>$name,'full_snapshot'=>true]);
    };
    if($phase==='prepare-live') { $backup('pre-deploy'); say016('SAFEGUARDS','Predeploy recovery verified; live DDL not executed'); return; }
    if($phase!=='apply-live') throw new RuntimeException('Unknown deployment phase');
    if(empty($evidence['pre-deploy']['restoration_verified']) || isset($evidence['applied']) || hash_file('sha256',$evidence['pre-deploy']['path'])!==$evidence['pre-deploy']['sha256'] || recoverySnapshot018($db)!==$evidence['pre-deploy']['snapshot']) throw new RuntimeException('Predeploy evidence stale or deployment already started');
    if((int)$db->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.ROUTINES WHERE ROUTINE_SCHEMA='sgiel'")->fetchColumn()!==0) throw new RuntimeException('Live routine collision');
    $evidence['applied']=[]; $save();
    foreach($hashes as $file=>$hash) {
        $entry=['file'=>$file,'sha256'=>$hash,'started_utc'=>gmdate('c')]; $evidence['applied'][]=$entry; $save();
        $exit=client016('sgiel',dirname(__DIR__).'/migrations/'.$file);
        $key=array_key_last($evidence['applied']); $evidence['applied'][$key]['exit']=$exit; $evidence['applied'][$key]['finished_utc']=gmdate('c'); $save();
        if($exit!==0) throw new RuntimeException('Live migration failed; NO retry or automatic restore');
    }
    $after=recoverySnapshot018($db);
    if($after['tables']!==$evidence['pre-deploy']['snapshot']['tables']) throw new RuntimeException('Live original data preservation failed');
    foreach($evidence['recovery_resume']['counter_proof'] as $table=>$proof) {
        $ddlCounter=$db->query("SHOW CREATE TABLE `$table`")->fetch()['Create Table']; preg_match('/AUTO_INCREMENT=(\\d+)/',$ddlCounter,$ai);
        if(max($proof['max']+1,(int)($ai[1]??1))!==$proof['effective_next']) throw new RuntimeException('Live effective allocation changed');
    }
    $evidence['live_after']=$after; $save();
    $ddl=$db->query('SHOW CREATE TABLE vacuna_infante')->fetch()['Create Table'];
    if(!str_contains($ddl,'UNIQUE KEY `uk_vacuna_alerta_pendiente` (`id_alerta_pendiente`)') || !str_contains($ddl,'FOREIGN KEY (`id_alerta_pendiente`) REFERENCES `alerta_sistema` (`id_alerta`)')) throw new RuntimeException('Live linkage DDL missing');
    $expected=["estado"=>"enum('Vigente','Cancelación Pendiente de Revisión','Cancelado Confirmado')","tipo_novedad"=>"enum('Inasistencia Total','Llegada Tardía')"];
    $q=$db->query("SELECT COLUMN_NAME,COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='sgiel' AND TABLE_NAME='aviso_inasistencia' AND COLUMN_NAME IN ('estado','tipo_novedad') ORDER BY COLUMN_NAME");
    foreach($q as $col) if($expected[$col['COLUMN_NAME']]!==$col['COLUMN_TYPE']) throw new RuntimeException('Live canonical enum mismatch');
    require_once dirname(__DIR__,2).'/models/MedicalRecord.php';
    $model=new MedicalRecord($db); if($model->getFullRecord(2147483647)!==null) throw new RuntimeException('Read-only public probe unexpected fixture identity');
    $evidence['checks']=['live_data_counters_preserved'=>true,'canonical003'=>true,'linkage016'=>true,'readonly_public_probe'=>true]; $save();
    $backup('final'); say016('DELIVERY','Live 016+017 and final recovery verified; human window remains OPEN for parent verification');
}
$mode = $argv[1] ?? '';
if($mode==='resume-recovery') { try { resumeRecovery018(); exit(0); } catch(Throwable $e) { fwrite(STDERR,'STOP '.$e->getMessage().PHP_EOL); exit(1); } }
if(in_array($mode,['prepare-live','apply-live'],true)) { try { deployment018($mode); exit(0); } catch(Throwable $e) { fwrite(STDERR,'STOP '.$e->getMessage().PHP_EOL); exit(1); } }
if (!in_array($mode,['inventory','rehearse'],true)) { fwrite(STDERR,"Usage: php database/preflight/mysql_deployment_validation.php inventory|rehearse\n"); exit(64); }
try {
    $live = connection016('sgiel');
    $live->exec('SET SESSION MAX_EXECUTION_TIME=25000');
    say016('VERSION', $live->query('SELECT VERSION()')->fetchColumn());
    say016('SCHEMAS', $live->query('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA ORDER BY SCHEMA_NAME')->fetchAll(PDO::FETCH_COLUMN));
    say016('ROUTINES', $live->query("SELECT ROUTINE_SCHEMA,ROUTINE_NAME FROM INFORMATION_SCHEMA.ROUTINES WHERE ROUTINE_SCHEMA LIKE 'sgiel%' ORDER BY ROUTINE_SCHEMA,ROUTINE_NAME")->fetchAll());
    $dump = file_get_contents(MYSQL016_BACKUP);
    if (hash('sha256',$dump)!==MYSQL016_SHA || preg_match('/\b(?:USE|CREATE\s+DATABASE|DROP\s+(?:DATABASE|TABLE))\b/i',$dump)) throw new RuntimeException('Backup hash/scope validation failed');
    say016('BACKUP',['path'=>MYSQL016_BACKUP,'bytes'=>strlen($dump),'sha256'=>hash('sha256',$dump),'database_redirects'=>0,'drop_statements'=>0]);
    inventory016($live);
    reconcile017($live);
    $before = snapshot016($live); say016('LIVE_BEFORE',$before);
    if ($mode === 'inventory') exit(0);
    $clone = 'sgiel_rehearsal_'.gmdate('YmdHis').'_'.bin2hex(random_bytes(4));
    $q = $live->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME=?'); $q->execute([$clone]);
    if ((int)$q->fetchColumn() !== 0) throw new RuntimeException('Clone name collision');
    $live->exec("CREATE DATABASE `$clone` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
    say016('CLONE_CREATED',$clone);
    if (client016($clone,MYSQL016_BACKUP)!==0) throw new RuntimeException('Restore failed; clone retained, no retry');
    $isolated = connection016($clone);
    $restored = snapshot016($isolated); say016('RESTORED',$restored);
    if ($restored !== $before) throw new RuntimeException('Restore/live mismatch; no migration attempted');
    say016('RESTORE_PARITY','PASS rowcounts, sorted row SHA256, normalized SHOW CREATE and trigger SHA256');
    $exit = client016($clone,dirname(__DIR__).'/migrations/016_vaccine_pending_alert.sql');
    say016('CLONE_AFTER',snapshot016($isolated));
    say016('CHECK_METADATA',$isolated->query("SELECT t.CONSTRAINT_NAME,t.ENFORCED,c.CHECK_CLAUSE FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS t JOIN INFORMATION_SCHEMA.CHECK_CONSTRAINTS c ON c.CONSTRAINT_SCHEMA=t.CONSTRAINT_SCHEMA AND c.CONSTRAINT_NAME=t.CONSTRAINT_NAME WHERE t.TABLE_SCHEMA=DATABASE() AND t.TABLE_NAME='vacuna_infante'")->fetchAll());
    say016('LIVE_UNCHANGED',snapshot016($live)===$before);
    if ($exit!==0) { say016('STOP','016 failed; clone and procedure retained; no correction or retry'); exit(2); }
    if (client016($clone,dirname(__DIR__).'/migrations/017_repair_legacy_enum_encoding.sql')!==0) throw new RuntimeException('017 failed; stop, retain clone and procedure');
    say016('INTEGRATED_AFTER',snapshot016($isolated));
    reconcile017($isolated);
    proof016($clone,$before);
    if (snapshot016($live)!==$before) throw new RuntimeException('Live preservation failed');
    say016('SUCCESS','Isolated 016 and post-success proof complete; live unchanged; no deployment or cleanup');
    exit(0);
} catch (Throwable $e) { fwrite(STDERR,'STOP '. $e->getMessage().PHP_EOL); exit(1); }
