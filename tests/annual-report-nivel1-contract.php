<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require "$root/vendor/autoload.php";
foreach (['Usuario', 'DirectorPolicy', 'ParametroSistema', 'LogAuditoria', 'AnnualReportAI'] as $class) {
    require "$root/models/$class.php";
}
require "$root/services/PdfService.php";
require "$root/controllers/AnnualReportController.php";

function checkN1(bool $ok, string $label): void
{
    global $checks;
    ++$checks;
    if (!$ok) {
        throw new RuntimeException("FAIL [$label]");
    }
    echo "PASS $label\n";
}

function pdfToTextN1(string $pdfBytes, string $tmpDir): string
{
    $pdfPath = $tmpDir . '/doc.pdf';
    file_put_contents($pdfPath, $pdfBytes);
    $bin = PHP_OS_FAMILY === 'Windows' && is_file('C:\\laragon\\bin\\git\\mingw64\\bin\\pdftotext.exe')
        ? 'C:\\laragon\\bin\\git\\mingw64\\bin\\pdftotext.exe'
        : 'pdftotext';
    $proc = proc_open([$bin, '-enc', 'UTF-8', $pdfPath, '-'], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
    if (!is_resource($proc)) {
        throw new RuntimeException('pdftotext unavailable');
    }
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($proc) !== 0) {
        throw new RuntimeException('pdftotext failed: ' . $err);
    }
    return (string)$out;
}

if (!function_exists('escape')) {
    function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('csrfToken')) {
    function csrfToken(): string { return 'fixture-csrf-token'; }
}
if (!function_exists('validCsrf')) {
    function validCsrf(): bool { return true; }
}
if (!function_exists('format_datetime_ar')) {
    function format_datetime_ar($s): string { return (string)$s; }
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', '');
}

$checks = 0;
$tmp = sys_get_temp_dir() . '/sgiel-nivel1-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700);

try {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("
        CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, username TEXT, password_hash TEXT, debe_cambiar_password INTEGER);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, nombre TEXT, apellido TEXT, dni TEXT, funcion_operativa TEXT, activo INTEGER);
        CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, nombre TEXT, apellido TEXT, dni TEXT);
        CREATE TABLE tutor (id_tutor INTEGER PRIMARY KEY, nombre TEXT, apellido TEXT, dni TEXT);
        CREATE TABLE matricula (id_infante INTEGER, ciclo_lectivo INTEGER);
        CREATE TABLE jornada (horas_trabajadas REAL, fecha TEXT, estado_jornada TEXT);
        CREATE TABLE orden_comedor (total_presentes INTEGER, raciones_especiales_alergia INTEGER, fecha TEXT);
        CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, version INTEGER, tarifa_hora TEXT DEFAULT '0.00', ia_modelo TEXT, ia_timeout_segundos INTEGER, alerta_seguro_dias INTEGER);
        CREATE TABLE poliza_seguro (id_poliza INTEGER PRIMARY KEY, tipo_cobertura TEXT, compania_aseguradora TEXT, numero_poliza TEXT, fecha_vigencia_desde TEXT, fecha_vencimiento TEXT, estado_poliza TEXT);
        CREATE TABLE poliza_seguro_version (id_version INTEGER PRIMARY KEY, id_poliza INTEGER, version INTEGER, id_usuario INTEGER, operacion TEXT, origen_anterior TEXT, anterior TEXT, posterior TEXT, capturado_en TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
        CREATE TABLE annual_report_reopenings (id INTEGER PRIMARY KEY AUTOINCREMENT, report_id INTEGER, year INTEGER, version INTEGER, report_json TEXT, reason TEXT, actor_id INTEGER, reopened_at TEXT, UNIQUE(year, version));
        CREATE TABLE memoria_anual_ia (
            id_memoria INTEGER PRIMARY KEY AUTOINCREMENT,
            anio_ejercicio INTEGER,
            tipo_plantilla TEXT NOT NULL DEFAULT 'memoria_anual_dgpjrp',
            periodo_mes INTEGER NOT NULL DEFAULT 0,
            periodo_etiqueta TEXT,
            prompt_metricas_anonimas TEXT,
            notas_crudas TEXT,
            incluir_ddjj_polizas INTEGER NOT NULL DEFAULT 1,
            incluir_cuadros_estadisticos INTEGER NOT NULL DEFAULT 0,
            datos_complementarios_json TEXT,
            generado_fallback INTEGER NOT NULL DEFAULT 0,
            borrador_generado_ollama TEXT,
            texto_final_editado TEXT,
            estado_documento TEXT NOT NULL DEFAULT 'Borrador Preliminar',
            declaracion_revision_humana INTEGER NOT NULL DEFAULT 0,
            aprobado_por_directora INTEGER,
            fecha_hora_aprobacion TEXT,
            ruta_memoria_pdf TEXT,
            fecha_hora_descarte TEXT,
            descartado_por_directora INTEGER,
            motivo_descarte TEXT
        );

        INSERT INTO rol VALUES (1, 'Directora');
        INSERT INTO usuario VALUES (1, 1, 1, 'director', 'hash', 0);
        INSERT INTO personal_voluntario VALUES (1, 1, 'Marta', 'Gonzalez', '20111222', 'Directora', 1);
        INSERT INTO infante VALUES (10, 'Mateo', 'Ramirez', '48999111');
        INSERT INTO tutor VALUES (20, 'Laura', 'Ramirez', '30555444');
        INSERT INTO matricula VALUES (10, 2026);
        INSERT INTO jornada VALUES (12.5, '2026-10-05', 'Cerrada');
        INSERT INTO orden_comedor VALUES (80, 5, '2026-10-05');
        INSERT INTO parametro_sistema VALUES (1, 1, '0.00', 'llama3', 15, 15);
        INSERT INTO poliza_seguro VALUES
            (1, 'Edilicio EBY', 'Seguros Misiones S.A.', 'POL-ED-100', '2025-01-15', '2026-01-15', 'Vencida'),
            (2, 'Responsabilidad Civil', 'Federación Patronal', 'POL-RC-200', '2026-06-30', '2027-06-30', 'Vigente'),
            (3, 'Accidentes Personales Voluntariado', 'Sancor Seguros', 'POL-AP-300', '2026-03-31', '2027-03-31', 'Vigente');
        INSERT INTO poliza_seguro_version VALUES
            (1, 1, 1, 1, 'Actualizar', 'Baseline', '{}', '{}', '2025-01-15 10:00:00'),
            (2, 2, 1, 1, 'Actualizar', 'Baseline', '{}', '{}', '2026-06-30 10:00:00'),
            (3, 3, 1, 1, 'Actualizar', 'Baseline', '{}', '{}', '2026-03-31 10:00:00');
    ");

    // 1. Validate 6 templates + 6 community glossary terms
    $templates = AnnualReportAI::templates();
    checkN1(count($templates) === 6, '6 official legal templates defined');
    foreach (['eby_mensual_jardin', 'eby_mensual_cooperacion', 'memoria_anual_dgpjrp', 'acta_convocatoria_dgpjrp', 'circular_notificacion_dgpjrp', 'acta_reunion_especial_dgpjrp'] as $key) {
        checkN1(isset($templates[$key]), "template key $key exists");
    }
    $glossary = AnnualReportAI::communityGlossary();
    checkN1(count($glossary) === 6, '6 community glossary items defined');

    // 1b. Verify Ollama base catalog (4 16GB-compatible models) and full-tag preservation
    $offlineCatalog = ParametroSistema::detectOllamaModels('http://127.0.0.1:1/api/tags', 1);
    checkN1(
        !$offlineCatalog['online']
        && array_keys($offlineCatalog['models']) === ['llama3.1:8b', 'qwen2.5:7b', 'llama3.2:3b', 'mistral:7b'],
        'offline Ollama catalog exposes 4 base 16GB RAM models'
    );

    // 2. Capture prompt via transport stub: verify zero PII, glossary, M10 policies, optional stats OFF, exact model tag
    $db->exec("UPDATE parametro_sistema SET ia_modelo = 'qwen2.5:7b' WHERE id = 1");
    $capturedPayloads = [];
    $aiOnline = new AnnualReportAI($db, function (string $payload, int $timeout) use (&$capturedPayloads): array {
        $capturedPayloads[] = [json_decode($payload, true), $timeout];
        return [json_encode(['response' => "INFORME MENSUAL CONVENIO EBY\nSemana 1 a Semana 5 redactado."]), ''];
    });

    $draftEby = $aiOnline->generateDraftWithOllama(2026, null, 1, [
        'tipo_plantilla' => 'eby_mensual_jardin',
        'periodo_mes' => 10,
        'notas_crudas' => 'Articulación con CAPS N° 23 y NENI 2007. Participó Mateo Ramirez DNI 48.999.111 y tutora Laura Ramirez (30555444). Taller con INTA.',
        'incluir_ddjj_polizas' => true,
        'incluir_cuadros_estadisticos' => false,
    ]);
    $promptSent = $capturedPayloads[0][0]['prompt'] ?? '';
    checkN1(($capturedPayloads[0][0]['model'] ?? '') === 'qwen2.5:7b', 'AnnualReportAI sends exact configured tag qwen2.5:7b without trimming');
    checkN1(!$aiOnline->didLastGenerationUseFallback(), 'online Ollama path does not trigger fallback');
    checkN1(str_contains($promptSent, 'CAPS N° 23') && str_contains($promptSent, 'Escuela Especial N° 45') && str_contains($promptSent, 'INTA') && str_contains($promptSent, 'NENI 2007') && str_contains($promptSent, 'Escuela N° 809') && str_contains($promptSent, 'A-3288'), 'prompt injects all 6 Barrio A-4 glossary items');
    checkN1(str_contains($promptSent, 'POL-RC-200') && str_contains($promptSent, 'POL-AP-300') && str_contains($promptSent, 'POL-ED-100'), 'prompt includes live M10 policies in DDJJ');
    checkN1(!str_contains($promptSent, 'Mateo Ramirez') && !str_contains($promptSent, 'Laura Ramirez') && !str_contains($promptSent, '48.999.111') && !str_contains($promptSent, '30555444'), 'Ley 25.326 redacts child/tutor names and DNIs before prompt');
    checkN1(!str_contains($promptSent, 'Raciones de comedor escolar servidas:'), 'optional stats excluded when unchecked');

    // 3. Offline Ollama fallback check across DGPJRP template with stats checked
    $aiOffline = new AnnualReportAI($db, fn(string $payload, int $timeout): array => [false, 'Connection refused']);
    $nearDate = date('Y-m-d', strtotime('+5 days'));
    $draftActa = $aiOffline->generateDraftWithOllama(2026, null, 1, [
        'tipo_plantilla' => 'acta_convocatoria_dgpjrp',
        'periodo_mes' => 0,
        'notas_crudas' => 'Convocatoria extraordinaria Consejo de Administración.',
        'incluir_ddjj_polizas' => false,
        'incluir_cuadros_estadisticos' => true,
        'datos_complementarios' => [
            'reunion_fecha' => $nearDate,
            'reunion_hora' => '18:30',
            'reunion_lugar' => 'Sede Barrio A-4',
            'orden_dia' => '1. Memoria Anual 2026',
        ],
    ]);
    checkN1($aiOffline->didLastGenerationUseFallback(), 'offline transport marks deterministic fallback');
    checkN1(str_contains($draftActa, 'Disposición N° 25/2025') && str_contains($draftActa, 'CUADROS ESTADÍSTICOS OPERATIVOS'), 'fallback draft builds structured DGPJRP acta + metrics');

    // 4. Preventive checklist warnings (M10 expired + empty EBY notes + < 15 business days)
    $policies = $aiOffline->getPoliciesSnapshot();
    $warnings = $aiOffline->buildPreventiveChecklist('eby_mensual_cooperacion', '', [], $policies);
    $codes = array_column($warnings, 'code');
    checkN1(in_array('M10_POLIZAS_VENCIDAS', $codes, true) && in_array('NOTAS_CRUDAS_VACIAS', $codes, true), 'checklist flags expired M10 policy and empty monthly notes');

    $warningsDgpjrp = $aiOffline->buildPreventiveChecklist('acta_convocatoria_dgpjrp', 'ok', ['reunion_fecha' => $nearDate], $policies);
    checkN1(in_array('DGPJRP_PLAZO_15_HABILES', array_column($warningsDgpjrp, 'code'), true), 'checklist flags <15 business days DGPJRP rule');

    // 5. Render view in Borrador Preliminar & Aprobado Oficial
    $year = 2026;
    $templateKey = 'eby_mensual_jardin';
    $month = 10;
    $report = $aiOnline->getDocument(2026, 'eby_mensual_jardin', 10);
    $metrics = $aiOnline->getMetrics(2026, 10);
    $policiesSummary = $policies;
    $complementary = [];
    $checklistWarnings = $warnings;
    $yearDocuments = $aiOnline->listDocumentsByYear(2026);
    $error = '';
    $success = '';
    $canDiscard = true;
    $history = [];
    $historyError = '';
    ob_start();
    require "$root/views/reports/annual.php";
    $draftHtml = (string)ob_get_clean();

    checkN1(str_contains($draftHtml, 'Dictar por voz (Micrófono)') && str_contains($draftHtml, 'Fase 2'), 'voice dictation hook rendered');
    checkN1(str_contains($draftHtml, 'Evidencia Fotográfica Semanal (Auto-agrupamiento por Fecha EXIF)') && str_contains($draftHtml, 'Escalabilidad Nivel 2 - Lista para activar'), 'EXIF weekly photo album hook rendered');
    checkN1(str_contains($draftHtml, 'Motor IA: Ollama Local (Offline) | Arquitectura Multi-Proveedor lista (Fase 2)'), 'multi-provider IA indicator rendered');
    checkN1(str_contains($draftHtml, 'Guardar Borrador') && str_contains($draftHtml, 'Ver en Modal') && str_contains($draftHtml, 'Imprimir A4') && str_contains($draftHtml, 'Aprobar y Descargar PDF'), 'unified 4-button output bar rendered');

    // Approve and verify UI transitions to Aprobado Oficial + T11 Reabrir button
    $aiOnline->approve(2026, $draftEby, 1, true, 'eby_mensual_jardin', 10, (int)$report['id_memoria']);
    $report = $aiOnline->getDocument(2026, 'eby_mensual_jardin', 10);
    ob_start();
    require "$root/views/reports/annual.php";
    $approvedHtml = (string)ob_get_clean();
    checkN1(str_contains($approvedHtml, 'Reabrir documento aprobado') && str_contains($approvedHtml, 'openReopenApprovedModal') && !str_contains($approvedHtml, '/memoria-anual/guardar'), 'approved doc shows T11 Reabrir modal trigger and blocks editing');

    // 6. Generate 2 real PDFs via PdfService and verify %PDF- + pdftotext contents
    $ebyDoc = [
        'year' => 2026,
        'title' => 'INFORME MENSUAL CONVENIO EBY — JARDÍN MATERNAL "RAYITO DE LUZ" — EJERCICIO 2026',
        'subtitle' => 'Octubre 2026 (Semanas 1 a 5) • Convenio EBY',
        'approved_at' => (string)$report['fecha_hora_aprobacion'],
        'body' => (string)$report['texto_final_editado'],
        'historical' => false,
    ];
    $ebyPdfBytes = PdfService::outputHtmlToString(PdfService::buildInstitutionalHtml($ebyDoc), 'portrait', true);
    checkN1(str_starts_with($ebyPdfBytes, '%PDF-') && str_contains($ebyPdfBytes, '%%EOF'), 'EBY monthly PDF has valid %PDF- header');
    $ebyPdfText = pdfToTextN1($ebyPdfBytes, $tmp);
    checkN1(str_contains($ebyPdfText, 'ESPERANZA DE LUZ') && str_contains($ebyPdfText, 'A-3288') && str_contains($ebyPdfText, '25.326') && str_contains($ebyPdfText, 'Página 1 de 1'), 'EBY PDF contains letterhead, A-3288, Ley 25.326 and pagination');

    $actaPdfBytes = PdfService::outputHtmlToString(PdfService::buildInstitutionalHtml([
        'year' => 2026,
        'title' => 'ACTA DE CONVOCATORIA DEL CONSEJO DE ADMINISTRACIÓN — EJERCICIO 2026',
        'subtitle' => 'Ciclo Institucional 2026 • DGPJRP Misiones Art. 9° Disposición N° 25/2025',
        'approved_at' => '2026-11-28 02:30:00',
        'body' => $draftActa,
        'historical' => false,
    ]), 'portrait', true);
    checkN1(str_starts_with($actaPdfBytes, '%PDF-') && str_contains($actaPdfBytes, '%%EOF'), 'DGPJRP Acta PDF has valid %PDF- header');
    $actaPdfText = pdfToTextN1($actaPdfBytes, $tmp);
    checkN1(str_contains($actaPdfText, 'CONVOCATORIA') && str_contains($actaPdfText, '25/2025') && preg_match('/Página \d+ de \d+/', $actaPdfText) === 1, 'DGPJRP Acta PDF renders institutional content and pagination');

    echo "OK: $checks Nivel 1 contract assertions passed.\n";
} catch (Throwable $e) {
    fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n");
    exit(1);
} finally {
    foreach (new DirectoryIterator($tmp) as $f) {
        if (!$f->isDot()) {
            @unlink($f->getPathname());
        }
    }
    @rmdir($tmp);
}
