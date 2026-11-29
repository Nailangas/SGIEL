<?php
declare(strict_types=1);

// Public model + actual policy, synthetic in-memory SQLite only. No deployment or MySQL concurrency proof.
require_once dirname(__DIR__) . '/models/DirectorPolicy.php';
require_once dirname(__DIR__) . '/models/PersonnelWebAccountReset.php';
$checks = 0; $failures = 0;
function actorCheck(bool $ok, string $label): void {
    $GLOBALS['checks']++;
    if (!$ok) $GLOBALS['failures']++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
function actorFixture(): PDO {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE usuario(id_usuario INTEGER PRIMARY KEY, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER, username TEXT);
        CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER, nombre TEXT, apellido TEXT);
        CREATE TABLE log_auditoria(id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
        INSERT INTO usuario VALUES(7,1,'synthetic-actor-old',0,'actor.synthetic'),(8,1,'synthetic-target-old',0,'target.synthetic'),(9,1,'synthetic-unrelated-old',0,'other.synthetic');
        INSERT INTO personal_voluntario VALUES(11,7,'Directora',1,'Actor','Sintético'),(12,8,'Auxiliar de Sala',1,'Target','Sintético'),(13,9,'Auxiliar de Sala',1,'Other','Sintético');
        INSERT INTO log_auditoria VALUES(1,9,'Fixture','usuario',9,'Historia sintética','127.0.0.1');");
    return $db;
}
function actorState(PDO $db): array {
    $state = [];
    foreach (['usuario','personal_voluntario','log_auditoria','sqlite_sequence'] as $table) {
        $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
function actorCall(PDO $db, int $target, int $actor): array {
    ob_start();
    try {
        $result = (new PersonnelWebAccountReset($db))->reset($target, $actor, 'synthetic-new-secret-hash');
        return ['result'=>$result,'error'=>null,'message'=>'','output'=>ob_get_contents()];
    } catch (Throwable $error) {
        return ['result'=>null,'error'=>get_class($error),'message'=>$error->getMessage(),'output'=>ob_get_contents()];
    } finally { ob_end_clean(); }
}
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
try {
    // The successful earlier precheck is deliberately made stale before the public reset call.
    foreach ([
        'demoted personnel role' => "UPDATE personal_voluntario SET funcion_operativa='Auxiliar' WHERE id_voluntario=11",
        'inactive personnel' => 'UPDATE personal_voluntario SET activo=0 WHERE id_voluntario=11',
        'inactive user' => 'UPDATE usuario SET activo=0 WHERE id_usuario=7',
        'unlinked personnel' => 'UPDATE personal_voluntario SET id_usuario=NULL WHERE id_voluntario=11',
    ] as $label => $revoke) {
        $db = actorFixture();
        actorCheck((new DirectorPolicy($db))->isDirector(7), $label . ': earlier actual policy permits');
        $db->exec($revoke);
        $before = actorState($db); $call = actorCall($db,12,7);
        actorCheck($call === ['result'=>null,'error'=>'DomainException','message'=>'','output'=>''], $label . ': stale actor rejected without credential output');
        actorCheck(actorState($db) === $before, $label . ': all rows, hashes, flags, audit and counters unchanged');
        actorCheck(!$db->inTransaction(), $label . ': rejection closes transaction');
    }
    foreach (['valid actor'=>[12,8], 'self reset'=>[11,7]] as $label => [$person,$user]) {
        $db = actorFixture(); $before = actorState($db); $expected = $before;
        actorCheck((new DirectorPolicy($db))->isDirector(7), $label . ': actual policy permits');
        $call = actorCall($db,$person,7);
        actorCheck($call === ['result'=>$user,'error'=>null,'message'=>'','output'=>''], $label . ': public return is target user, no output');
        foreach ($expected['usuario'] as &$row) if ($row['id_usuario'] === $user) {
            $row['password_hash'] = 'synthetic-new-secret-hash'; $row['debe_cambiar_password'] = 1;
        }
        unset($row);
        $expected['log_auditoria'][] = ['id_log'=>2,'id_usuario'=>7,'accion'=>'Restablecer cuenta web','tabla_afectada'=>'usuario',
            'id_registro_afectado'=>$user,'detalle_cambio'=>'Credencial temporal emitida; cambio obligatorio.','ip_origen'=>'127.0.0.1'];
        $expected['sqlite_sequence'][0]['seq'] = 2;
        $after = actorState($db);
        actorCheck($after === $expected, $label . ': exact target mutation and single actor/target audit, all other rows/counters preserved');
        actorCheck(!str_contains(json_encode($after['log_auditoria'],JSON_THROW_ON_ERROR),'synthetic-new-secret-hash'), $label . ': audit has no credential');
        actorCheck(!$db->inTransaction(), $label . ': commit closes transaction');
    }
    foreach (['audit rollback'=>"CREATE TRIGGER reject_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'synthetic audit failure'); END",
        'inactive target user'=>'UPDATE usuario SET activo=0 WHERE id_usuario=8',
        'inactive target personnel'=>'UPDATE personal_voluntario SET activo=0 WHERE id_voluntario=12',
        'unlinked target'=>'UPDATE personal_voluntario SET id_usuario=NULL WHERE id_voluntario=12',
        'missing target'=>null] as $label => $setup) {
        $db = actorFixture(); if ($setup !== null) $db->exec($setup);
        $before = actorState($db); $call = actorCall($db,$label === 'missing target' ? 999 : 12,7);
        actorCheck($call['result'] === null && $call['error'] === ($label === 'audit rollback' ? 'PDOException' : 'DomainException')
            && $call['output'] === '' && !str_contains($call['message'],'synthetic-new-secret-hash'), $label . ': expected exception, no credential leak');
        actorCheck(actorState($db) === $before, $label . ': all rows, hashes, flags, audit and counters unchanged');
        actorCheck(!$db->inTransaction(), $label . ': rollback closes transaction');
    }
    // A missing account must not be authorized just because its personnel link survives.
    $db = actorFixture(); $db->exec('DELETE FROM usuario WHERE id_usuario=7');
    $before = actorState($db); $call = actorCall($db,12,7);
    actorCheck($call === ['result'=>null,'error'=>'DomainException','message'=>'','output'=>''] && actorState($db) === $before
        && !$db->inTransaction(), 'missing actor account: rejected atomically without output');
    $db = null;
    actorCheck(true, 'in-memory fixtures released; no filesystem scratch');
} catch (Throwable $error) {
    actorCheck(false, 'fixture execution failed (' . get_class($error) . ')');
}
echo 'CHECKS ' . $checks . ' FAILURES ' . $failures . "\n";
exit($failures ? 1 : 0);
