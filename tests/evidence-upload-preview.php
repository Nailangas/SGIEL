<?php
declare(strict_types=1);
$view = file_get_contents(dirname(__DIR__) . '/views/insurance/attachments.php');
$checks = [
    'multipart POST' => 'method="post" enctype="multipart/form-data" action="<?= escape(BASE_PATH) ?>/seguros/adjuntos?id=<?= (int)$policy ?>"',
    'CSRF' => 'name="csrf" value="<?= escape(csrfToken()) ?>"',
    'existing required input' => 'name="archivo" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" required',
    'label' => 'for="evidence-file"',
    'description' => 'aria-describedby="evidence-guidance evidence-status"',
    'live feedback' => 'id="evidence-status" role="status" aria-live="polite"',
    'preview' => 'id="evidence-preview"',
    'bounds' => '12.000 píxeles por lado y 64 megapíxeles',
    'external helper' => '<?= escape(BASE_PATH) ?>/public/evidence-upload.js',
];
foreach ($checks as $name => $needle) {
    if (!str_contains($view, $needle)) { fwrite(STDERR, "FAIL: $name\n"); exit(1); }
}
if (str_contains($view, 'capture=')) { fwrite(STDERR, "FAIL: camera-only selection\n"); exit(1); }
echo 'PASS evidence view: ' . (count($checks) + 1) . " contracts; no bootstrap/network/database.\n";
