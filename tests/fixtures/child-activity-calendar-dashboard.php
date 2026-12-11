<?php
declare(strict_types=1);
define('BASE_PATH', '/fixture');
function escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function renderView(string $view, array $data): void { extract($data, EXTR_SKIP); require __DIR__.'/../../views/'.$view.'.php'; }
require __DIR__.'/../../controllers/DashboardController.php';
function dashboardRender(PDO $db): string { ob_start(); (new DashboardController($db))->show(['role'=>'SuperAdmin']); return ob_get_clean(); }
