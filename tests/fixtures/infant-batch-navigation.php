<?php
declare(strict_types=1);
require __DIR__ . '/infant-batch-router.php';
if (PHP_SAPI === 'cli') {
    $file = $argv[1] ?? '';
    if (!$file || !str_starts_with(dirname($file), sys_get_temp_dir())) throw new RuntimeException('Isolated fixture required.');
    $db = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    batchFixture($db);
}
