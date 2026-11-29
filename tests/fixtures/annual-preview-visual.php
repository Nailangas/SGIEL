<?php
declare(strict_types=1);
define('BASE_PATH', '');
function escape(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'fixture'; }
require dirname(__DIR__, 2) . '/models/AnnualReportAI.php';
$preview = ($_GET['preview'] ?? '') === '1';
$user = ['username' => 'naila.lesiw', 'role' => $preview ? 'Personal Pedagogico' : 'SuperAdmin', 'real_role' => 'SuperAdmin', 'can_preview_role' => true, 'preview_role' => $preview ? 'Auxiliar de Sala' : ''];
$year = 2026;
$report = ['id_memoria' => 7, 'estado_documento' => ($_GET['state'] ?? '') === 'approved' ? 'Aprobado Oficial' : 'Borrador Preliminar', 'texto_final_editado' => 'Texto sintético', 'borrador_generado_ollama' => 'Borrador sintético', 'fecha_hora_aprobacion' => '2026-01-01 12:00:00'];
$metrics = ['infantes_matriculados' => 44, 'horas_voluntarias' => 61, 'raciones_comedor' => 4, 'raciones_especiales' => 3];
$checklistWarnings = [['title' => 'Aviso', 'message' => 'Ejemplo']];
$error = 'Error sintético'; $success = 'Aviso sintético'; $usedFallbackNotice = true;
$canDiscard = true; $history = []; $historyError = '';
require dirname(__DIR__, 2) . '/views/reports/annual.php';
