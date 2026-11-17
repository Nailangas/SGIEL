<?php
declare(strict_types=1);
/** Reuse the proven public-index PDO/session embedding; never fabricate authentication. */
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(403); exit; }
require __DIR__.'/access-module-router.php';
