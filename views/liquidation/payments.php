<?php
$pageHeading = 'Pagos de liquidación';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$base = defined('BASE_PATH') ? BASE_PATH : '';
$money = static fn(int $cents): string => number_format($cents / 100, 2, '.', '');
$key = $draft['idempotency_key'] ?? bin2hex(random_bytes(16));
?>
<div class="sgiel-card">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;margin-bottom:0.75rem;">
        <div>
            <h1 style="margin:0;">Pagos de liquidación #<?= (int)$id ?></h1>
            <p class="subtitle" style="margin:0.25rem 0 0;">Registro y anulación de pagos operativos sobre liquidaciones emitidas (uso exclusivo SuperAdmin).</p>
        </div>
        <a href="<?= escape($base . '/liquidacion') ?>" class="btn btn-secondary" style="margin:0;">Volver a Liquidaciones</a>
    </div>

    <?php if ($flash !== ''): ?>
        <div class="alert alert-info" role="alert"><?= escape($flash) ?></div>
    <?php endif; ?>

    <p style="font-weight:700;padding:0.75rem 1rem;border:1px solid var(--border);border-radius:8px;background:var(--surface);">Total ARS <?= escape($money($summary['total_cents'])) ?> · Pagado ARS <?= escape($money($summary['paid_cents'])) ?> · Saldo ARS <?= escape($money($summary['balance_cents'])) ?></p>
</div>

<div class="sgiel-card">
    <h2>Registrar pago</h2>
    <form method="post" action="<?= escape($base . '/liquidacion/pagos/registrar') ?>" class="sgiel-form-grid">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="id_liquidacion" value="<?= (int)$id ?>">
        <input type="hidden" name="idempotency_key" value="<?= escape($key) ?>">
        <label>Importe ARS <input name="amount" value="<?= escape($draft['amount'] ?? '') ?>" required></label>
        <label>Fecha efectiva <input type="date" name="effective_date" value="<?= escape($draft['effective_date'] ?? '') ?>" required></label>
        <label>Referencia <input name="reference" value="<?= escape($draft['reference'] ?? '') ?>"></label>
        <label>Nota <input name="note" value="<?= escape($draft['note'] ?? '') ?>"></label>
        <?php if ($draft): ?>
            <label style="grid-column:1 / -1;"><input type="checkbox" name="confirm_distinct" value="1" required> Confirmo que es un pago distinto</label>
        <?php endif; ?>
        <div style="grid-column:1 / -1;">
            <button type="submit" class="btn btn-primary" style="margin:0;">Registrar</button>
        </div>
    </form>
</div>

<div class="sgiel-card">
    <h2>Historial</h2>
    <?php if (empty($summary['payments'])): ?>
        <p style="color:var(--text-muted);margin:0;">No hay pagos registrados para esta liquidación.</p>
    <?php endif; ?>
    <?php foreach ($summary['payments'] as $payment): ?>
        <section style="padding:0.85rem 1rem;border:1px solid var(--border);border-radius:8px;margin-bottom:0.75rem;background:var(--surface);">
            <p style="margin:0 0 0.5rem;font-weight:600;">#<?= (int)$payment['id'] ?> · ARS <?= escape($money((int)$payment['amount_cents'])) ?> · <?= escape((string)$payment['effective_date']) ?> · <?= escape((string)$payment['reference']) ?> · <?= escape((string)$payment['note']) ?></p>
            <?php if ($payment['cancellation_id'] !== null): ?>
                <p style="margin:0;color:var(--danger, #b91c1c);font-size:0.88rem;">Anulado: <?= escape((string)$payment['cancellation_reason']) ?> · <?= escape((string)$payment['cancelled_at']) ?></p>
            <?php else: ?>
                <form method="post" action="<?= escape($base . '/liquidacion/pagos/anular') ?>" style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:flex-end;">
                    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                    <input type="hidden" name="id_liquidacion" value="<?= (int)$id ?>">
                    <input type="hidden" name="payment_id" value="<?= (int)$payment['id'] ?>">
                    <label style="margin:0;flex:1 1 220px;">Motivo <input name="reason" required></label>
                    <button type="submit" class="btn btn-danger" style="margin:0;">Anular</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
