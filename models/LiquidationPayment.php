<?php
declare(strict_types=1);

require_once __DIR__.'/LogAuditoria.php';

/** Operational records only: callers must enforce authorization and CSRF.
 * register() takes a decimal ARS string (at most two fractional digits), ISO date,
 * optional reference/note, explicit actor and a per-liquidation idempotency key.
 * A matching date and amount raises DomainException('duplicate_warning') unless
 * confirmed; identical key/payload replay returns the original ID without writes.
 * summary() returns total, paid and balance in integer cents and ordered payments,
 * with nullable cancellation_id, cancellation_actor_id, cancellation_reason and cancelled_at.
 * cancel(payment ID, actor ID, reason) trims the reason and returns evidence ID;
 * an identical repeat returns that ID, while changed actor/reason is rejected.
 * The injected PDO must be dedicated to this operation, not already in a transaction.
 */
final class LiquidationPayment
{
    private string $driver;
    public function __construct(private PDO $db)
    {
        $this->driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        if (!in_array($this->driver, ['mysql', 'sqlite'], true)) throw new InvalidArgumentException('driver');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    private static function cents(string $value): int
    {
        if (!preg_match('/^(0|[1-9][0-9]{0,9})(?:\.([0-9]{1,2}))?$/D', $value, $m)) throw new InvalidArgumentException('amount');
        return (int)$m[1] * 100 + (int)str_pad($m[2] ?? '', 2, '0');
    }

    private function parent(int $id, bool $lock): int
    {
        $q=$this->db->prepare('SELECT monto_total FROM liquidacion WHERE id_liquidacion=?'.($lock && $this->driver==='mysql' ? ' FOR UPDATE' : ''));
        $q->execute([$id]); $total=$q->fetchColumn();
        if ($total===false) throw new OutOfBoundsException('liquidation');
        return self::cents((string)$total);
    }

    public function summary(int $liquidationId): array
    {
        if ($liquidationId<1) throw new InvalidArgumentException('liquidation');
        $total=$this->parent($liquidationId, false);
        $q=$this->db->prepare('SELECT p.id, p.actor_id, p.amount_cents, p.effective_date, p.reference, p.note, c.id AS cancellation_id, c.actor_id AS cancellation_actor_id, c.reason AS cancellation_reason, c.recorded_at AS cancelled_at FROM liquidation_payment p LEFT JOIN liquidation_payment_cancellation c ON c.payment_id=p.id WHERE p.liquidation_id=? ORDER BY p.id');
        $q->execute([$liquidationId]); $payments=$q->fetchAll(PDO::FETCH_ASSOC); $paid=0;
        foreach ($payments as $payment) if ($payment['cancellation_id']===null) $paid+=(int)$payment['amount_cents'];
        return ['total_cents'=>$total, 'paid_cents'=>$paid, 'balance_cents'=>$total-$paid, 'payments'=>$payments];
    }

    public function cancel(int $paymentId, int $actorId, string $reason): int
    {
        $reason=trim($reason);
        if ($paymentId<1 || $actorId<1 || $reason==='' || strlen($reason)>1000) throw new InvalidArgumentException('input');
        if ($this->db->inTransaction()) throw new LogicException('transaction already active');
        $sqlite=$this->driver==='sqlite';
        if ($sqlite) $this->db->exec('BEGIN IMMEDIATE'); else $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT liquidation_id FROM liquidation_payment WHERE id=?');
            $q->execute([$paymentId]); $liquidationId=$q->fetchColumn();
            if ($liquidationId===false) throw new OutOfBoundsException('payment');
            $this->parent((int)$liquidationId,true);
            $q=$this->db->prepare('SELECT 1 FROM usuario WHERE id_usuario=?'); $q->execute([$actorId]);
            if (!$q->fetchColumn()) throw new OutOfBoundsException('actor');
            // A locking read observes cancellations committed while waiting for the parent lock.
            $q=$this->db->prepare('SELECT id,actor_id,reason FROM liquidation_payment_cancellation WHERE payment_id=?'.($sqlite ? '' : ' FOR UPDATE'));
            $q->execute([$paymentId]); $existing=$q->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                if ((int)$existing['actor_id']!==$actorId || $existing['reason']!==$reason) throw new DomainException('cancellation_conflict');
                $id=(int)$existing['id'];
            } else {
                $q=$this->db->prepare('INSERT INTO liquidation_payment_cancellation (payment_id,actor_id,reason) VALUES (?,?,?)');
                $q->execute([$paymentId,$actorId,$reason]); $id=(int)$this->db->lastInsertId();
                (new LogAuditoria($this->db))->record($actorId,'Anular pago','liquidation_payment',$paymentId,json_encode(['cancellation_id'=>$id,'reason'=>$reason],JSON_THROW_ON_ERROR));
            }
            if ($sqlite) $this->db->exec('COMMIT'); else $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            /** @phpstan-ignore elseif.alwaysFalse */
            if ($sqlite) $this->db->exec('ROLLBACK'); elseif ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function register(int $liquidationId, string $amount, string $date, ?string $reference, ?string $note, int $actorId, string $key, bool $confirmDistinct=false): int
    {
        $cents=self::cents($amount);
        if ($cents<=0 || $liquidationId<1 || $actorId<1) throw new InvalidArgumentException('input');
        if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $m) || (int)$m[1]<1 || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) throw new InvalidArgumentException('date');
        foreach ([[$reference,128], [$note,1000]] as [$value,$max]) {
            if ($value!==null && (strlen($value)>$max || trim($value)!==$value)) throw new InvalidArgumentException('text');
        }
        if ($reference==='' || $note==='' || strlen($key)<1 || strlen($key)>128 || trim($key)!==$key) throw new InvalidArgumentException('text');
        if ($this->db->inTransaction()) throw new LogicException('transaction already active');
        $sqlite=$this->driver==='sqlite';
        if ($sqlite) $this->db->exec('BEGIN IMMEDIATE'); else $this->db->beginTransaction();
        try {
            $total=$this->parent($liquidationId,true);
            $q=$this->db->prepare('SELECT 1 FROM usuario WHERE id_usuario=?'); $q->execute([$actorId]);
            if (!$q->fetchColumn()) throw new OutOfBoundsException('actor');
            $q=$this->db->prepare('SELECT * FROM liquidation_payment WHERE liquidation_id=? AND idempotency_key=?');
            $q->execute([$liquidationId,$key]); $existing=$q->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                if ((int)$existing['actor_id']!==$actorId || (int)$existing['amount_cents']!==$cents || $existing['effective_date']!==$date || $existing['reference']!==$reference || $existing['note']!==$note) throw new DomainException('idempotency_conflict');
                $id=(int)$existing['id'];
            } else {
                if ($reference!==null) {
                    $q=$this->db->prepare('SELECT 1 FROM liquidation_payment WHERE liquidation_id=? AND reference=?');
                    $q->execute([$liquidationId,$reference]);
                    if ($q->fetchColumn()) throw new DomainException('reference_exists');
                }
                $q=$this->db->prepare('SELECT p.amount_cents,p.effective_date FROM liquidation_payment p LEFT JOIN liquidation_payment_cancellation c ON c.payment_id=p.id WHERE p.liquidation_id=? AND c.id IS NULL');
                $q->execute([$liquidationId]); $paid=0; $duplicate=false;
                foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $paid+=(int)$row['amount_cents'];
                    if ((int)$row['amount_cents']===$cents && $row['effective_date']===$date) $duplicate=true;
                }
                if ($cents>$total-$paid) throw new DomainException('excess');
                if ($duplicate && !$confirmDistinct) throw new DomainException('duplicate_warning');
                $q=$this->db->prepare('INSERT INTO liquidation_payment (liquidation_id,actor_id,amount_cents,effective_date,reference,note,idempotency_key) VALUES (?,?,?,?,?,?,?)');
                $q->execute([$liquidationId,$actorId,$cents,$date,$reference,$note,$key]);
                $id=(int)$this->db->lastInsertId();
                (new LogAuditoria($this->db))->record($actorId,'Registrar pago','liquidation_payment',$id,json_encode(['liquidation_id'=>$liquidationId,'amount_cents'=>$cents],JSON_THROW_ON_ERROR));
            }
            if ($sqlite) $this->db->exec('COMMIT'); else $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            /** @phpstan-ignore elseif.alwaysFalse */
            if ($sqlite) $this->db->exec('ROLLBACK'); elseif ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
