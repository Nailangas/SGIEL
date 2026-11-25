<?php
declare(strict_types=1);
require_once __DIR__.'/../bin/ghibli-local-operator.php';
if(($argv[1]??'')==='--supervisor-probe'){
    $supervisor=ghibliSupervise(1500);
    // Blocking PHP plus a child must be killed without cooperative ticks.
    $p=proc_open([PHP_BINARY,'-r','sleep(15);'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
    fclose($pipes[0]);sleep(15);exit(99);
}
$n=0;
function check(bool $ok):void {global $n;if(!$ok)throw new RuntimeException('assertion');++$n;}
try {
    foreach(['backup','align'] as $phase){
        $calls=[];
        $op=new GhibliOperatorFlow(function(string $step)use(&$calls){$calls[]=$step;return $step;});
        $op->run($phase);
        check($calls===($phase==='align'?['guard','recover','guard','ddl','recover','publish']:['guard','recover','publish']));
    }
    foreach(['guard','recover','ddl'] as $failure){
        $calls=[];$caught=false;
        $op=new GhibliOperatorFlow(function(string $step)use(&$calls,$failure){$calls[]=$step;if($step===$failure)throw new RuntimeException('synthetic');});
        try{$op->run('align');}catch(RuntimeException){$caught=true;}
        check($caught);check(!in_array('publish',$calls,true));
        if($failure!=='ddl')check(!in_array('ddl',$calls,true));
    }
    $sql=file_get_contents(__DIR__.'/../database/migrations/018_matricula_motivo_baja.sql');
    $parts=ghibliStatements($sql);check(count($parts)===3);check(str_starts_with($parts[1],'CREATE PROCEDURE'));check(str_contains($parts[1],'ALTER TABLE matricula'));
    check(count(ghibliStatements(file_get_contents(__DIR__.'/../database/migrations/021_asignacion_custodia_versiones.sql')))===3);
    foreach(['USE live;','CREATE DATABASE live;','SELECT `live`.x;'] as $unsafe){$caught=false;try{ghibliDumpGuard($unsafe,'live');}catch(Throwable){$caught=true;}check($caught);}
    foreach(['SELECT other.secret FROM other.secret;','source arbitrary.sql','\\! whoami','SELECT 1 INTO OUTFILE \'x\';','LOAD DATA INFILE \'x\' INTO TABLE t;','GRANT ALL ON *.* TO x;','INSERT INTO `t` VALUES (1); SELECT 1;'] as $unsafe){$caught=false;try{ghibliDumpGuard($unsafe,'live');}catch(Throwable){$caught=true;}check($caught);}
    ghibliDumpGuard('CREATE TABLE `fixture` (`id` int);','live');check(true);
    check(str_contains(ghibliSupervisorScript(),'AssignProcessToJobObject'));
    check(str_contains(ghibliSupervisorScript(),'0x2000'));
    ghibliDumpGuard("-- generated\n/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE */;\nCREATE TABLE `t` (`v` decimal(4,2));\nINSERT INTO `t` VALUES ('SELECT other.x; \\\\! harmless');",'live');check(true);
    ghibliDumpGuard("/*!50003 SET @saved_cs_client = @@character_set_client */;\n/*!50003 SET character_set_client = utf8mb4 */;\n/*!50003 SET sql_mode = 'STRICT_TRANS_TABLES' */;\nDELIMITER ;;\n/*!50003 CREATE*/ /*!50017 DEFINER=`fixture`@`localhost`*/ /*!50003 TRIGGER `immutable` BEFORE DELETE ON `t` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'immutable' */;;\nDELIMITER ;",'live');check(true);
    foreach(['CREATE TABLE `t` (id int); UPDATE `t` SET id=1;','/*!50003 SELECT 1 INTO OUTFILE \'x\' */;','CREATE TABLE `t` (id int); \\! cmd'] as $unsafe){$caught=false;try{ghibliDumpGuard($unsafe,'live');}catch(Throwable){$caught=true;}check($caught);}
    $source=file_get_contents(__DIR__.'/../bin/ghibli-local-operator.php');
    check(!str_contains($source,"exec('DROP PROCEDURE"));
    foreach(['--backup','--align','--unknown'] as $option){
        $pipes=[];$args=[PHP_BINARY,__DIR__.'/../bin/ghibli-local-operator.php',$option,'--exclusive-window'];
        $p=proc_open($args,[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
        fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($p);
        check($exit===2);check($out==='');
        check($err===($option==='--unknown'?"{\"error\":\"invalid_option\"}\n":"{\"error\":\"exclusive_confirmation_required\"}\n"));
    }
    ob_start();check(ghibliOperatorMain(['operator','--help'])===0);$help=ob_get_clean();check(str_contains($help,'--exclusive-window'));
    if(PHP_OS_FAMILY==='Windows'){
        $start=microtime(true);$pipes=[];
        $p=proc_open([PHP_BINARY,__FILE__,'--supervisor-probe'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
        fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($p);
        if($exit===99||$exit===0||$out!==''||$err!==''||microtime(true)-$start>=13){fwrite(STDERR,'SUPERVISOR_PROBE '.json_encode(['exit'=>$exit,'out'=>$out,'err'=>$err,'seconds'=>round(microtime(true)-$start,2)])."\n");}
        check($exit!==99&&$exit!==0);check($out==='');check($err==='');check(microtime(true)-$start<13);
    }
    echo "PASS $n checks\n";
}catch(Throwable){fwrite(STDERR,"FAIL operator\n");exit(1);}
