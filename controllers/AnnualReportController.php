<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/models/AdminAccessPolicy.php';
require_once dirname(__DIR__).'/models/ProtectedEvidence.php';
require_once dirname(__DIR__).'/models/ReportIncidentSelection.php';
require_once dirname(__DIR__).'/services/EvidenceAppendix.php';

final class AnnualReportController
{
    public function __construct(private AnnualReportAI $model, private PDO $db) {}

    private function buildRedirectUrl(int $year, string $templateKey, int $month): string
    {
        $base = str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/redactor-asistente')
            ? '/redactor-asistente'
            : (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/secretario-redactor') ? '/secretario-redactor' : '/memoria-anual');
        if ($templateKey === 'memoria_anual_dgpjrp' && $month === 0) {
            return $base . '?anio=' . $year;
        }
        return $base . '?anio=' . $year
            . '&plantilla=' . urlencode($templateKey)
            . '&mes=' . $month;
    }

    public function show(array $user): void
    {
        $year = (int)($_GET['anio'] ?? date('Y'));
        $templateKey = AnnualReportAI::normalizeTemplate($_GET['plantilla'] ?? null);
        $month = AnnualReportAI::normalizeMonth($templateKey, (int)($_GET['mes'] ?? 0));
        $tpl = AnnualReportAI::TEMPLATES[$templateKey];

        $report = $this->model->getDocument($year, $templateKey, $month);
        $metrics = $this->model->getMetrics($year, $tpl['periodicidad'] === 'Mensual' ? $month : null);
        $policiesSummary = $this->model->getPoliciesSnapshot();
        $incidentSummaries = [];
        $incidentUnavailable = false;
        if ($report && in_array($report['estado_documento'], ['Borrador Preliminar', 'Aprobado Oficial'], true)) {
            try {
                $snapshot = (new ReportIncidentSelection($this->db))->snapshot((int)$report['id_memoria'], (int)$user['id_usuario']);
                $incidentSummaries = array_column($snapshot['items'], 'institutional_summary');
            } catch (PDOException $e) {
                $info = $e->errorInfo ?? [];
                $mysqlMissing = ($info[0] ?? '') === '42S02' && (int)($info[1] ?? 0) === 1146
                    && preg_match("/(?:report_incident_selection|report_evidence|insurance_policy_attachment)' doesn't exist/", (string)($info[2] ?? ''));
                $mysqlDenied = ($info[0] ?? '') === '42000' && (int)($info[1] ?? 0) === 1142;
                $sqliteMissing = ($info[0] ?? '') === 'HY000' && (int)($info[1] ?? 0) === 1
                    && preg_match('/no such table: (?:report_incident_selection|report_evidence|insurance_policy_attachment)\b/', (string)($info[2] ?? ''));
                if (!$mysqlMissing && !$mysqlDenied && !$sqliteMissing) throw $e;
                $incidentUnavailable = true;
            }
        }

        $attachments = [];
        $attachmentReportToken = '';
        if ($report && (int)($report['id_memoria'] ?? 0) > 0) {
            foreach ([
                dirname(__DIR__) . '/lib/EvidenceUpload.php',
                dirname(__DIR__) . '/lib/ReportEvidenceContext.php',
                dirname(__DIR__) . '/models/ReportAttachment.php',
            ] as $attDep) {
                if (is_file($attDep)) require_once $attDep;
            }
        }
        if ($report && (int)($report['id_memoria'] ?? 0) > 0 && class_exists('ReportAttachment')) {
            try {
                $attModel = new ReportAttachment($this->db);
                $attSnap = $attModel->selectionSnapshot((int)$report['id_memoria'], (int)$user['id_usuario']);
                $attachmentReportToken = (string)($attSnap['report_token'] ?? '');
                $attachments = $attModel->listMetadata((int)$report['id_memoria'], (int)$user['id_usuario']);
            } catch (Throwable) {
                $attachments = [];
                $attachmentReportToken = '';
            }
        }

        $complementary = [];
        if ($report && !empty($report['datos_complementarios_json'])) {
            $decoded = json_decode((string)$report['datos_complementarios_json'], true);
            if (is_array($decoded)) {
                $complementary = $decoded;
            }
        }
        $rawNotes = (string)($report['notas_crudas'] ?? '');
        $checklistWarnings = $this->model->buildPreventiveChecklist($templateKey, $rawNotes, $complementary, $policiesSummary);
        $yearDocuments = $this->model->listDocumentsByYear($year);

        $error = $_SESSION['rep_error'] ?? '';
        $success = $_SESSION['rep_success'] ?? '';
        $usedFallbackNotice = (bool)($_SESSION['rep_fallback'] ?? false);
        unset($_SESSION['rep_error'], $_SESSION['rep_success'], $_SESSION['rep_fallback']);

        $canDiscard = $this->isActiveDirector($user);
        $history = [];
        $historyError = '';
        if ($canDiscard) {
            try {
                $history = $this->model->listReopenings($year);
            } catch (AnnualReportHistoryMissing $e) {
                $historyError = 'Falta el historial de reaperturas. Contactá a administración para revisar y desplegar la migración 032.';
            } catch (Throwable $e) {
                $historyError = 'Historial no disponible; intentá nuevamente o contactá a administración.';
            }
        }

        $settingsRow = [];
        $ollamaStatus = ['online' => false, 'installed' => [], 'models' => [], 'error' => ''];
        try {
            $settingsRow = (new ParametroSistema($this->db))->current();
            $ollamaStatus = ParametroSistema::detectOllamaModels();
        } catch (Throwable $e) {
            // Fixtures mínimas sin tabla parametro_sistema
        }

        renderView('reports/annual', [
            'year' => $year,
            'templateKey' => $templateKey,
            'month' => $month,
            'templateMeta' => $tpl,
            'templatesCatalog' => AnnualReportAI::TEMPLATES,
            'communityGlossary' => AnnualReportAI::COMMUNITY_GLOSSARY,
            'monthNames' => AnnualReportAI::MONTH_NAMES,
            'report' => $report,
            'metrics' => $metrics,
            'policiesSummary' => $policiesSummary,
            'incidentSummaries' => $incidentSummaries,
            'incidentUnavailable' => $incidentUnavailable,
            'attachments' => $attachments,
            'attachmentReportToken' => $attachmentReportToken,
            'complementary' => $complementary,
            'checklistWarnings' => $checklistWarnings,
            'yearDocuments' => $yearDocuments,
            'activeIaModel' => (string)($settingsRow['ia_modelo'] ?? ''),
            'ollamaStatus' => $ollamaStatus,
            'usedFallbackNotice' => $usedFallbackNotice,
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
        $templateKey = AnnualReportAI::normalizeTemplate(is_string($_POST['tipo_plantilla'] ?? null) ? $_POST['tipo_plantilla'] : null);
        $month = AnnualReportAI::normalizeMonth($templateKey, (int)($_POST['periodo_mes'] ?? 0));

        $complementary = [
            'reunion_fecha' => trim((string)($_POST['reunion_fecha'] ?? '')),
            'reunion_hora' => trim((string)($_POST['reunion_hora'] ?? '')),
            'reunion_lugar' => trim((string)($_POST['reunion_lugar'] ?? '')),
            'orden_dia' => trim((string)($_POST['orden_dia'] ?? '')),
            'nomina_asistentes' => trim((string)($_POST['nomina_asistentes'] ?? '')),
        ];
        $complementary = array_filter($complementary, static fn(string $v): bool => $v !== '');

        if (isset($_POST['bloques_presentes']) && $_POST['bloques_presentes'] === '1') {
            $allowedBlocks = array_keys(AnnualReportAI::defaultBlocksForTemplate($templateKey));
            $postedBlocks = is_array($_POST['bloques_incluidos'] ?? null) ? $_POST['bloques_incluidos'] : [];
            $selectedBlocks = [];
            foreach ($postedBlocks as $b) {
                if (is_string($b) && in_array($b, $allowedBlocks, true)) {
                    $selectedBlocks[] = $b;
                }
            }
            $complementary['bloques_incluidos'] = array_values(array_unique($selectedBlocks));
        }
        if (is_array($_POST['metricas_ajustadas'] ?? null)) {
            $realMetrics = $this->model->getMetrics($year, AnnualReportAI::TEMPLATES[$templateKey]['periodicidad'] === 'Mensual' ? $month : null);
            $overrides = [];
            foreach (['infantes_matriculados', 'raciones_comedor', 'raciones_especiales', 'voluntarios_activos'] as $k) {
                $rawVal = $_POST['metricas_ajustadas'][$k] ?? null;
                if (is_string($rawVal) && trim($rawVal) !== '' && is_numeric($rawVal) && (int)$rawVal >= 0 && (int)$rawVal !== (int)($realMetrics[$k] ?? 0)) {
                    $overrides[$k] = (int)$rawVal;
                }
            }
            foreach (['presentismo_pct', 'horas_voluntarias'] as $k) {
                $rawVal = $_POST['metricas_ajustadas'][$k] ?? null;
                if (is_string($rawVal) && trim($rawVal) !== '' && is_numeric($rawVal) && (float)$rawVal >= 0 && round((float)$rawVal, 1) !== round((float)($realMetrics[$k] ?? 0), 1)) {
                    $overrides[$k] = round((float)$rawVal, 1);
                }
            }
            if ($overrides !== []) {
                $complementary['metricas_ajustadas'] = $overrides;
            }
        }

        $options = [
            'tipo_plantilla' => $templateKey,
            'periodo_mes' => $month,
            'notas_crudas' => is_string($_POST['notas_crudas'] ?? null) ? $_POST['notas_crudas'] : '',
            'incluir_ddjj_polizas' => ($_POST['incluir_ddjj_polizas'] ?? '0') === '1',
            'incluir_cuadros_estadisticos' => ($_POST['incluir_cuadros_estadisticos'] ?? '0') === '1',
            'datos_complementarios' => $complementary,
        ];

        $modelOverride = is_string($_POST['ia_modelo_override'] ?? null) ? trim($_POST['ia_modelo_override']) : '';
        if ($modelOverride === '' || preg_match('~^[A-Za-z0-9][A-Za-z0-9._:/-]{0,99}$~D', $modelOverride) !== 1) {
            $modelOverride = null;
        }

        try {
            $this->model->generateDraftWithOllama($year, $modelOverride, (int)$user['id_usuario'], $options);
            $label = AnnualReportAI::TEMPLATES[$templateKey]['short_label'];
            if ($this->model->didLastGenerationUseFallback()) {
                $_SESSION['rep_fallback'] = true;
                $reason = $this->model->lastOllamaDiagnostic();
                $_SESSION['rep_success'] = "Se generó un borrador determinístico offline ({$label} — {$year}) porque Ollama no completó la solicitud"
                    . ($reason !== '' ? ": {$reason}" : '.');
            } else {
                $usedModel = $this->model->lastUsedIaModel();
                $_SESSION['rep_success'] = "Borrador de {$label} ({$year}) generado exitosamente con Ollama Local"
                    . ($usedModel !== '' ? " (modelo: {$usedModel})" : '') . '.';
            }
        } catch (Exception $e) {
            $_SESSION['rep_error'] = $e->getMessage();
        }
        redirectTo($this->buildRedirectUrl($year, $templateKey, $month));
    }

    public function approve(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $year = (int)($_POST['anio'] ?? date('Y'));
        $id = is_scalar($_POST['id_memoria'] ?? null) ? (int)$_POST['id_memoria'] : 0;
        $templateKey = AnnualReportAI::normalizeTemplate(is_string($_POST['tipo_plantilla'] ?? null) ? $_POST['tipo_plantilla'] : null);
        $month = AnnualReportAI::normalizeMonth($templateKey, (int)($_POST['periodo_mes'] ?? 0));
        $text = trim($_POST['texto_final'] ?? '');
        $humanReviewDeclared = ($_POST['declaracion_revision_humana'] ?? null) === '1';
        $redirectUrl = $this->buildRedirectUrl($year, $templateKey, $month);

        if (!$humanReviewDeclared) {
            $_SESSION['rep_error'] = 'Debés confirmar la declaración jurada de validación humana antes de aprobar la memoria.';
            redirectTo($redirectUrl);
        }

        if ($text === '') {
            $_SESSION['rep_error'] = 'El texto de la memoria no puede estar vacío.';
            redirectTo($redirectUrl);
        }

        try {
            $this->model->approve(
                $year,
                $text,
                (int)$user['id_usuario'],
                $humanReviewDeclared,
                $templateKey,
                $month,
                $id > 0 ? $id : null
            );
            $_SESSION['rep_success'] = "¡Documento aprobado oficialmente con supervisión humana! Ya podés descargar el PDF A4 oficial.";
        } catch (Exception $e) {
            $_SESSION['rep_error'] = $e->getMessage();
        }
        redirectTo($redirectUrl);
    }

    public function saveDraft(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $year = is_scalar($_POST['anio'] ?? null) ? (int)$_POST['anio'] : 0;
        $id = is_scalar($_POST['id_memoria'] ?? null) ? (int)$_POST['id_memoria'] : 0;
        $templateKey = AnnualReportAI::normalizeTemplate(is_string($_POST['tipo_plantilla'] ?? null) ? $_POST['tipo_plantilla'] : null);
        $month = AnnualReportAI::normalizeMonth($templateKey, (int)($_POST['periodo_mes'] ?? 0));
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
        redirectTo($this->buildRedirectUrl($year, $templateKey, $month));
    }

    public function discard(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $year = is_scalar($_POST['anio'] ?? null) ? (int)$_POST['anio'] : 0;
        $id = is_scalar($_POST['id_memoria'] ?? null) ? (int)$_POST['id_memoria'] : 0;
        $templateKey = AnnualReportAI::normalizeTemplate(is_string($_POST['tipo_plantilla'] ?? null) ? $_POST['tipo_plantilla'] : null);
        $month = AnnualReportAI::normalizeMonth($templateKey, (int)($_POST['periodo_mes'] ?? 0));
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
        redirectTo($this->buildRedirectUrl($year, $templateKey, $month));
    }

    private function isActiveDirector(array $user): bool
    {
        return (new AdminAccessPolicy($this->db))->actorCanAdmin((int)($user['id_usuario'] ?? 0));
    }

    public function reopen(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        if (!$this->isActiveDirector($user)) { http_response_code(403); echo 'Acceso denegado.'; return; }
        $year = is_scalar($_POST['anio'] ?? null) ? (int)$_POST['anio'] : 0;
        $id = is_scalar($_POST['id_memoria'] ?? null) ? (int)$_POST['id_memoria'] : 0;
        $templateKey = AnnualReportAI::normalizeTemplate(is_string($_POST['tipo_plantilla'] ?? null) ? $_POST['tipo_plantilla'] : null);
        $month = AnnualReportAI::normalizeMonth($templateKey, (int)($_POST['periodo_mes'] ?? 0));
        $reason = is_string($_POST['motivo'] ?? null) ? $_POST['motivo'] : '';
        if (trim($reason) === '') $reason = 'Reapertura solicitada por Dirección';
        $snapshot = is_string($_POST['snapshot'] ?? null) ? $_POST['snapshot'] : '';
        try {
            $this->model->reopen($id, $year, (int)$user['id_usuario'], ($_POST['confirmar'] ?? null) === '1', $reason, $snapshot);
            $_SESSION['rep_success'] = "Memoria anual $year reabierta; se conservó la copia oficial anterior.";
        } catch (AnnualReportHistoryMissing $e) {
            $_SESSION['rep_error'] = 'No se pudo reabrir la memoria: falta el historial. Contactá a administración para revisar y desplegar la migración 032.';
        } catch (DomainException | InvalidArgumentException $e) {
            $_SESSION['rep_error'] = $e->getMessage();
        } catch (Throwable $e) {
            $_SESSION['rep_error'] = 'No se pudo reabrir la memoria. Verificá que el historial esté disponible e intentá nuevamente.';
        }
        redirectTo($this->buildRedirectUrl($year, $templateKey, $month));
    }

    public function historicalPdf(array $user): void
    {
        if (!$this->isActiveDirector($user)) { http_response_code(403); echo 'Acceso denegado.'; return; }
        $id = $_GET['id'] ?? null;
        if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D', $id)) { http_response_code(404); echo 'Versión histórica no encontrada.'; return; }
        try {
            $history = $this->model->getReopeningById((int)$id);
        } catch (Throwable $e) {
            http_response_code(503); echo 'Historial no disponible.'; return;
        }
        if (!$history) { http_response_code(404); echo 'Versión histórica no encontrada.'; return; }
        $report = json_decode($history['report_json'], true);
        if (!is_array($report) || ($report['estado_documento'] ?? null) !== 'Aprobado Oficial') {
            http_response_code(503); echo 'Historial no disponible.'; return;
        }
        $this->renderPdf((int)$history['year'], $report, true, (int)($user['id_usuario'] ?? 0), (int)$id);
    }

    public function downloadPdf(array $user): void
    {
        $year = (int)($_GET['anio'] ?? date('Y'));
        $id = is_scalar($_GET['id'] ?? null) ? (int)$_GET['id'] : 0;

        if ($id > 0) {
            $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE id_memoria = ? AND anio_ejercicio = ? AND estado_documento = "Aprobado Oficial"');
            $q->execute([$id, $year]);
            $report = $q->fetch(PDO::FETCH_ASSOC);
        } elseif ($this->model->hasLevel1Columns()) {
            $templateKey = AnnualReportAI::normalizeTemplate(is_string($_GET['plantilla'] ?? null) ? $_GET['plantilla'] : null);
            $month = AnnualReportAI::normalizeMonth($templateKey, (int)($_GET['mes'] ?? 0));
            $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ? AND tipo_plantilla = ? AND periodo_mes = ? AND estado_documento = "Aprobado Oficial"');
            $q->execute([$year, $templateKey, $month]);
            $report = $q->fetch(PDO::FETCH_ASSOC);
        } else {
            $q = $this->db->prepare('SELECT * FROM memoria_anual_ia WHERE anio_ejercicio = ? AND estado_documento = "Aprobado Oficial"');
            $q->execute([$year]);
            $report = $q->fetch(PDO::FETCH_ASSOC);
        }

        if (!$report) {
            http_response_code(404); echo 'Memoria aprobada no encontrada.'; return;
        }

        $this->renderPdf($year, $report, false, (int)($user['id_usuario'] ?? 0));
    }

    private function renderPdf(int $year, array $report, bool $historical, int $actor, ?int $historyId = null): void
    {
        try {
            $appendix = (new EvidenceAppendix($this->db))->build((int)($report['id_memoria'] ?? 0), $actor, $historyId);
        } catch (Throwable $e) {
            http_response_code(503); echo 'Anexo de evidencias no disponible. Intentá nuevamente más tarde.'; return;
        }
        $templateKey = AnnualReportAI::normalizeTemplate(is_string($report['tipo_plantilla'] ?? null) ? $report['tipo_plantilla'] : null);
        $month = (int)($report['periodo_mes'] ?? 0);
        $tpl = AnnualReportAI::TEMPLATES[$templateKey];
        $attachment = ($_GET['inline'] ?? '') !== '1';
        $approvedAt = (string)($report['fecha_hora_aprobacion'] ?? '');
        $traceCode = 'AUD-MEM-' . $year . '-' . strtoupper(substr(hash('sha256', $year . '|' . $templateKey . '|' . $month . '|' . $approvedAt), 0, 8));

        $title = $tpl['pdf_title'] . ' — EJERCICIO ' . $year;
        $subtitle = AnnualReportAI::formatPeriodLabel($year, $templateKey, $month) . ' • ' . $tpl['normativa'];
        $filename = $templateKey === 'memoria_anual_dgpjrp' && $month === 0
            ? "memoria_anual_{$year}.pdf"
            : sprintf('sgiel_%s_%d%s.pdf', $templateKey, $year, $month > 0 ? sprintf('_%02d', $month) : '');

        $doc = [
            'year' => $year,
            'template_key' => $templateKey,
            'title' => $title,
            'subtitle' => $subtitle,
            'approved_at' => $approvedAt,
            'body' => (string)($report['texto_final_editado'] ?? ''),
            'historical' => $historical,
            'trace_code' => $traceCode,
        ];
        if ($appendix !== '') PdfService::renderInstitutionalDocumentWithEvidence($doc, $appendix, $attachment, $filename);
        PdfService::renderInstitutionalDocument($doc, $attachment, $filename);
    }
}
