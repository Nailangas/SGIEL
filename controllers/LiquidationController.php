<?php
declare(strict_types=1);

final class LiquidationController
{
    public function __construct(private WeeklyLiquidation $model, private PDO $db) {}

    public function form(array $user): void
    {
        $volunteerId = filter_input(INPUT_GET, 'id_voluntario', FILTER_VALIDATE_INT);
        $dateFrom = is_string($_GET['desde'] ?? null) ? $_GET['desde'] : date('Y-m-d', strtotime('monday this week'));
        $dateTo = is_string($_GET['hasta'] ?? null) ? $_GET['hasta'] : date('Y-m-d', strtotime('sunday this week'));

        $preview = null;
        $blockedVolunteer = null;
        $error = $_SESSION['liq_error'] ?? '';
        $success = $_SESSION['liq_success'] ?? '';
        unset($_SESSION['liq_error'], $_SESSION['liq_success']);

        try {
            $vols = $this->model->weeklySummary($dateFrom, $dateTo);
        } catch (InvalidArgumentException $e) {
            if ($error === '') {
                $error = $e->getMessage();
            }
            $vols = $this->db->query(
                "SELECT id_voluntario, nombre, apellido, dni, funcion_operativa, valor_hora,
                        0 AS horas_listas, 0 AS horas_ya_liquidadas, 0 AS cant_inconclusas, 0 AS cant_abiertas
                 FROM personal_voluntario
                 WHERE activo = 1
                 ORDER BY apellido, nombre"
            )->fetchAll(PDO::FETCH_ASSOC);
        }

        $volsById = [];
        foreach ($vols as $v) {
            $volsById[(int)$v['id_voluntario']] = $v;
        }

        if ($volunteerId) {
            try {
                $preview = $this->model->preview($volunteerId, $dateFrom, $dateTo);
            } catch (DomainException $e) {
                $error = $e->getMessage();
                if (str_contains($error, 'CU-15')) {
                    $blockedVolunteer = $volsById[$volunteerId] ?? null;
                    if (!$blockedVolunteer) {
                        $qVol = $this->db->prepare('SELECT id_voluntario, nombre, apellido, dni FROM personal_voluntario WHERE id_voluntario = ?');
                        $qVol->execute([$volunteerId]);
                        $blockedVolunteer = $qVol->fetch(PDO::FETCH_ASSOC) ?: null;
                    }
                }
            } catch (InvalidArgumentException | OutOfBoundsException $e) {
                $error = $e->getMessage();
            }
        }

        $justifications = [];
        if ($preview && !empty($preview['jornadas'])) {
            $justifications = $this->model->shiftJustifications(array_column($preview['jornadas'], 'id_jornada'));
        }
        $recentLiquidations = $this->model->recentLiquidations(25);
        $periodReceipts = $this->model->periodLiquidationsByVolunteer($dateFrom, $dateTo);

        renderView('liquidation/index', [
            'volunteers' => $vols,
            'selectedId' => $volunteerId,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'preview' => $preview,
            'justifications' => $justifications,
            'recentLiquidations' => $recentLiquidations,
            'periodReceipts' => $periodReceipts,
            'blockedVolunteer' => $blockedVolunteer,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function emit(array $user): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['liq_error'] = 'Seleccioná un colaborador desde la planilla para emitir una liquidación.';
            }
            redirectTo('/liquidacion');
        }
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        $volunteerId = filter_input(INPUT_POST, 'id_voluntario', FILTER_VALIDATE_INT);
        $dateFrom = $_POST['desde'] ?? '';
        $dateTo = $_POST['hasta'] ?? '';
        $rawAdj = trim((string)($_POST['ajuste_monto'] ?? ''));
        $ajusteMonto = 0.0;
        if ($rawAdj !== '') {
            if (!preg_match('/^[+-]?\d+(?:\.\d{1,2})?$/', $rawAdj)) {
                http_response_code(422); echo 'El ajuste debe ser un monto numérico válido (hasta 2 decimales).'; return;
            }
            $ajusteMonto = (float)$rawAdj;
        }
        $ajusteConcepto = is_string($_POST['ajuste_concepto'] ?? null) ? trim($_POST['ajuste_concepto']) : '';

        if (!$volunteerId || !is_string($dateFrom) || !is_string($dateTo)) {
            http_response_code(400); echo 'Datos incompletos.'; return;
        }

        $isFetch = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch')
            || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        $isHtmlBrowser = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'text/html');
        $backUrl = '/liquidacion?' . http_build_query(['desde' => $dateFrom, 'hasta' => $dateTo]);

        try {
            $idLiq = $this->model->emit($volunteerId, $dateFrom, $dateTo, (int)$user['id_usuario'], $ajusteMonto, $ajusteConcepto);
            if ($isFetch) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['liq_success'] = 'Liquidación #' . str_pad((string)$idLiq, 6, '0', STR_PAD_LEFT) . ' emitida correctamente. Se inició la descarga del recibo PDF.';
                }
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok' => true,
                    'id_liquidacion' => $idLiq,
                    'pdf_url' => (defined('BASE_PATH') ? BASE_PATH : '') . '/liquidacion/recibo?id=' . $idLiq . '&pdf=1',
                    'redirect_url' => (defined('BASE_PATH') ? BASE_PATH : '') . $backUrl,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                return;
            }
            redirectTo('/liquidacion/recibo?id=' . $idLiq . '&pdf=1');
        } catch (DomainException $e) {
            if ($isFetch) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['liq_error'] = $e->getMessage();
                }
                http_response_code(409);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok' => false,
                    'error' => $e->getMessage(),
                    'redirect_url' => (defined('BASE_PATH') ? BASE_PATH : '') . $backUrl,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                return;
            }
            if ($isHtmlBrowser && session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['liq_error'] = $e->getMessage();
                redirectTo($backUrl);
            }
            http_response_code(409);
            echo escape($e->getMessage());
            return;
        } catch (InvalidArgumentException | OutOfBoundsException $e) {
            if ($isFetch) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                return;
            }
            http_response_code(422);
            echo escape($e->getMessage());
            return;
        }
    }

    public function receipt(array $user): void
    {
        $idLiq = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$idLiq) {
            http_response_code(400); echo 'Identificador inválido.'; return;
        }

        $receipt = $this->model->receipt($idLiq);
        if (!$receipt) {
            http_response_code(404); echo 'Liquidación no encontrada.'; return;
        }

        $downloadPdf = isset($_GET['pdf']) && $_GET['pdf'] === '1';
        if ($downloadPdf) {
            $filename = sprintf('recibo_liquidacion_%06d.pdf', $idLiq);
            $attachment = ($_GET['inline'] ?? '') !== '1';
            renderPdf('liquidation/receipt', ['r' => $receipt, 'isPdf' => true], $filename, 'portrait', $attachment, true);
            return;
        }

        renderView('liquidation/receipt', [
            'r' => $receipt,
            'isPdf' => false,
        ]);
    }
}
