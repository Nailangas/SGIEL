<?php
// Isolated synthetic rendering: real view and layout, no bootstrap, DB or authentication.
error_reporting(E_ALL);
set_error_handler(function ($s, $m, $f, $l) { throw new ErrorException($m, 0, $s, $f, $l); });
define('BASE_PATH', '/SGIEL');
function escape($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken() { return 'synthetic-csrf'; }
class AnnualReportAI { static function formatPeriodLabel($year, $key, $month) { return (string)$year; } }
$user = ['role'=>'SuperAdmin', 'real_role'=>'SuperAdmin', 'username'=>'synthetic', 'activo'=>1, 'can_preview_role'=>true];
$templateKey = 'synthetic'; $month = 0;
$templateMeta = ['periodicidad'=>'Anual', 'destinatario'=>'Institución', 'normativa'=>'Norma', 'label'=>'Memoria', 'short_label'=>'Memoria', 'pdf_title'=>'Memoria', 'default_ddjj'=>false, 'needs_meeting'=>false];
$templatesCatalog = ['synthetic'=>$templateMeta]; $communityGlossary = []; $monthNames = [];
$year = 2026; $report = null; $canDiscard = false; $error = ''; $success = '';
$metrics = ['infantes_matriculados'=>0, 'horas_voluntarias'=>0, 'raciones_comedor'=>0, 'raciones_especiales'=>0];
$_SERVER['REQUEST_URI'] = '/SGIEL/memoria-anual';
require dirname(__DIR__, 2) . '/views/reports/annual.php';
