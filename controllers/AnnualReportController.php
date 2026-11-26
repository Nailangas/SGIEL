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

        $canDiscard = $this->isActiveDirector($user);
        $history = []; $historyError = '';
        if ($canDiscard) {
            try { $history = $this->model->listReopenings($year); }
            catch (Throwable $e) { $historyError = 'Historial no disponible; se requiere la migración de reapertura antes de utilizar esta función.'; }
        }
        renderView('reports/annual', [
            'year' => $year,
            'report' => $report,
            'metrics' => $metrics,
            'error' => $error,
            'success' => $success,
            'canDiscard' => $canDiscard,
            'history' => $history,
            'historyError' => $historyError,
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

    private function isActiveDirector(array $user): bool
    {
        if (($user['role'] ?? null) !== 'SuperAdmin') return false;
        $actor = (new Usuario($this->db))->byId((int)($user['id_usuario'] ?? 0));
        return $actor && (int)$actor['activo'] === 1 && $actor['role'] === 'SuperAdmin'
            && (new DirectorPolicy($this->db))->isDirector((int)$actor['id_usuario']);
    }

    public function reopen(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        if (!$this->isActiveDirector($user)) { http_response_code(403); echo 'Acceso denegado.'; return; }
        $year = is_scalar($_POST['anio'] ?? null) ? (int)$_POST['anio'] : 0;
        $id = is_scalar($_POST['id_memoria'] ?? null) ? (int)$_POST['id_memoria'] : 0;
        $reason = is_string($_POST['motivo'] ?? null) ? $_POST['motivo'] : '';
        $snapshot = is_string($_POST['snapshot'] ?? null) ? $_POST['snapshot'] : '';
        try {
            $this->model->reopen($id, $year, (int)$user['id_usuario'], ($_POST['confirmar'] ?? null) === '1', $reason, $snapshot);
            $_SESSION['rep_success'] = "Memoria anual $year reabierta; se conservó la copia oficial anterior.";
        } catch (DomainException | InvalidArgumentException $e) {
            $_SESSION['rep_error'] = $e->getMessage();
        } catch (Throwable $e) {
            $_SESSION['rep_error'] = 'No se pudo reabrir la memoria. Verificá que el historial esté disponible e intentá nuevamente.';
        }
        redirectTo('/memoria-anual?anio=' . $year);
    }

    public function historicalPdf(array $user): void
    {
        if (!$this->isActiveDirector($user)) { http_response_code(403); echo 'Acceso denegado.'; return; }
        $id = $_GET['id'] ?? null;
        if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D', $id)) { http_response_code(404); echo 'Versión histórica no encontrada.'; return; }
        try { $history = $this->model->getReopeningById((int)$id); }
        catch (Throwable $e) { http_response_code(503); echo 'Historial no disponible.'; return; }
        if (!$history) { http_response_code(404); echo 'Versión histórica no encontrada.'; return; }
        $report = json_decode($history['report_json'], true);
        if (!is_array($report) || ($report['estado_documento'] ?? null) !== 'Aprobado Oficial') { http_response_code(503); echo 'Historial no disponible.'; return; }
        $this->renderPdf((int)$history['year'], $report, true);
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

        $this->renderPdf($year, $report, false);
    }

    private function renderPdf(int $year, array $report, bool $historical): void
    {
        $traceCode = 'AUD-MEM-' . $year . '-' . strtoupper(substr(hash('sha256', $year . '|' . (string)$report['fecha_hora_aprobacion']), 0, 8));
        $emittedAt = date('d/m/Y H:i:s');
        $attachment = ($_GET['inline'] ?? '') !== '1';

        $html = "<!doctype html><html lang='es'><head><meta charset='utf-8'><title>Memoria Anual {$year} — SGIEL</title><style>" .
            "@page { size: A4 portrait; margin: 3.1cm 1.5cm 2.3cm 1.5cm; }" .
            "body { font-family: Helvetica, Arial, sans-serif; font-size: 11pt; line-height: 1.55; color: #1e293b; margin: 0; padding: 0; }" .
            ".pdf-header { position: fixed; top: -2.4cm; left: 0; right: 0; border-bottom: 2px solid #1e4d2b; padding-bottom: 8px; }" .
            ".pdf-header-table { width: 100%; border-collapse: collapse; }" .
            ".pdf-header-table td { vertical-align: top; border: none; padding: 0; }" .
            ".brand-title { color: #1e4d2b; font-size: 12.5pt; font-weight: bold; margin: 0 0 2px 0; }" .
            ".brand-sub { color: #475569; font-size: 7.5pt; margin: 0; line-height: 1.3; }" .
            ".doc-badge { text-align: right; font-size: 7.5pt; color: #4a235a; font-weight: bold; line-height: 1.35; }" .
            ".pdf-footer { position: fixed; bottom: -1.65cm; left: 0; right: 0; border-top: 1px solid #cbd5e1; padding-top: 6px; font-size: 7.2pt; color: #475569; }" .
            "h1.doc-title { color: #1e4d2b; font-size: 14pt; text-align: center; border-bottom: 1.5px solid #4a235a; padding-bottom: 8px; margin: 0 0 8px 0; }" .
            ".meta { font-size: 9pt; color: #475569; text-align: center; margin-bottom: 18px; }" .
            ".content { white-space: pre-wrap; margin-bottom: 30px; }" .
            ".signatures { margin-top: 40px; text-align: right; border-top: 1px solid #333; width: 230px; float: right; padding-top: 6px; font-size: 9pt; }" .
            "</style></head><body>" .
            "<div class='pdf-header'><table class='pdf-header-table'><tr><td>" .
                "<div class='brand-title'>FUNDACIÓN &ldquo;ESPERANZA DE LUZ&rdquo;</div>" .
                "<div class='brand-sub'>Jardín Maternal &ldquo;Rayito de Luz&rdquo; y Huerta Educativa &bull; Barrio A-4, Posadas, Misiones</div>" .
                "<div class='brand-sub'>Personería Jurídica A-3288 &bull; Convenio Entidad Binacional Yacyretá (EBY)</div>" .
            "</td><td class='doc-badge'>" .
                "DOCUMENTO OFICIAL S.G.I.E.L.<br>" .
                "Emisión: {$emittedAt}<br>" .
                "Trazabilidad: {$traceCode}" .
            "</td></tr></table></div>" .
            "<div class='pdf-footer'>" .
                "Documento resguardado bajo estricta confidencialidad institucional — <strong>Ley Nacional N&deg; 25.326 de Protección de Datos Personales</strong>.<br>" .
                "Fundación &ldquo;Esperanza de Luz&rdquo; &bull; Código de Auditoría: {$traceCode}" .
            "</div>" .
            "<h1 class='doc-title'>MEMORIA ANUAL INSTITUCIONAL — EJERCICIO " . $year . "</h1>" .
            ($historical ? "<div class='meta'>COPIA OFICIAL ANTERIOR</div>" : '') .
            "<div class='meta'>Aprobación con supervisión humana: " . htmlspecialchars((string)$report['fecha_hora_aprobacion'], ENT_QUOTES, 'UTF-8') . "</div>" .
            "<div class='content'>" . htmlspecialchars($report['texto_final_editado'], ENT_QUOTES, 'UTF-8') . "</div>" .
            "<div class='signatures'><strong>Dirección General</strong><br>Fundación Esperanza de Luz</div>" .
            "</body></html>";

        PdfService::render($html, "memoria_anual_{$year}.pdf", $attachment, true);
    }
}
