<?php
declare(strict_types=1);

// Explicit complete public model manifest. No bootstrap, vendor, config or existing DB.
foreach (['AssignmentHistory','ParametroSistema','InfantAttendance','AuxiliaryAvailability','NoticeOfAbsence','PersonnelDeactivation'] as $name) {
    require_once dirname(__DIR__) . '/models/' . $name . '.php';
}
$checks = 0;
$failures = [];
function verify(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    ++$checks; echo "PASS: $label\n";
}
function rows(PDO $db): array {
    $out = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $name) {
        $out[$name] = $db->query('SELECT * FROM "' . $name . '" ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $out;
}
function fixture(): PDO {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec(<<<'SQL'
PRAGMA foreign_keys=ON;
CREATE TABLE rol(id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY,id_rol INTEGER,activo INTEGER);
CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,nombre TEXT,apellido TEXT,activo INTEGER,funcion_operativa TEXT);
CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY AUTOINCREMENT,id_voluntario INTEGER);
CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,turno TEXT);
CREATE TABLE asignacion_sala_turno(id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,id_espacio INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT,asignado_por_directora INTEGER);
CREATE TABLE disponibilidad_auxiliar(id_disponibilidad INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,dia_semana TEXT,turno TEXT,disponible INTEGER,actualizado_en TEXT);
CREATE TABLE parametro_sistema(id INTEGER PRIMARY KEY,disponibilidad_horas INTEGER,manana_inicio TEXT,tarde_inicio TEXT,tarifa_hora TEXT);
CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY AUTOINCREMENT,tipo_alerta TEXT,prioridad TEXT,mensaje TEXT,leida INTEGER DEFAULT 0);
CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
CREATE TABLE aviso_inasistencia(id_aviso INTEGER PRIMARY KEY AUTOINCREMENT,id_auxiliar INTEGER,fecha_ausencia TEXT,turno TEXT,motivo TEXT,tipo_novedad TEXT,observacion TEXT,estado TEXT,id_asignacion_original INTEGER,id_auxiliar_original INTEGER,id_alerta_cobertura INTEGER,actualizado_en TEXT);
CREATE TABLE jornada(id_jornada INTEGER PRIMARY KEY,id_voluntario INTEGER,fecha TEXT,estado_jornada TEXT,horas_trabajadas TEXT);
CREATE TABLE liquidacion(id_voluntario INTEGER,fecha_desde TEXT,fecha_hasta TEXT);
CREATE TABLE asignacion_custodia_version(id_version INTEGER PRIMARY KEY AUTOINCREMENT,id_asignacion INTEGER NOT NULL REFERENCES asignacion_sala_turno,id_usuario INTEGER NOT NULL REFERENCES usuario,version INTEGER NOT NULL,origen_anterior TEXT NOT NULL,anterior TEXT,posterior TEXT NOT NULL,capturado_en TEXT NOT NULL,UNIQUE(id_asignacion,version));
CREATE TRIGGER immutable_update BEFORE UPDATE ON asignacion_custodia_version BEGIN SELECT RAISE(ABORT,'immutable'); END;
CREATE TRIGGER immutable_delete BEFORE DELETE ON asignacion_custodia_version BEGIN SELECT RAISE(ABORT,'immutable'); END;
INSERT INTO rol VALUES(1,'SuperAdmin'),(2,'Auxiliar de Sala');
INSERT INTO usuario VALUES(1,1,1),(2,2,1),(3,2,0);
INSERT INTO personal_voluntario VALUES(1,1,'Dora','Director',1,'Directora'),(2,2,'Ana','Auxiliar',1,'Auxiliar de Sala'),(3,3,'Ina','Inactive',0,'Auxiliar de Sala');
INSERT INTO auxiliar_sala VALUES(1,2);
INSERT INTO espacio_formativo VALUES(1,'Uno','Manana'),(2,'Dos','Manana'),(3,'Tres','Manana');
INSERT INTO parametro_sistema VALUES(1,12,'08:00','14:00',NULL);
INSERT INTO alerta_sistema VALUES(1,'Otra','Baja','unrelated',0);
INSERT INTO log_auditoria VALUES(1,1,'Anterior','otra',1,'unchanged','127.0.0.1');
SQL);
    return $db;
}
function seedAssignments(PDO $db, string $date): void {
    $q = $db->prepare('INSERT INTO asignacion_sala_turno VALUES(?,1,?,?,?, ?,1)');
    foreach ([[1,1,'Activa'],[2,2,'Activa'],[3,3,'Requiere Suplente']] as [$id,$room,$status]) $q->execute([$id,$room,$date,'Manana',$status]);
}
function unchanged(PDO $db, callable $call, string $class, string $message, string $label): void {
    $before = rows($db); $error = null;
    try { $call(); } catch (Throwable $e) { $error = $e; }
    verify($error instanceof $class && $error->getMessage() === $message && rows($db) === $before && !$db->inTransaction(), $label);
}
function inputNotice(string $date): array {
    return ['tipo_novedad'=>'Inasistencia Total','fecha'=>$date,'turno'=>'Manana','motivo'=>'Salud','observacion'=>'synthetic'];
}
function availability(PDO $db): AuxiliaryAvailability {
    return new AuxiliaryAvailability($db, static fn()=>new DateTimeImmutable('2026-11-01 00:00:00',new DateTimeZone('America/Argentina/Buenos_Aires')));
}
function availabilityInput(AuxiliaryAvailability $model): array {
    return ['slots'=>[], 'snapshot'=>AuxiliaryAvailability::snapshot($model->forUser(2))];
}
function deactivateInput(PersonnelDeactivation $model): array {
    return ['motivo'=>'Synthetic reason','confirmar'=>'1','snapshot'=>PersonnelDeactivation::snapshot($model->preview(2))];
}
function checkEvents(PDO $db, array $before, array $ids, int $actor, string $status, string $label): void {
    $history = new AssignmentHistory($db);
    $after = rows($db);
    foreach ($ids as $id) {
        $events = $history->versions($id);
        $old = array_values(array_filter($before['asignacion_sala_turno'],fn($r)=>(int)$r['id_asignacion']===$id))[0] ?? null;
        $new = array_values(array_filter($after['asignacion_sala_turno'],fn($r)=>(int)$r['id_asignacion']===$id))[0];
        verify(count($events) === 1 && (int)$events[0]['id_usuario'] === $actor && (int)$events[0]['version'] === 1 && $events[0]['origen_anterior'] === ($old ? 'Desconocido':'Inexistente') && json_decode($events[0]['anterior'] ?? 'null',true) === $old && json_decode($events[0]['posterior'],true) === $new && $new['estado_cobertura'] === $status && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/D',$events[0]['capturado_en']) === 1, "$label history $id exact actor/snapshots/unknown provenance");
    }
    verify(count($after['asignacion_custodia_version']) === count($ids), "$label captures every changed row only");
}
function operation(PDO $db, string $owner): mixed {
    return match ($owner) {
        'custody'=>(new InfantAttendance($db))->ensureDirectoraCustody(1,1,'Manana'),
        'availability'=>availability($db)->save(2,availabilityInput(availability($db))),
        'notice'=>(new NoticeOfAbsence($db))->save(2,inputNotice(date('Y-m-d'))),
        'restore'=>(new NoticeOfAbsence($db))->confirmCancellation(1,1,'restaurar'),
        'deactivation'=>(new PersonnelDeactivation($db))->deactivate(2,deactivateInput(new PersonnelDeactivation($db)),1),
    };
}
function prepare(PDO $db, string $owner): void {
    if ($owner === 'custody') return;
    $date = $owner === 'availability' ? '2026-11-16' : date('Y-m-d');
    seedAssignments($db,$date);
    if ($owner === 'availability') $db->exec("INSERT INTO disponibilidad_auxiliar(id_auxiliar,dia_semana,turno,disponible) VALUES(1,'Lunes','Manana',1)");
    if ($owner === 'restore') {
        $db->exec("UPDATE asignacion_sala_turno SET estado_cobertura='Requiere Suplente' WHERE id_asignacion=1");
        $q=$db->prepare("INSERT INTO aviso_inasistencia(id_aviso,id_auxiliar,fecha_ausencia,turno,estado,id_asignacion_original,id_auxiliar_original) VALUES(1,1,?,'Manana','Cancelación Pendiente de Revisión',1,1)"); $q->execute([$date]);
    }
}
// Independent groups ensure the RED run demonstrates missing behavior in every owner.
foreach (['custody','availability','notice','restore','deactivation'] as $owner) {
    try {
        $db=fixture(); prepare($db,$owner); $before=rows($db);
        $result=operation($db,$owner);
        $ids=in_array($owner,['availability','deactivation'],true)?[1,2]:[1];
        $actor=in_array($owner,['availability','notice'],true)?2:1;
        $status=in_array($owner,['custody','restore'],true)?'Activa':'Requiere Suplente';
        checkEvents($db,$before,$ids,$actor,$status,$owner);
        $after=rows($db);
        // All tables not intentionally changed are identical, including old audit/alert rows.
        $changed=['asignacion_sala_turno','asignacion_custodia_version','sqlite_sequence'];
        if ($owner !== 'custody') $changed[]='log_auditoria';
        if (in_array($owner,['availability','notice','deactivation'],true)) $changed[]='alerta_sistema';
        if ($owner==='availability') $changed[]='disponibilidad_auxiliar';
        if (in_array($owner,['notice','restore'],true)) $changed[]='aviso_inasistencia';
        if ($owner==='deactivation') array_push($changed,'personal_voluntario','usuario');
        foreach ($before as $table=>$data) if (!in_array($table,$changed,true)) verify($after[$table]===$data,"$owner preserves $table");
        verify($after['log_auditoria'][0]===$before['log_auditoria'][0] && $after['alerta_sistema'][0]===$before['alerta_sistema'][0],"$owner preserves prior audit and unrelated alert");
        $expectedAudits=match($owner){'custody'=>[], 'availability'=>['Modificar Disponibilidad'],'notice'=>['Registrar Aviso de Inasistencia','Requiere Suplente'],'restore'=>['Restaurar cobertura original','Confirmar cancelación de aviso'],'deactivation'=>['Baja Personal']};
        verify(array_column(array_slice($after['log_auditoria'],1),'accion')===$expectedAudits && count($after['alerta_sistema'])===1+match($owner){'availability','deactivation'=>2,'notice'=>1,default=>0},"$owner preserves audit actions and alert totals");
        // Exact changed assignment rows and counter deltas; no silent first-row-only capture.
        $expectedAssignments=$before['asignacion_sala_turno'];
        if ($owner==='custody') $expectedAssignments=[['id_asignacion'=>1,'id_auxiliar'=>1,'id_espacio'=>1,'fecha_asignacion'=>date('Y-m-d'),'turno'=>'Manana','estado_cobertura'=>'Activa','asignado_por_directora'=>1]];
        else foreach ($expectedAssignments as &$assignment) if (in_array($assignment['id_asignacion'],$ids,true)) $assignment['estado_cobertura']=$status;
        unset($assignment);
        verify($after['asignacion_sala_turno']===$expectedAssignments,"$owner exact full assignment rows");
        $oldCounters=array_column($before['sqlite_sequence'],'seq','name');
        $newCounters=array_column($after['sqlite_sequence'],'seq','name');
        $expectedCounters=$oldCounters;
        $expectedCounters['asignacion_custodia_version']=count($ids);
        if ($owner==='custody') $expectedCounters['asignacion_sala_turno']=1;
        if ($expectedAudits) $expectedCounters['log_auditoria']=1+count($expectedAudits);
        if ($owner==='notice') $expectedCounters['aviso_inasistencia']=1;
        if ($owner==='availability') $expectedCounters['disponibilidad_auxiliar']=10;
        if (in_array($owner,['availability','deactivation','notice'],true)) $expectedCounters['alerta_sistema']=count($after['alerta_sistema']);
        ksort($expectedCounters);ksort($newCounters);
        verify($expectedCounters===$newCounters,"$owner exact full counters");
        foreach (array_slice($after['log_auditoria'],1) as $audit) verify($audit['id_usuario']===$actor && $audit['ip_origen']==='127.0.0.1',"$owner audit retains actual actor/IP");
        if ($owner==='deactivation') {
            $expectedPersonnel=$before['personal_voluntario'];$expectedPersonnel[1]['activo']=0;
            $expectedAccounts=$before['usuario'];$expectedAccounts[1]['activo']=0;
            verify($after['personal_voluntario']===$expectedPersonnel && $after['usuario']===$expectedAccounts,'deactivation exact account and personnel rows');
        }
        if ($owner==='custody') {
            verify($result['id_asignacion']===1 && $result['nombre_espacio']==='Uno', 'custody public return preserved');
            verify(operation($db,$owner)===$result && rows($db)===$after,'custody existing assignment is exact no-op');
            verify((new InfantAttendance($db))->ensureDirectoraCustody(1,999,'Manana')===null && rows($db)===$after,'custody missing room returns null without changes');
        } elseif ($owner==='availability') {
            operation($db,$owner); verify(rows($db)===$after,'availability no-op leaves all rows/counters unchanged');
            unchanged($db,fn()=>availability($db)->save(2,['slots'=>[],'snapshot'=>'stale']),UnexpectedValueException::class,'','availability stale denial unchanged');
            unchanged($db,fn()=>availability($db)->save(3,['slots'=>[],'snapshot'=>'']),OutOfBoundsException::class,'','availability inactive denial unchanged');
        } elseif ($owner==='notice') {
            verify($result===true && (new NoticeOfAbsence($db))->noticesFor(2)[0]['estado_cobertura']==='Requiere Suplente','notice public success/coverage preserved');
            $oldEvents=(new AssignmentHistory($db))->versions(1);
            verify(operation($db,$owner)===false && (new AssignmentHistory($db))->versions(1)===$oldEvents && count(rows($db)['log_auditoria'])===4,'notice duplicate audits without new assignment event');
            unchanged($db,fn()=>(new NoticeOfAbsence($db))->save(3,inputNotice(date('Y-m-d'))),OutOfBoundsException::class,'','notice inactive denial unchanged');
        } elseif ($owner==='restore') {
            verify((new NoticeOfAbsence($db))->pendingReviews()===[],'restoration closes pending review');
            unchanged($db,fn()=>operation($db,$owner),DomainException::class,'El aviso no está pendiente de revisión.','restore stale denial unchanged');
            unchanged($db,fn()=>(new NoticeOfAbsence($db))->confirmCancellation(2,1,'restaurar'),LogicException::class,'Solo la Directora activa puede confirmar la cancelación.','restore non-director denial unchanged');
        } else {
            verify((new PersonnelDeactivation($db))->preview(2)['activo']===0 && $after['usuario'][1]['activo']===0 && $after['asignacion_sala_turno'][2]===$before['asignacion_sala_turno'][2], 'deactivation public inactive state and already-uncovered row preserved');
            unchanged($db,fn()=>operation($db,$owner),UnexpectedValueException::class,'','deactivation repeat denied unchanged');
        }
    } catch(Throwable $e) { $failures[]="$owner: ".$e->getMessage(); echo "RED/FAIL: ".end($failures)."\n"; }
    finally { unset($db); }
}
// Existing caller transaction remains owned by caller, including auxiliary auto-creation.
try {
    $db=fixture();$before=rows($db);$db->beginTransaction();
    $custody=(new InfantAttendance($db))->ensureDirectoraCustody(1,1,'Manana');
    verify($db->inTransaction() && count((new AssignmentHistory($db))->versions($custody['id_asignacion']))===1,'custody participates in caller transaction without committing');
    $db->rollBack();verify(rows($db)===$before,'caller rollback restores creation and history counters');
    $db->exec('DELETE FROM auxiliar_sala');$before=rows($db);
    $db->exec("CREATE TRIGGER fail_event BEFORE INSERT ON asignacion_custodia_version BEGIN SELECT RAISE(ABORT,'forced event'); END");
    unchanged($db,fn()=>(new InfantAttendance($db))->ensureDirectoraCustody(1,1,'Manana'),PDOException::class,'SQLSTATE[23000]: Integrity constraint violation: 19 forced event','custody history failure also rolls back fallback auxiliary creation');
} catch(Throwable $e) {$failures[]=$e->getMessage();echo 'RED/FAIL: '.end($failures)."\n";} finally {unset($db);}
// Review continuation is a real no-assignment-change operation, not an invented rejection.
try {
    $db=fixture();prepare($db,'restore');$before=rows($db);
    (new NoticeOfAbsence($db))->confirmCancellation(1,1,'continuar');$after=rows($db);
    verify($after['asignacion_sala_turno']===$before['asignacion_sala_turno'] && (new AssignmentHistory($db))->versions(1)===[] && $after['alerta_sistema']===$before['alerta_sistema'] && $after['aviso_inasistencia'][0]['estado']==='Cancelado Confirmado' && count($after['log_auditoria'])===2 && $after['log_auditoria'][1]['accion']==='Confirmar cancelación de aviso','continue cancellation preserves uncovered state without history and retains audit');
    $db=fixture();prepare($db,'deactivation');$model=new PersonnelDeactivation($db);
    unchanged($db,fn()=>$model->deactivate(2,deactivateInput($model),2),UnexpectedValueException::class,'','deactivation self-denial preserves full state');
    $db=fixture();prepare($db,'availability');$model=new AuxiliaryAvailability($db,static fn()=>new DateTimeImmutable('2026-11-16 07:00:00',new DateTimeZone('America/Argentina/Buenos_Aires')));
    unchanged($db,fn()=>$model->save(2,availabilityInput($model)),DomainException::class,'No es posible modificar la disponibilidad a menos de 12 hs de un turno con salita asignada. Por favor, registre un Aviso de Inasistencia','availability minimum-hours denial preserves full state');
} catch(Throwable $e) {$failures[]=$e->getMessage();echo 'RED/FAIL: '.end($failures)."\n";} finally {unset($model,$db);}
try {
    $db=fixture();prepare($db,'notice');$notice=new NoticeOfAbsence($db);
    $notice->save(2,inputNotice(date('Y-m-d')));$first=(new AssignmentHistory($db))->versions(1)[0];
    $notice->requestCancellation(2,1);$notice->confirmCancellation(1,1,'restaurar');
    $events=(new AssignmentHistory($db))->versions(1);
    verify(count($events)===2 && $events[0]===$first && $events[1]['version']===2 && $events[1]['id_usuario']===1 && $events[1]['origen_anterior']==='Observado' && $events[1]['anterior']===$first['posterior'] && json_decode($events[1]['posterior'],true)['estado_cobertura']==='Activa','save/cancel/restore appends second version with real director and immutable first auxiliary event');
    foreach (['UPDATE asignacion_custodia_version SET id_usuario=3','DELETE FROM asignacion_custodia_version'] as $sql) unchanged($db,fn()=>$db->exec($sql),PDOException::class,'SQLSTATE[23000]: Integrity constraint violation: 19 immutable','consumer history rejects UPDATE/DELETE without changing any rows/counters');
} catch(Throwable $e) {$failures[]=$e->getMessage();echo 'RED/FAIL: '.end($failures)."\n";} finally {unset($notice,$db);}
// Fail on the second event for multi-row writers: first event/alert must also roll back.
foreach (['custody','availability','notice','restore','deactivation'] as $owner) {
    foreach (['event','audit','missing'] as $failure) {
        if ($owner==='custody' && $failure==='audit') continue; // This legacy method has no audit.
        try {
            $db=fixture(); prepare($db,$owner);
            if ($failure==='event') {
                $when=in_array($owner,['availability','deactivation'],true)?' WHEN NEW.id_asignacion=2':'';
                $db->exec("CREATE TRIGGER fail_event BEFORE INSERT ON asignacion_custodia_version$when BEGIN SELECT RAISE(ABORT,'forced event'); END");
            } elseif ($failure==='audit') {
                $when=$owner==='notice'?" WHEN NEW.accion='Requiere Suplente'":'';
                $db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria$when BEGIN SELECT RAISE(ABORT,'forced audit'); END");
            }
            else $db->exec('ALTER TABLE asignacion_custodia_version RENAME TO unavailable_history');
            $before=rows($db); $error=null;
            try { operation($db,$owner); } catch(Throwable $e) { $error=$e; }
            $message=$failure==='missing'?'no such table: asignacion_custodia_version':'forced '.$failure;
            verify($error instanceof PDOException && str_contains($error->getMessage(),$message) && rows($db)===$before && !$db->inTransaction(),"$owner $failure failure rolls back ALL tables and counters");
        } catch(Throwable $e) { $failures[]="$owner/$failure: ".$e->getMessage(); echo "RED/FAIL: ".end($failures)."\n"; }
        finally { unset($db); }
    }
}
echo "CHECKS: $checks; FAILURES: ".count($failures)."\n";
exit($failures?1:0);
