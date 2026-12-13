<?php
declare(strict_types=1);

require_once __DIR__.'/../models/LogAuditoria.php';
require_once __DIR__.'/../models/LiquidationPayment.php';

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec('CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY)');
$db->exec('CREATE TABLE liquidacion (id_liquidacion INTEGER PRIMARY KEY, monto_total TEXT NOT NULL)');
$db->exec('CREATE TABLE liquidation_payment (id INTEGER PRIMARY KEY AUTOINCREMENT, liquidation_id INTEGER NOT NULL REFERENCES liquidacion(id_liquidacion), actor_id INTEGER NOT NULL REFERENCES usuario(id_usuario), amount_cents INTEGER NOT NULL, effective_date TEXT NOT NULL, reference TEXT, note TEXT, idempotency_key TEXT NOT NULL, UNIQUE(liquidation_id, reference), UNIQUE(liquidation_id, idempotency_key))');
$db->exec('CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER NOT NULL REFERENCES usuario(id_usuario), accion TEXT NOT NULL, tabla_afectada TEXT NOT NULL, id_registro_afectado INTEGER, detalle_cambio TEXT NOT NULL, ip_origen TEXT NOT NULL)');
$db->exec("INSERT INTO usuario VALUES (1); INSERT INTO liquidacion VALUES (1,'100.00'),(2,'100.00')");
$ledger = new LiquidationPayment($db);
$checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException($label);
    ++$checks;
}
function state(PDO $db): array {
    $out=[];
    foreach (['usuario','liquidacion','liquidation_payment','log_auditoria','sqlite_sequence'] as $table) {
        $out[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $out;
}
function reject(PDO $db, callable $operation, string $label): void {
    $before=state($db); $thrown=false;
    try { $operation(); } catch (DomainException|InvalidArgumentException|OutOfBoundsException $e) { $thrown=true; }
    check($thrown, $label.' rejected');
    check(state($db)===$before, $label.' unchanged');
}
function pay(LiquidationPayment $ledger, int $liq, string $amount, string $date, ?string $ref, ?string $note, int $actor, string $key, bool $confirm=false): int {
    return $ledger->register($liq,$amount,$date,$ref,$note,$actor,$key,$confirm);
}
try {
    check($ledger->summary(1)['balance_cents']===10000,'initial balance');
    $first=pay($ledger,1,'20.00','2030-01-01','ref1','note',1,'key1');
    check($ledger->summary(1)['balance_cents']===8000,'partial balance');
    $before=state($db);
    check(pay($ledger,1,'20.00','2030-01-01','ref1','note',1,'key1')===$first,'replay returns id');
    check(state($db)===$before,'replay no mutation');
    reject($db,fn()=>pay($ledger,1,'20.01','2030-01-01','ref1','note',1,'key1'),'altered replay');
    foreach (['0','0.00','-1.00','1.001','1e2','1.',' 1.00','1,00','999999999999.00'] as $amount)
        reject($db,fn()=>pay($ledger,1,$amount,'2030-01-02',null,null,1,'bad-'.$amount),'amount '.$amount);
    foreach (['2030-02-30','2030-13-01','2030-1-01','0000-01-01'] as $date)
        reject($db,fn()=>pay($ledger,1,'1.00',$date,null,null,1,'date-'.$date),'date '.$date);
    reject($db,fn()=>pay($ledger,1,'80.01','2030-01-02',null,null,1,'excess'),'excess');
    reject($db,fn()=>pay($ledger,1,'1.00','2030-01-02','ref1',null,1,'ref-duplicate'),'reference duplicate');
    reject($db,fn()=>pay($ledger,1,'20.00','2030-01-01',null,null,1,'distinct'),'duplicate warning');
    $second=pay($ledger,1,'20.00','2030-01-01',null,null,1,'distinct',true);
    check($second!==$first && $ledger->summary(1)['balance_cents']===6000,'confirmed distinct');
    pay($ledger,2,'1.00','2030-01-02','ref1',null,1,'other');
    check($ledger->summary(2)['balance_cents']===9900,'reference scoped');
    reject($db,fn()=>pay($ledger,99,'1.00','2030-01-02',null,null,1,'missing'),'unknown liquidation');
    reject($db,fn()=>pay($ledger,1,'1.00','2030-01-02',null,null,99,'missing'),'unknown actor');
    reject($db,fn()=>pay($ledger,1,'1.00','2030-01-02',null,null,1,''),'empty key');
    $db->exec("CREATE TRIGGER reject_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'audit failure'); END");
    $before=state($db); $failed=false;
    try { pay($ledger,1,'1.00','2030-01-02',null,null,1,'audit-fail'); } catch (PDOException $e) { $failed=true; }
    check($failed && state($db)===$before,'audit failure atomic rollback');
    $db->exec('DROP TRIGGER reject_audit');
    pay($ledger,1,'60.00','2030-01-03',null,null,1,'final');
    $summary=$ledger->summary(1);
    check($summary['paid_cents']===10000 && $summary['balance_cents']===0 && count($summary['payments'])===3,'full balance and history');
    reject($db,fn()=>pay($ledger,1,'0.01','2030-01-04',null,null,1,'after-full'),'full excess');
    echo "PASS liquidation_payments CHECKS=$checks FAILURES=0\n";
} catch (Throwable $e) {
    fwrite(STDERR,'FAIL liquidation_payments CHECKS='.$checks.' '.get_class($e).' '.$e->getMessage()."\n"); exit(1);
}
