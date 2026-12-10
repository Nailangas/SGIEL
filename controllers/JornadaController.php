<?php
declare(strict_types=1);

final class JornadaController
{
    public function __construct(private KioskAttendance $model) {}

    /** @return array{return_to: string, voluntario_id: int, desde: string, hasta: string, q: string} */
    private function extractReturnContext(array $source): array
    {
        $returnTo = ($source['return_to'] ?? '') === 'liquidacion' ? 'liquidacion' : '';
        $volRaw = $source['voluntario_id'] ?? null;
        $volId = is_scalar($volRaw) ? (filter_var($volRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0) : 0;
        $desde = is_string($source['desde'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $source['desde']) === 1 ? $source['desde'] : '';
        $hasta = is_string($source['hasta'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $source['hasta']) === 1 ? $source['hasta'] : '';
        $q = is_string($source['q'] ?? null) ? trim($source['q']) : '';
        return [
            'return_to' => $returnTo,
            'voluntario_id' => $volId,
            'desde' => $desde,
            'hasta' => $hasta,
            'q' => $q,
        ];
    }

    private function buildInconclusasRedirectUrl(array $ctx): string
    {
        if ($ctx['return_to'] !== 'liquidacion') {
            return '/jornadas/inconclusas';
        }
        $params = array_filter([
            'q' => $ctx['q'],
            'return_to' => 'liquidacion',
            'voluntario_id' => $ctx['voluntario_id'] > 0 ? $ctx['voluntario_id'] : null,
            'desde' => $ctx['desde'],
            'hasta' => $ctx['hasta'],
        ], static fn($v) => $v !== null && $v !== '');
        return '/jornadas/inconclusas?' . http_build_query($params);
    }

    private function buildLiquidacionRedirectUrl(array $ctx): string
    {
        $params = array_filter([
            'id_voluntario' => $ctx['voluntario_id'] > 0 ? $ctx['voluntario_id'] : null,
            'desde' => $ctx['desde'],
            'hasta' => $ctx['hasta'],
        ], static fn($v) => $v !== null && $v !== '');
        return '/liquidacion' . ($params ? '?' . http_build_query($params) : '');
    }

    public function list(array $user): void
    {
        $search = $_GET['q'] ?? '';
        if (!is_string($search)) {
            http_response_code(400); echo 'Búsqueda inválida.'; return;
        }
        $search = trim($search);
        $ctx = $this->extractReturnContext($_GET);
        $inconclusas = $this->model->listInconclusive($search);
        if ($ctx['return_to'] !== 'liquidacion' && ($ctx['desde'] !== '' || $ctx['hasta'] !== '')) {
            $inconclusas = array_values(array_filter($inconclusas, static function (array $row) use ($ctx): bool {
                $f = (string)($row['fecha'] ?? '');
                if ($ctx['desde'] !== '' && $f < $ctx['desde']) return false;
                if ($ctx['hasta'] !== '' && $f > $ctx['hasta']) return false;
                return true;
            }));
        }
        $error = $_SESSION['jornada_error'] ?? '';
        $success = $_SESSION['jornada_success'] ?? '';
        unset($_SESSION['jornada_error'], $_SESSION['jornada_success']);

        renderView('jornadas/inconclusas', [
            'inconclusas' => $inconclusas,
            'search' => $search,
            'error' => $error,
            'success' => $success,
            'returnTo' => $ctx['return_to'],
            'returnVolunteerId' => $ctx['voluntario_id'],
            'returnDesde' => $ctx['desde'],
            'returnHasta' => $ctx['hasta'],
        ]);
    }

    public function regularize(array $user): void
    {
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        $idJornada = filter_input(INPUT_POST, 'id_jornada', FILTER_VALIDATE_INT);
        $accionResolucion = $_POST['accion_resolucion'] ?? null;
        $horaSalida = $_POST['hora_salida'] ?? null;
        $justificacion = array_key_exists('motivo', $_POST) ? $_POST['motivo'] : ($_POST['justificacion'] ?? '');
        $ctx = $this->extractReturnContext($_POST);

        if (!$idJornada || !is_string($justificacion)) {
            http_response_code(400); echo 'Datos incompletos.'; return;
        }
        if ($accionResolucion === 'anular') {
            $horaSalida = null;
        } elseif ($accionResolucion === 'regularizar' && (!is_string($horaSalida) || trim($horaSalida) === '')) {
            http_response_code(422);
            $_SESSION['jornada_error'] = 'Debe indicar la hora de salida real para regularizar la jornada.';
            redirectTo($this->buildInconclusasRedirectUrl($ctx));
        }

        try {
            $horaFinal = is_string($horaSalida) && trim($horaSalida) !== '' ? $horaSalida : null;
            $this->model->regularize($idJornada, $horaFinal, $justificacion, (int)$user['id_usuario']);
            if ($ctx['return_to'] === 'liquidacion') {
                $_SESSION['liq_success'] = 'Jornada regularizada correctamente.';
                redirectTo($this->buildLiquidacionRedirectUrl($ctx));
            }
            $_SESSION['jornada_success'] = 'Jornada regularizada correctamente.';
        } catch (UnexpectedValueException $e) {
            http_response_code(403); echo $e->getMessage(); return;
        } catch (DomainException $e) {
            http_response_code(409);
            $_SESSION['jornada_error'] = $e->getMessage();
        } catch (OutOfBoundsException $e) {
            http_response_code(404);
            $_SESSION['jornada_error'] = $e->getMessage();
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $_SESSION['jornada_error'] = $e->getMessage();
        }

        redirectTo($this->buildInconclusasRedirectUrl($ctx));
    }
}
