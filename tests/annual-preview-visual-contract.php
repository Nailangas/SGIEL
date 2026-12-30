<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$css = file_get_contents($root . '/public/style.css');
$annual = file_get_contents($root . '/views/reports/annual.php');
$annualJs = file_get_contents($root . '/public/annual-report-ui.js');
$previewStart = strpos($annualJs, 'window.previewDraftInModal = function()');
$previewEnd = strpos($annualJs, 'window.printCurrentDraftA4 = function()', $previewStart ?: 0);
$preview = $previewStart !== false && $previewEnd !== false ? substr($annualJs, $previewStart, $previewEnd - $previewStart) : '';
$checks = [
    'generated modal preview has themeable colors' => $preview !== '' && str_contains($preview, 'annual-preview-surface') && str_contains($preview, 'annual-preview-help') && !preg_match('/color\s*:\s*(?:#(?:1e293b|334155|000(?:000)?|64748b)\b|inherit\b)/i', $preview),
    'annual dark theme scope' => str_contains($css, 'body.dark-mode #sgiel-m12-root') && str_contains($css, '[data-theme="dark"] #sgiel-m12-root'),
    'annual warning class' => str_contains($annual, 'class="annual-warning"') && str_contains($css, 'rgba(245, 158, 11, 0.14)') && str_contains($css, '#FDE68A'),
    'approved paper explicit' => str_contains($css, '#sgiel-a4-print-sheet *') && str_contains($css, '#FFFFFF') && str_contains($css, '#111827'),
    'header capsule select and return sizing' => str_contains($css, '.role-capsule-select { height: 38px') && str_contains($css, '.user-role-capsule form button[name="role"] { height: 38px'),
    'header spacing and height' => str_contains($css, '/* Annual preview visual fixes */') && str_contains($css, 'padding-right: 16px') && str_contains($css, 'height: 38px'),
];
$failed = 0;
foreach ($checks as $name => $ok) { echo ($ok ? 'PASS ' : 'FAIL ') . $name . "\n"; $failed += !$ok; }
echo 'RESULT ' . (count($checks) - $failed) . ' passed, ' . $failed . " failed\n";
exit($failed ? 1 : 0);
