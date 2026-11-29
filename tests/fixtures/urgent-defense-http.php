<?php
declare(strict_types=1);
// Test-only bootstrap: inject a synthetic SQLite connection before the real dispatcher.
$root = dirname(__DIR__, 2);
require_once $root . '/config/Database.php';
$db = new PDO('sqlite:' . getenv('URGENT_HTTP_DIR') . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$instance = new ReflectionProperty(Database::class, 'instancia');
$instance->setValue(null, $db);
session_save_path(getenv('URGENT_HTTP_DIR'));
require $root . '/index.php';
