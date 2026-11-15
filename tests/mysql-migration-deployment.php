<?php
declare(strict_types=1);
// Read-only native regression: no production DML/DDL. Integrated rehearsal is separate.
$db = new PDO('mysql:host=127.0.0.1;port=3306;dbname=sgiel;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$file = dirname(__DIR__).'/database/migrations/017_repair_legacy_enum_encoding.sql';
if (!is_file($file)) { fwrite(STDERR,"FAIL: guarded repair 017 absent\n"); exit(1); }
$sql=file_get_contents($file);
if (!preg_match('/-- TESTABLE GUARD BEGIN\s*(.*?)\s*-- TESTABLE GUARD END/s',$sql,$m)) throw new RuntimeException('Missing guard');
$guard=$m[1];
$oldType="enum('Inasistencia Total','Llegada Tard├¡a')";
$oldState="enum('Vigente','Cancelaci├│n Pendiente de Revisi├│n','Cancelado Confirmado')";
$newType="enum('Inasistencia Total','Llegada Tardía')";
$newState="enum('Vigente','Cancelación Pendiente de Revisión','Cancelado Confirmado')";
// Load helper definitions only: never run its operational CLI from a test.
$helperSource=file_get_contents(dirname(__DIR__).'/database/preflight/mysql_deployment_validation.php');
if (preg_match('/function equivalentColumn017\\(.*?^}/ms',$helperSource,$comparator)) eval($comparator[0]);
foreach (['normalizeTrigger018','counterEquivalent018'] as $fn) {
    if (!preg_match('/function '.$fn.'\\(.*?^}/ms',$helperSource,$definition)) throw new RuntimeException('FAIL recovery comparator absent');
    eval($definition[0]);
}
if (normalizeTrigger018("BEGIN\r\nSET x=1;\r\nEND")!==normalizeTrigger018("BEGIN\nSET x=1;\nEND")) throw new RuntimeException('FAIL CRLF equivalence');
try { normalizeTrigger018("SET x='a\r\nb';"); throw new RuntimeException('FAIL literal accepted'); } catch (UnexpectedValueException $expected) {}
foreach ([[0,null,1,true],[11,11,12,true],[11,12,12,true],[11,15,12,false],[11,10,12,false],[0,null,0,false]] as [$max,$live,$restored,$ok]) if(counterEquivalent018($max,$live,$restored)!==$ok) throw new RuntimeException('FAIL counter contract');
$lexerCases=[
    ["BEGIN\r\nSET x='one';\r\nSET y='two';\r\nEND",'',"BEGIN\nSET x='one';\nSET y='two';\nEND"],
    ["SET x='it''s';\r\nSET y='two';",'',"SET x='it''s';\nSET y='two';"],
    ["SET x='a\\'b';\r\nEND",'',"SET x='a\\'b';\nEND"],
    ["SET x='a\\';\r\nEND",'NO_BACKSLASH_ESCAPES',"SET x='a\\';\nEND"],
    ["SET \"column\"='a';\r\nEND",'ANSI_QUOTES',"SET \"column\"='a';\nEND"],
];
foreach($lexerCases as [$input,$mode,$expected]) if(normalizeTrigger018($input,$mode)!==$expected) throw new RuntimeException('FAIL separated literal / SQL mode lexer');
foreach([["SET x='one\r\ntwo';",''],["SET x='unclosed",''],["/* unclosed",''],["SET x=\"a\r\nb\";",''],["SET x=1; -- comment\r\nEND",''],["SET x=1; /* comment\r\n */ END",'']] as [$input,$mode]) {
    $rejected=false; try { normalizeTrigger018($input,$mode); } catch(UnexpectedValueException $e) { $rejected=true; }
    if(!$rejected) throw new RuntimeException('FAIL unsafe literal/comment accepted');
}
if (!preg_match('/function parityDefinition018\\(.*?^}/ms',$helperSource,$definition)) throw new RuntimeException('FAIL final parity comparator absent');
eval($definition[0]);
if (!parityDefinition018("BEGIN\r\nSET x='a';\r\nEND","BEGIN\nSET x='a';\nEND",'') || parityDefinition018("SET x='a'","SET x='b'",'')) throw new RuntimeException('FAIL final definition parity');
$count=21;
foreach ([['varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL',true],['varchar(10) CHARACTER SET latin1 COLLATE latin1_bin DEFAULT NULL',false],['varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL',false]] as [$definition,$same]) {
    if (!function_exists('equivalentColumn017')) throw new RuntimeException('FAIL equivalent column comparator absent');
    if (equivalentColumn017('varchar(10) DEFAULT NULL',$definition,'utf8mb4','utf8mb4_0900_ai_ci')!==$same) throw new RuntimeException('FAIL effective charset comparator'); ++$count;
}
foreach ([[$oldType,$oldState,1],[$newType,$newState,1],[$oldType,$newState,0],[$newType,$oldState,0],["enum('unknown')",$oldState,0],[$oldType." unexpected",$oldState,0],[str_replace('Tard├¡a','Tardía',$oldType),str_replace('Vigente','vigente',$oldState),0]] as [$type,$state,$expected]) {
    $q=$db->prepare('SELECT ('.$guard.') FROM (SELECT ? AS type_enum, ? AS state_enum) metadata017'); $q->execute([$type,$state]);
    if ((int)$q->fetchColumn()!==$expected) throw new RuntimeException('FAIL strict enum pair guard');
    ++$count;
}
foreach ([['Inasistencia Total','Inasistencia Total'],['Llegada Tard├¡a','Llegada Tardía']] as [$old,$new]) {
    $q=$db->prepare("SELECT CASE BINARY ? WHEN BINARY 'Inasistencia Total' THEN 'Inasistencia Total' WHEN BINARY 'Llegada Tard├¡a' THEN 'Llegada Tardía' END"); $q->execute([$old]);
    if ($q->fetchColumn()!==$new) throw new RuntimeException('FAIL one-to-one map'); ++$count;
}
if (!str_contains($sql,'actualizado_en = actualizado_en') || str_contains($sql,'DROP ') || !str_contains($sql,'017: incompatible enum metadata')) throw new RuntimeException('FAIL preservation guard structure');
echo 'PASS '.$count." native guard/map cases; no DML/DDL\n";
if (($argv[1] ?? '')==='--fixtures') {
    $clone='sgiel_rehearsal_20261115011550_db10de88';
    $fixture=new PDO("mysql:host=127.0.0.1;port=3306;dbname=$clone;charset=utf8mb4",'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    if ($fixture->query('SELECT DATABASE()')->fetchColumn()!==$clone) throw new RuntimeException('Fixture mismatch');
    $suffix=bin2hex(random_bytes(4));
    foreach (['old','canonical','unknown','mixed'] as $kind) {
        $table='proof017_'.$suffix.'_'.$kind; $routine='proof017_'.$suffix.'_'.$kind.'_run';
        $q=$fixture->prepare('SELECT (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?) + (SELECT COUNT(*) FROM INFORMATION_SCHEMA.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE() AND ROUTINE_NAME=?)'); $q->execute([$table,$routine]);
        if ((int)$q->fetchColumn()!==0) throw new RuntimeException('Fixture collision');
        $fixture->exec("CREATE TABLE `$table` LIKE aviso_inasistencia");
        echo "ARTIFACT $clone.$table $clone.$routine\n";
        $type=$kind==='canonical'?$newType:($kind==='unknown'?"enum('unknown')":$oldType);
        $state=in_array($kind,['canonical','mixed'],true)?$newState:$oldState;
        $fixture->exec("ALTER TABLE `$table` MODIFY tipo_novedad $type NULL DEFAULT NULL, MODIFY estado $state NOT NULL DEFAULT 'Vigente'");
        $insert=$fixture->prepare("INSERT INTO `$table` (id_aviso,id_auxiliar,fecha_ausencia,turno,motivo,tipo_novedad,observacion,estado,actualizado_en) VALUES (?,1,'2026-01-01','Manana','Synthetic017',?,NULL,?,'2020-02-03 04:05:06')");
        $label=match($kind) {'canonical'=>'Llegada Tardía','unknown'=>'unknown',default=>'Llegada Tard├¡a'};
        $stateLabel=in_array($kind,['canonical','mixed'],true)?'Cancelación Pendiente de Revisión':'Cancelaci├│n Pendiente de Revisi├│n';
        $insert->execute([1701,$label,$stateLabel]); $insert->execute([1702,null,'Vigente']);
        $rows=static fn()=> $fixture->query("SELECT * FROM `$table` ORDER BY id_aviso")->fetchAll();
        $beforeRows=$rows(); $beforeDDL=$fixture->query("SHOW CREATE TABLE `$table`")->fetch()['Create Table'];
        // Exact binding only: all table metadata, DML and DDL identifiers are substituted together.
        $bound=str_replace(['aviso_inasistencia','sgiel_migrate_017'],[$table,$routine],$sql);
        $start=strpos($bound,'CREATE PROCEDURE'); $end=strpos($bound,'END$$');
        $fixture->exec('SET NAMES utf8mb4');
        $fixture->exec(substr($bound,$start,$end-$start+3));
        $error=null;
        try { $call=$fixture->query("CALL `$routine`()"); while ($call->nextRowset()) {} $call->closeCursor(); } catch(PDOException $e) { $error=$e; }
        $afterRows=$rows(); $afterDDL=$fixture->query("SHOW CREATE TABLE `$table`")->fetch()['Create Table'];
        if (in_array($kind,['unknown','mixed'],true)) {
            if (!$error || $error->errorInfo[2]!=='017: incompatible enum metadata' || $beforeRows!==$afterRows || $beforeDDL!==$afterDDL) throw new RuntimeException('FAIL rejected fixture preservation');
        } elseif ($kind==='canonical') {
            if ($error || $beforeRows!==$afterRows || $beforeDDL!==$afterDDL) throw new RuntimeException('FAIL canonical no-op');
        } else {
            $expected=$beforeRows; $expected[0]['tipo_novedad']='Llegada Tardía'; $expected[0]['estado']='Cancelación Pendiente de Revisión';
            if ($error || $afterRows!==$expected) throw new RuntimeException('FAIL nonempty repair preservation');
        }
        echo "PASS fixture $kind exact rows/metadata contract; retained\n";
    }
}
