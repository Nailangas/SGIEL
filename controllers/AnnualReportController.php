<?php
declare(strict_types=1);

final class AnnualReportController
{
    public function __construct(private AnnualReportAI $model, private PDO $db) {}

    public function show(array $user): void
    {
        $year = (int)($_GET['anio'] ?? date('Y'));

        $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ?');
        $q->execute([$year]);
        $report = $q->fetch(PDO::FETCH_ASSOC) ?: null;

        $metrics = $this->model->getMetrics($year);

        $error = $_SESSION['rep_error'] ?? '';
        $success = $_SESSION['rep_success'] ?? '';
        unset($_SESSION['rep_error'], $_SESSION['rep_success']);

        renderView('reports/annual', [
            'year' => $year,
            'report' => $report,
            'metrics' => $metrics,
            'error' => $error,
            'success' => $success,
            'canDiscard' => ($user['role'] ?? null) === 'SuperAdmin'
                && (int)($user['activo'] ?? 0) === 1
                && (new DirectorPolicy($this->db))->isDirector((int)$user['id_usuario']),
        ]);
    }

    public function generate(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $year = (int)($_POST['anio'] ?? date('Y'));

        try {
            $this->model->generateDraftWithOllama($year, null, (int)$user['id_usuario']);
            $_SESSION['rep_success'] = "Borrador de memoria anual $year generado exitosamente.";
        } catch (Exception $e) {
            $_SESSION['rep_error'] = $e->getMessage();
        }
        redirectTo('/memoria-anual?anio=' . $year);
    }

    public function approve(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $year = (int)($_POST['anio'] ?? date('Y'));
        $text = trim($_POST['texto_final'] ?? '');
        $humanReviewDeclared = ($_POST['declaracion_revision_humana'] ?? null) === '1';

        if (!$humanReviewDeclared) {
            $_SESSION['rep_error'] = 'Debés confirmar la declaración jurada de validación humana antes de aprobar la memoria.';
            redirectTo('/memoria-anual?anio=' . $year);
        }

        if ($text === '') {
            $_SESSION['rep_error'] = 'El texto de la memoria no puede estar vacío.';
            redirectTo('/memoria-anual?anio=' . $year);
        }

        try {
            $this->model->approve($year, $text, (int)$user['id_usuario'], $humanReviewDeclared);
            $_SESSION['rep_success'] = "¡Memoria Anual $year aprobada oficialmente con supervisión humana!";
        } catch (Exception $e) {
            $_SESSION['rep_error'] = $e->getMessage();
        }
        redirectTo('/memoria-anual?anio=' . $year);
    }

    public function saveDraft(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $year = is_scalar($_POST['anio'] ?? null) ? (int)$_POST['anio'] : 0;
        $id = is_scalar($_POST['id_memoria'] ?? null) ? (int)$_POST['id_memoria'] : 0;
        $text = is_string($_POST['texto_final'] ?? null) ? $_POST['texto_final'] : '';
        $snapshot = is_string($_POST['snapshot'] ?? null) ? $_POST['snapshot'] : '';
        try {
            $this->model->saveDraft($id, $year, $text, $snapshot, (int)($user['id_usuario'] ?? 0));
            $_SESSION['rep_success'] = "Borrador de memoria anual $year guardado sin aprobar.";
        } catch (DomainException | InvalidArgumentException $e) {
            $_SESSION['rep_error'] = $e->getMessage();
        } catch (Throwable $e) {
            $_SESSION['rep_error'] = 'No se pudo guardar el borrador. Intentá nuevamente.';
        }
        redirectTo('/memoria-anual?anio=' . $year);
    }

    public function discard(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $year = is_scalar($_POST['anio'] ?? null) ? (int)$_POST['anio'] : 0;
        $id = is_scalar($_POST['id_memoria'] ?? null) ? (int)$_POST['id_memoria'] : 0;
        $reason = is_string($_POST['motivo'] ?? null) ? trim($_POST['motivo']) : '';
        $snapshot = is_string($_POST['snapshot'] ?? null) ? $_POST['snapshot'] : '';
        try {
            $this->model->discard($id, $year, (int)($user['id_usuario'] ?? 0), $reason, $snapshot);
            $_SESSION['rep_success'] = "Borrador de memoria anual $year descartado.";
        } catch (DomainException | InvalidArgumentException $e) {
            $_SESSION['rep_error'] = $e->getMessage();
        } catch (Throwable $e) {
            $_SESSION['rep_error'] = 'No se pudo descartar el borrador. Intentá nuevamente.';
        }
        redirectTo('/memoria-anual?anio=' . $year);
    }

    public function downloadPdf(array $user): void
    {
        $year = (int)($_GET['anio'] ?? date('Y'));
        $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ? AND estado_documento = "Aprobado Oficial"');
        $q->execute([$year]);
        $report = $q->fetch(PDO::FETCH_ASSOC);

        if (!$report) {
            http_response_code(404); echo 'Memoria aprobada no encontrada.'; return;
        }

        $html = "<!doctype html><html lang='es'><head><meta charset='utf-8'><style>" .
            "body { font-family: Helvetica, sans-serif; font-size: 13px; line-height: 1.6; padding: 25px; }" .
            "h1 { color: #2c3e50; font-size: 20px; text-align: center; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; }" .
            ".meta { font-size: 11px; color: #7f8c8d; text-align: center; margin-bottom: 30px; }" .
            ".content { white-space: pre-wrap; margin-bottom: 40px; }" .
            ".signatures { margin-top: 50px; text-align: right; border-top: 1px solid #333; width: 220px; float: right; padding-top: 5px; font-size: 11px; }" .
            "</style></head><body>" .
            "<h1>FUNDACIÓN 'ESPERANZA DE LUZ'</h1>" .
            "<div class='meta'>MEMORIA ANUAL INSTITUCIONAL — EJERCICIO " . $year . "<br>Aprobación con supervisión humana: " . htmlspecialchars((string)$report['fecha_hora_aprobacion'], ENT_QUOTES, 'UTF-8') . "</div>" .
            "<div class='content'>" . htmlspecialchars($report['texto_final_editado'], ENT_QUOTES, 'UTF-8') . "</div>" .
            "<div class='signatures'>Dirección General<br>Fundación Esperanza de Luz</div>" .
            "</body></html>";

        PdfService::render($html, "memoria_anual_{$year}.pdf", true, true);
    }
}
