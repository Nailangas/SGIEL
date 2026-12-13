<?php
$pageHeading = 'Pagos de liquidación';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$base = defined('BASE_PATH') ? BASE_PATH : '';
$money = static fn(int $cents): string => number_format($cents / 100, 2, '.', '');
$key = $draft['idempotency_key'] ?? bin2hex(random_bytes(16));
?>
<h1>Pagos de liquidación #<?= (int)$id ?></h1>
<?php if ($flash !== ''): ?><p role="alert"><?= escape($flash) ?></p><?php endif; ?>
<p>Total ARS <?= escape($money($summary['total_cents'])) ?> · Pagado ARS <?= escape($money($summary['paid_cents'])) ?> · Saldo ARS <?= escape($money($summary['balance_cents'])) ?></p>
<h2>Registrar pago</h2>
<form method="post" action="<?= escape($base . '/liquidacion/pagos/registrar') ?>">
    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
    <input type="hidden" name="id_liquidacion" value="<?= (int)$id ?>">
    <input type="hidden" name="idempotency_key" value="<?= escape($key) ?>">
    <label>Importe ARS <input name="amount" value="<?= escape($draft['amount'] ?? '') ?>" required></label>
    <label>Fecha efectiva <input type="date" name="effective_date" value="<?= escape($draft['effective_date'] ?? '') ?>" required></label>
    <label>Referencia <input name="reference" value="<?= escape($draft['reference'] ?? '') ?>"></label>
    <label>Nota <input name="note" value="<?= escape($draft['note'] ?? '') ?>"></label>
    <?php if ($draft): ?><label><input type="checkbox" name="confirm_distinct" value="1" required> Confirmo que es un pago distinto</label><?php endif; ?>
    <button type="submit">Registrar</button>
</form>
<h2>Historial</h2>
<?php foreach ($summary['payments'] as $payment): ?>
    <section>
        <p>#<?= (int)$payment['id'] ?> · ARS <?= escape($money((int)$payment['amount_cents'])) ?> · <?= escape((string)$payment['effective_date']) ?> · <?= escape((string)$payment['reference']) ?> · <?= escape((string)$payment['note']) ?></p>
        <?php if ($payment['cancellation_id'] !== null): ?>
            <p>Anulado: <?= escape((string)$payment['cancellation_reason']) ?> · <?= escape((string)$payment['cancelled_at']) ?></p>
        <?php else: ?>
            <form method="post" action="<?= escape($base . '/liquidacion/pagos/anular') ?>">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <input type="hidden" name="id_liquidacion" value="<?= (int)$id ?>">
                <input type="hidden" name="payment_id" value="<?= (int)$payment['id'] ?>">
                <label>Motivo <input name="reason" required></label><button type="submit">Anular</button>
            </form>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
