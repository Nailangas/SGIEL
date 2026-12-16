<?php
declare(strict_types=1);

/** Standalone boundary; routes must authenticate before dispatch. */
final class LiquidationPaymentController
{
    public function __construct(private Closure $schemaPDO) {}
    public function view(): void { $this->handle('view', 'GET'); }
    public function register(): void { $this->handle('register', 'POST'); }
    public function cancel(): void { $this->handle('cancel', 'POST'); }

    public static function canAccess(?array $user, ?int $sessionUserId = null): bool
    {
        if (!$user || ($user['role'] ?? null) !== 'SuperAdmin' || !in_array($user['nombre_rol'] ?? null, ['SuperAdmin', 'Directora'], true)) {
            return false;
        }
        return $sessionUserId === null || (int)($user['id_usuario'] ?? 0) === $sessionUserId;
    }

    private function handle(string $action, string $method): void
    {
        header('Content-Type: text/plain; charset=UTF-8');
        $sessionUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        $user = $sessionUserId !== null ? currentUser() : null;
        if ($sessionUserId === null || !self::canAccess($user, $sessionUserId)) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
            header('Allow: ' . $method); http_response_code(405); echo 'Método no permitido.'; return;
        }
        if ($method === 'POST' && !validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }
        try {
            $db = ($this->schemaPDO)();
            foreach ([
                'liquidation_payment' => 'id, liquidation_id, actor_id, amount_cents, effective_date, reference, note, idempotency_key',
                'liquidation_payment_cancellation' => 'id, payment_id, actor_id, reason, recorded_at',
                'liquidacion' => 'id_liquidacion, monto_total',
                'usuario' => 'id_usuario',
            ] as $table => $columns) {
                if ($db->query('SELECT ' . $columns . ' FROM ' . $table . ' WHERE 1=0') === false) throw new PDOException('schema unavailable');
            }
        } catch (PDOException $e) {
            http_response_code(503); echo 'Esquema de pagos no disponible.'; return;
        }
        $input = $method === 'GET' ? $_GET : $_POST;
        $id = filter_var($input[$method === 'GET' ? 'id' : 'id_liquidacion'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$id) { http_response_code(400); echo 'Identificador inválido.'; return; }
        try {
            $ledger = new LiquidationPayment($db);
            if ($action === 'view') {
                $summary = $ledger->summary($id);
                $draft = $_SESSION['payment_draft'] ?? [];
                $flash = $_SESSION['payment_flash'] ?? '';
                unset($_SESSION['payment_draft'], $_SESSION['payment_flash']);
                if (($draft['id_liquidacion'] ?? null) !== (string)$id) $draft = [];
                header('Content-Type: text/html; charset=UTF-8');
                renderView('liquidation/payments', compact('id', 'summary', 'draft', 'flash'));
                return;
            }
            if ($action === 'register') {
                $draft = [];
                foreach (['amount', 'effective_date', 'reference', 'note', 'idempotency_key'] as $field) {
                    if (!is_string($_POST[$field] ?? null)) throw new InvalidArgumentException('input');
                    $draft[$field] = $_POST[$field];
                }
                $draft['id_liquidacion'] = (string)$id;
                try {
                    $ledger->register($id, $draft['amount'], $draft['effective_date'], $draft['reference'] === '' ? null : $draft['reference'], $draft['note'] === '' ? null : $draft['note'], (int)$_SESSION['user_id'], $draft['idempotency_key'], ($_POST['confirm_distinct'] ?? '') === '1');
                } catch (DomainException $e) {
                    if ($e->getMessage() !== 'duplicate_warning') throw $e;
                    $_SESSION['payment_draft'] = $draft;
                    $_SESSION['payment_flash'] = 'Ya existe un pago del mismo importe y fecha. Confirmá si es un pago distinto.';
                    $this->redirect($id); return;
                }
                $_SESSION['payment_flash'] = 'Pago registrado.';
            } else {
                $paymentId = filter_var($_POST['payment_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
                if (!$paymentId || !is_string($_POST['reason'] ?? null) || trim($_POST['reason']) === '') throw new InvalidArgumentException('input');
                $summary = $ledger->summary($id);
                if (!in_array($paymentId, array_map('intval', array_column($summary['payments'], 'id')), true)) throw new OutOfBoundsException('payment');
                $ledger->cancel($paymentId, (int)$_SESSION['user_id'], $_POST['reason']);
                $_SESSION['payment_flash'] = 'Pago anulado.';
            }
            unset($_SESSION['payment_draft']);
            $this->redirect($id);
        } catch (InvalidArgumentException $e) {
            http_response_code(422); echo 'Datos inválidos.';
        } catch (OutOfBoundsException $e) {
            http_response_code(404); echo 'Registro no encontrado.';
        } catch (DomainException $e) {
            http_response_code(409); echo 'No se pudo registrar o anular el pago.';
        } catch (PDOException $e) {
            http_response_code(503); echo 'Servicio de pagos no disponible.';
        }
    }

    private function redirect(int $id): void
    {
        header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '') . '/liquidacion/pagos?id=' . $id, true, 303);
    }
}
